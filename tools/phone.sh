#!/usr/bin/env bash
# Phones reach the lane's browser site over HTTPS for the AR device passes (D-915, D-1036). Never in CI, never the
# demo, never a tunnel or a public address.
#
#   bash tools/phone.sh                  the lane's site (CBUILD_PORT, tools/ports.sh's default) at https://<mac>.local:8920/
#   bash tools/lane.sh 2 bash tools/phone.sh
#
# It checks mkcert and its root, makes a certificate for the Mac's .local name and LAN address in tmp/phone/
# (git-ignored), writes a fresh random token there, and starts tools/phone-proxy.mjs on the LAN address alone. The
# proxy sends the token with each request, and tests/e2e/mu-plugins/cbuild-e2e-phone.php gives WordPress the proxy's
# address only when the token matches the file, which the site reads through the plugin's own mount.
#
# For the self-test: CBUILD_PHONE_HOST and CBUILD_PHONE_ADDRESS name the host and address, CBUILD_PHONE_DIR the folder,
# CBUILD_PHONE_PORT the port, and CBUILD_PHONE_CHECK=1 stops before the proxy starts.
set -euo pipefail
cd "$(dirname "$0")/.."

if ! command -v mkcert > /dev/null; then
	echo "phone.sh: mkcert is not installed. Run brew install mkcert, then mkcert -install (D-915)." >&2
	exit 2
fi
caroot="$(mkcert -CAROOT)"
if [ ! -f "$caroot/rootCA.pem" ]; then
	echo "phone.sh: mkcert has no root certificate in ${caroot}. Run mkcert -install first (D-915)." >&2
	exit 2
fi

host="${CBUILD_PHONE_HOST:-$(scutil --get LocalHostName 2> /dev/null || hostname -s).local}"
address="${CBUILD_PHONE_ADDRESS:-$(ipconfig getifaddr en0 2> /dev/null || ipconfig getifaddr en1 2> /dev/null || true)}"
if [ -z "$address" ]; then
	echo "phone.sh: the Mac has no LAN address on en0 or en1. Join the Wi-Fi the phones are on." >&2
	exit 2
fi
case "$address" in
	0.0.0.0 | :: | 127.* | ::1)
		echo "phone.sh: ${address} is not a LAN address the phones can reach." >&2
		exit 2 ;;
esac
port="${CBUILD_PHONE_PORT:-8920}"
# shellcheck source=tools/ports.sh
source tools/ports.sh
site="${CBUILD_PORT}"
dir="${CBUILD_PHONE_DIR:-tmp/phone}"
mkdir -p "$dir"

mkcert -cert-file "$dir/cert.pem" -key-file "$dir/key.pem" "$host" "$address" > /dev/null 2>&1
# A fresh token each start: a phone's request carries it, and no other request can.
od -An -N24 -tx1 /dev/urandom | tr -d ' \n' > "$dir/token"
chmod 600 "$dir/token" "$dir/key.pem"

origin="https://${host}:${port}"
echo "Open on the phones:  ${origin}/            (the builder, lane site :${site})"
echo "Device pass 1:       ${origin}/ar-proof/"
echo "Root certificate:    ${caroot}/rootCA.pem  (AirDrop to iOS, copy to Android; docs/reviews/M16.md)"
if [ "${CBUILD_PHONE_CHECK:-}" = 1 ]; then
	exit 0
fi
exec node tools/phone-proxy.mjs --bind "$address" --port "$port" --target "http://localhost:${site}" \
	--cert "$dir/cert.pem" --key "$dir/key.pem" --token "$dir/token" --origin "$origin"
