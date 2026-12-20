#!/usr/bin/env bash
# tools/phone.sh and tools/phone-proxy.mjs held to D-915 and D-1036, with a throwaway mkcert root, so the Mac's own is
# never touched, and a stand-in for the lane's site, so no wp-env runs:
# - phone.sh refuses to start without mkcert, and refuses a loopback address;
# - the certificate names the .local host and the LAN address, and the token is 48 hex characters only its owner reads;
# - the proxy refuses a wildcard, listens on the one address it is given, serves tests/ar-proof/ and three, refuses a
#   path that climbs out, and forwards everything else with the token, the origin and the phone's own Host.
# Skipped, saying so, where mkcert is not installed: CI never runs the phones' tools.
# shellcheck disable=SC2034 # out, code, names and listening are read by check's eval.
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
if ! command -v mkcert > /dev/null; then
	echo "phone-selftest: mkcert is not installed; skipped (D-915)."
	exit 0
fi
pids=()
cleanup() {
	for pid in ${pids[@]+"${pids[@]}"}; do kill "$pid" 2> /dev/null || true; done
	rm -rf "$work"
}
trap cleanup EXIT
export CAROOT="$work/ca"
mkdir -p "$CAROOT"
( cd "$work" && mkcert make-the-root.test > /dev/null 2>&1 )

# Without mkcert on the PATH.
set +e
out="$(PATH=/usr/bin:/bin bash tools/phone.sh 2>&1)"
code=$?
set -e
check "without mkcert it stops and says to install it" '[ "$code" = 2 ] && grep -q "brew install mkcert" <<< "$out"'

# A loopback address.
set +e
out="$(CBUILD_PHONE_HOST=phone-selftest.local CBUILD_PHONE_ADDRESS=127.0.0.1 CBUILD_PHONE_DIR="$work/phone" CBUILD_PHONE_CHECK=1 bash tools/phone.sh 2>&1)"
code=$?
set -e
check "a loopback address is refused" '[ "$code" = 2 ] && grep -q "not a LAN address" <<< "$out"'

# The certificate and the token.
out="$(CBUILD_PHONE_HOST=phone-selftest.local CBUILD_PHONE_ADDRESS=192.0.2.10 CBUILD_PHONE_DIR="$work/phone" CBUILD_PHONE_CHECK=1 bash tools/phone.sh 2>&1)"
names="$(openssl x509 -in "$work/phone/cert.pem" -noout -text)"
check "the certificate names the .local host" 'grep -q "DNS:phone-selftest.local" <<< "$names"'
check "the certificate names the LAN address" 'grep -q "IP Address:192.0.2.10" <<< "$names"'
check "it prints the address to open and the proof page" 'grep -qF "https://phone-selftest.local:8920/ar-proof/" <<< "$out"'
check "the token is 48 hex characters" 'grep -qxE "[0-9a-f]{48}" "$work/phone/token"'
check "only its owner reads the token and the key" '[ "$(stat -f %Lp "$work/phone/token")" = 600 ] && [ "$(stat -f %Lp "$work/phone/key.pem")" = 600 ]'

# The proxy refuses a wildcard.
set +e
out="$(node tools/phone-proxy.mjs --bind 0.0.0.0 --port 18921 --target http://localhost:1 --cert "$work/phone/cert.pem" --key "$work/phone/key.pem" --token "$work/phone/token" --origin https://phone-selftest.local:18921 2>&1)"
code=$?
set -e
check "the proxy refuses to listen on every address" '[ "$code" = 2 ] && grep -q "refusing to listen" <<< "$out"'

# A stand-in for the lane's site, which answers with the headers and the body it was sent.
cat > "$work/site.mjs" << 'EOF'
import { writeFileSync } from 'node:fs';
import http from 'node:http';
const server = http.createServer( ( request, response ) => {
	const chunks = [];
	request.on( 'data', ( chunk ) => chunks.push( chunk ) );
	request.on( 'end', () => {
		response.writeHead( 200, { 'content-type': 'application/json' } );
		response.end( JSON.stringify( { ...request.headers, sent: Buffer.concat( chunks ).toString( 'latin1' ) } ) );
	} );
} );
server.listen( 0, '127.0.0.1', () => writeFileSync( process.argv[ 2 ], String( server.address().port ) ) );
EOF
# The site and the proxy each take a port the system gives them, never a fixed one: two checkouts running this test at
# once met on 18922 with EADDRINUSE (#281, D-2605). The site writes its port to a file; the proxy prints its own.
node "$work/site.mjs" "$work/site.port" &
pids+=("$!")
disown
mkcert -cert-file "$work/local.pem" -key-file "$work/local-key.pem" 127.0.0.1 > /dev/null 2>&1
for _ in $(seq 50); do
	[ -s "$work/site.port" ] && break
	sleep 0.1
