#!/usr/bin/env bash
# Runs, before the full /verify, only the integration tests and browser tests that cover what changed, so a long
# /verify isn't spent finding an early failure. It never replaces /verify (D-324).
#
#   bash tools/focused.sh [--dry-run] [--browser-only | --integration-only] [<base-ref>]
#   bash tools/lane.sh 2 bash tools/focused.sh            (a second checkout's sites, tools/lane.sh)
#   composer focused -- --dry-run 757b8e4~1
#   bash tools/lane.sh 1 bash tools/focused.sh --landing [<base-ref>]
#
# --landing is the landing tree's run before its push (W0-3, D-1836): the handback, tools/handback.sh, against
# <base-ref> (origin/main by default: fetch it first), which runs these tests and what CI's static and mutation jobs
# run on the change: the domain's branch coverage, composer infection:diff, StrykerJS's diff run and the i18n check.
#
# What changed is the difference between <base-ref> and the working tree, plus untracked files. <base-ref> is HEAD by
# default: the staged and unstaged changes. Each changed file is mapped to tests from what the repository says, and
# the reason for each pick is printed:
#
#   src/<A>/<B>.php        the integration tests that name the class in full (a use statement or \A\B::class), and
#                          the tests that name a class using it (one step out: a class in src/ or tests/Support/ that
#                          names it, or names it beside it in its namespace). An adapter counts its port's users too.
#                          With none, the users' users, followed out through what src/Wiring/ passes in and the
#                          classes of a template, until a test is reached (tools/php-tests.mjs, D-3740); with
#                          still none, the whole suite. And the browser specs that drive it through what it serves,
#                          followed up through the classes that use it (tools/browser-php.mjs, U1): the builder's for
#                          a class that renders its templates or a REST route, the spec named after a template it
#                          names, after it or its folder, and the cart's for WooCommerce's cart hooks.
#   tests/Support/<X>.php  the same, for the tests' own helpers.
#   src/Container.php      the tests that name a class named on its changed lines; src/Wiring/'s lists the same.
#   templates/<d>/<t>.php  the classes that name it (its path, or the name below templates/ it is loaded by), or the
#                          templates that require it, followed up, mapped as above; the builder's specs for
#                          templates/builder/; an e2e spec named <t>.spec.ts. One nothing names runs whole (D-3733).
#   schema/<s>.json        the classes and tests that name the file, and the scripts that import its types.
#   assets/src/builder/*   a module tools/browser-map.json maps: the tests a coverage run saw reach it, a spec whole
#                          or by those tests' titles, and smoke's (W5-cov, D-1247). A module the map doesn't map,
#                          a new one included: its mapped importers' tests (D-1473). A shared root, a module that
#                          runs code as it loads or that nothing mapped imports, and the styles: the builder's specs.
#                          assets/src/<d>/<x>.ts elsewhere: the spec named after <x>, after a file that imports it, or
#                          after <d>, with the specs split from it, <name>-<y>.spec.ts (D-3516). npm run build runs
#                          first.
#   tests/Integration/*    the changed test classes.
#   tests/e2e/*.spec.ts    only the tests whose lines changed (-g with their titles; a comment right above a test is
#                          its), or the whole spec when a change is outside any test. tests/e2e/support/<x>.ts: the
#                          specs that import it.
#
# The builder's specs are the e2e specs that use the builder's classes (cbuild__), but visual.spec.ts, which runs only
# in tools/visual.sh's container. The browser runs are chromium-desktop and chromium-phone, as /verify's. When three
# quarters of the integration suite or more is chosen, the whole suite runs.
# Where a change can't be mapped with confidence, the whole suite or the whole browser run is chosen (the integration
# bootstrap, its base test case and shims, phpunit-integration.xml.dist, src/Install/; playwright.config.ts, the
# global setup, the mu-plugins and fixtures), or the script says to run the full /verify and runs nothing (Composer
# and npm files, wp-env's configs, webpack, the plugin's main file, src/Plugin.php, and the tools the suites run).
# Unit tests, Vitest, docs and the other tools are left to /verify's other steps.
#
# --browser-only is tools/verify.sh's browser step before a commit (D-567): only the browser tests, with no build (the
# run has built) and no integration tests (the run has had the whole suite). Where a change can't be mapped, it runs
# nothing and exits 3, so the caller runs the whole browser step.
#
# --integration-only is the handback's run where it hands the browser step to CI's full set on the lane's branch
# (D-3777): the plan is printed whole, the integration tests and the build run, and no browser test runs or browser
# site is asked for; a line says the browser tests are CI's.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/ports.sh
source tools/ports.sh
# shellcheck source=tools/browser-map.sh
source tools/browser-map.sh

dry=0
browser_only=0
integration_only=0
landing=0
base=HEAD
given=0
usage="Usage: bash tools/focused.sh [--dry-run] [--browser-only | --integration-only] [<base-ref>], or bash tools/focused.sh --landing [<base-ref>]"
while [ $# -gt 0 ]; do
	case "$1" in
		--dry-run) dry=1 ;;
		--browser-only) browser_only=1 ;;
		--integration-only) integration_only=1 ;;
		--landing) landing=1 ;;
		-h | --help)
			sed -n '2,/^set -euo/p' "$0" | sed '$d' | sed 's/^# \{0,1\}//'
			exit 0
			;;
		-*) echo "Unknown option $1. ${usage}" >&2; exit 2 ;;
		*) base="$1" given=1 ;;
	esac
	shift
done
if [ "$browser_only" -eq 1 ] && [ "$integration_only" -eq 1 ]; then
	echo "focused: --browser-only and --integration-only leave nothing between them. ${usage}" >&2
	exit 2
fi
if [ "$landing" -eq 1 ]; then
	if [ "$dry" -eq 1 ] || [ "$browser_only" -eq 1 ] || [ "$integration_only" -eq 1 ]; then
		echo "focused: --landing runs the handback, and takes no other option. ${usage}" >&2
		exit 2
	fi
	[ "$given" -eq 1 ] || base=origin/main
	read -r -a handback <<< "${CBUILD_HANDBACK:-bash tools/handback.sh}"
	exec "${handback[@]}" "$base"
