#!/usr/bin/env bash
# The grep gates (CLAUDE.md: composer gates). Each fails the run:
#   1. SQL outside src/Repository/ and src/Install/, and the wpdb class named there.
#   2. Banned functions.
#   3. Any reading of the time outside Adapter\SystemClock (times go through Port\Clock, in UTC).
#   Gates 1, 2 and 3 read templates/ as well as the code (S8-4).
#   4. A file without declare( strict_types=1 ).
#   5. An outbound request anywhere but Updates\HttpManifestSource (and the package download in Updates\Updater).
#   6. WordPress or WooCommerce in src/Domain.
#   7. Anything from WooCommerce's Internal namespace.
#   8. An em dash, an exclamation mark, a space before a per cent sign or a word from tools/copy-words.txt in the POT file
#      (docs/STANDARDS.md: Copy).
#   9. A job of release.yml that holds a secret and runs anything but gh and a few shell built-ins (D-043, D-048).
#  10. release.yml or ci.yml running the release dry run without installing Composer's and npm's packages first, or
#      on a failure that skips them (D-048, D-2465).
#  11. A string literal with words in it in src/Domain: the domain answers in codes (D-062).
#  12. An exception of PHP's own made in src/Domain: its refusals are typed, with a reason code (D-062).
#  13. A statement at the top of a file in src/Domain that runs when the file is requested: a domain file only
#      declares (D-063).
#  14. Markup built in the builder's front scripts: every piece is a server template (CLAUDE.md: Markup).
#  15. A string literal with words in it in the builder's front scripts: every word the shopper reads is the server's.
#  16. The builder block's version in block.json not the plugin's (the auditor's M10 review).
#  17. A PHP file under src/ outside the domain without WordPress's direct-access guard, or with it past line 50,
#      where Plugin Check stops reading (D-2942).
#  18. An mbstring case change with no function_exists() fallback on its line (#72).
#  19. .gitattributes' export-ignore lines and .distignore listing different paths, or a tracked dotfile on neither.
#  20. A merge's conflict marker left in a file.
#  21. readme.txt's Features naming no feature of the release's minor version (M14's audit, F11).
#  22. SQL on WordPress's or WooCommerce's own tables (posts, users, their meta, the orders) in src/Repository/ or
#      src/Install/, but in a file tools/core-tables-allowed.txt names with its decision (M15's audit).
#  23. A word written into a field's suffix: a unit after a field is translated, as "in" is "po" in French (M15's audit).
#  24. In a shell script under pipefail, a command that streams piped into grep -q, grep -m or head (D-1028, D-1035).
#  27. A class in src/ over 600 lines or a method over 60, but one tools/size-allowed.txt lists with its decision and
#      no longer than it lists (D-895, D-1062).
#  28. The user agent or the platform read in the plugin's TypeScript: a device is asked by feature alone (D-903).
#  29. An HTML <model> element in a template or in src/: one inline renderer, the 3D view's (D-901).
#  30. A commit since origin/main not headed i18n: that carries the POT, a .mo, a .l10n.php or languages/*.json
#      (D-922, D-1080).
#  31. In SECURITY.md, a file:line, or a file, class method or function cited that is not there (S14-3, D-1252); in
#      CLAUDE.md, the readmes and docs/ but the history, a path, method or constant of the plugin's that is not (D-1502).
#  32. A test's quarantine citing an issue that is not open (S9-6, D-1253).
#  33. A cast through unknown in the plugin's TypeScript (S5-3).
#  34. An !important in the plugin's stylesheets without its reason in a comment beside it (D-1501).
#  35. Any entry in tools/size-allowed.txt or phpstan-dead-code-baseline.neon (D-1571).
#  36. An em dash, or an exclamation mark ending a word, in a tracked Markdown file (D-1572).
#  37. The shop's name in what the plugin ships (D-1572).
#  38. An address in the tests or tools outside example.com, .org or .net (D-1572).
#  39. A type, a typed constant or a catch with no variable, which PHP 7.4 cannot parse, in a file the main file or
#      uninstall.php loads (D-2002, D-2942).
#  40. SECURITY.md without a walk line of the plugin's version under each of A01 to A10 (the 1.8.0 audit's SEC-1, D-2014).
#  41. The shopper's scripts or styles reaching outside the builder's root, but in a file tools/outside-root-allowed.txt
#      lists with its decision (the 1.8.0 audit's JS-3, D-2017).
#  42. A workflow's upload of an artifact named unit-* without overwrite: true (#254, D-2078).
#  43. A release in CHANGELOG.md from 1.0.0 on, or the plugin's version, without its A11Y.md section and results row or
#      its BENCHMARK.md section (the 1.9.0 audit's UX-1 and DOCS-5, D-2446).
#  44. docs/DECISIONS.md out of step: a number given two headings, a heading without exactly one index line or an index
#      line without its heading, or headings or an area's index lines out of number order (#314, D-2786); and once the
#      decisions are one file each, docs/decisions/ out of step with both indexes, or a number left out unlisted (D-3780).
#  45. In tests/e2e, a test's own option named under the plugin's prefix, but a name tools/e2e-options-allowed.txt
#      lists with its decision (ALL-M-8, D-2864).
#  46. A test file under tests/ over 1,000 lines, the fixtures and snapshots left out (D-3467, D-3735).
#  47. In tests/e2e, a fixed wait (waitForTimeout) without its reason in the comment just above it, which starts
#      "Fixed wait:" (the 1.11.0 release audit's SR-3, D-3589).
#  48. A test reaching a member of the plugin's that is not public by reflection or Closure::bind(), but a reach
#      tools/reflection-allowed.txt lists with its decision (the 1.11.0 release audit's T-1, D-3588).
#  50. A claim SECURITY.md's walk makes of a release's diff (no `$wpdb`, no logger call, the files it touches or adds)
#      that the diff since the base it names shows false (the 1.11.0 audit's S-1, D-3600).
#  51. A file under src/ that writes to the log with no Log row of PRIVACY.md naming its class, or the graphics' Export
#      not saying where its archive stops (the 1.11.0 audit's S-2, D-3601).
#  52. A release's BENCHMARK.md section, from 1.11.0 on, without its builder's files, its Lighthouse medians or its run
#      with Redis (the 1.11.0 audit's P-1, D-3606).
#  55. A string the code gives the text domain with no translated entry in a languages/*.po, read with no site
#      (tools/i18n-strings.php, D-3991).
#  56. A test PHP would refuse to load or run, read with no site by PHPStan at level 0 (tools/phpstan/analyse-tests.sh,
#      D-4020): a method overriding its parent's or a trait's against PHP's rules, an unknown class or function, a
#      variable never set.
# Gate 1 also covers the database's clock in a statement (1c), and gate 8 each shipped translation (8b); SQL built from
# strings is PHPCS's (D-1561). Numbers 25 and 26 are not used. Every gate has snippets it
# must reject in tests/Fixtures/gates/, run by tools/gates-selftest.sh.
# Run: composer gates
set -euo pipefail
tools="$(cd "$(dirname "$0")" && pwd)"
# CBUILD_GATES_ROOT points the gates at another tree: tools/gates-selftest.sh runs them on snippets they must reject.
cd "${CBUILD_GATES_ROOT:-$tools/..}"
status=0
main=creative-skateboard-builder.php
php_files=(src "$main" uninstall.php)
# Gates 1 to 3, 5, 7 and 18 read the templates too: a template runs PHP as a class does (S8-4; the 1.9.0 audit's ALL-H-6,
# D-2433). A comment there can follow `<?php`.
gate_files=(src templates "$main" uninstall.php)
# shellcheck source=tools/plugin-version.sh
. "$tools/plugin-version.sh"
comment='^[^:]+:[0-9]+:\s*(<\?php\s+)?(\*|//|#)'
# A grep hit on a line of TypeScript or a stylesheet that is a comment. Each gate's grep reads its hits past the one of
# its language, said here once (the 1.11.0 audit's ALL-I-9, D-3365).
ts_comment='^[^:]+:[0-9]+:\s*(\*|//|/\*)'
# CBUILD_GATES_ONLY=<gate> runs that gate alone, named as the self-test's snippets name it (1, 1c, 8b, 24): the self-test
# proves each gate can fail, and needs no other gate beside it (D-1551). Several gates are given with spaces between
# them, and `docs` stands for the gates that read a document: the Docs workflow and the pre-commit hook run those on a
# change of documents alone, which CI's paths-ignore and a docs-only commit otherwise leave unchecked (CI-2, D-2864).
# Unset, every gate runs.
gates_only="${CBUILD_GATES_ONLY:-}"
# A scanner's findings into $hits. Each scanner prints its findings and exits 0, so any other exit is a check that did
# not run: the gate says so and fails, and the gates after it still run, as gate 44 does (the 1.11.0 audit's ALL-I2-2,
# D-3367). A bare `hits="$(php ...)"` stopped the whole run at a dead php, with no gate named.
#   scanned <gate> <command...>; returns 1 where it could not be checked.
scanned() {
	local gate="$1" code=0
	shift
	hits="$("$@")" || code=$?
	if [ "$code" -ne 0 ]; then
		echo "Gate ${gate}: could not be checked: ${1} ${2##*/} exited ${code}."; status=1
		hits=""
		return 1
	fi
}
if [ "$gates_only" = docs ]; then gates_only='21 31 36 40 43 44 50 51 52'; fi
gate() {
	[ -n "$gates_only" ] || return 0
	case " $gates_only " in *" $1 "*) return 0 ;; esac
	return 1
}