done
site_port="$(cat "$work/site.port" 2> /dev/null || true)"
node tools/phone-proxy.mjs --bind 127.0.0.1 --port 0 --target "http://localhost:${site_port}" --cert "$work/local.pem" --key "$work/local-key.pem" --token "$work/phone/token" --origin https://phone-selftest.local:18921 > "$work/proxy.log" 2>&1 &
pids+=("$!")
disown
for _ in $(seq 50); do
	grep -q 'listening' "$work/proxy.log" 2> /dev/null && break
	sleep 0.1
done
port="$(sed -n 's/.*listening on 127\.0\.0\.1:\([0-9][0-9]*\),.*/\1/p' "$work/proxy.log" | sed -n 1p)"
check "the site and the proxy each listen on a port the system gave them (#281)" '[ -n "$site_port" ] && [ -n "$port" ] && [ "$port" != 18921 ] && [ "$site_port" != 18922 ]'
fetch() { curl -s -m 10 --cacert "$CAROOT/rootCA.pem" --path-as-is -o "$work/body" -w '%{http_code}' "https://127.0.0.1:${port}$1" || true; }
listening="$(lsof -nP -iTCP:"${port:-1}" -sTCP:LISTEN 2> /dev/null || true)"
check "the proxy listens on the one address it is given" 'grep -q "127.0.0.1:${port}" <<< "$listening" && ! grep -qE "\*:${port}|\[::\]:${port}" <<< "$listening"'
check "it serves the proof page" '[ "$(fetch /ar-proof/)" = 200 ] && grep -q "USDZ ready" "$work/body"'
check "it serves three from node_modules" '[ "$(fetch /ar-proof/three/examples/jsm/exporters/USDZExporter.js)" = 200 ] && grep -q "class USDZExporter" "$work/body"'
# The URL parser folds ../ and %2e%2e before the proxy sees them, so those go to the site as /package.json; an encoded
# slash is left for the proxy to decode, and its folder check refuses it. Neither reads a file outside the two folders.
check "an encoded climb out of the proof folder is refused" '[ "$(fetch /ar-proof/..%2f..%2fpackage.json)" = 404 ] && [ "$(fetch /ar-proof/three/..%2f..%2f..%2fpackage.json)" = 404 ]'
check "a plain climb never reads the repository's files" '[ "$(fetch /ar-proof/../../package.json)" = 200 ] && ! grep -q "\"devDependencies\"" "$work/body"'
check "anything else goes to the site with the token" '[ "$(fetch /shop/)" = 200 ] && grep -q "\"x-cbuild-phone\":\"$(cat "$work/phone/token")\"" "$work/body"'
check "with the origin, https and the phone's own Host" 'grep -q "\"x-cbuild-phone-origin\":\"https://phone-selftest.local:18921\"" "$work/body" && grep -q "\"x-forwarded-proto\":\"https\"" "$work/body" && grep -q "\"host\":\"phone-selftest.local:18921\"" "$work/body"'
# The 1.9.0 audit's ALL-H2-4 (D-2326): anyone on the Wi-Fi reaches the proxy during a device pass, so it serves the
# shop's front end alone. wp-admin, wp-login.php and xmlrpc.php are refused however they are spelt, and a REST write
# outside the shopper's namespaces (the Store API and the builder's), by its method, `_method` or the override header.
send() { curl -s -m 10 --cacert "$CAROOT/rootCA.pem" --path-as-is -o "$work/body" -w '%{http_code}' "$@" || true; }
at="https://127.0.0.1:${port}"
check "wp-login.php, wp-admin and xmlrpc.php are refused (ALL-H2-4)" '[ "$(fetch /wp-login.php)" = 403 ] && [ "$(fetch "/wp-login.php?action=lostpassword")" = 403 ] && [ "$(fetch /wp-admin/)" = 403 ] && [ "$(fetch /wp-admin)" = 403 ] && [ "$(fetch /wp-admin/admin-ajax.php)" = 403 ] && [ "$(fetch /xmlrpc.php)" = 403 ]'
check "spelt otherwise too: encoded, doubled or climbed to (ALL-H2-4)" '[ "$(fetch /%77p-login.php)" = 403 ] && [ "$(fetch //wp-admin/)" = 403 ] && [ "$(fetch /shop/../wp-admin/)" = 403 ] && [ "$(fetch /WP-ADMIN/)" = 403 ]'
check "a REST write outside the shopper's namespaces is refused (ALL-H2-4)" '[ "$(send -X POST "$at/wp-json/wp/v2/users")" = 403 ] && [ "$(send -X POST "$at/?rest_route=/wp/v2/plugins")" = 403 ] && [ "$(send -X DELETE "$at/wp-json/wp/v2/posts/1")" = 403 ] && [ "$(send "$at/wp-json/wp/v2/users?_method=POST")" = 403 ] && [ "$(send -H "X-HTTP-Method-Override: PUT" "$at/wp-json/wp/v2/users/1")" = 403 ]'
check "a REST read, and a write to the Store API or the builder, still reach the site (ALL-H2-4)" '[ "$(send "$at/wp-json/wp/v2/posts")" = 200 ] && [ "$(send -X POST "$at/wp-json/wc/store/v1/cart/add-item")" = 200 ] && [ "$(send -X POST "$at/?rest_route=/cbuild/v1/state")" = 200 ] && [ "$(send -X POST "$at/shop/?add-to-cart=12")" = 200 ]'
# The 1.10.0 audit's ALL-N-2 (D-2862): the same three by other spellings. Apache runs wp-login.php and xmlrpc.php with
# a path after them, WordPress registers /index.php/wp-json/, and it takes rest_route from a form's body, whose names
# PHP reads with a space, a dot or an encoded character as the same name.
check "wp-login.php and xmlrpc.php with a path after them are refused (ALL-N-2)" '[ "$(send -X POST "$at/wp-login.php/")" = 403 ] && [ "$(fetch /wp-login.php/)" = 403 ] && [ "$(fetch /wp-login.php/x)" = 403 ] && [ "$(send -X POST "$at/xmlrpc.php/")" = 403 ]'
check "a REST write through index.php's path is refused (ALL-N-2)" '[ "$(send -X POST "$at/index.php/wp-json/wp/v2/users")" = 403 ] && [ "$(send -X POST "$at/INDEX.php/wp-json/wp/v2/users")" = 403 ] && [ "$(send -X POST "$at/index.php?rest_route=/wp/v2/users")" = 403 ]'
check "a write whose body names the REST route is refused (ALL-N-2)" '[ "$(send -X POST -d "rest_route=/wp/v2/users" "$at/")" = 403 ] && [ "$(send -X POST -d "a=1&rest%5Froute=/wp/v2/users" "$at/")" = 403 ] && [ "$(send -X POST -d "rest.route=/wp/v2/users" "$at/shop/")" = 403 ] && [ "$(send -X POST -F "rest_route=/wp/v2/users" "$at/")" = 403 ]'
head -c 3000000 /dev/zero > "$work/art.png"
check "the shopper's writes by those spellings still reach the site, body and all (ALL-N-2)" '[ "$(send -X POST "$at/index.php/wp-json/wc/store/v1/cart/add-item")" = 200 ] && [ "$(send -X POST -d "rest_route=/cbuild/v1/state" "$at/")" = 200 ] && [ "$(send -X POST -d "quantity=2&add-to-cart=12" "$at/shop/")" = 200 ] && grep -q "\"sent\":\"quantity=2&add-to-cart=12\"" "$work/body" && [ "$(send -X POST -d "product_id=12" "$at/?wc-ajax=add_to_cart")" = 200 ] && [ "$(send -X POST -F "cbuild_graphic=@$work/art.png" "$at/build/")" = 200 ] && [ "$(wc -c < "$work/body")" -gt 3000000 ]'

[ "$fail" -eq 0 ] && echo "phone.sh: every case holds." || exit 1