fi
if ! git rev-parse --verify --quiet "${base}^{commit}" > /dev/null; then
	echo "focused: ${base} is not a commit." >&2
	exit 2
fi

ns='CreativeBranding\SkateboardBuilder'
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
picks="$work/picks"   # kind<TAB>target<TAB>reason<TAB>a test's title, for e2e-title
: > "$picks"
pick() { printf '%s\t%s\t%s\t%s\n' "$1" "$2" "$3" "${4:-}" >> "$picks"; }

# The fully qualified name a PHP file under src/ or tests/ declares (composer.json's PSR-4 roots).
class_of() {
	local path="${1%.php}"
	case "$path" in
		src/*) path="${ns}\\${path#src/}" ;;
		tests/*) path="${ns}\\Tests\\${path#tests/}" ;;
	esac
	printf '%s' "$path" | tr '/' '\134'
}
# An extended regular expression for a class's full name, written with one backslash or two (a PHP string), whole.
class_pattern() {
	printf '%s' "$1" | sed 's/\\/\\\\{1,2}/g'
	printf '%s' '([^A-Za-z0-9_]|$)'
}
# The integration test classes whose files name the class in full.
tests_naming() {
	grep -rlE "$(class_pattern "$1")" tests/Integration --include='*Test.php' 2> /dev/null | sed 's|.*/||; s|\.php$||' | sort -u || true
}
# The e2e specs that use the builder's classes. visual.spec.ts runs only in tools/visual.sh's container.
builder_specs() {
	grep -lF 'cbuild__' tests/e2e/*.spec.ts 2> /dev/null | grep -v '/visual\.spec\.ts$' || true
}
# A builder module the browser map maps, which was there before the change: the tests a coverage run saw reach it
# (tools/browser-map.json, W5-cov; D-1199's 3D and AR list is folded into it), a spec whole or by its tests' titles
# (D-1247), and smoke's whole, which loads the builder and so finds a module that breaks the bundle it shares. Fails,
# picking nothing, for any other module.
pick_mapped_specs() {
	git cat-file -e "${base}:${1}" 2> /dev/null || return 1
	pick_map_lines "$1" "$(browser_map_tests "$1")" "$1 reaches"
}
# A builder module the map doesn't map, a new one included: the tests of the mapped modules that import it, directly or
# through unmapped ones, and smoke's (D-1473). Fails, picking nothing, where that can't be trusted.
pick_inherited_specs() {
	pick_map_lines "$1" "$(browser_map_inherited "$1")" "$1's mapped importers reach"
}
# Picks a module's lines from the map, "<spec><TAB>whole" or "<spec><TAB><title>", each with the reason given. Fails
# with none.
pick_map_lines() {
	local file="$1" tests="$2" who="$3" spec title
	[ -n "$tests" ] || return 1
	while IFS="$(printf '\t')" read -r spec title; do
		if [ "$title" = whole ]; then
			pick e2e "$spec" "$who most of its tests (tools/browser-map.json)"
		else
			pick e2e-map "$spec" "$who these tests (tools/browser-map.json)" "$title"
		fi
	done <<< "$tests"
	# A builder spec the map counts no tests for was written after its coverage run, so no module's lines name it,
	# whatever it reaches: it runs whole, as a spec that grew does, until the map is made again (ALL-J-1, D-2867).
	for spec in $(builder_specs); do
		[ -n "$(browser_map_count "$spec")" ] || pick e2e "$spec" "the browser map was made before $spec, which runs whole with a builder module"
	done
	[ -f tests/e2e/smoke.spec.ts ] && pick e2e tests/e2e/smoke.spec.ts "smoke loads the builder's bundle, $file's"
	return 0
}
pick_builder_specs() {
	local spec
	for spec in $(builder_specs); do pick e2e "$spec" "$1"; done
}

# The files in src/ and tests/Support/ that use a class: they name it in full, or by its short name beside it in its
# namespace. The container and the plugin's entry wire every class, and every test extends a base test case, so those
# are left out.
referrers_of() {
	local file="$1" fq short
	fq="$(class_of "$file")"
	short="${fq##*\\}"
	{
		grep -rlE "$(class_pattern "$fq")" src tests/Support --include='*.php' 2> /dev/null || true
		grep -lw "$short" "$(dirname "$file")"/*.php 2> /dev/null || true
	} | grep -vxF -e "$file" -e src/Container.php -e src/Plugin.php | grep -v -e 'TestCase\.php$' -e '^src/Wiring/' | sort -u || true
}
# The ports (src/Port/) a class implements, by the names its use statements give them.
ports_of() {
	local file="$1" name
	[ -f "$file" ] || return 0
	for name in $(sed -n 's/^.*class [A-Za-z0-9_]* .*implements \([A-Za-z0-9_, ]*\).*$/\1/p' "$file" | tr ',' ' '); do
		if grep -qF "use ${ns}\\Port\\${name};" "$file" || [ "$(dirname "$file")" = src/Port ]; then
			[ -f "src/Port/${name}.php" ] && echo "src/Port/${name}.php"
		fi
	done
	return 0
}
# A class: the tests that name it, and the tests that name a class using it, one step out. An adapter is reached
# through its port, so the port and the port's users count as its users. With none, the whole suite.
map_class() {
	local file="$1" fq short refs ref found=0 test port
	fq="$(class_of "$file")"
	short="${fq##*\\}"
	case "$file" in src/*) echo "$file" >> "$work/php" ;; esac
	if [ -f "$file" ] && grep -q 'templates/builder/' "$file"; then
		pick_builder_specs "$file renders the builder's templates"
	fi
	for test in $(tests_naming "$fq"); do
		pick int "$test" "names ${short} (${file})"
		found=1
	done
	refs="$(referrers_of "$file")"
	for port in $(ports_of "$file"); do
		refs="$(printf '%s\n%s\n%s' "$refs" "$port" "$(referrers_of "$port")" | grep -vxF "$file" | sort -u || true)"
	done
	for ref in $refs; do
		case "$ref" in src/* | tests/Support/*) ;; *) continue ;; esac
		for test in $(tests_naming "$(class_of "$ref")"); do
			pick int "$test" "names $(basename "$ref" .php), which uses ${short} (${file})"
			found=1
		done
		if grep -q 'templates/builder/' "$ref"; then
			pick_builder_specs "$ref, which uses ${short}, renders the builder's templates"
		fi
	done
	# None names it or a class using it: the users' users, followed out one class's worth at a time, with what a
	# wiring file passes in and a template's classes counted (tools/php-tests.mjs, D-3740). Asked once for all of them.
	if [ "$found" -eq 0 ]; then
		echo "$file" >> "$work/unreached"
	fi
}

# The classes no test named or a class using it: the nearest test the code reaches, or the whole suite.
map_unreached() {
	local file test reason
	[ -s "$work/unreached" ] || return 0
	sort -u "$work/unreached" > "$work/unreached.list"
	# shellcheck disable=SC2046 # one word a path, none with spaces
	node tools/php-tests.mjs $(cat "$work/unreached.list") > "$work/reached"
	while IFS="$(printf '\t')" read -r file test reason; do
		pick int "$test" "${reason} (${file})"
	done < "$work/reached"
	cut -f1 "$work/reached" > "$work/reached.files"
	while IFS= read -r file; do
		# A class the change deletes has no users left to test: each one that named it changed with it.
		[ -f "$file" ] || continue
		if ! grep -qxF "$file" "$work/reached.files"; then
			pick int-all '' "no integration test names $(basename "$file" .php) or a class using it, however far out (${file})"
		fi
	done < "$work/unreached.list"
}

# A template: the classes that name it, or the templates that require it, followed up to a class (D-3733). A class
# names it by its path from the plugin's root, or by the path WooCommerce is given below templates/ (an email's
# template_html). A template that requires another, in its folder or by ../<folder>/, is the other's parent.
map_template() {
	local file="$1" name rel parent parents classes class seen="$2"
	name="$(basename "$file" .php)"
	rel="${file#templates/}"
	case "$file" in templates/builder/*) pick_builder_specs "$file is the builder's" ;; esac
	if [ -f "tests/e2e/${name}.spec.ts" ]; then
		pick e2e "tests/e2e/${name}.spec.ts" "named after $file"
	fi
	classes="$({ grep -rlF -e "$file" -e "'${rel}'" src --include='*.php' 2> /dev/null || true; } | sort -u)"
	for class in $classes; do
		map_class "$class"
	done
	parents="$({
		grep -lE "__DIR__ \. '/${name}\.php'" "$(dirname "$file")"/*.php 2> /dev/null || true
		grep -rlE "__DIR__ \. '/(\.\./)+$(basename "$(dirname "$file")")/${name}\.php'" templates 2> /dev/null || true
	} | sort -u)"
	for parent in $parents; do
		case " $seen " in *" $parent "*) continue ;; esac
		classes="${classes}${parent}"
		map_template "$parent" "$seen $file"
	done
	if [ -z "$classes" ]; then
		pick int-all '' "nothing in src/ requires $file"
		pick e2e-all '' "nothing in src/ names $file, by its path or the name WooCommerce is given, so it runs whole"
	fi
}

# A piece partial of the builder's styles: the specs that name its blocks (tools/style-map.json, D-3746), and smoke's.
# Fails, picking nothing, for a shared partial, style.scss, a partial the map doesn't know or one no spec names, which
# run the builder's whole set.
map_style() {
	local file="$1" spec found=0
	for spec in $(node tools/style-map.mjs specs "$file" 2> /dev/null || true); do
		pick e2e "$spec" "$file styles blocks the spec names (tools/style-map.json)"
		found=1
	done
	[ "$found" -eq 1 ] || return 1
	style_picked=1
	[ -f tests/e2e/smoke.spec.ts ] && pick e2e tests/e2e/smoke.spec.ts "smoke loads the builder's styles, $file's"
	return 0
}

# A script: the builder's specs, or the specs named after it, a file that imports it, or its folder.
map_script() {
	local file="$1" dir name entries entry found=0
	dir="$(dirname "$file")"
	name="$(basename "$file")"
	name="${name%%.*}"
	case "$file" in
		assets/src/builder/*)
			pick_mapped_specs "$file" || pick_inherited_specs "$file" \
				|| pick_builder_specs "$file is the builder's, which the browser map runs whole or doesn't know"
			return 0
			;;
	esac
	# No importer is a fine answer: grep's 1 must not end the run under pipefail (D-581).
	entries="$name $({ grep -rlE "from '\.{1,2}/([a-z]+/)?${name}'" assets/src 2> /dev/null || true; } | sed 's|.*/||; s|\..*$||' | tr '\n' ' ')"
	for entry in $entries; do
		if [ -f "tests/e2e/${entry}.spec.ts" ]; then
			pick e2e "tests/e2e/${entry}.spec.ts" "named after ${entry}, which is or imports $file"
			found=1
			# A spec split from it, <entry>-<x>.spec.ts, is picked with it (D-3516), a visual one left to its container.
			for family in "tests/e2e/${entry}"-*.spec.ts; do
				case "$family" in
					*visual.spec.ts) ;;
					*) [ -f "$family" ] && pick e2e "$family" "split from tests/e2e/${entry}.spec.ts, which $file reaches" ;;
				esac
			done
		fi
	done
	if [ "$found" -eq 0 ] && [ -f "tests/e2e/$(basename "$dir").spec.ts" ]; then
		pick e2e "tests/e2e/$(basename "$dir").spec.ts" "named after $dir"
		found=1
	fi
	if [ "$found" -eq 0 ]; then
		for entry in $entries; do
			case "$(grep -rlE "from '\.{1,2}/([a-z]+/)?${entry}'" assets/src/builder 2> /dev/null || true)" in
				'') ;;
				*) pick_builder_specs "the builder's script imports ${entry}"; found=1 ;;
			esac
		done
	fi
	if [ "$found" -eq 0 ]; then
		pick e2e-all '' "no spec is named after $file or a file that imports it"
	fi
}