# 1. The database outside src/Repository/ and src/Install/: $wpdb by either name (Support\Tables reads its prefix and
# nothing else), and wpdb's reading methods on any variable, so an alias does not slip by. The class itself, named as a
# type, in new or in instanceof, so the database is not handed in under another name; PHPStan refuses any method of
# wpdb's outside them by type (D-1561).
if gate 1; then
	hits="$(grep -rnE '\$wpdb|\$GLOBALS\[\s*.wpdb.\s*\]|->(get_results|get_row|get_var|get_col)\(|(^|[^A-Za-z0-9_$>])\\?wpdb([^A-Za-z0-9_]|$)' "${gate_files[@]}" --include='*.php' | grep -vE '^src/(Repository|Install)/' | grep -vE "$comment" | grep -vE '^src/Support/Tables\.php:[0-9]+:\s*(global \$wpdb;|return \$wpdb->prefix )' || true)"
	if [ -n "$hits" ]; then
		echo "Gate 1: direct SQL outside src/Repository/ and src/Install/:"; echo "$hits"; status=1
	fi
fi
# 1b, SQL built from strings, is PHPCS's WordPress.DB.PreparedSQL, which reads every file composer lint does and
# also refuses a statement assembled in a variable first (D-1561).

# 1c. The database's clock in a statement: times come from Port\Clock and are bound as values. Matched in capitals, as
# SQL is written here.
if gate 1c; then
	hits="$(grep -rnE '(^|[^A-Za-z_])(NOW|CURDATE|CURTIME|SYSDATE|UTC_TIMESTAMP|UTC_DATE|UTC_TIME|UNIX_TIMESTAMP|LOCALTIME|LOCALTIMESTAMP)\s*\(\s*\)|(^|[^A-Za-z_])CURRENT_(TIMESTAMP|DATE|TIME)([^A-Za-z_]|$)' "${gate_files[@]}" --include='*.php' | grep -vE "$comment" || true)"
	if [ -n "$hits" ]; then
		echo "Gate 1c: the database's clock in SQL; bind a time from Port\\Clock:"; echo "$hits"; status=1
	fi
fi

# 2. Banned functions. Flushing the whole object cache, or its run-time copy, empties every other plugin's entries with
# the builder's: the builder changes a key, or flushes its own group where the cache can (D-066). A list is joined by
# Front\Words::joined() in the plugin's own words; wp_sprintf()'s %l takes WordPress's translation of them (D-460).
if gate 2; then
	hits="$(grep -rnE '(^|[^a-zA-Z_>$])(eval|extract|unserialize|maybe_unserialize|query_posts|create_function|base64_decode|exec|shell_exec|system|passthru|popen|proc_open|var_dump|print_r|var_export|error_log|wp_cache_flush|wp_cache_flush_runtime|wp_sprintf|wp_sprintf_l)\s*\(' "${gate_files[@]}" --include='*.php' | grep -vE "$comment" || true)"
	if [ -n "$hits" ]; then
		echo "Gate 2: banned function:"; echo "$hits"; status=1
	fi
fi

# 3. Every way of reading the time: the Clock port is the only clock. The functions, WordPress's own that fall back to
# now (wp_date(), date_i18n(), human_time_diff()), the request's start time, and a date object made from "now", which
# is what a bare constructor gives, with brackets or without, and a date made from a format that leaves a field to
# now: one with no leading ! and no |, but U (D-1562). Admin\SiteTime's one wp_date(), on the Clock's moment it is given, writes it in
# the site's formats and reads no time (D-653).
if gate 3; then
	hits="$(grep -rnE '(^|[^a-zA-Z_>$])(date|time|mktime|gmdate|gmmktime|current_time|current_datetime|microtime|hrtime|strtotime|date_create|date_create_immutable|getdate|localtime|idate|gettimeofday|wp_date|date_i18n|human_time_diff)\s*\(|new\s+\\?DateTime(Immutable)?\b|(createFromFormat|date_create_from_format|date_create_immutable_from_format)\(\s*["'"'"'][^!U"'"'"'][^"'"'"'|]*["'"'"']|REQUEST_TIME' "${gate_files[@]}" --include='*.php' | grep -vE "$comment" | grep -vE '^src/Adapter/SystemClock\.php:' | grep -vE '^src/Admin/SiteTime\.php:[0-9]+:\s*\$said\s+= wp_date\( \$format, \$at->getTimestamp\(\) \);$' || true)"
	if [ -n "$hits" ]; then
		echo "Gate 3: a clock call outside Adapter\\SystemClock; use Port\\Clock:"; echo "$hits"; status=1
	fi
fi

# 4. declare( strict_types=1 ) in every PHP file the plugin ships, the templates too, as a statement at the start of its
# line: a comment that holds the text is none (D-1565). PHPCS's Generic.PHP.RequireStrictTypes holds the same by parsing.
if gate 4; then
	missing="$(grep -rLE '^declare\( strict_types=1 \);' "${gate_files[@]}" --include='*.php' | grep -v '/index.php$' || true)"
	if [ -n "$missing" ]; then
		echo "Gate 4: missing declare( strict_types=1 ):"; echo "$missing"; status=1
	fi
fi

# 5. No remote requests but the update manifest (Updates\HttpManifestSource). The package itself is downloaded by
#    WordPress's upgrader (download_url() through Updates\Updater's injected downloader). PHP's file functions take a
#    URL as readily as a path, so they are refused too: a class that must read a local file is exempted here by name.
if gate 5; then
	hits="$(grep -rnE 'wp_(safe_)?remote_(get|post|request|head|fopen)|WP_Http|WpOrg.Requests|Requests::|curl_(init|exec|multi_init)|fsockopen|pfsockopen|stream_socket_client|download_url\(|copy\(\s*["'"'"']https?:|(^|[^a-zA-Z_>$])(file_get_contents|fopen|readfile|file|getimagesize|exif_read_data|get_headers|simplexml_load_file|wp_oembed_get|wp_get_http_headers|fetch_feed|_wp_http_get_object)\s*\(' "${gate_files[@]}" --include='*.php' \
		| grep -vE '^src/Updates/HttpManifestSource\.php:[0-9]+:.*wp_safe_remote_get\(|^src/Updates/Updater\.php:[0-9]+:.*return download_url\(|^src/Adapter/GraphicFolder\.php:[0-9]+:.*readfile\( \$path \)' | grep -vE "$comment" || true)"
	if [ -n "$hits" ]; then
		echo "Gate 5: outbound request:"; echo "$hits"; status=1
	fi
fi

# 6. No WordPress or WooCommerce in the domain: no global function of theirs, fully qualified or not, no class of theirs
# (by name, a string's too, which deptrac can't see), no ABSPATH guard. PHPStan's DomainFunctionsRule reads each call as
# PHP resolves it (D-1556).
if gate 6; then
	if [ -d src/Domain ]; then
		hits="$(grep -rnE '(^|[^a-zA-Z_\\>$])\\?(wp_[a-z_]+|wc_[a-z_]+|get_option|update_option|add_option|delete_option|apply_filters|do_action|add_filter|add_action|__|_e|_x|_n|_nx|esc_[a-z_]+|sanitize_[a-z_]+|get_post[a-z_]*|get_user[a-z_]*|current_user_can|is_admin|absint|WC|wp_cache_[a-z_]+)\s*\(|\\?(WP_[A-Za-z_]+|WC_[A-Za-z_]+|wpdb|WooCommerce|Automattic\\\\WooCommerce|ActionScheduler)\b|ABSPATH' src/Domain --include='*.php' | grep -vE "$comment" || true)"
		if [ -n "$hits" ]; then
			echo "Gate 6: WordPress or WooCommerce in src/Domain:"; echo "$hits"; status=1
		fi
	fi
fi

# 11. No words in the domain: it answers in codes and values, never in a sentence (tools/gate-domain-strings.php).
if gate 11; then
	if [ -d src/Domain ]; then
		scanned 11 php "$tools/gate-domain-strings.php" src/Domain || true
		if [ -n "$hits" ]; then
			echo "Gate 11: a string with words in src/Domain:"; echo "$hits"; status=1
		fi
	fi
fi

# 12. No untyped throw in the domain: every refusal is an exception of the domain's own with a reason code, so the edge
#     never has to match a message (docs/AUDIT.md: Resilience; D-062).
if gate 12; then
	if [ -d src/Domain ]; then
		hits="$(grep -rnE 'new[[:space:]]+\\?([A-Za-z]*Exception|Error|[A-Z][A-Za-z]*Error)[[:space:]]*\(' src/Domain --include='*.php' | grep -vE "$comment" || true)"
		if [ -n "$hits" ]; then
			echo "Gate 12: an untyped throw in src/Domain:"; echo "$hits"; status=1
		fi
	fi
fi

# 13. A domain file only declares: no statement at its top runs when the file is requested, which is why it needs no
#     direct-access guard (tools/gate-domain-declares.php; D-063).
if gate 13; then
	if [ -d src/Domain ]; then
		scanned 13 php "$tools/gate-domain-declares.php" src/Domain || true
		if [ -n "$hits" ]; then
			echo "Gate 13: a statement that runs at the top of a file in src/Domain:"; echo "$hits"; status=1
		fi
	fi
fi

