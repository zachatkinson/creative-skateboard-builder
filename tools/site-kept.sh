#!/usr/bin/env bash
# Sourced, not run: the plugin's data on the browser site, kept across a run that uninstalls it and put back as the run
# ends (D-1022), for tools/upgrade.sh and tools/zip-lifecycle.sh (ALL-N-8, D-2866). Each run's first step uninstalls
# the plugin, which deletes every kit's documents, every part's specs and the plugin's options, the browser tests'
# among them. The caller gives wp(), its WP-CLI call that prints the answer, and quiet() (tools/upgrade/wp.sh).

# keep <save|put|check> <file>: tools/upgrade/keep.php's answer, its last line.
keep() { wp eval-file wp-content/plugins/creative-skateboard-builder/tools/upgrade/keep.php "$@" | tail -n 1; }

# put_back <kits found> <the tool's name> <file>: from the file keep saved to, as the site's container reads it, the browser fixture makes its own again, and what the run kept puts back the
# rest, such as what a browser test saved, so a browser run, a walkthrough or a look at the Catalogue check after this
# one meets the site it left. Exits 1 when the fixture fails or something kept is missing.
put_back() {
	local found="$1" tool="$2" kept="$3" said left missing kits
	said="$(bash tools/e2e-site.sh 2>&1)" || { echo "$said" >&2; echo "$tool: the browser tests' shop could not be set again (tools/e2e-site.sh)" >&2; exit 1; }
	keep put "$kept" >/dev/null
	left="$(npx wp-env run cli -- wp eval-file wp-content/plugins/creative-skateboard-builder/tools/upgrade/keep.php check "$kept" 2>&1 | tr -d '\r' | quiet | grep -v '^ℹ\|^✔' || true)"
	# Nothing kept may be missing, and no kit that read may stop reading. More kits is fine: a site that started with
	# none, as CI's updates job does, gains the browser tests' from tools/e2e-site.sh (D-1023).
	read -r missing kits <<< "$(tail -n 1 <<< "$left")"
	if [ "${missing:-x}" != 0 ] || ! [ "${kits:-0}" -ge "$found" ] 2>/dev/null; then
		sed '$d' <<< "$left" >&2
		echo "$tool: the site was not left as the run found it: $(tail -n 1 <<< "$left" | sed 's/ / of the plugin'"'"'s data missing, kits that read: /') (before: $found)" >&2
		exit 1
	fi
}