# The tests a spec's changed lines fall in, by title; the whole spec when a change is outside every test.
map_spec() {
	local file="$1" lines tests
	if ! git cat-file -e "${base}:${file}" 2> /dev/null; then
		pick e2e "$file" "new"
		return 0
	fi
	# The new side's changed lines; a deletion touches the lines on either side of it.
	lines="$(git diff -U0 --no-renames "$base" -- "$file" | awk '
		/^@@ / {
			split($3, n, ",")
			start = substr(n[1], 2) + 0
			count = (n[2] == "") ? 1 : n[2] + 0
			if (count == 0) { print start; print start + 1 }
			for (i = 0; i < count; i++) print start + i
		}')"
	# Each test(: its first line (with the comment right above it), its last line and its title, or ? when the title
	# isn't one plain string.
	tests="$(awk '
		function title(s,   q, rest, i) {
			q = substr(s, 1, 1)
			if (q != "\047" && q != "\"" && q != "`") return "?"
			rest = substr(s, 2)
			i = index(rest, q)
			if (i == 0) return "?"
			s = substr(rest, 1, i - 1)
			if (s ~ /\\/ || (q == "`" && s ~ /\$\{/)) return "?"
			return s
		}
		/^[ \t]*\/\// { if (lead == 0) lead = NR; next }
		{
			if (open && $0 ~ ("^" indent "\\}[ \t]*\\)[ \t]*;?[ \t]*$")) {
				print first "\t" NR "\t" name
				open = 0
			}
		}
		!open && /^[ \t]*test\(/ {
			indent = $0; sub(/test\(.*/, "", indent)
			first = lead ? lead : NR
			rest = $0; sub(/^[ \t]*test\([ \t]*/, "", rest)
			if (rest == "") { getline; rest = $0; sub(/^[ \t]*/, "", rest) }
			name = title(rest)
			open = 1
			# A test on one line ends where it starts.
			if ($0 ~ /\}[ \t]*\)[ \t]*;?[ \t]*$/) { print first "\t" NR "\t" name; open = 0 }
		}
		{ lead = 0 }
	' "$file")"
	printf '%s\n' "$tests" > "$work/tests"
	# A blank line belongs to no test, and changes none.
	awk 'NF == 0 { print NR }' "$file" > "$work/blank"
	local line hit whole=0 titles=""
	for line in $lines; do
		grep -qx "$line" "$work/blank" && continue
		hit="$(awk -F '\t' -v l="$line" '$1 <= l && l <= $2 { print $3; exit }' "$work/tests")"
		if [ -z "$hit" ] || [ "$hit" = '?' ]; then
			whole=1
			break
		fi
		case "$titles" in *"|${hit}|"*) ;; *) titles="${titles}|${hit}|" ;; esac
	done
	if [ "$whole" -eq 1 ] || [ -z "$titles" ]; then
		pick e2e "$file" "changed outside a test with a plain title"
		return 0
	fi
	printf '%s' "$titles" | tr '|' '\n' | sed '/^$/d' | while IFS= read -r line; do
		pick e2e-title "$file" "this test changed" "$line"
	done
}