# 14 and 15. The shopper's front scripts: assets/src/builder and assets/src/cart, but the editor's block
#     (assets/src/builder/index.ts, whose words go through __()) and the type declarations. Only that one index.ts:
#     every index.ts was left out, the graphic editor's and the 3D view's with it (the 1.9.0 audit's ALL-H-2, D-2431).
#     Comments are left out (D-1563).
if gate 14 || gate 15; then
	front=()
	for dir in assets/src/builder assets/src/cart; do
		if [ -d "$dir" ]; then
			while IFS= read -r file; do front+=( "$file" ); done < <(find "$dir" -name '*.ts' ! -name '*.d.ts' ! -name '*.test.ts' ! -path 'assets/src/builder/index.ts' | sort)
		fi
	done
	if [ "${#front[@]}" -gt 0 ]; then
		# 14. No markup is built in JavaScript: one template per piece, rendered by the server and re-rendered by the store.
		hits="$(grep -nHE 'innerHTML|outerHTML|insertAdjacentHTML|document\.write|createElement(NS)?\(|DOMParser|createContextualFragment|parseHTML|setHTML|['"'"'"`]\s*<[a-zA-Z/!]' "${front[@]}" | grep -vE "$ts_comment" || true)"
		if [ -n "$hits" ]; then
			echo "Gate 14: markup built in the builder's script; put it in a template:"; echo "$hits"; status=1
		fi
		# 15. No words in the store: two words or more in a string literal are text the shopper would read, which the
		#     server gives, translated, in the view. A template literal is read part by part, its ${…} taken out; a line
		#     keyed `warning:` is failure()'s console warning, a developer's (D-1071, D-1563).
		hits="$(grep -nHE '['"'"'"`][a-zA-Z]{2,}( [a-zA-Z]{2,})+[.?:,]?['"'"'"`]' "${front[@]}" | grep -vE "$ts_comment" || true)"
		hits+="$(awk '
			/^[[:space:]]*(\*|\/\/|\/\*)/ || /^[[:space:]]*warning: `/ { next }
			{
				rest = $0
				while (match(rest, /`[^`]*`/)) {
					literal = substr(rest, RSTART + 1, RLENGTH - 2)
					rest = substr(rest, RSTART + RLENGTH)
					gsub(/\$\{[^}]*\}/, "\t", literal)
					n = split(literal, parts, "\t")
					for (i = 1; i <= n; i++) {
						if (parts[i] ~ /[a-zA-Z][a-zA-Z]+ [a-zA-Z][a-zA-Z]+/) { print FILENAME ":" FNR ":" $0; next }
					}
				}
			}' "${front[@]}" || true)"
		if [ -n "$hits" ]; then
			echo "Gate 15: words in the builder's script; the view gives them, translated:"; echo "$hits"; status=1
		fi
	fi
fi

# 7. Nothing private of WooCommerce's (docs/STANDARDS.md: nothing private, internal or undocumented): the namespace
# imported whole under an alias, in a group, or named in a string too (D-1564).
# shellcheck disable=SC1003 # the backslashes are the regular expression's, not an escaped quote.
if gate 7; then
	hits="$(grep -rnE 'WooCommerce\\+(\{[^}]*)?Internal([^A-Za-z0-9_]|$)' "${gate_files[@]}" --include='*.php' | grep -vE "$comment" || true)"
	if [ -n "$hits" ]; then
		echo "Gate 7: WooCommerce's Internal namespace:"; echo "$hits"; status=1
	fi
fi

# 8. The copy gate on the POT: no em dash, no banned word ($tools/copy-words.txt), no exclamation mark, no "60 %" in a string.
if gate 8; then
	pot=languages/creative-skateboard-builder.pot
	if [ -f "$pot" ]; then
		# Each string whole (tools/po-strings.awk, which gate 8b reads the translations with).
		strings="$(awk -v fields='msgid|msgid_plural|msgstr' -f "$tools/po-strings.awk" "$pot")"
		if printf '%s\n' "$strings" | grep -n '—' ; then
			echo "Gate 8: an em dash in the POT."; status=1
		fi
		if printf '%s\n' "$strings" | grep -nE '!' ; then
			echo "Gate 8: an exclamation mark in the POT."; status=1
		fi
		# English writes a percentage against its number, "60%", where French puts a space before the sign (D-774).
		if printf '%s\n' "$strings" | grep -nE '[0-9] %([^a-z0-9$]|$)' ; then
			echo "Gate 8: a space between a number and its per cent sign in the POT."; status=1
		fi
		if [ -f "$tools/copy-words.txt" ]; then
			while IFS= read -r word; do
				[ -z "$word" ] && continue
				case "$word" in \#*) continue ;; esac
				if printf '%s\n' "$strings" | grep -niE "(^|[^a-z])${word}([^a-z]|$)" ; then
					echo "Gate 8: banned word '${word}' in the POT."; status=1
				fi
			done < "$tools/copy-words.txt"
		fi
	fi
fi

