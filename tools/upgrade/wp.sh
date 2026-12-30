#!/usr/bin/env bash
# Sourced by tools/upgrade.sh, not run: its WP-CLI calls in the browser site's container, and why one answered nothing.
#
# Each call's stderr is kept, with the command first and its exit code after, in tmp/upgrade/wp-<n>.err, and the
# newest call's file is named in tmp/upgrade/wp-last.txt (F2, D-1526). A caller that reads an empty or unreadable answer
# fails through said_nothing(), which prints that call, its exit code and its stderr: #229's run failed with "the
# queue's batches could not be counted: ''" and nothing said why, as wp() threw stderr away.
#
# WP-CLI prints a deprecation of its own on PHP 8.5 (vendor/wp-cli/php-cli-tools/lib/cli/Colors.php:95, "Using null as
# an array offset"), which is not the plugin's. It can land in the middle of the next line, so it is cut out where it
# is, not by dropping its line; its "Deprecated: " can even be split from the rest by a line of WP-CLI's, so the rest is
# cut alone too. A line the cut leaves blank goes, with the blank lines PHP prints before it ("\nDeprecated: …\n"):
# left, an answer followed by them read as '' through `tail -n 1` (#229). A blank line of the answer's own is kept. A PHP
# deprecation, warning or notice from the plugin's own files fails the run (noise() in upgrade.sh).
noise_file="${noise_file:-tmp/upgrade-noise.txt}"
quiet() {
	awk '{
		if (gsub(/((PHP )?Deprecated: )?Using null as an array offset is deprecated, use an empty string instead in phar:\/\/[^ ]*php-cli-tools\/lib\/cli\/Colors\.php on line [0-9]+/, "") && $0 ~ /^[[:space:]]*$/) { blank = 0; next }
		if ($0 == "") { blank++; next }
		for (; blank > 0; blank--) print ""
		print
		fflush()
	} END { for (; blank > 0; blank--) print "" }'
}
noted() { tee >(grep -E '(Deprecated|Warning|Notice|Fatal error):' >> "$noise_file" || true); }
# fail <reason>: stops the run.
fail() { echo "upgrade: $1" >&2; exit 1; }
# What wp-env says when it lost its connection to wordpress.org before the command ran: every `wp-env run` asks there for
# WordPress's latest version (D-575). The browser tests' helper tries such a call again; so does wp() (D-4255).
dropped='ERR_SOCKET_CLOSED_BEFORE_CONNECTION|ECONNRESET|ETIMEDOUT|EAI_AGAIN|socket hang up'
# wp <args…>: WP-CLI's answer on stdout. A failed call still returns 0, as its callers read the answer: its stderr and
# exit code are kept for said_nothing(). A call that printed nothing and failed on a lost connection is tried again, 2
# then 5 seconds apart (CBUILD_WP_WAIT=0 for the self-test), three tries in all.
wp() {
	local err code out try waits
	mkdir -p tmp/upgrade
	err="$(mktemp tmp/upgrade/wp-XXXXXX)"
	mv "$err" "$err.err"
	err="$err.err"
	printf '%s\n' "wp $*" > "$err"
	printf '%s\n' "$err" > tmp/upgrade/wp-last.txt
	out="${err%.err}.out"
	read -r -a waits <<< "${CBUILD_WP_WAIT:-2 5}"
	for try in 1 2 3; do
		code=0
		npx wp-env run cli -- wp "$@" 2> "${err%.err}.try" > "$out" || code=$?
		tr -d '\r' < "${err%.err}.try" | quiet | tee -a "$err" | noted > /dev/null
		if [ "$code" = 0 ] || [ -s "$out" ] || [ "$try" = 3 ] || ! grep -qE "$dropped" "${err%.err}.try"; then
			break
		fi
		echo "wp: wp-env lost its connection before WP-CLI ran; trying again (D-4255)." >> "$err"
		sleep "${waits[$(( try - 1 ))]:-${waits[0]}}"
	done
	tr -d '\r' < "$out" | quiet | noted
	rm -f "${err%.err}.try" "$out"
	printf '%s\n' "$code" > "${err%.err}.code"
	return 0
}
# WP-CLI's own error lines matter here, so stderr is kept, less wp-env's progress and a WP-CLI deprecation of its own.
wp_said() { npx wp-env run cli -- wp "$@" 2>&1 | tr -d '\r' | quiet | noted | grep -v '^ℹ\|^✔\|^✖\|^Command failed\|^\s*$' || true; }
# said_nothing <reason>: fails, after the newest WP-CLI call, its exit code and what it said on stderr.
said_nothing() {
	local err code
	err="$(cat tmp/upgrade/wp-last.txt 2> /dev/null || true)"
	if [ -n "$err" ] && [ -f "$err" ]; then
		# Its stderr is written by a process of its own, which may still be closing.
		sleep 1
		code="$(cat "${err%.err}.code" 2> /dev/null || echo '?')"
		echo "upgrade: the last WP-CLI call: $(head -n 1 "$err") (exit ${code}). What it said on stderr (${err}):" >&2
		sed '1d' "$err" | grep -v '^ℹ\|^✔' | tail -n 40 | sed 's/^/   /' >&2
	fi
	fail "$1"
}
# wp_ok: whether the newest WP-CLI call exited 0, for a caller whose empty answer is a fair one ("no job waits").
wp_ok() {
	local err
	err="$(cat tmp/upgrade/wp-last.txt 2> /dev/null || true)"
	[ "$(cat "${err%.err}.code" 2> /dev/null || echo 0)" = 0 ]
}