# The container: the tests that name a class named on its changed lines (Port\X => Adapter\Y); for a class no test
# names, its users' tests (map_class). A change that names no class in src/ can't be mapped.
map_wiring() {
	local file="$1" names name class tests test found=0
	names="$(git diff -U0 --no-renames "$base" -- "$file" | grep -E '^[-+][^-+]' | grep -oE '[A-Z][A-Za-z0-9]*(\\[A-Z][A-Za-z0-9]*)+' | sed 's/^CreativeBranding\\SkateboardBuilder\\//' | sort -u || true)"
	for name in $names; do
		class="src/$(printf '%s' "$name" | tr '\134' '/').php"
		[ -f "$class" ] || continue
		found=1
		echo "$class" >> "$work/php"
		tests="$(tests_naming "$(class_of "$class")")"
		[ -n "$tests" ] || { map_class "$class"; continue; }
		for test in $tests; do
			pick int "$test" "names ${name}, which $file wires"
		done
	done
	[ "$found" -eq 1 ] || pick full "$file" "its change names no class in src/"
}

# A JSON Schema: the classes and integration tests that name its file, and the scripts that import the types made from
# it (npm run types). With none, the whole suite.
map_schema() {
	local file="$1" name class test found=0
	name="$(basename "$file")"
	for class in $(grep -rlF "$name" src --include='*.php' 2> /dev/null || true); do
		map_class "$class"
		found=1
	done
	for test in $(grep -rlF "$name" tests/Integration --include='*Test.php' 2> /dev/null || true); do
		pick int "$(basename "$test" .php)" "names $file"
		found=1
	done
	if [ -f "assets/src/types/${name%.json}.d.ts" ]; then
		map_script "assets/src/types/${name%.json}.d.ts"
	fi
	[ "$found" -eq 1 ] || pick int-all '' "nothing in src/ or tests/Integration/ names $file"
}

# The specs that import an e2e support file, by its path under tests/e2e/support/, the admin kit's folder in it too.
map_support() {
	local file="$1" name specs spec
	name="${file#tests/e2e/support/}"
	name="${name%.ts}"
	specs="$(grep -lF "from './support/${name}'" tests/e2e/*.spec.ts 2> /dev/null || true)"
	for spec in $specs; do
		pick e2e "$spec" "imports $file"
	done
	[ -n "$specs" ] || pick e2e-all '' "$file is used by no one spec"
}