# 8b. The same on each shipped translation, from milestone 9 (French ships, D-233): no em dash and no exclamation mark
# in a msgstr. Words are the translator's: the banned list is English.
if gate 8b; then
	for po in languages/*.po; do
		[ -f "$po" ] || continue
		translated="$(awk -v fields='msgstr' -f "$tools/po-strings.awk" "$po")"
		if printf '%s\n' "$translated" | grep -n '—' ; then
			echo "Gate 8b: an em dash in $po."; status=1
		fi
		if printf '%s\n' "$translated" | grep -nE '!' ; then
			echo "Gate 8b: an exclamation mark in $po."; status=1
		fi
	done
fi

# 9 and 10. The release workflow (tools/gate-release.awk). 9: a job that holds a secret runs gh and nothing of the
# repository's or of any package, so nothing installed can reach the token that publishes to the repository every
# shop's updater trusts (D-043); an allow-list of commands, not a list of tools to refuse (D-048). 10: the job that
# runs the release dry run installs what the script needs first, in release.yml and in ci.yml, whose mutation job runs
# the same script; and where the dry run runs whatever an earlier step did, its installs run then too (D-2465).
if gate 9 || gate 10; then
	for workflow in .github/workflows/release.yml .github/workflows/ci.yml; do
		[ -f "$workflow" ] || continue
		hits="$(awk -v workflow="$(basename "$workflow")" -f "$tools/gate-release.awk" "$workflow")"
		if [ -n "$hits" ]; then
			echo "$hits"; status=1
		fi
	done
fi

# 16. The builder block's version is the plugin's. WordPress writes block.json's version on the block's stylesheet
# and script as their `ver` where SCRIPT_DEBUG is off (wp-includes/blocks.php:410), so a block.json left behind serves
# a cached stylesheet of an earlier release against this one's markup (the auditor's M10 review, 5).
if gate 16; then
	plugin="$(plugin_version "$main")"
	for block in assets/src/*/block.json; do
		[ -f "$block" ] || continue
		said="$(sed -nE 's/^[[:space:]]*"version": "([^"]+)".*/\1/p' "$block" | sed -n 1p)"
		if [ "$said" != "$plugin" ]; then
			echo "Gate 16: $block says version ${said:-none}, and the plugin is ${plugin:-none}."; status=1
		fi
	done
fi

# 17. Every PHP file under src/ outside the domain stops when it is requested directly: WordPress's guard, as Plugin
# Check asks of a file it can reach. The domain has none, and gate 13 holds that it runs nothing (the auditor's
# 1.0.0 P4, three files without it).
if gate 17; then
	unguarded="$(grep -rLE "^(if \( ! defined\( 'ABSPATH' \) \) \{|defined\( 'ABSPATH' \) \|\| exit;)" src --include='*.php' | grep -v '^src/Domain/' || true)"
	if [ -n "$unguarded" ]; then
		echo "Gate 17: no direct-access guard (if ( ! defined( 'ABSPATH' ) ) { exit; }):"; echo "$unguarded"; status=1
	fi
	# Plugin Check reads a file's first 50 lines for the guard and no further (its Direct_File_Access_Check), so a guard
	# under a long list of imports is one it does not see (D-2942).
	late="$(grep -rnE "^(if \( ! defined\( 'ABSPATH' \) \) \{|defined\( 'ABSPATH' \) \|\| exit;)" src --include='*.php' | grep -v '^src/Domain/' | awk -F: '!seen[$1]++ && $2 > 50 { print $1 ":" $2 }' || true)"
	if [ -n "$late" ]; then
		echo "Gate 17: the direct-access guard is past line 50, where Plugin Check stops reading; put it above the imports:"; echo "$late"; status=1
	fi
fi

# 18. A case change by mbstring with no fallback on its line. WordPress's compat.php gives mb_substr() and mb_strlen()
# where PHP has no mbstring, not these, so an unguarded call stops the page on such a host (#72): each goes through
# function_exists() with strtolower() or strtoupper() after it, as Adapter\WpTextFolding does.
if gate 18; then
	hits="$(grep -rnE '(^|[^a-zA-Z_>$])(mb_strtolower|mb_strtoupper|mb_convert_case)\s*\(' "${gate_files[@]}" --include='*.php' | grep -vE "$comment" | grep -vE "function_exists\( '(mb_strtolower|mb_strtoupper|mb_convert_case)' \)" || true)"
	if [ -n "$hits" ]; then
		echo "Gate 18: an mbstring case change with no function_exists() fallback on its line:"; echo "$hits"; status=1
	fi
fi

# 19. .gitattributes' export-ignore lines and .distignore name the same paths, one for one, so git archive and GitHub's
# "Source code (zip)" hold what the release zip holds (D-346). And every dotfile or dot folder git tracks at the top is
# on both lists: build-zip.sh drops them all, and the archive must too.
if gate 19; then
	ignored="$(sed -nE 's/^([^#[:space:]]+)[[:space:]]+export-ignore[[:space:]]*$/\1/p' .gitattributes 2> /dev/null | sort -u || true)"
	distignored="$(grep -vE '^[[:space:]]*(#|$)' .distignore 2> /dev/null | sed -E 's/[[:space:]]+$//' | sort -u || true)"
	if [ "$ignored" != "$distignored" ]; then
		echo "Gate 19: .gitattributes' export-ignore lines and .distignore differ (< export-ignore only, > .distignore only):"
		diff <(printf '%s\n' "$ignored" | sed '/^$/d') <(printf '%s\n' "$distignored" | sed '/^$/d') | grep -E '^[<>]' || true
		status=1
	fi
	dotted="$(git ls-files 2> /dev/null | cut -d/ -f1 | grep '^\.' | sort -u || true)"
	unlisted="$(comm -23 <(printf '%s\n' "$dotted" | grep . || true) <(printf '%s\n' "$distignored"))"
	if [ -n "$unlisted" ]; then
		echo "Gate 19: tracked at the top, and on neither .distignore nor .gitattributes' export-ignore lines:"; echo "$unlisted"
		status=1
	fi
fi

# 20. A conflict marker a merge, cherry-pick or stash left behind: git writes each with its label after a space. One
# reached a pushed DECISIONS.md in M12, where Markdown read it as text. Every file git tracks, or, outside a work tree,
# every file; the gate's own fixtures hold markers on purpose.
if gate 20; then
	marker='^(<{7}|[|]{7}|>{7}) '
	if git rev-parse --is-inside-work-tree > /dev/null 2>&1; then
		hits="$(git ls-files -z -- . ':!tests/Fixtures/gates/' | xargs -0 grep -nIE "$marker" 2> /dev/null || true)"
	else
		hits="$(grep -rnIE "$marker" . 2> /dev/null || true)"
	fi
	if [ -n "$hits" ]; then
		echo "Gate 20: a merge's conflict marker left in a file:"; echo "$hits"; status=1
	fi
fi

# 21. readme.txt's Features name what the release's minor version brought: a bullet "from X.Y.0" for the minor its
# Stable tag is in, or, for a release of fixes alone, the line "X.Y.0 adds no feature: its changes are fixes, listed in
# the changelog." for that minor (D-3686). 1.4.0's list stopped at 1.3.0 while the 3D view shipped (M14's audit, F11). A tree with no
# readme.txt, as the self-test's, has nothing to hold.
if gate 21; then
	if [ -f readme.txt ]; then
		stable="$(sed -nE 's/^Stable tag:[[:space:]]*([0-9]+\.[0-9]+)\.[0-9]+[[:space:]]*$/\1/p' readme.txt | sed -n 1p)"
		features="$(awk '/^= Features =/{on=1; next} /^=/{on=0} on' readme.txt)"
		if [ -z "$stable" ]; then
			echo "Gate 21: readme.txt has no Stable tag of the form X.Y.Z."; status=1
		elif ! grep -qE "^\* .*from ${stable//./\\.}\.0" <<<"$features" \
			&& ! grep -qxF "${stable}.0 adds no feature: its changes are fixes, listed in the changelog." <<<"$features"; then
			echo "Gate 21: readme.txt's Features name nothing from ${stable}.0, the Stable tag's minor release."; status=1
		fi
	fi
fi

# 22. Core's tables. Products and orders are read through WooCommerce's CRUD, users through WordPress's (CLAUDE.md: Data
# access; docs/AUDIT.md §2): a repository's SQL is on the plugin's own tables. A file that must read core's in one
# statement is named in tools/core-tables-allowed.txt with the decision that says why, and each entry there must cite
# one. M15's audit found a count on posts and postmeta that matched serialized meta (D-800). A table written after
# $wpdb->prefix or base_prefix is matched too (D-1561). The comments' tables count by either spelling (ALL-G-6, D-2864), and
# so does the options table: the migration lock's statements are on the allowed list by D-021, and docs/AUDIT.md names
# them, which tests/Unit/AuditCoreTablesTest.php holds together (D-2880).
if gate 22; then
	allowed="$tools/core-tables-allowed.txt"
	core='\$wpdb->(posts|postmeta|users|usermeta|comments|commentmeta|options)([^a-z_]|$)|prefix\}?['"'"'".[:space:]]*(posts|postmeta|users|usermeta|comments|commentmeta|options)([^a-z_]|$)|(wc_orders|wc_orders_meta|wc_order_addresses|wc_order_operational_data|woocommerce_order_items|woocommerce_order_itemmeta)([^a-z_]|$)'
	hits=""
	if [ -d src/Repository ] || [ -d src/Install ]; then
		hits="$(grep -rnE "$core" src/Repository src/Install --include='*.php' 2> /dev/null | grep -vE "$comment" || true)"
	fi
	unlisted=""
	while IFS= read -r hit; do
		[ -n "$hit" ] || continue
		file="${hit%%:*}"
		if ! grep -qE "^${file//./\\.} D-[0-9]+ " "$allowed"; then unlisted+="$hit"$'\n'; fi
	done <<<"$hits"
	if [ -n "$unlisted" ]; then
		echo "Gate 22: SQL on core's tables in a repository; use WordPress's or WooCommerce's API, or list the file with its decision in tools/core-tables-allowed.txt:"; printf '%s' "$unlisted"; status=1
	fi
	uncited="$(grep -vE '^(#|$)' "$allowed" | grep -vE '^src/(Repository|Install)/[A-Za-z0-9/]+\.php D-[0-9]+ .+' || true)"
	if [ -n "$uncited" ]; then
		echo "Gate 22: an entry in tools/core-tables-allowed.txt names no file under src/Repository/ or src/Install/ with its decision:"; echo "$uncited"; status=1
	fi
fi

# 23. A field's suffix with a letter in it, written as a literal: the unit after a field is the shop's language's, from
# Admin\Labels::sign() or a translated string, as fr_CA writes "po" for inches. A sign with no letter, such as %, is
# the same in every language (M15's audit, D-802).
if gate 23; then
	hits="$(grep -rnE "suffix\(\s*['\"][^'\"]*[A-Za-z]" "${php_files[@]}" --include='*.php' | grep -vE "$comment" || true)"
	if [ -n "$hits" ]; then
		echo "Gate 23: a word written into a field's suffix; use Labels::sign() or a translated string:"; echo "$hits"; status=1
	fi
fi

# 24. A command that streams, piped into a reader that stops early, under pipefail: grep -q, grep -m and head exit at
# their match, the writer still writing ends on a broken pipe, and the pipeline fails though the match was found.
# D-1028's check read a page it had found as missing, and D-1035's left out fr-ca for a large new file. The writers
# are any command: a race needs no 64 KB, only a second write after the reader has stopped, so php, node, awk, sed or a
# tool's --version lost it too (#233, S9 of the site-tools self-test). Workflow steps run under pipefail as well. Read
# the output whole first (`out="$(cmd)"; grep -q … <<< "$out"`), let the reader read to the end (`| grep … > /dev/null`,
# `| sed -n 1p`), or use the writer's own stop (`find … -print -quit`). A line that is safe all the same (one write:
# printf of one line, tail -n 1) says why in a `# pipe-safe:` comment.
# A command whose errors are sent to /dev/null and whose output is piped on is one whose failure is expected (find on a
# folder that may not be there, a probe of a site that may be down), and pipefail fails the line all the same: twelve
# browser shards that had passed failed on `find tmp/motion-traces … 2>/dev/null | wc -l` when no shard drew a trace
# (D-3471). Look first (`[ ! -d dir ] || …`), or say the failure is no answer (`{ cmd 2>/dev/null || true; } | …`).
if gate 24; then
	if git rev-parse --is-inside-work-tree > /dev/null 2>&1; then
		shells="$(git ls-files -- '*.sh' '.githooks/*' '.github/*.yml' ':!tests/Fixtures/' 2> /dev/null || true)"
	else
		shells="$(find . \( -name '*.sh' -o -path './.github/*.yml' \) -not -path './tests/Fixtures/*' 2> /dev/null || true)"
	fi
	reader='[|][[:space:]]*(grep[[:space:]]+(-[a-zA-Z0-9]*[qm][a-zA-Z0-9]*|--quiet|--max-count)|head)([[:space:]]|$|[)])' # pipe-safe: the reader's pattern, not a pipe
	silenced='2>[[:space:]]*/dev/null[[:space:]]*[|]([^|]|$)' # pipe-safe: the silenced writer's pattern, not a pipe
	hits=""
	while IFS= read -r script; do
		[ -n "$script" ] && [ -f "$script" ] || continue
		case "$script" in
			*.yml) ;; # A step's bash runs with -o pipefail (shell: bash, as ci.yml's defaults set it).
			*) grep -qE 'set -[A-Za-z]*o pipefail|set -o pipefail' "$script" || continue ;;
		esac
		# Each command whole: a line continued with a backslash is joined to the next, and a comment after the code is
		# left out, so a writer at the start of the line, or on the line before, is seen (D-1558).
		hits+="$(awk -v reader="$reader" -v silenced="$silenced" -v file="${script#./}" '
			/\\$/ && !/^[[:space:]]*#/ { if (start == 0) start = FNR; text = text substr($0, 1, length($0) - 1) " "; next }
			{ line = text $0; at = start ? start : FNR; text = ""; start = 0 }
			line ~ /^[[:space:]]*#/ || line ~ /# pipe-safe:/ { next }
			{ code = line; sub(/[[:space:]]#.*$/, "", code) }
			code ~ reader || (code ~ silenced && code !~ /[|][|][[:space:]]*(true|:)([^[:alnum:]_]|$)/) { print file ":" at ":" line }
		' "$script")"
		hits+=$'\n'
	done <<<"$shells"
	hits="$(grep -v '^$' <<<"$hits" || true)"
	if [ -n "$hits" ]; then
		echo "Gate 24: under pipefail, a command piped into grep -q, grep -m or head, or one whose errors go to /dev/null piped on; read the output whole first, look before the command or end it with '|| true', or say why it is safe in a '# pipe-safe:' comment:"; echo "$hits"; status=1
	fi
fi

# 27. Size (D-895, D-1062): a class, interface, trait or enum in src/ over 600 lines, or a function or method over 60,
# counted from its keyword to its closing brace (tools/gate-size.php). One that must stay over for now is listed in
# tools/size-allowed.txt with its lines and the decision that says why; it may shrink and never grow, and its line
# comes out once it is under its ceiling or gone. In the repository, a listed file that is gone is stale too; the
# self-test's tree holds a snippet alone. The TypeScript is held to the same ceilings by tools/gate-size-ts.mjs in npm
# run check, which has the compiler this job does not install (D-1117).
if gate 27; then
	if [ -d src ]; then
		whole=0
		if git rev-parse --is-inside-work-tree > /dev/null 2>&1; then whole=1; fi
		CBUILD_SIZE_WHOLE="$whole" scanned 27 php "$tools/gate-size.php" src "$tools/size-allowed.txt" || true
		if [ -n "$hits" ]; then
			echo "Gate 27: a class over 600 lines or a method over 60, or tools/size-allowed.txt out of step with src/:"; echo "$hits"; status=1
		fi
	fi
fi

# 28 and 29 (the milestone 16 review, S13; D-1075). AR is offered by what the device says it can do, never by what it
# says it is (D-903): no `userAgent`, `userAgentData` or `navigator.platform` in assets/src. And the board has one
# inline renderer, the 3D view's: no `<model>` element in a template or in src/ (D-901). Comments are left out.
if gate 28; then
	if [ -d assets/src ]; then
		hits="$(grep -rnE '\buserAgent(Data)?\b|navigator\??\.platform\b|navigator\??\.?\[[[:space:]]*['"'"'"`]platform|\{[^}]*\bplatform\b[^}]*\}[[:space:]]*=[[:space:]]*navigator\b' assets/src --include='*.ts' --include='*.tsx' --include='*.js' | grep -vE "$ts_comment" || true)"
		if [ -n "$hits" ]; then
			echo "Gate 28: the user agent or the platform read; ask the device by feature (D-903):"; echo "$hits"; status=1
		fi
	fi
fi
if gate 29; then
	model_dirs=()
	for dir in templates src; do
		if [ -d "$dir" ]; then model_dirs+=( "$dir" ); fi
	done
	if [ "${#model_dirs[@]}" -gt 0 ]; then
		hits="$(grep -rnE '<model([[:space:]>/]|$)' "${model_dirs[@]}" --include='*.php' | grep -vE "$comment" || true)"
		if [ -n "$hits" ]; then
			echo "Gate 29: a <model> element; the 3D view is the board's one inline renderer (D-901):"; echo "$hits"; status=1
		fi
	fi
fi

# 30. A lane's commit carrying the translations' generated files: the POT, a .mo, a .l10n.php or languages/*.json. A
# lane commits languages/*.po alone, and tools/land-i18n.sh makes the rest once on the landing tree, in a commit whose
# subject starts "i18n:" (D-922). Every commit since CBUILD_I18N_BASE (origin/main) is read, merges left out, but those
# up to CBUILD_I18N_FLOOR, M16's lanes' base, made before the rule. Where the base is not in the history, as in CI's
# one-commit checkout, the gate says so and passes: it holds locally, in /verify and in each lane's composer check.
# Its paths are globs, so the pre-commit hook's GIT_LITERAL_PATHSPECS is set aside for them.
if gate 30; then
	if git rev-parse --is-inside-work-tree > /dev/null 2>&1; then
		i18n_base="${CBUILD_I18N_BASE:-origin/main}"
		i18n_floor="${CBUILD_I18N_FLOOR:-04f30a3992fc35ec2f88c3f46cd52304747583ed}"
		if git rev-parse --verify --quiet "${i18n_base}^{commit}" > /dev/null; then
			i18n_not=()
			if git cat-file -e "${i18n_floor}^{commit}" 2> /dev/null; then i18n_not=(--not "$i18n_floor"); fi
			# One pass over the history, not three git processes a commit (D-1552): each commit that touches a generated
			# file, headed "@<hash><tab><subject>" with its files under it; --full-history keeps a side branch's commits a
			# merge's simplification would hide.
			hits="$(env -u GIT_LITERAL_PATHSPECS git log --no-merges --full-history --format='@%h%x09%s' --name-only "${i18n_base}..HEAD" ${i18n_not[@]+"${i18n_not[@]}"} -- 'languages/*.pot' 'languages/*.mo' 'languages/*.l10n.php' 'languages/*.json' | awk '
				function flush() { if (head != "" && files != "") print head ": " files; head = ""; files = "" }
				/^@/ { flush(); tab = index($0, "\t"); subject = substr($0, tab + 1); head = (subject ~ /^i18n:/) ? "" : substr($0, 2, tab - 2) " " subject; next }
				/^$/ { next }
				head != "" { files = files $0 " " }
				END { flush() }')"
			if [ -n "$hits" ]; then
				echo "Gate 30: a commit not headed \"i18n:\" carries the translations' generated files; commit the .po alone and run tools/land-i18n.sh on the landing tree:"; echo "$hits"; status=1
			fi
		else
			echo "Gate 30 skipped: ${i18n_base} is not in this history, so no commit can be read against it."
		fi
	fi
fi

# 31. SECURITY.md's citations lead somewhere (the 1.6.0 audit's S14-3, O17; D-1252). Its walks are kept from release to
# release, so each cites a class, a method or a function, never a line, which drifts with the next commit above it;
# and each path, Class::method() and `name()` in `path` it cites is still there (tools/gate-security-cites.php). In the
# repository the files are git's; the self-test's tree, which is no repository, gives its own.
# The living documents are read too: CLAUDE.md, the readmes and docs/*.md but the history (DECISIONS.md, the AUDIT-*
# reports; CHANGELOG.md, docs/reviews/, docs/research/ and changelog.d/ are not among them). Each path under src/,
# assets/src/, tools/, templates/ or tests/ they cite is there, and each `Class::member` of the plugin's own names a
# method or a constant its class has (D-1502).
if gate 31; then
	security_docs=()
	for doc in SECURITY.md docs/SECURITY.md; do
		if [ -f "$doc" ]; then security_docs+=( "$doc" ); fi
	done
	living_docs=()
	for doc in CLAUDE.md README.md readme.txt docs/*.md; do
		case "$doc" in
			docs/DECISIONS.md | docs/AUDIT-*.md) ;;
			*) if [ -f "$doc" ]; then living_docs+=( "$doc" ); fi ;;
		esac
	done
	if [ "${#security_docs[@]}" -gt 0 ] || [ "${#living_docs[@]}" -gt 0 ]; then
		if git rev-parse --is-inside-work-tree > /dev/null 2>&1; then
			cited_from="$(git ls-files)"
		else
			cited_from="$(find . -type f ! -path './.git/*' | sed 's|^\./||')"
		fi
		scanned 31 php "$tools/gate-security-cites.php" ${security_docs[@]+"${security_docs[@]}"} --living ${living_docs[@]+"${living_docs[@]}"} <<<"$cited_from" || true
		if [ -n "$hits" ]; then
			echo "Gate 31: a document cites something that is no longer there, or SECURITY.md a line; cite the path, class, method or constant where it is now:"; echo "$hits"; status=1
		fi
	fi
fi

# 32. A quarantine whose issue is closed (the 1.6.0 audit's S9-6; D-1253). A flaky test is quarantined with an issue
# the same day (CLAUDE.md: Tests), and the quarantine ends with the issue; one left behind checks nothing and says it
# does. tools/gate-exempts.php lists the issues each quarantine in tests/ cites, and GitHub is asked about each through
# gh (CBUILD_GH stands in for it in the self-test, so no test reaches the network). Anything but OPEN fails. Where
# GitHub can't be asked, offline or signed out, the gate says so and passes, but not under CI, which gives gh its token.
if gate 32; then
	if [ -d tests ]; then
		scanned 32 php "$tools/gate-exempts.php" tests || true
		quarantines="$hits"
		if [ -n "$quarantines" ]; then
			read -ra gh_cli <<<"${CBUILD_GH:-gh}"
			hits=""
			unasked=""
			while read -r issue where; do
				state="$("${gh_cli[@]}" issue view "$issue" --json state --jq .state 2> /dev/null || true)"
				# Under CI an answer that does not come is asked for once more, a few seconds on: a blip in GitHub's API
				# should not fail the static job with no change made (D-1568).
				if [ -z "$state" ] && [ -n "${CI:-}" ]; then
					sleep "${CBUILD_GH_RETRY_SECONDS:-5}"
					state="$("${gh_cli[@]}" issue view "$issue" --json state --jq .state 2> /dev/null || true)"
				fi
				case "$state" in
					OPEN) ;;
					'') unasked+=" #${issue} (${where})" ;;
					*) hits+="#${issue} is ${state}: ${where}"$'\n' ;;
				esac
			done <<<"$quarantines"
			if [ -n "$hits" ]; then
				echo "Gate 32: a quarantine cites an issue that is not open; run the check again and take the quarantine off, or open an issue for what still fails:"; printf '%s' "$hits"; status=1
			fi
			if [ -n "$unasked" ]; then
				if [ -n "${CI:-}" ]; then
					echo "Gate 32: GitHub could not be asked about${unasked}; give gh its token."; status=1
				else
					echo "Gate 32 skipped: GitHub could not be asked about${unasked}."
				fi
			fi
		fi
	fi
fi

# 33. A cast through unknown in the plugin's TypeScript: a shape the code reads is described in its type, or the
# state route's schema, so the compiler checks it (the 1.6.0 audit's S5-3). Comments are left out.
if gate 33; then
	if [ -d assets/src ]; then
		hits="$(grep -rnE '\bas[[:space:]]+unknown[[:space:]]+as\b' assets/src --include='*.ts' --include='*.tsx' | grep -vE "$ts_comment" || true)"
		if [ -n "$hits" ]; then
			echo "Gate 33: a cast through unknown; describe the shape in its type:"; echo "$hits"; status=1
		fi
	fi
fi

# 34. An !important in the plugin's stylesheets without its reason in a comment on its line, the line before, or the
# line before its rule's selector, however many lines Prettier wraps that over (D-1575): each one is against a rule
# nothing less outweighs, and says which (docs/AUDIT.md section 2, D-1501). A comment's own mention of !important is
# not one, and a comment above an outer rule is not the reason for a rule nested in it.
if gate 34; then
	if [ -d assets/src ]; then
		hits="$(find assets/src \( -name '*.css' -o -name '*.scss' \) -type f -print0 | sort -z | xargs -0 awk '
			function said(text) { return text ~ /^[[:space:]]*(\/\*|\*|\/\/)|\*\/[[:space:]]*$/ }
			FNR == 1 { before = ""; depth = 0; selector = 0; reason[0] = 0 }
			{
				line = $0
				# A rule'"'"'s selector, however many lines it wraps, starts at a line of code after a brace, a
				# declaration or a comment; the comment directly before that line is the reason for the whole rule.
				if (!said(line) && line !~ /^[[:space:]]*$/ && !selector && line !~ /;[[:space:]]*$/ && line !~ /^[[:space:]]*\}/) {
					selector = 1
					led = said(before)
				}
				if (line ~ /\{[[:space:]]*$/) {
					reason[++depth] = selector && led
					selector = 0
				}
				if (line ~ /!important/ && line !~ /^[[:space:]]*(\/\*|\*|\/\/)/ && line !~ /\/\*|\/\// && !said(before) && !reason[depth]) {
					print FILENAME ":" FNR ": " line
				}
				if (line ~ /\}/) {
					if (depth > 0) depth--
					selector = 0
				}
				if (line ~ /;[[:space:]]*$/) selector = 0
				before = line
			}' || true)"
		if [ -n "$hits" ]; then
			echo "Gate 34: an !important without its reason in a comment on its line, the line before, or before its rule:"; echo "$hits"; status=1
		fi
	fi
fi

# 35. The size list and the dead-code baseline are closed (Zach, 2 December: empty by 1.7.0, then refused; D-1117,
# D-1196). Once both are empty, an entry in tools/size-allowed.txt or an ignored error in phpstan-dead-code-baseline.neon
# fails: a class over its ceiling is split, and unused code is deleted, not listed (D-1571). Both were empty when it
# came on, at the landing of M17's X-1 lanes.
if gate 35; then
	hits=""
	if [ -f tools/size-allowed.txt ]; then
		hits+="$(grep -nvE '^[[:space:]]*(#|$)' tools/size-allowed.txt | sed 's#^#tools/size-allowed.txt:#' || true)"$'\n'
	fi
	if [ -f phpstan-dead-code-baseline.neon ]; then
		hits+="$(grep -nE '^[[:space:]]*(message|rawMessage|identifier):' phpstan-dead-code-baseline.neon | sed 's#^#phpstan-dead-code-baseline.neon:#' || true)"$'\n'
	fi
	hits="$(grep -v '^$' <<<"$hits" || true)"
	if [ -n "$hits" ]; then
		echo "Gate 35: the size list and the dead-code baseline are closed; split the class or delete the unused code:"; echo "$hits"; status=1
	fi
fi

# 36. The copy rules on the documents (docs/STANDARDS.md: Copy): no em dash, and no exclamation mark ending a word, in
# any Markdown file git tracks. A code span and a quotation are left out: they give a tool's words as it wrote them
# (D-1572).
if gate 36; then
	if git rev-parse --is-inside-work-tree > /dev/null 2>&1; then
		docs="$(git ls-files -- '*.md' ':!tests/Fixtures/' 2> /dev/null || true)"
	else
		docs="$(find . -name '*.md' -not -path './tests/Fixtures/*' -not -path './node_modules/*' -not -path './vendor/*' 2> /dev/null | sed 's|^\./||' || true)"
	fi
	if [ -n "$docs" ]; then
		hits="$(while IFS= read -r doc; do [ -f "$doc" ] && printf '%s\0' "$doc"; done <<<"$docs" | xargs -0 awk '{ line = $0; gsub(/`[^`]*`/, "", line); gsub(/"[^"]*"/, "", line); if (line ~ /—/ || line ~ /[A-Za-z)]!([[:space:]]|$)/) print FILENAME ":" FNR ": " $0 }' || true)"
		if [ -n "$hits" ]; then
			echo "Gate 36: an em dash or an exclamation mark in a document (docs/STANDARDS.md: Copy):"; echo "$hits"; status=1
		fi
	fi
fi

# 37. The shop's name in what the plugin ships: nothing shop-specific in code (CLAUDE.md: Rules). Comments too, as a
# translator's comment reaches the POT (D-1572).
if gate 37; then
	shop_dirs=()
	for dir in src templates assets/src; do
		if [ -d "$dir" ]; then shop_dirs+=( "$dir" ); fi
	done
	hits="$(grep -rniE 'skatehouse' ${shop_dirs[@]+"${shop_dirs[@]}"} "$main" uninstall.php 2> /dev/null || true)"
	if [ -n "$hits" ]; then
		echo "Gate 37: the shop's name in the plugin; shop choices are settings (CLAUDE.md: Rules):"; echo "$hits"; status=1
	fi
fi

# 38. A test's address that is not example.com's, .org's or .net's: tests never use a real person's address
# (CLAUDE.md: Never). An address after // is a URL's user, not a mailbox (D-1572).
if gate 38; then
	test_dirs=()
	for dir in tests tools; do
		if [ -d "$dir" ]; then test_dirs+=( "$dir" ); fi
	done
	if [ "${#test_dirs[@]}" -gt 0 ]; then
		hits="$(grep -rnIoE '(^|[^A-Za-z0-9._%+/-])[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}' "${test_dirs[@]}" --exclude='*.lock' --exclude-dir=node_modules --exclude-dir=vendor 2> /dev/null | grep -v '^tests/Fixtures/gates/' | grep -vE '@example\.(com|org|net)$' || true)"
		if [ -n "$hits" ]; then
			echo "Gate 38: an address in a test that is not example.com's; use shopper+N@example.com:"; echo "$hits"; status=1
		fi
	fi
fi

# 39. A typed class constant (PHP 8.3), or a mixed, never, null, false or true type (PHP 8), in a file the main file or uninstall.php loads: those must parse on PHP 7.4, so a
# host below the floor sees the notice, and deleting the plugin there works (D-023, D-043). PHPCompatibility has no
# sniff for it, and a lane runs PHP 8.5 alone: 1.8.0's Support\PackMeta broke the zip's uninstall on PHP 7.4 (D-2002).
if gate 39; then
	loaded="$(grep -ohE "src/[A-Za-z/]+\.php" uninstall.php "$main" 2> /dev/null | sort -u || true)"
	hits=''
	for file in $loaded; do
		if [ -f "$file" ]; then
			hits+="$(grep -nHE '^\s*((public|protected|private|final)\s+)*const\s+[A-Za-z_\\?|]+\s+[A-Za-z_][A-Za-z0-9_]*\s*=' "$file" || true)"
			# mixed, never and the standalone null, false and true parse on PHP 7.4 as class names, then fail when the
			# value comes back: 1.9.0's QueueGroups::clear() broke the zip's uninstall on PHP 7.4 that way.
			hits+="$(grep -nHE '\)\s*:\s*\??(mixed|never|null|false|true)\s*([{;]|=>)|[(,]\s*\??(mixed|never|null|false|true)\s+&?(\.\.\.)?\$' "$file" | grep -vE "$comment" || true)"
			# A catch that names no variable is PHP 8's: 1.10.0's QueuePages::drain() failed CI's PHP 7.4 parse of what
			# uninstall.php loads that way (D-2942).
			hits+="$(grep -nHE 'catch\s*\(\s*[A-Za-z_\\|[:space:]]+\)' "$file" | grep -vE "$comment" || true)"
		fi
	done
	if [ -n "$hits" ]; then
		echo "Gate 39: a typed constant, a PHP 8 type PHP 7.4 reads as a class, or a catch with no variable, in a file loaded below the floor:"; echo "$hits"; status=1
	fi
fi

# 40. SECURITY.md walks every release (the 1.8.0 audit's SEC-1, D-2014): 1.8.0 reached its audit with no line under any of
# A01 to A10. The version the main file defines must have ten `- **v<version>:**` lines, one a check. The walk is
# written in the commit that moves the version, or before it. A tree with no SECURITY.md or no version, as most of the
# self-test's, has nothing to hold.
if gate 40; then
	version="$(plugin_release "$main")"
	if [ -n "$version" ] && [ -f docs/SECURITY.md ]; then
		walked="$(grep -cF -- "- **v${version}:**" docs/SECURITY.md || true)"
		if [ "$walked" -lt 10 ]; then
			echo "Gate 40: docs/SECURITY.md walks ${version} in ${walked} of A01 to A10; write a line under each check:"; status=1
		fi
	fi
fi

# 41. The shopper's scripts and styles reaching outside the builder's root (docs/AUDIT.md: what is never done, and the
# exceptions; the 1.8.0 audit's JS-3, D-2017). Under assets/src/builder and assets/src/cart, a script that names the
# page's root, the body, the head or an ancestor (`documentElement`, `document.body` or `.head`, an element's
# `ownerDocument.body.` or `.head.` reached into, `parentElement`; ROT-F-506), or a stylesheet's rule
# on `:root`, `html` or `body`, is in a file tools/outside-root-allowed.txt lists with its decision. On the plugin's own
# tree, not another the self-tests point the gates at, an entry whose file is gone or reaches outside no more fails too,
# so the list stays the code's.
if gate 41; then
	allowed="$tools/outside-root-allowed.txt"
	front=()
	for dir in assets/src/builder assets/src/cart; do
		if [ -d "$dir" ]; then front+=( "$dir" ); fi
	done
	hits=""
	if [ "${#front[@]}" -gt 0 ]; then
		hits="$(grep -rnE 'documentElement|document\.body|document\.head|Document\.body\.|Document\.head\.|parentElement' "${front[@]}" --include='*.ts' --include='*.tsx' 2> /dev/null | grep -vE "$ts_comment" || true)"
		hits+=$'\n'"$(grep -rnE '^\s*(:root|html|body)([][[:space:].:#{,>~+]|$)' "${front[@]}" --include='*.scss' --include='*.css' 2> /dev/null || true)"
	fi
	unlisted=""
	while IFS= read -r hit; do
		[ -n "$hit" ] || continue
		file="${hit%%:*}"
		if ! grep -qE "^${file//./\\.} D-[0-9]+ " "$allowed"; then unlisted+="$hit"$'\n'; fi
	done <<<"$hits"
	if [ -n "$unlisted" ]; then
		echo "Gate 41: the builder reaches outside its root; keep it inside, or list the file with its decision in tools/outside-root-allowed.txt and docs/AUDIT.md:"; printf '%s' "$unlisted"; status=1
	fi
	if [ -z "${CBUILD_GATES_ROOT:-}" ]; then
		stale=""
		while IFS= read -r entry; do
			listed="${entry%% *}"
			if ! grep -q "^${listed//./\\.}:" <<<"$hits"; then stale+="$entry"$'\n'; fi
		done < <(grep -vE '^(#|$)' "$allowed")
		if [ -n "$stale" ]; then
			echo "Gate 41: tools/outside-root-allowed.txt lists a file that is gone or no longer reaches outside the builder's root; take it off:"; printf '%s' "$stale"; status=1
		fi
	fi
fi

# 42. A shard's result for e2e-merge uploaded without overwrite: true (#254, D-2078). e2e-merge downloads every
# unit-<slug>--* artifact of the run by pattern and reads one per name. A rerun of a shard uploads its result again
# under the same name; without overwrite the earlier attempt's stays beside it, and GitHub's artifact IDs are not in
# time order, so a summary could read a failure the rerun had passed (CI run 47711320750, 6 Dec).
if gate 42; then
	for workflow in .github/workflows/*.yml; do
		[ -f "$workflow" ] || continue
		hits="$(awk '
			function close_step() {
				if (in_upload && name ~ /^unit-/ && overwrite != "true") print FILENAME ":" line ": " name
				in_upload = 0; name = ""; overwrite = ""
			}
			/^[[:space:]]*- / { close_step() }
			/uses:[[:space:]]*actions\/upload-artifact@/ { in_upload = 1; line = FNR }
			in_upload && /^[[:space:]]+name:[[:space:]]/ { name = $0; sub(/^[[:space:]]+name:[[:space:]]*/, "", name) }
			in_upload && /^[[:space:]]+overwrite:[[:space:]]/ { overwrite = $2 }
			END { close_step() }
		' "$workflow")"
		if [ -n "$hits" ]; then
			echo "Gate 42: a unit-* artifact uploaded without overwrite: true, so a rerun's result sits beside the failed attempt's for e2e-merge to read:"; echo "$hits"; status=1
		fi
	done
fi

# 43. A11Y.md and BENCHMARK.md keep up with the releases (the 1.9.0 audit's UX-1 and DOCS-5, D-2446; 1.8.0's DOCS-2
# was the same finding): 1.9.0 reached its audit with no "What 1.9.0 draws", no script step or results row for its
# editor, and no `## v1.9.0` measurements. Each minor or major release CHANGELOG.md has from 1.0.0 on, and the version
# the main file defines, has `## What <version> draws` and a `| <version> |` row in A11Y.md, and `## v<version>` in
# BENCHMARK.md. A patch release may draw nothing new and is not held; the 0.x releases kept these documents unevenly
# before 1.0.0 made the pass a release's (D-236). A tree without either document, as most of the self-test's, has
# nothing to hold there.
if gate 43; then
	releases="$(plugin_release "$main")"
	if [ -f CHANGELOG.md ]; then
		releases+=$'\n'"$(sed -nE 's/^## \[([0-9]+\.[0-9]+\.0)\].*/\1/p' CHANGELOG.md)"
	fi
	hits=""
	while IFS= read -r release; do
		case "$release" in '' | 0.*) continue ;; esac
		if [ -f docs/A11Y.md ]; then
			grep -qxF -- "## What ${release} draws" docs/A11Y.md || hits+="docs/A11Y.md: no section \"What ${release} draws\""$'\n'
			grep -qE "^\| ${release//./\\.} \|" docs/A11Y.md || hits+="docs/A11Y.md: no results row for ${release}"$'\n'
		fi
		if [ -f docs/BENCHMARK.md ]; then
			grep -qxF -- "## v${release}" docs/BENCHMARK.md || hits+="docs/BENCHMARK.md: no section v${release}"$'\n'
		fi
	done < <(sort -u <<<"$releases")
	if [ -n "$hits" ]; then
		echo "Gate 43: a release without its accessibility section and results row, or its benchmarks; write them with the release:"; printf '%s' "$hits"; status=1
	fi
fi

# 44. docs/DECISIONS.md in step (#314, D-2786). On 9 December a lane's branch held two `### D-2720` headings, its own
# and the lead's, which it had run into past its block of numbers, and every gate passed. Each heading's number is used
# once; each heading has exactly one index line and each index line its heading; the headings are in number order, and
# so are the index lines within each area (tools/gate-decisions.php). A tree without the file has nothing to hold.
# Once the decisions are one file each, in docs/decisions/ (D-3780), the same guarantees hold on the files: each file's
# name is its title's number, so a number is never given twice; docs/DECISIONS.md's index lines and the index by
# release are exactly what the files write, one line each in number order; and every number up to the highest given
# is a decision or listed under `## Numbers not given`.
# The check exits 1 with its faults; any other failure, or a failure that names no fault, is a check that did not run,
# and is never read as a file in step (CI-6, D-2864).
if gate 44 && { [ -d docs/decisions ] || [ -f docs/DECISIONS.md ]; }; then
	code=0
	if [ -d docs/decisions ]; then held=docs/decisions; else held=docs/DECISIONS.md; fi
	hits="$(php "$tools/gate-decisions.php" "$held")" || code=$?
	if [ "$code" -gt 1 ] || { [ "$code" -eq 1 ] && [ -z "$hits" ]; }; then
		echo "Gate 44: ${held} could not be checked: php tools/gate-decisions.php exited ${code}."; status=1
	elif [ -n "$hits" ]; then
		echo "Gate 44: ${held} is out of step; a number is never given twice, each decision is listed once in the index, and both are in number order:"; echo "$hits"; status=1
	fi
fi

# 45. A test's own option under the plugin's prefix (ALL-M-8, D-2864). tools/zip-lifecycle.sh counts every `cbuild_`
# option as the plugin's, to be gone on uninstall, and the uninstaller deletes a fixed list, so a note a browser test
# keeps in `cbuild_e2e_…` fails the lifecycle on any lane site the tests have used. In tests/e2e, an option named
# `cbuild_…` in get_option(), update_option(), add_option() or delete_option(), after WP-CLI's `option` verbs, or in a
# PHP constant, is one of the plugin's own (a literal in src/) or is listed in tools/e2e-options-allowed.txt with its
# decision. The list holds the names the tests had when the gate came on, and only shrinks: a name no test uses any
# more is taken off.
if gate 45; then
	allowed="$tools/e2e-options-allowed.txt"
	hits=""
	if [ -d tests/e2e ]; then
		hits="$(grep -rnoE "(get|update|add|delete)_option\( *['\"\`]cbuild_[A-Za-z0-9_]*|option (get|update|add|delete|patch [a-z]+) (--[a-z=-]+ )*['\"]?cbuild_[A-Za-z0-9_]*|const [A-Z0-9_]+ *= *'cbuild_[A-Za-z0-9_]*" tests/e2e --include='*.ts' --include='*.mjs' --include='*.php' 2> /dev/null || true)"
	fi
	unlisted=""
	used=""
	while IFS= read -r hit; do
		[ -n "$hit" ] || continue
		name="cbuild_${hit##*cbuild_}"
		used+="$name"$'\n'
		if [ -d src ] && grep -rqF -- "'${name}'" src; then continue; fi
		if ! grep -qE "^${name} D-[0-9]+ " "$allowed"; then unlisted+="$hit"$'\n'; fi
	done <<<"$hits"
	if [ -n "$unlisted" ]; then
		echo "Gate 45: a test's own option under the plugin's prefix, which the zip lifecycle counts as the plugin's; name it outside cbuild_ (as e2e_…_for_cbuild):"; printf '%s' "$unlisted"; status=1
	fi
	if [ -z "${CBUILD_GATES_ROOT:-}" ]; then
		stale=""
		while IFS= read -r entry; do
			if ! grep -qxF -- "${entry%% *}" <<<"$used"; then stale+="$entry"$'\n'; fi
		done < <(grep -vE '^(#|$)' "$allowed")
		if [ -n "$stale" ]; then
			echo "Gate 45: tools/e2e-options-allowed.txt lists a name no test uses any more; take it off:"; printf '%s' "$stale"; status=1
		fi
	fi
fi

# 46. A test file over 1,000 lines (the 1.11.0 audit, D-3467; 2,000 until D-3735 split the last of them): it holds more than one job, so it is split by what it
# tests, one job a file, its helpers shared through tests/Support or tests/e2e/support (tools/gate-size-tests.php,
# beside gate 27's scanner). The fixtures, the snapshots and installed packages are left out, and there is no list of
# exceptions.
if gate 46; then
	if [ -d tests ]; then
		scanned 46 php "$tools/gate-size-tests.php" tests || true
		if [ -n "$hits" ]; then
			echo "Gate 46: a test file over 1,000 lines; split it by what it tests, one job a file:"; echo "$hits"; status=1
		fi
	fi
fi

# Gates 47 to 49: the tests' own (the 1.11.0 release audit's lane S).
# 47. A fixed wait in a browser test without its reason (SR-3, D-3589): a wait for a span of time passes or fails by
# the machine's speed, so a test waits on the signal it means, and a wait kept, to see that nothing happens over a
# span, says so in the comment just above it, which starts "Fixed wait:". The comment and the wait are each one line
# or more; a blank line between them breaks the pair. A wait written as a bare `setTimeout(` is read too (D-3731), and
# one written as `window.setTimeout(` in the page or `Atomics.wait(` in the runner (TJS-23), and as
# `globalThis.setTimeout(` or `self.setTimeout(` (RR-S-1).
if gate 47; then
	hits=""
	if [ -d tests/e2e ]; then
		hits="$(find tests/e2e \( -name node_modules -o -name __snapshots__ \) -prune -o \( -name '*.ts' -o -name '*.mjs' \) -type f -print | LC_ALL=C sort | xargs awk '
			FNR == 1 { said = 0 }
			# A wait written as a promise around a bare setTimeout( is read too (T-4, D-3731), and the page own
			# window.setTimeout( (or globalThis. or self.) and the runner Atomics.wait( (TJS-23, RR-S-1);
			# test.setTimeout() is the test limit, not a wait.
			( /waitForTimeout\(/ || /(^|[^.A-Za-z_])setTimeout\(/ || /(^|[^.A-Za-z_$])(window|globalThis|self)\.setTimeout\(/ || /Atomics\.wait\(/ ) && $0 !~ /^[[:space:]]*(\/\/|\*)/ { if ( ! said ) { print FILENAME ":" FNR ": " $0 } }
			/^[[:space:]]*\/\// { if ( $0 ~ /\/\/[[:space:]]*Fixed wait:/ ) { said = 1 } ; next }
			{ said = 0 }
		' || true)"
	fi
	if [ -n "$hits" ]; then
		echo "Gate 47: a fixed wait without its reason: wait on the signal the test means, or say why the span is the point in a comment just above, starting \"Fixed wait:\":"; echo "$hits"; status=1
	fi
fi

# 48. A test reaching what the plugin keeps to itself (T-1, D-3588): ReflectionMethod, ReflectionProperty,
# ReflectionClassConstant or Closure::bind() on a member of the plugin's that is not public, or one the scanner cannot
# name, unless tools/reflection-allowed.txt lists the reach with its decision; and a listed reach no test makes.
if gate 48; then
	if [ -d tests ]; then
		scanned 48 php "$tools/gate-reflection.php" tests tools/reflection-allowed.txt || true
		if [ -n "$hits" ]; then
			echo "Gate 48: a test reaching a member of the plugin's that is not public; ask through its public path, or list the reach in tools/reflection-allowed.txt with its decision:"; echo "$hits"; status=1
		fi
	fi
fi

# --- Lane T's gates (50 to 52), the 1.11.0 audit ---

# 50. SECURITY.md's walk says true things of the diff (the 1.11.0 audit's S-1, D-3600). 1.9.0's, 1.10.0's and
# 1.11.0's walks each said something of the release's diff that `git diff` showed false: 1.11.0's that `src/Repository`
# changed in one file, with no `$wpdb` and no logger call added, when the fix lanes had added both. Each walk line that
# names "the diff since v<base>" is held to that diff, from the tag v<base> to the release's tag or HEAD before it:
# "adds no `a` or `b`", "adds no logger call", "touches `A` only in `C`", "changes nothing in `A`", and "Each of the
# <n> files added to `src/` outside the domain" (tools/gate-walk-claims.php). From 1.11.0 a walk line that says how many
# log lines are added is held to the lines the diff adds that log, a log through RouteGuard::failed() or ::around()
# among them and a moved line not counted (the 1.11.0 audit's NF-1, D-3640). It needs the tags: a clone without them
# is a check that did not run, and fails. CBUILD_WALK_DIFF gives the self-test's tree, which is no repository, its diff.
if gate 50 && [ -f docs/SECURITY.md ]; then
	if [ -n "${CBUILD_WALK_DIFF:-}" ] || git rev-parse --is-inside-work-tree > /dev/null 2>&1; then
		scanned 50 php "$tools/gate-walk-claims.php" docs/SECURITY.md || true
		if [ -n "$hits" ]; then
			echo "Gate 50: SECURITY.md's walk says of a release's diff what the diff shows false; write what it does:"; echo "$hits"; status=1
		fi
	fi
fi

# 51. PRIVACY.md lists every line the plugin logs (the 1.11.0 audit's S-2, D-3601; CLAUDE.md: everything stored in
# PRIVACY.md). 1.11.0's export warning and 1.9.0's chart editor's line had no Log row, and the Export never said its
# archive stops at 1,000 orders. Each file under src/ that calls the logger is named, by its class, in a Log row, and
# the Export says the archive's cap, PAGE times PAGES of Service\BilledGraphics (tools/gate-log-rows.php). A class that logs
# through RouteGuard is named, or its mark, though RouteGuard is in a row (NF-1, D-3640).
if gate 51 && [ -f docs/PRIVACY.md ] && [ -d src ]; then
	logs_from=()
	while IFS= read -r file; do logs_from+=( "$file" ); done < <(find src -name '*.php' | sort)
	scanned 51 php "$tools/gate-log-rows.php" docs/PRIVACY.md ${logs_from[@]+"${logs_from[@]}"} || true
	if [ -n "$hits" ]; then
		echo "Gate 51: a log line PRIVACY.md does not list, or an export that does not say where it stops; write its Log row:"; echo "$hits"; status=1
	fi
fi

# 52. A release's measures are whole (the 1.11.0 audit's P-1, D-3606). Gate 43 asks for a `## v<release>` section, and
# 1.11.0's held a table of the server's budgets alone: no builder's files from `npm run budget`, no Lighthouse medians
# and no run with Redis, whose last was 1.7.0's. From 1.11.0 on, each minor or major release CHANGELOG.md has, and the
# version the main file defines, has under its section `### The builder's files`, `### Lighthouse on the builder page`
# and `### With Redis`, and from 1.11.0 the Lighthouse table has an SEO column (NF-4, D-3643). The earlier sections are
# kept as they were written.
if gate 52 && [ -f docs/BENCHMARK.md ]; then
	releases="$(plugin_release "$main")"
	if [ -f CHANGELOG.md ]; then
		releases+=$'\n'"$(sed -nE 's/^## \[([0-9]+\.[0-9]+\.0)\].*/\1/p' CHANGELOG.md)"
	fi
	hits=""
	while IFS= read -r release; do
		[ -n "$release" ] || continue
		if [ "$(printf '%s\n%s\n' 1.11.0 "$release" | sort -V | sed -n 1p)" != 1.11.0 ]; then continue; fi
		section="$(awk -v head="## v${release}" '$0 == head { on = 1; next } on && /^## / { exit } on' docs/BENCHMARK.md)"
		[ -n "$section" ] || continue
		for part in "The builder's files" "Lighthouse on the builder page" "With Redis"; do
			grep -qxF -- "### ${part}" <<<"$section" || hits+="docs/BENCHMARK.md: v${release} has no \"### ${part}\""$'\n'
		done
		# Its Lighthouse table says each page's SEO score (the 1.11.0 audit's NF-4, D-3643), as tools/lhci-summary.php
		# prints it: AUDIT.md's dimension 7 asks for Lighthouse's SEO category.
		lighthouse="$(awk '$0 == "### Lighthouse on the builder page" { on = 1; next } on && /^#/ { exit } on' <<<"$section")"
		if grep -qxF -- "### Lighthouse on the builder page" <<<"$section" && [ -z "$(grep -E '^\| Page \|.*\| SEO \|' <<<"$lighthouse" || true)" ]; then
			hits+="docs/BENCHMARK.md: v${release}'s Lighthouse table has no SEO column"$'\n'
		fi
	done < <(sort -u <<<"$releases")
	if [ -n "$hits" ]; then
		echo "Gate 52: a release's measures without its builder's files, its Lighthouse medians or its run with Redis; measure and write them:"; printf '%s' "$hits"; status=1
	fi
fi

# 53. A self-test's own copy of the case counter (T-2, D-3731): check(), as tools/lib/selftest.sh writes it, lives there
# alone, so a change to what a case prints is one change. Three lines a copy are below jscpd's floor, so it is read here.
# tools/hook-env-selftest.sh tests the library, and keeps a copy on purpose.
if gate 53 && [ -d tools ]; then
	hits="$(grep -rlF 'if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi' tools --include='*.sh' | grep -vE '^tools/(lib/selftest\.sh|hook-env-selftest\.sh|gates\.sh)$' | LC_ALL=C sort || true)"
	if [ -n "$hits" ]; then
		echo "Gate 53: a script writes check() again; source tools/lib/selftest.sh and drop the copy:"; echo "$hits"; status=1
	fi
fi

# 54. A class under src/ no integration test reaches (D-3740): tools/focused.sh would run the whole suite for a change
# to it. A test names it or a class that uses it, through what src/Wiring/ passes in and the classes of a template, or
# tools/php-tests-whole.txt lists it with the decision that says why (tools/php-tests.mjs --check).
if gate 54 && [ -d src ] && [ -d tests/Integration ] && [ -f tools/php-tests.mjs ] && command -v node > /dev/null; then
	hits="$(node tools/php-tests.mjs --check 2>&1 > /dev/null || true)"
	if [ -n "$hits" ]; then
		echo "Gate 54: a class the focused picker cannot map to an integration test:"; echo "$hits"; status=1
	fi
fi

# 55. A string the code gives the text domain with no translation (D-3991): tools/i18n-strings.php reads the gettext
# calls of src/, templates/, the main files and the scripts with no site, and each languages/*.po's entries, so a new
# string with no French is refused at the commit, not first at CI's strict i18n check, which needs make-pot.
if gate 55 && compgen -G 'languages/*.po' > /dev/null; then
	if scanned 55 php "$tools/i18n-strings.php" --list "$PWD" && [ -n "$hits" ]; then
		echo "Gate 55: a string with no translation; add it to each .po (composer i18n:po makes the entries):"; echo "$hits"; status=1
	fi
fi

# 56. A test PHP would refuse to load or run (D-4020). Wave 3's merged lanes met three in CI's integration legs alone,
# a round trip each: a trait's static kitLine() and a private one against CartTestCase's (a fatal as the suite loads), a
# class a lost use line left unknown, and a variable never set. PHPStan reads tests/Integration, tests/Support and
# tests/Benchmark on PHPUnit 9.6 (phpstan-tests.neon) and tests/Unit on PHPUnit 13 (phpstan-tests-unit.neon) at level
# 0, with no site (tools/phpstan/analyse-tests.sh).
if gate 56 && [ -d tests ]; then
	if ! hits="$(bash "$tools/phpstan/analyse-tests.sh" "$PWD" 2>&1)"; then
		echo "Gate 56: a test PHP would refuse to load or run; fix what PHPStan names:"; echo "$hits"; status=1
	fi
fi

# 57. What the changelog says is deprecated carries @deprecated where it is declared (#447, D-4280): 1.15.0's items held
# for 1.16.0 were noted in prose alone, so no IDE, deprecation rule or WP_DEBUG notice pointed a caller at them.
# tools/gate-deprecated.php reads the Deprecated sections of changelog.d's fragments and of CHANGELOG.md's [Unreleased]
# entry and the plugin's own version's, and a member docs/HOOKS.md makes public must also call _deprecated_function().
if gate 57 && [ -d src ]; then
	if scanned 57 php "$tools/gate-deprecated.php" "$PWD" && [ -n "$hits" ]; then
		echo "Gate 57: a deprecated item without its @deprecated tag, or a public one without its notice:"; echo "$hits"; status=1
	fi
fi

if [ "$status" -eq 0 ]; then echo "Gates: clean."; fi
exit "$status"