# A file under tests/Fixtures/: the integration tests that read it, found by its path, or its folder's, in their code
# and the tests' helpers' (U4, D-1529). A fixture no integration test reads is the unit suite's or a gate's.
map_fixture() {
	local file="$1" rest dir readers reader found=0
	rest="${file#tests/Fixtures/}"
	dir="$(dirname "$rest")"
	readers="$(grep -rlF -e "Fixtures/${rest}" -e "Fixtures/$(basename "$rest")" ${dir:+$([ "$dir" = . ] || printf -- '-e Fixtures/%s/' "$dir")} \
		tests/Integration tests/Support --include='*.php' 2> /dev/null || true)"
	for reader in $readers; do
		case "$reader" in
			tests/Integration/*Test.php) pick int "$(basename "$reader" .php)" "reads $file" ;;
			*) map_class "$reader" ;;
		esac
		found=1
	done
	[ "$found" -eq 1 ] || pick none "$file" "no integration test reads it; the unit suite and the gates do"
}

# The changed files: base to working tree, and untracked files.
{
	git diff --name-only --no-renames "$base" --
	git ls-files --others --exclude-standard
} | sort -u > "$work/changed"

build=0
style_picked=0   # a piece partial's specs are picked: past the cost cap, the engines go before the specs widen (D-3746)
input_picked=0   # a module that handles input adds the engines: past the cost cap, they go before the specs widen (D-3860)
while IFS= read -r file; do
	[ -n "$file" ] || continue
	case "$file" in
		tools/focused.sh | tools/focused-selftest.sh | tools/engine-input.txt)
			pick none "$file" "tested by its self-test in composer gates" ;;
		*.md | docs/* | .github/* | languages/* | LICENSE | readme.txt | .claude/*)
			pick none "$file" "not run by the integration or browser suites" ;;
		tests/Unit/* | tests/js/* | tests/Benchmark/* | .githooks/*)
			pick none "$file" "unit, Vitest, benchmark and gate cases run in /verify's other steps" ;;
		tests/Fixtures/*) map_fixture "$file" ;;
		# The static tools' own configs: no integration or browser test reads them, and /verify's other steps run the
		# tools (S3, D-1529).
		.stylelintrc.json | phpstan*.neon | phpcs.xml | deptrac.yaml | eslint.config.js | vitest.config.mts | .prettierrc.js \
			| .prettierignore | .markdownlint-cli2.jsonc | .shellcheckrc | .editorconfig | stryker.config.mjs | infection*.json5 \
			| phpunit.xml.dist | phpunit-domain.xml.dist | lighthouserc.cjs)
			pick none "$file" "a static tool's config; /verify's other steps run the tool" ;;
		composer.json | composer.lock | package.json | package-lock.json | .wp-env.json | .wp-env.tests.json \
			| webpack.config.js | tsconfig.json | creative-skateboard-builder.php | uninstall.php | src/Plugin.php \
			| tools/integration.sh | tools/integration/* | tools/e2e-site.sh | tools/build-assets.sh | tools/wp-env*.sh)
			pick full "$file" "can't be mapped with confidence" ;;
		tools/*)
			# A tool the suites' own setup names runs under every test; any other runs in /verify's other steps or CI.
			if grep -qF "$file" tools/integration.sh tools/e2e-site.sh playwright.config.ts tests/bootstrap-integration.php \
				tests/Support/*.php tests/e2e/support/*.ts 2> /dev/null; then
				pick full "$file" "the suites' setup runs it"
			else
				pick none "$file" "the suites don't run it; /verify's other steps and CI do"
			fi ;;
		schema/*.json) map_schema "$file" ;;
		tests/bootstrap-integration.php | phpunit-integration.xml.dist | tests/Support/IntegrationTestCase.php \
			| tests/Support/wp-*.php | src/Install/*)
			pick int-all '' "$file sets up every integration test" ;;
		playwright.config.ts | tests/e2e/support/global-setup.ts | tests/e2e/mu-plugins/* | tests/e2e/fixtures/*)
			pick e2e-all '' "$file sets up every browser test" ;;
		tests/e2e/__snapshots__/* | tests/e2e/visual.spec.ts)
			pick none "$file" "visual runs only in its container: bash tools/visual.sh" ;;
		tests/Integration/*Test.php)
			if [ -f "$file" ]; then pick int "$(basename "$file" .php)" "changed"; else pick none "$file" "removed"; fi ;;
		tests/e2e/*.spec.ts)
			if [ -f "$file" ]; then map_spec "$file"; else pick none "$file" "removed"; fi ;;
		tests/e2e/support/*.ts) map_support "$file" ;;
		src/Container.php | src/Wiring/*.php) map_wiring "$file" ;;
		src/*.php | tests/Support/*.php) map_class "$file" ;;
		templates/*.php) map_template "$file" "" ;;
		assets/src/builder/style/_*.scss)
			build=1
			map_style "$file" || map_script "$file" ;;
		assets/src/*)
			build=1
			map_script "$file" ;;
		*) pick full "$file" "can't be mapped with confidence" ;;
	esac
done < "$work/changed"

map_unreached

# The browser specs that drive a changed class through what it serves, read from the code (U1, D-1531): the classes
# that use it, followed up through src/, and each that renders the builder, is a REST route, names a template, hooks
# WooCommerce's cart or is named after a spec (tools/browser-php.mjs). The cost cap below keeps a wide reach from
# costing more than the whole step.
if [ -s "$work/php" ]; then
	# shellcheck disable=SC2046 # one word a path, none with spaces
	node tools/browser-php.mjs $(sort -u "$work/php") > "$work/php-specs"
	while IFS="$(printf '\t')" read -r spec why; do
		[ -n "$spec" ] && pick e2e "$spec" "$why"
	done < "$work/php-specs"
fi

# The browser projects a change needs beyond Chromium's two (D-919): a stylesheet is drawn by every engine, so it adds
# Firefox and WebKit; words, a template or a translated string, add fr-ca and rtl; the French translation alone runs
# fr-ca over every spec (D-1030). A builder module that handles the shopper's pointer, keys, selection or clipboard,
# listed in tools/engine-input.txt, adds Firefox and WebKit too: each engine delivers that input its own way (D-3860).
# Each project is added once, with the first change that asked for it.
inputs=""
[ ! -f tools/engine-input.txt ] || inputs="$(sed 's/#.*//; s/[[:space:]]*$//; /^$/d' tools/engine-input.txt)"
calls='(^|[^A-Za-z0-9_])(__|_e|_n|_x|_nx|_ex|esc_html__|esc_attr__|esc_html_e|esc_attr_e|esc_html_x|esc_attr_x)[[:space:]]*\('
engines=() locales=() french_only=1
while IFS= read -r file; do
	[ -n "$file" ] || continue
	case "$file" in
		assets/src/*.scss | assets/src/*.css)
			for project in firefox-desktop firefox-phone webkit-desktop webkit-phone; do
				pick project "$project" "$file is a stylesheet"
			done
			french_only=0 ;;
		templates/*.php)
			pick project fr-ca "$file is a template"
			pick project rtl "$file is a template"
			french_only=0 ;;
		languages/*-fr_CA.po)
			pick project fr-ca "$file is the French translation" ;;
		*.php | *.ts)
			french_only=0
			if grep -qxF -- "$file" <<< "$inputs"; then
				for project in firefox-desktop firefox-phone webkit-desktop webkit-phone; do
					pick project "$project" "$file handles the shopper's input (tools/engine-input.txt)"
				done
				input_picked=1
			fi
			# The change is read whole before it is searched: under pipefail, `cat | grep -q` on a file larger than a pipe
			# holds failed when grep stopped at a match and cat, still writing, ended on a broken pipe (D-1035).
			changed="$(git diff -U0 --no-renames "$base" -- "$file" 2> /dev/null | grep -E '^[-+][^-+]' || true)"
			if [ -z "$changed" ] && ! git ls-files --error-unmatch "$file" > /dev/null 2>&1; then changed="$(cat "$file")"; fi
			if grep -qE "$calls" <<< "$changed"; then
				pick project fr-ca "$file changes a translated string"
				pick project rtl "$file changes a translated string"
			fi ;;
		*) french_only=0 ;;
	esac
done < "$work/changed"
while IFS= read -r project; do
	case "$project" in
		fr-ca | rtl) locales+=("--project=$project") ;;
		*) engines+=("--project=$project") ;;
	esac
done < <(awk -F '\t' '$1 == "project" && !seen[$2]++ { print $2 }' "$picks")
# The French translation and nothing that maps to a test: fr-ca alone, over every spec.
if [ "$french_only" -eq 1 ] && [ "${#locales[@]}" -gt 0 ] && ! grep -qE "^(int|int-all|e2e|e2e-title|e2e-all|full)$(printf '\t')" "$picks"; then
	pick e2e-all '' "the French translation changed"
fi

# Plain words for a shell: a word as it is, or in single quotes.
quoted() {
	local arg out=""
	for arg in "$@"; do
		case "$arg" in
			'' | *[!A-Za-z0-9_./=:,+@%-]*) arg="'$(printf '%s' "$arg" | sed "s/'/'\\\\''/g")'" ;;
		esac
		out="${out:+$out }$arg"
	done
	printf '%s' "$out"
}
run() {
	echo "+ $(quoted "$@")"
	[ "$dry" -eq 1 ] || "$@"
}

# The pass stamp (S4, D-1537): a plain run whose browser tests pass writes the tree's key, the lane's port and the
# Playwright command to tmp/focused-pass, and `--browser-only`, /verify's focused step, runs nothing when the same tree
# would run the same command on the same lane: the advised flow ran the same picks twice. The key is the commit, the
# diff from it and each untracked file's digest, tmp/ left out, so any edit after the pass runs them again.
stamp=tmp/focused-pass
tree_key() {
	{
		git rev-parse HEAD
		git diff HEAD --binary
		git ls-files --others --exclude-standard | grep -v '^tmp/' | while IFS= read -r f; do shasum "$f"; done
		echo "${CBUILD_PORT}"
	} | shasum | cut -d' ' -f1
}
browser_run() {
	local said
	said="$(tree_key) $(quoted "$@")"
	if [ "$dry" -eq 0 ] && [ "$browser_only" -eq 1 ] && [ "$(cat "$stamp" 2> /dev/null)" = "$said" ]; then
		echo "+ $(quoted "$@")"
		echo "These browser tests passed on this tree and lane in focused.sh's last run (${stamp}): not run again."
		return 0
	fi
	[ "$dry" -eq 1 ] || rm -f "$stamp"
	run "$@"
	[ "$dry" -eq 1 ] || { mkdir -p tmp && printf '%s\n' "$said" > "$stamp"; }
}

echo "Focused tests for the changes since ${base} (sites on :${CBUILD_PORT} and :${CBUILD_TESTS_PORT}). Run the full /verify after."
if [ ! -s "$work/changed" ]; then
	echo "Nothing changed since ${base}."
	exit 0
fi

# Three quarters of the integration suite or more is run whole.
suite=0
for f in tests/Integration/*Test.php; do [ -f "$f" ] && suite=$((suite + 1)); done
int_all=0
grep -q '^int-all	' "$picks" && int_all=1
int_tests="$(awk -F '\t' '$1 == "int" { print $2 }' "$picks" | sort -u)"
chosen="$(printf '%s' "$int_tests" | grep -c . || true)"
if [ "$int_all" -eq 0 ] && [ "$suite" -gt 0 ] && [ $((chosen * 4)) -ge $((suite * 3)) ]; then
	pick int-all '' "${chosen} of its ${suite} tests were chosen"
	int_all=1
fi

# Each pick once, with its first reason and how many more there are. Under the whole suite, its tests aren't listed.
awk '!seen[$0]++' "$picks" | sort -s -t "$(printf '\t')" -k1,1 -k2,2 | awk -F '\t' -v all="$int_all" '
	$1 == "int" && all == 1 { next }
	{
		if ($1 == "int") what = "integration " $2
		else if ($1 == "int-all") what = "integration, whole suite"
		else if ($1 == "e2e") what = "browser " $2
		else if ($1 == "e2e-title") what = "browser " $2 " > \"" $4 "\""
		else if ($1 == "e2e-map") what = "browser " $2 ", the tests the map names"
		else if ($1 == "e2e-all") what = "browser, every spec"
		else if ($1 == "project") what = "browser project " $2
		else if ($1 == "full") what = "full /verify: " $2
		else what = "nothing: " $2
		if (!(what in why)) { order[++n] = what; why[what] = $3 } else more[what]++
	}
	END {
		for (i = 1; i <= n; i++) {
			w = order[i]
			print "  " w "  (" why[w] (more[w] ? ", and " more[w] " more" : "") ")"
		}
	}'

if grep -q '^full	' "$picks"; then
	echo "Not run: a change above can't be mapped to some of the tests. Run the full /verify."
	[ "$browser_only" -eq 0 ] || exit 3
	exit 0
fi

e2e_all=0
grep -q '^e2e-all	' "$picks" && e2e_all=1
whole_specs="$(awk -F '\t' '$1 == "e2e" { print $2 }' "$picks" | sort -u)"
title_specs="$(awk -F '\t' '$1 == "e2e-title" { print $2 }' "$picks" | sort -u | grep -vxF "${whole_specs:-//}" || true)"
# The specs the browser map names by their tests' titles (D-1247), each run by a -g of its own titles, anchored to
# the spec's file and to the title's end, unless more than half its tests are named or the -g would pass the limit
# an argument may be: then the spec runs whole.
map_specs="$(awk -F '\t' '$1 == "e2e-map" { print $2 }' "$picks" | sort -u | grep -vxF "${whole_specs:-//}" || true)"
map_expr=""
grep_limit="${CBUILD_GREP_LIMIT:-100000}"
map_part() { # spec: the -g alternative its named tests make
	local spec="$1" names
	names="$(awk -F '\t' -v s="$spec" '$1 == "e2e-map" && $2 == s { print $4 }' "$picks" | LC_ALL=C sort -u \
		| sed 's/[][\\.*^$?+(){}|/]/\\&/g; s/ > / (?:> )?/g' | paste -sd '|' -)"
	printf ' %s (?:%s)$' "$(printf '%s' "${spec#tests/e2e/}" | sed 's/[][\\.*^$?+(){}|/]/\\&/g')" "$names"
}
# A spec that declares more tests than when the map was made, or a title the map has not seen, a renamed test's among
# them, holds a test the map has no title for: it runs whole until a coverage run makes the map again (D-1250, U2).
if [ -n "$map_specs" ]; then
	# shellcheck disable=SC2086 # one word a spec path, none with spaces
	for spec in $(node tools/browser-map.mjs --grown $map_specs); do
		echo "  browser ${spec}  (it declares more tests, or a title, than when the browser map was made: run whole)"
		whole_specs="$(printf '%s\n%s' "$whole_specs" "$spec" | sed '/^$/d' | sort -u)"
	done
	map_specs="$(printf '%s\n' "$map_specs" | grep -vxF "${whole_specs:-//}" || true)"
fi
for spec in $map_specs; do
	named="$(awk -F '\t' -v s="$spec" '$1 == "e2e-map" && $2 == s { print $4 }' "$picks" | sort -u | grep -c . || true)"
	count="$(browser_map_count "$spec")"
	if [ -n "$count" ] && [ $((named * 2)) -gt "$count" ]; then
		echo "  browser ${spec}  (the changes reach ${named} of its ${count} tests: run whole)"
		whole_specs="$(printf '%s\n%s' "$whole_specs" "$spec" | sed '/^$/d' | sort -u)"
	fi
done
map_specs="$(printf '%s\n' "$map_specs" | grep -vxF "${whole_specs:-//}" || true)"
while [ -n "$map_specs" ]; do
	map_expr="$(for spec in $map_specs; do map_part "$spec"; echo; done | paste -sd '|' -)"
	[ "${#map_expr}" -gt "$grep_limit" ] || break
	# The spec with the most named tests runs whole, until the -g fits.
	spec="$(awk -F '\t' '$1 == "e2e-map" { n[$2]++ } END { for (s in n) print n[s] "\t" s }' "$picks" \
		| grep -F "$(printf '%s\n' "$map_specs")" | sort -rn | sed -n 1p | cut -f2)"
	echo "  browser ${spec}  (its tests' titles pass the ${grep_limit}-character limit of a -g: run whole)"
	whole_specs="$(printf '%s\n%s' "$whole_specs" "$spec" | sed '/^$/d' | sort -u)"
	map_specs="$(printf '%s\n' "$map_specs" | grep -vxF "$spec" || true)"
	map_expr=""
done
title_specs="$(printf '%s\n' "$title_specs" | grep -vxF "${whole_specs:-//}" || true)"
titles=""
if [ -n "$title_specs" ]; then
	# Only the titles of the specs not run whole, each a literal in Playwright's -g expression.
	titles="$(awk -F '\t' -v keep="$(printf '%s\n' "$title_specs" | tr '\n' '\034')" '
		BEGIN { n = split(keep, k, "\034"); for (i = 1; i <= n; i++) if (k[i] != "") w[k[i]] = 1 }
		$1 == "e2e-title" && ($2 in w) { print $4 }' "$picks" | sort -u)"
fi

if [ -z "$int_tests" ] && [ "$int_all" -eq 0 ] && [ -z "$whole_specs" ] && [ -z "$title_specs" ] && [ -z "$map_specs" ] && [ "$e2e_all" -eq 0 ]; then
	echo "No integration or browser test covers these changes. Run the full /verify."
	exit 0
fi

# The browser tests handed to CI's full set (D-3777): listed above, run there.
if [ "$integration_only" -eq 1 ]; then
	if [ "$e2e_all" -eq 1 ] || [ -n "$whole_specs" ] || [ -n "$title_specs" ] || [ -n "$map_specs" ]; then
		echo "The browser tests are left to CI's full set on the branch, which the handback reads (--integration-only)."
	fi
	e2e_all=0 whole_specs='' title_specs='' map_specs=''
fi

if [ "$dry" -eq 0 ]; then
	if [ "$browser_only" -eq 0 ] && { [ "$int_all" -eq 1 ] || [ -n "$int_tests" ]; }; then
		curl -sf "http://localhost:${CBUILD_TESTS_PORT}/" > /dev/null || { echo "The integration site isn't up on :${CBUILD_TESTS_PORT}. Start it (npm run env:start, in this lane)." >&2; exit 1; }
	fi
	if [ "$e2e_all" -eq 1 ] || [ -n "$whole_specs" ] || [ -n "$title_specs" ] || [ -n "$map_specs" ]; then
		curl -sf "http://localhost:${CBUILD_PORT}/" > /dev/null || { echo "The browser site isn't up on :${CBUILD_PORT}. Start it (npm run env:start, in this lane)." >&2; exit 1; }
	fi
fi

# Bash 3.2, macOS's, takes an empty array for an unset one under `set -u`, hence the `+` forms.
projects=(--project=chromium-desktop --project=chromium-phone ${engines[@]+"${engines[@]}"} ${locales[@]+"${locales[@]}"})
if [ "$french_only" -eq 1 ] && [ "${#locales[@]}" -gt 0 ]; then
	projects=(${locales[@]+"${locales[@]}"})
fi
# The browser plan never costs more than the whole step (S2, D-1531): its tests, a spec run whole counting each test it
# declares and a test named by its title one, times its projects, against every spec's declared tests times the whole
# step's two Chromium projects. Past that, the whole Chromium step is the cheaper run: --browser-only exits 3 for its
# caller to run it, and a plain run runs it, leaving the other projects to verify.sh --full's set and CI.
if [ "$e2e_all" -eq 1 ] || [ -n "$whole_specs" ] || [ -n "$title_specs" ] || [ -n "$map_specs" ]; then
	all_specs="$(find tests/e2e -maxdepth 1 -name '*.spec.ts' ! -name visual.spec.ts | sort)"
	# shellcheck disable=SC2086 # one word a spec path, none with spaces
	node tools/browser-map.mjs --declared $all_specs > "$work/declared"
	every="$(awk -F '\t' '{ n += $2 } END { print n + 0 }' "$work/declared")"
	if [ "$e2e_all" -eq 1 ]; then
		planned="$every"
	else
		named="$( { printf '%s\n' "$titles"; awk -F '\t' -v keep="$(printf '%s\n' "$map_specs" | tr '\n' '\034')" '
			BEGIN { n = split(keep, k, "\034"); for (i = 1; i <= n; i++) if (k[i] != "") w[k[i]] = 1 }
			$1 == "e2e-map" && ($2 in w) { print $2 "\t" $4 }' "$picks"; } | sed '/^$/d' | sort -u | grep -c . || true)"
		planned="$(printf '%s\n' "$whole_specs" | awk -F '\t' -v named="$named" '
			NR == FNR { d[$1] = $2; next }
			$0 != "" { n += d[$0] }
			END { print n + named }' "$work/declared" -)"
	fi
	cost=$((planned * ${#projects[@]}))
	whole_cost=$((every * 2))
	# A piece partial's picked specs on every engine can cost more than the whole Chromium step, as the bar's do: the
	# engines are left to verify.sh --full's set and CI, and the picked specs still run on Chromium and the locales
	# (D-3746). A module that handles input is held the same way (D-3860). The plan is still past the cap only where it
	# picks more than the whole step does.
	if [ "$cost" -gt "$whole_cost" ] && [ $((style_picked + input_picked)) -gt 0 ] && [ "${#engines[@]}" -gt 0 ]; then
		echo "The plan runs ${planned} tests on ${#projects[@]} projects, ${cost} in all, past the whole Chromium step's ${whole_cost}: the engines are left to verify.sh --full's set and CI."
		projects=(--project=chromium-desktop --project=chromium-phone ${locales[@]+"${locales[@]}"})
		cost=$((planned * ${#projects[@]}))
	fi
	if [ "$cost" -gt "$whole_cost" ]; then
		echo "The plan runs ${planned} tests on ${#projects[@]} projects, ${cost} in all, past the whole Chromium step's ${whole_cost}: that step runs instead, and the other projects are left to verify.sh --full's set and CI."
		[ "$browser_only" -eq 0 ] || exit 3
		e2e_all=1
		projects=(--project=chromium-desktop --project=chromium-phone)
	fi
fi
if [ "$browser_only" -eq 1 ]; then
	build=0
	int_all=0
	int_tests=""
fi
[ "$build" -eq 0 ] || run npm run build
if [ "$int_all" -eq 1 ]; then
	run bash tools/integration.sh
elif [ -n "$int_tests" ]; then
	run bash tools/integration.sh --filter "$(printf '%s\n' "$int_tests" | paste -sd '|' -)"
fi
if [ "$e2e_all" -eq 1 ]; then
	browser_run npx playwright test "${projects[@]}"
else
	specs="$(printf '%s\n%s\n%s\n' "$whole_specs" "$title_specs" "$map_specs" | sed '/^$/d' | sort -u)"
	if [ -z "$specs" ]; then
		: # No browser test: the plan is the integration suite's alone.
	elif [ -z "$title_specs" ] && [ -z "$map_specs" ]; then
		# shellcheck disable=SC2046 # one word a spec path, none with spaces
		browser_run npx playwright test "${projects[@]}" $(printf '%s\n' "$specs")
	else
		# One run, so the global setup and its login happen once (S8, D-1530): a changed test's title, unanchored as
		# before; the map's tests, each anchored to its spec (D-1247); and each spec run whole as its file's name between
		# spaces, which every one of its tests' full titles holds (" <project> <file> <titles>").
		grep_expr="$( {
			[ -z "$titles" ] || printf '%s\n' "$titles" | sed 's/[][\\.*^$?+(){}|/]/\\&/g'
			[ -z "$map_expr" ] || printf '%s\n' "$map_expr"
			for spec in $whole_specs; do
				printf ' %s \n' "$(printf '%s' "${spec#tests/e2e/}" | sed 's/[][\\.*^$?+(){}|/]/\\&/g')"
			done
		} | paste -sd '|' -)"
		# shellcheck disable=SC2046 # one word a spec path, none with spaces
		browser_run npx playwright test "${projects[@]}" $(printf '%s\n' "$specs") -g "$grep_expr"
	fi
fi
