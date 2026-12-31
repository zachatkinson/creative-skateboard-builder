#!/usr/bin/env bash
# Proves the grep gates can fail (docs/AUDIT.md: Testing): runs tools/gates.sh on each snippet in tests/Fixtures/gates
# in an otherwise empty copy of the plugin's layout, and fails unless the gate the snippet's name starts with rejects
# it. 0-clean.fixture must pass, so a gate that rejects everything is caught too. Part of composer gates.
set -euo pipefail
tools="$(cd "$(dirname "$0")" && pwd)"
fixtures="$tools/../tests/Fixtures/gates"
status=0
count=0
# gh, as gate 32 asks it about an issue, stood in for: #22 is closed and #177 open, and any other can't be asked. No
# snippet reaches the network.
gh_stub="$(mktemp -d)"
printf '#!/usr/bin/env bash\ncase "$3" in 22) echo CLOSED ;; 177) echo OPEN ;; *) exit 1 ;; esac\n' > "$gh_stub/gh.sh"
for fixture in "$fixtures"/*.fixture; do
	name="$(basename "$fixture" .fixture)"
	gate="${name%%-*}"
	root="$(mktemp -d)"
	mkdir -p "$root/src/Support" "$root/languages" "$root/templates"
	printf '<?php\ndeclare( strict_types=1 );\n' > "$root/creative-skateboard-builder.php"
	printf '<?php\ndeclare( strict_types=1 );\n' > "$root/uninstall.php"
	case "$name" in
		*.template) mkdir -p "$root/templates/admin"; cp "$fixture" "$root/templates/admin/probe.php" ;;
		*.pot) cp "$fixture" "$root/languages/creative-skateboard-builder.pot" ;;
		*.po) cp "$fixture" "$root/languages/creative-skateboard-builder-fr_CA.po" ;;
		42-*) mkdir -p "$root/.github/workflows"; cp "$fixture" "$root/.github/workflows/ci.yml" ;;
		*.ci.yml) mkdir -p "$root/.github/workflows"; cp "$fixture" "$root/.github/workflows/ci.yml" ;;
		*.yml) mkdir -p "$root/.github/workflows"; cp "$fixture" "$root/.github/workflows/release.yml" ;;
		*.cart.ts) mkdir -p "$root/assets/src/cart"; cp "$fixture" "$root/assets/src/cart/probe.ts" ;;
		*.builder.ts) mkdir -p "$root/assets/src/builder"; cp "$fixture" "$root/assets/src/builder/probe.ts" ;;
		*.sub-index.ts) mkdir -p "$root/assets/src/builder/graphic"; cp "$fixture" "$root/assets/src/builder/graphic/index.ts" ;;
		*.block-index.ts) mkdir -p "$root/assets/src/builder"; cp "$fixture" "$root/assets/src/builder/index.ts" ;;
		6-*|11-*|12-*|13-*) mkdir -p "$root/src/Domain"; cp "$fixture" "$root/src/Domain/Probe.php" ;;
		22-*) mkdir -p "$root/src/Repository"; cp "$fixture" "$root/src/Repository/Probe.php" ;;
		*.e2e.php) mkdir -p "$root/tests/e2e/mu-plugins"; cp "$fixture" "$root/tests/e2e/mu-plugins/probe.php" ;;
		14-*|15-*) mkdir -p "$root/assets/src/builder"; cp "$fixture" "$root/assets/src/builder/probe.ts" ;;
		16-*) mkdir -p "$root/assets/src/builder"; cp "$fixture" "$root/assets/src/builder/block.json" ;;
		28-*) mkdir -p "$root/assets/src/builder"; cp "$fixture" "$root/assets/src/builder/probe.ts" ;;
		38-*) mkdir -p "$root/tests/Unit"; cp "$fixture" "$root/tests/Unit/ProbeTest.php" ;;
		39-*) cp "$fixture" "$root/src/Support/Probe.php"; printf '<?php\ndeclare( strict_types=1 );\nrequire_once __DIR__ . '"'"'/src/Support/Probe.php'"'"';\n' > "$root/uninstall.php" ;;
		29-*) mkdir -p "$root/templates/builder"; cp "$fixture" "$root/templates/builder/probe.php" ;;
		*.size-allowed.txt) mkdir -p "$root/tools"; cp "$fixture" "$root/tools/size-allowed.txt" ;;
		*.neon) cp "$fixture" "$root/phpstan-dead-code-baseline.neon" ;;
		*.gitattributes) cp "$fixture" "$root/.gitattributes" ;;
		*.distignore) cp "$fixture" "$root/.distignore" ;;
		*.readme.txt) cp "$fixture" "$root/readme.txt" ;;
		# SECURITY.md's walks, a living document or the decisions, beside a class whose one method, held(), and one
		# constant, KEPT, they may cite (gate 31). A walk's snippet has a main file at 1.8.0, for gate 40 to count.
		*.SECURITY.md | *.living.md | *.decisions.md)
			mkdir -p "$root/docs"
			case "$name" in
				*.SECURITY.md) cp "$fixture" "$root/docs/SECURITY.md" ;;
				*.living.md) cp "$fixture" "$root/docs/PROBE.md" ;;
				*) cp "$fixture" "$root/docs/DECISIONS.md" ;;
			esac
			case "$name" in
				*walk*.SECURITY.md) printf '<?php\ndeclare( strict_types=1 );\ndefine( '"'"'CBUILD_VERSION'"'"', '"'"'1.8.0'"'"' );\n' > "$root/creative-skateboard-builder.php" ;;
			esac
			printf '<?php\ndeclare( strict_types=1 );\nif ( ! defined( '"'"'ABSPATH'"'"' ) ) {\n\texit;\n}\nfinal class Probe {\n\tpublic const KEPT = 1;\n\tpublic function held(): void {}\n}\n' > "$root/src/Support/Probe.php"
			;;
		*.test.php) mkdir -p "$root/tests/Unit"; cp "$fixture" "$root/tests/Unit/ProbeTest.php" ;;
		*.integration.php) mkdir -p "$root/tests/Integration"; cp "$fixture" "$root/tests/Integration/ProbeTest.php" ;;
		# A11Y.md or BENCHMARK.md, with a main file at 1.8.0 and a changelog whose releases are 1.7.0 and 0.9.0 (gate 43).
		*.a11y.md | *.benchmark.md)
			mkdir -p "$root/docs"
			case "$name" in
				*.a11y.md) cp "$fixture" "$root/docs/A11Y.md" ;;
				*) cp "$fixture" "$root/docs/BENCHMARK.md" ;;
			esac
			printf '<?php\ndeclare( strict_types=1 );\ndefine( '"'"'CBUILD_VERSION'"'"', '"'"'1.8.0'"'"' );\n' > "$root/creative-skateboard-builder.php"
			printf '# Changelog\n\n## [1.7.0] - 2026-12-03\n\n### Added\n\n- A thing.\n\n## [0.9.0] - 2026-11-20\n\n### Added\n\n- An older thing.\n' > "$root/CHANGELOG.md"
			;;
		*.sh) mkdir -p "$root/tools"; cp "$fixture" "$root/tools/probe.sh" ;;
		*.spec.ts) mkdir -p "$root/tests/e2e"; cp "$fixture" "$root/tests/e2e/probe.spec.ts" ;;
		*.ts) mkdir -p "$root/assets/src/admin"; cp "$fixture" "$root/assets/src/admin/probe.ts" ;;
		*.css) mkdir -p "$root/assets/src/inline"; cp "$fixture" "$root/assets/src/inline/probe.css" ;;
		*.scss) mkdir -p "$root/assets/src/builder"; cp "$fixture" "$root/assets/src/builder/probe.scss" ;;
		*) cp "$fixture" "$root/src/Support/Probe.php" ;;
	esac
	code=0
	# A rejecting snippet runs its own gate alone; a clean one runs every gate, so none rejects it (D-1551).
	only="$gate"
	if [ "$gate" = 0 ]; then only=''; fi
	out="$(CBUILD_GATES_ROOT="$root" CBUILD_GATES_ONLY="$only" CBUILD_GH="bash $gh_stub/gh.sh" bash "$tools/gates.sh" 2>&1)" || code=$?
	rm -rf "$root"
	count=$((count + 1))
	if [ "$gate" = 0 ]; then
		if [ "$code" -ne 0 ]; then
			echo "Gates self-test: the clean snippet was rejected:"; echo "$out"; status=1
		fi
	elif [ "$code" -eq 0 ] || ! grep -q "^Gate ${gate}[: ]" <<<"$out"; then
		echo "Gates self-test: gate ${gate} did not reject ${name}."; status=1
	fi
done
# Gate 32 with GitHub out of reach: a quarantine of #404, which the stand-in can't answer, is said and passed outside
# CI, and refused under it.
root="$(mktemp -d)"
mkdir -p "$root/src" "$root/tests/e2e"
printf '<?php\ndeclare( strict_types=1 );\n' > "$root/creative-skateboard-builder.php"
printf '<?php\ndeclare( strict_types=1 );\n' > "$root/uninstall.php"
printf "test.skip( true, 'Quarantined (#404).' );\n" > "$root/tests/e2e/probe.spec.ts"
out="$(CBUILD_GATES_ROOT="$root" CBUILD_GATES_ONLY=32 CBUILD_GH="bash $gh_stub/gh.sh" CI='' bash "$tools/gates.sh" 2>&1)" || true
if ! grep -q '^Gate 32 skipped: GitHub could not be asked about #404 ' <<<"$out" || ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 32 did not say it was skipped with GitHub out of reach:"; echo "$out"; status=1
fi
code=0
out="$(CBUILD_GATES_ROOT="$root" CBUILD_GATES_ONLY=32 CBUILD_GH_RETRY_SECONDS=0 CBUILD_GH="bash $gh_stub/gh.sh" CI=true bash "$tools/gates.sh" 2>&1)" || code=$?
if [ "$code" -eq 0 ] || ! grep -q '^Gate 32: GitHub could not be asked about #404 ' <<<"$out"; then
	echo "Gates self-test: gate 32 passed under CI with GitHub out of reach."; status=1
fi
# And under CI an answer that does not come the first time is asked for again (D-1568): a stand-in that answers OPEN on
# its second call passes.
printf '#!/usr/bin/env bash\nif [ -f "%s/asked" ]; then echo OPEN; else touch "%s/asked"; exit 1; fi\n' "$gh_stub" "$gh_stub" > "$gh_stub/late.sh"
code=0
out="$(CBUILD_GATES_ROOT="$root" CBUILD_GATES_ONLY=32 CBUILD_GH_RETRY_SECONDS=0 CBUILD_GH="bash $gh_stub/late.sh" CI=true bash "$tools/gates.sh" 2>&1)" || code=$?
if [ "$code" -ne 0 ]; then
	echo "Gates self-test: gate 32 failed under CI on an answer that came the second time:"; echo "$out"; status=1
fi
count=$((count + 3))
rm -rf "$root"
# Gate 44 with a php that cannot read the decisions and says nothing, as tools/gate-decisions.php's exit 2 or a missing
# php: no fault is printed, and that must not read as a file in step (CI-6, D-2864).
root="$(mktemp -d)"
mkdir -p "$root/src" "$root/docs" "$gh_stub/bin"
printf '<?php\ndeclare( strict_types=1 );\n' > "$root/creative-skateboard-builder.php"
printf '<?php\ndeclare( strict_types=1 );\n' > "$root/uninstall.php"
printf '# Decisions\n' > "$root/docs/DECISIONS.md"
printf '#!/usr/bin/env bash\nexit 2\n' > "$gh_stub/bin/php"
chmod +x "$gh_stub/bin/php"
code=0
out="$(PATH="$gh_stub/bin:$PATH" CBUILD_GATES_ROOT="$root" CBUILD_GATES_ONLY=44 bash "$tools/gates.sh" 2>&1)" || code=$?
if [ "$code" -eq 0 ] || ! grep -q '^Gate 44: docs/DECISIONS.md could not be checked' <<<"$out"; then
	echo "Gates self-test: gate 44 passed a check of the decisions that could not run."; status=1
fi
count=$((count + 1))
# Each scanner a gate runs through php, dead as a php fatal leaves it (exit 255): the gate names itself as not checked
# and fails, and the gates after it still run, here gate 44 (ALL-I2-2, D-3367).
printf '#!/usr/bin/env bash\nexit 255\n' > "$gh_stub/bin/php"
mkdir -p "$root/src/Domain" "$root/tests"
printf '# Security\n' > "$root/docs/SECURITY.md"
for scanner in 11 13 27 31 32 57; do
	code=0
	out="$(PATH="$gh_stub/bin:$PATH" CBUILD_GATES_ROOT="$root" CBUILD_GATES_ONLY="$scanner 44" bash "$tools/gates.sh" 2>&1)" || code=$?
	if [ "$code" -eq 0 ] || ! grep -q "^Gate ${scanner}: could not be checked: php gate-[a-z-]*\.php exited 255\.$" <<<"$out" || ! grep -q '^Gate 44: ' <<<"$out"; then
		echo "Gates self-test: gate ${scanner}'s dead php did not name the gate and go on to gate 44:"; echo "$out"; status=1
	fi
	count=$((count + 1))
done
rm -f "$root/docs/SECURITY.md"
printf '#!/usr/bin/env bash\nexit 2\n' > "$gh_stub/bin/php"
# CBUILD_GATES_ONLY takes several gates, as the documents' own (docs.yml and the pre-commit hook, CI-2, D-2864): a
# snippet one of them rejects is rejected, and a gate left out of the list does not run.
printf '# Decisions\n\n## Index\n\n- [D-1 · One](#d-1)\n\n## The decisions\n\n### D-1 · One\n\n### D-1 · One again\n' > "$root/docs/DECISIONS.md"
code=0
out="$(CBUILD_GATES_ROOT="$root" CBUILD_GATES_ONLY='36 44' bash "$tools/gates.sh" 2>&1)" || code=$?
if [ "$code" -eq 0 ] || ! grep -q '^Gate 44: ' <<<"$out"; then
	echo "Gates self-test: a list of gates did not run gate 44."; status=1
fi
code=0
out="$(CBUILD_GATES_ROOT="$root" CBUILD_GATES_ONLY='36 43' bash "$tools/gates.sh" 2>&1)" || code=$?
if [ "$code" -ne 0 ]; then
	echo "Gates self-test: a list of gates ran one it does not name:"; echo "$out"; status=1
fi
count=$((count + 2))
rm -rf "$root" "$gh_stub"
# Gate 44 on the decisions one file each (D-3780): a folder in step passes, and one whose file has no index line, or
# whose index leaves a number out unlisted, fails, naming it.
decisions_root="$(mktemp -d)"
mkdir -p "$decisions_root/docs/decisions"
printf '# Decisions\n\n## Index by area\n\n### Area\n\n- [D-1 · One · 2026-12-19](decisions/D-0001.md)\n\n## Numbers not given\n\nNone.\n' > "$decisions_root/docs/DECISIONS.md"
printf -- '---\ndate: 2026-12-19\nrelease: 1.12.0\narea: "Area"\n---\n\n# D-1 · One · 2026-12-19\n\nWhy.\n' > "$decisions_root/docs/decisions/D-0001.md"
printf '# Decisions by release\n\nEach decision under the release it first shipped in, newest first, and in number order within it. `php tools/gate-decisions.php --fix docs/decisions` writes this page from each decision'"'"'s `release`, and gate 44 holds it to them; [DECISIONS.md](../DECISIONS.md) is the index by area, and says how to add a decision.\n\n## 1.12.0\n\n- [D-1 · One · 2026-12-19](D-0001.md)\n' > "$decisions_root/docs/decisions/README.md"
code=0
out="$(CBUILD_GATES_ROOT="$decisions_root" CBUILD_GATES_ONLY=44 bash "$tools/gates.sh" 2>&1)" || code=$?
if [ "$code" -ne 0 ]; then
	echo "Gates self-test: gate 44 refused a decisions folder in step:"; echo "$out"; status=1
fi
printf -- '---\ndate: 2026-12-19\nrelease: 1.12.0\narea: "Area"\n---\n\n# D-3 · Three · 2026-12-19\n\nWhy.\n' > "$decisions_root/docs/decisions/D-0003.md"
code=0
out="$(CBUILD_GATES_ROOT="$decisions_root" CBUILD_GATES_ONLY=44 bash "$tools/gates.sh" 2>&1)" || code=$?
if [ "$code" -eq 0 ] || ! grep -q '^Gate 44: docs/decisions is out of step' <<<"$out" || ! grep -q 'D-3 has no index line' <<<"$out" || ! grep -q 'not listed under `## Numbers not given`.*: D-2$' <<<"$out"; then
	echo "Gates self-test: gate 44 passed a decisions folder out of step:"; echo "$out"; status=1
fi
count=$((count + 2))
rm -rf "$decisions_root"
# Gate 46 counts lines, so its snippets are made here, not kept as fixtures 1,000 lines long (D-3467, D-3735): a spec and a
# PHP test of 1,001 lines are refused, each named; one of 1,000 lines and a fixture of 1,001 are not.
size_root="$(mktemp -d)"
mkdir -p "$size_root/tests/e2e" "$size_root/tests/Unit" "$size_root/tests/Fixtures"
seq 1001 > "$size_root/tests/e2e/long.spec.ts"
seq 1001 > "$size_root/tests/Unit/LongTest.php"
seq 1000 > "$size_root/tests/Unit/AtTheCeilingTest.php"
seq 1001 > "$size_root/tests/Fixtures/long.php"
code=0
out="$(CBUILD_GATES_ROOT="$size_root" CBUILD_GATES_ONLY=46 bash "$tools/gates.sh" 2>&1)" || code=$?
if [ "$code" -eq 0 ] || ! grep -q '^tests/e2e/long.spec.ts: 1001 lines, over 1000$' <<<"$out" || ! grep -q '^tests/Unit/LongTest.php: 1001 lines' <<<"$out"; then
	echo "Gates self-test: gate 46 did not refuse a test file over 1,000 lines:"; echo "$out"; status=1
fi
if grep -qE 'AtTheCeilingTest|Fixtures' <<<"$out"; then
	echo "Gates self-test: gate 46 refused a test of 1,000 lines or a fixture:"; echo "$out"; status=1
fi
count=$((count + 2))
rm -rf "$size_root"
# The runs that measure the domain, and the benchmark, must fail when there is nothing for them to measure (D-062).
empty="$(mktemp -d)"
for run in analyse-domain infection coverage; do
	if CBUILD_DOMAIN_DIR="$empty" bash "$tools/$run.sh" > /dev/null 2>&1; then
		echo "Gates self-test: tools/$run.sh passed with no domain to measure."; status=1
	fi
	count=$((count + 1))
done
if CBUILD_TESTS_DIR="$empty" bash "$tools/benchmark.sh" > /dev/null 2>&1; then
	echo "Gates self-test: tools/benchmark.sh passed with no benchmark to run."; status=1
fi
count=$((count + 1))
rmdir "$empty"
# The mutation run with Infection stood in for (D-064). A run that mutates nothing in the domain writes no report and
# must pass, whatever an earlier run left behind; a report with a static-analysis kill off the list must fail.
stub="$(mktemp -d)"
printf '#!/usr/bin/env bash\nexit 0\n' > "$stub/nothing.sh"
# The coverage run's stand-in counts its runs; the coverage folder is the stub's, so no case touches tmp/ (D-3738).
printf '#!/usr/bin/env bash\necho run >> "$CBUILD_STUB_COVER"\n' > "$stub/cover.sh"
export CBUILD_INFECTION_COVER="bash $stub/cover.sh" CBUILD_STUB_COVER="$stub/cover.txt" CBUILD_INFECTION_COVERAGE="$stub/coverage"
printf '#!/usr/bin/env bash\ncase "$*" in *infection-domain*) cp "$CBUILD_STUB_REPORT" "$CBUILD_INFECTION_REPORT" ;; esac\n' > "$stub/writes.sh"
unlisted='{"stats":{},"killedByStaticAnalysis":[{"mutator":{"mutatorName":"CastInt","originalFilePath":"src/Domain/Probe.php","originalStartLine":1}}]}'
printf '%s' "$unlisted" > "$stub/stale.json"
printf '%s' "$unlisted" > "$stub/unlisted.json"
printf '{"stats":{},"killedByStaticAnalysis":[]}' > "$stub/clean.json"
if ! CBUILD_INFECTION="bash $stub/nothing.sh" CBUILD_INFECTION_REPORT="$stub/stale.json" bash "$tools/infection.sh" > /dev/null 2>&1; then
	echo "Gates self-test: tools/infection.sh failed a run that mutated nothing in the domain."; status=1
fi
if [ -f "$stub/stale.json" ]; then
	echo "Gates self-test: tools/infection.sh left an earlier run's report in place."; status=1
fi
if ! CBUILD_INFECTION="bash $stub/writes.sh" CBUILD_STUB_REPORT="$stub/clean.json" CBUILD_INFECTION_REPORT="$stub/report.json" bash "$tools/infection.sh" > /dev/null 2>&1; then
	echo "Gates self-test: tools/infection.sh failed a report with no static-analysis kill."; status=1
fi
if CBUILD_INFECTION="bash $stub/writes.sh" CBUILD_STUB_REPORT="$stub/unlisted.json" CBUILD_INFECTION_REPORT="$stub/report.json" bash "$tools/infection.sh" > /dev/null 2>&1; then
	echo "Gates self-test: tools/infection.sh passed a static-analysis kill that is not on the list."; status=1
fi
count=$((count + 3))
# Both runs mutate the lines no unit test runs, so an untested line counts against the floor (D-2140).
printf '#!/usr/bin/env bash\nprintf "%%s\\n" "$*" >> "$CBUILD_STUB_ARGS"\n' > "$stub/args.sh"
CBUILD_INFECTION="bash $stub/args.sh" CBUILD_STUB_ARGS="$stub/args.txt" CBUILD_INFECTION_REPORT="$stub/none.json" bash "$tools/infection.sh" > /dev/null 2>&1 || true
if [ "$(grep -c -- '--with-uncovered' "$stub/args.txt" 2> /dev/null)" != 2 ]; then
	echo "Gates self-test: tools/infection.sh ran Infection without --with-uncovered."; status=1
fi
count=$((count + 1))
# One coverage run serves both configurations: each Infection run takes the shared folder and skips its own initial
# tests, and a second run on the same tree makes no coverage again, while a folder made from another tree is made anew.
if [ "$(grep -c -- "--skip-initial-tests.*--coverage=$stub/coverage\|--coverage=$stub/coverage.*--skip-initial-tests" "$stub/args.txt" 2> /dev/null)" != 2 ]; then
	echo "Gates self-test: tools/infection.sh did not give both Infection runs the shared coverage with --skip-initial-tests."; status=1
fi
cover_runs() { if [ -f "$stub/cover.txt" ]; then wc -l < "$stub/cover.txt" | tr -d ' '; else echo 0; fi; }
if [ "$(cover_runs)" != 1 ]; then
	echo "Gates self-test: tools/infection.sh did not make the coverage once for both configurations."; status=1
fi
CBUILD_INFECTION="bash $stub/args.sh" CBUILD_STUB_ARGS="$stub/args.txt" CBUILD_INFECTION_REPORT="$stub/none.json" bash "$tools/infection.sh" > /dev/null 2>&1 || true
if [ "$(cover_runs)" != 1 ]; then
	echo "Gates self-test: tools/infection.sh made the coverage again for a tree it was made from."; status=1
fi
printf 'another tree\n' > "$stub/coverage/tree.key"
CBUILD_INFECTION="bash $stub/args.sh" CBUILD_STUB_ARGS="$stub/args.txt" CBUILD_INFECTION_REPORT="$stub/none.json" bash "$tools/infection.sh" > /dev/null 2>&1 || true
if [ "$(cover_runs)" != 2 ]; then
	echo "Gates self-test: tools/infection.sh used a coverage report made from another tree."; status=1
fi
# The same tree with another extension loaded (D-3991): a php that names one more module.
mkdir -p "$stub/php-bin"
printf '#!/usr/bin/env bash\nif [ "$1" = -m ]; then %q -m; echo probe_extension; else exec %q "$@"; fi\n' "$(command -v php)" "$(command -v php)" > "$stub/php-bin/php"
chmod +x "$stub/php-bin/php"
PATH="$stub/php-bin:$PATH" CBUILD_INFECTION="bash $stub/args.sh" CBUILD_STUB_ARGS="$stub/args.txt" CBUILD_INFECTION_REPORT="$stub/none.json" bash "$tools/infection.sh" > /dev/null 2>&1 || true
if [ "$(cover_runs)" != 3 ]; then
	echo "Gates self-test: tools/infection.sh used a coverage report made with other PHP extensions loaded."; status=1
fi
count=$((count + 4))
unset CBUILD_INFECTION_COVER CBUILD_STUB_COVER CBUILD_INFECTION_COVERAGE
rm -rf "$stub"
# Gate 30 reads commits, not files (D-922), so its snippets are commits in a throwaway repository: a lane's commit
# carrying a .mo is refused, by its subject; the i18n: commit carrying the same, a commit of the .po alone, a merge, and
# a commit up to the floor are not.
# A hook's git variables would point it at the checkout that runs it, not at the throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
i18n_repo="$(mktemp -d)"
(
	cd "$i18n_repo"
	git init -q -b main .
	git config user.email selftest@example.com
	git config user.name selftest
	git config commit.gpgsign false
	mkdir -p languages
	printf '<?php\ndeclare( strict_types=1 );\n' > creative-skateboard-builder.php
	printf '<?php\ndeclare( strict_types=1 );\n' > uninstall.php
	echo po > languages/fr.po
	git add -A && git commit -qm base
	echo old > languages/fr.mo
	git add -A && git commit -qm "Before the rule: a .mo by hand"
	git rev-parse HEAD > ../"$(basename "$i18n_repo")-floor"
	git switch -qc lane
	echo po2 > languages/fr.po
	git commit -qam "Lane: the .po alone"
	git switch -qc side main
	echo side > side.txt
	git add -A && git commit -qm "Side"
	git switch -q lane
	git merge -q --no-edit side
	echo new > languages/fr.mo
	git commit -qam "i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes"
) > /dev/null 2>&1
i18n_floor="$(cat "${i18n_repo}-floor")"
gate30() { CBUILD_GATES_ROOT="$i18n_repo" CBUILD_GATES_ONLY=30 CBUILD_I18N_BASE=main CBUILD_I18N_FLOOR="$i18n_floor" bash "$tools/gates.sh" 2>&1 || true; }
out="$(gate30)"
if grep -q '^Gate 30' <<<"$out" || ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 30 rejected the .po alone, a merge, the floor's commit or the i18n: commit:"; echo "$out"; status=1
fi
git -C "$i18n_repo" -c user.email=selftest@example.com -c user.name=selftest -c commit.gpgsign=false commit -q --allow-empty -m "Lane: an empty commit" > /dev/null 2>&1
echo lane > "$i18n_repo/languages/fr.mo"
git -C "$i18n_repo" -c user.email=selftest@example.com -c user.name=selftest -c commit.gpgsign=false commit -qam "Lane: the words, with the .mo" > /dev/null 2>&1
out="$(gate30)"
if ! grep -q '^Gate 30: ' <<<"$out" || ! grep -q 'Lane: the words, with the .mo: languages/fr.mo' <<<"$out"; then
	echo "Gates self-test: gate 30 did not reject a lane commit carrying a .mo."; echo "$out"; status=1
fi
out="$(CBUILD_GATES_ROOT="$i18n_repo" CBUILD_GATES_ONLY=30 CBUILD_I18N_BASE=no-such-ref bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gate 30 skipped: no-such-ref' <<<"$out"; then
	echo "Gates self-test: gate 30 did not say it was skipped with no base to read against."; status=1
fi
count=$((count + 3))
rm -rf "$i18n_repo" "${i18n_repo}-floor"
# --- Lane T's gates (50 to 53), the 1.11.0 audit ---
# Gate 50 reads a repository's tags (the 1.11.0 audit's S-1, D-3600): v1.0.0, then a commit that adds a repository with
# `$wpdb` and a log call, and a front file. A walk of 1.1.0 that says the diff adds neither, touches src/Repository in
# no file, changes nothing in src/Repository and added two files is refused, each claim named; one that says what the
# diff does passes; one whose base is no tag here is a check that did not run.
walk_repo="$(mktemp -d)"
(
	cd "$walk_repo"
	git init -q -b main
	git config user.email selftest@example.com && git config user.name selftest && git config commit.gpgsign false && git config tag.gpgsign false
	mkdir -p src/Repository src/Front src/Domain docs
	printf '<?php\ndeclare( strict_types=1 );\n' > creative-skateboard-builder.php
	printf '<?php\n' > src/Front/Old.php
	git add -A && git commit -qm "1.0.0" && git tag v1.0.0
	printf '<?php\nglobal $wpdb;\n$wpdb->query( "SELECT 1" );\n$this->logger->log( "warning", "Said." );\n' > src/Repository/Lock.php
	printf '<?php\n' > src/Front/New.php
	printf '<?php\n' > src/Domain/Rule.php
	git add -A && git commit -qm "1.1.0"
) > /dev/null 2>&1
gate50() { CBUILD_GATES_ROOT="$walk_repo" CBUILD_GATES_ONLY=50 bash "$tools/gates.sh" 2>&1 || true; }
printf -- '- **v1.1.0:** No SQL: the diff since v1.0.0 adds no `$wpdb` to `src/`, touches `src/Repository` and `src/Install` only in `Install/Other.php`, and adds no logger call to `src/`.\n- **v1.1.0:** The diff since v1.0.0 changes nothing in `src/Repository/` or `src/Install/`. Each of the 3 files added to `src/` outside the domain since v1.0.0 has the guard.\n' > "$walk_repo/docs/SECURITY.md"
out="$(gate50)"
for said in 'adds no `$wpdb`, and it adds one in src/Repository/Lock.php' 'only in Install/Other.php, and it changes src/Repository/Lock.php' 'adds no logger call, and it adds one in src/Repository/Lock.php' 'changes nothing in `src/Repository/` or `src/Install/`, and it changes src/Repository/Lock.php' 'says 3 files were added to src/ outside the domain, and the diff adds 2'; do
	if ! grep -q '^Gate 50: ' <<<"$out" || ! grep -qF -- "$said" <<<"$out"; then
		echo "Gates self-test: gate 50 did not refuse a walk claim the diff shows false ($said):"; echo "$out"; status=1
	fi
done
printf -- '- **v1.1.0:** The diff since v1.0.0 adds no `wp_remote_` to `src/`, touches `src/Repository` and `src/Install` only in `Repository/Lock.php`, and changes nothing in `src/Install/`. Each of the 2 files added to `src/` outside the domain since v1.0.0 has the guard.\n' > "$walk_repo/docs/SECURITY.md"
out="$(gate50)"
if ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 50 refused a walk that says what the diff does:"; echo "$out"; status=1
fi
printf -- '- **v1.1.0:** The diff since v0.9.0 adds no `$wpdb` to `src/`.\n' > "$walk_repo/docs/SECURITY.md"
out="$(gate50)"
if ! grep -q '^Gate 50: could not be checked' <<<"$out"; then
	echo "Gates self-test: gate 50 passed a walk whose base is no tag here:"; echo "$out"; status=1
fi
count=$((count + 7))
rm -rf "$walk_repo"

# Gate 50 counts log lines as the diff shows them (the 1.11.0 audit's NF-1, D-3640): v1.10.0, then a commit that adds a
# log through RouteGuard::failed() and a `->log(` call, and moves 1.10.0's log line to another file. From 1.11.0 a walk
# that says how many log lines are added is held to the added lines that log, a moved line not counted, its base the
# diff it names or the walk line above it; "adds no logger call" sees RouteGuard::failed() too. 1.10.0's line, before
# the rule, is not held.
count_repo="$(mktemp -d)"
(
	cd "$count_repo"
	git init -q -b main
	git config user.email selftest@example.com && git config user.name selftest && git config commit.gpgsign false && git config tag.gpgsign false
	mkdir -p src/Front src/Service docs
	printf '<?php\ndeclare( strict_types=1 );\n' > creative-skateboard-builder.php
	printf '<?php\n\t\t$this->logger->log( "warning", "Kept." );\n' > src/Front/Old.php
	git add -A && git commit -qm "1.10.0" && git tag v1.10.0
	git rm -q src/Front/Old.php && mkdir -p src/Front
	printf '<?php\n\t$this->logger->log( "warning", "Kept." );\n' > src/Service/Moved.php
	printf '<?php\nRouteGuard::failed( $logger, '"'"'graphic_form_'"'"', '"'"'Said.'"'"', $failure );\n' > src/Front/Form.php
	printf '<?php\n$this->logger->log( "warning", "Stopped." );\n' > src/Service/Billed.php
	git add -A && git commit -qm "1.11.0"
) > /dev/null 2>&1
gate50() { CBUILD_GATES_ROOT="$count_repo" CBUILD_GATES_ONLY=50 bash "$tools/gates.sh" 2>&1 || true; }
printf -- '- **v1.10.0:** Seven log lines are added.\n- **v1.11.0:** One log line is added, with no personal data in it.\n\n- **v1.11.0:** The diff since v1.10.0 adds no logger call to `src/`, and no log line is added.\n' > "$count_repo/docs/SECURITY.md"
out="$(gate50)"
for said in 'SECURITY.md:2: v1.11.0 says one log line is added, and the diff since v1.10.0 adds 2: src/Front/Form.php, src/Service/Billed.php' 'SECURITY.md:4: v1.11.0 says the diff adds no logger call, and it adds one in src/Front/Form.php' 'SECURITY.md:4: v1.11.0 says no log line is added, and the diff since v1.10.0 adds 2'; do
	if ! grep -q '^Gate 50: ' <<<"$out" || ! grep -qF -- "$said" <<<"$out"; then
		echo "Gates self-test: gate 50 did not count the log lines the diff adds ($said):"; echo "$out"; status=1
	fi
done
if [ -n "$(grep -E 'v1\.10\.0 says|Moved\.php' <<<"$out" || true)" ]; then
	echo "Gates self-test: gate 50 held a walk before 1.11.0 to its count, or counted a moved log line:"; echo "$out"; status=1
fi
printf -- '- **v1.10.0:** Seven log lines are added.\n- **v1.11.0:** Two log lines are added, with no personal data in them.\n' > "$count_repo/docs/SECURITY.md"
out="$(gate50)"
if ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 50 refused a walk that counts the log lines the diff adds:"; echo "$out"; status=1
fi
count=$((count + 5))
rm -rf "$count_repo"

# Gate 51 (the 1.11.0 audit's S-2, D-3601): a class that logs with no Log row naming it is refused, by its file; an
# Export that leaves out where the archive stops is refused; a document that names both passes.
logs_root="$(mktemp -d)"
mkdir -p "$logs_root/src/Service" "$logs_root/src/Adapter" "$logs_root/docs"
printf '<?php\n$this->logger->log( "warning", "Said." );\n' > "$logs_root/src/Service/Talks.php"
printf '<?php\n$this->logger?->hourly( "key", "error", "Said." );\n' > "$logs_root/src/Service/Quiet.php"
printf '<?php\nwc_get_logger()->log( $level, $message );\n' > "$logs_root/src/Adapter/WooCommerceLogger.php"
printf '<?php\nfinal class BilledGraphics {\n\tpublic const int PAGE = 10;\n\tpublic const int PAGES = 100;\n\tpublic function files() { $this->logger->log( "warning", "Stopped." ); }\n}\n' > "$logs_root/src/Service/BilledGraphics.php"
printf -- '- **Export.** Each graphic is listed.\n\n| Log | Source | Something. Written by `Service\\Quiet` and `BilledGraphics`. | No |\n' > "$logs_root/docs/PRIVACY.md"
out="$(CBUILD_GATES_ROOT="$logs_root" CBUILD_GATES_ONLY=51 bash "$tools/gates.sh" 2>&1 || true)"
unlisted='src/Service/Talks.php: writes to the log, and no Log row of docs/PRIVACY.md names `Talks`'
if ! grep -q '^Gate 51: ' <<<"$out" || ! grep -qF -- "$unlisted" <<<"$out" || ! grep -qF 'does not say the archive stops at 1,000 orders' <<<"$out" || [ -n "$(grep -E 'Quiet|WooCommerceLogger' <<<"$out" || true)" ]; then
	echo "Gates self-test: gate 51 did not refuse a class that logs with no Log row and an Export with no cap, alone:"; echo "$out"; status=1
fi
printf -- '- **Export.** The archive stops at 1,000 orders.\n\n| Log | Source | Something. Written by `Service\\Quiet`, `Talks` and `BilledGraphics`. | No |\n' > "$logs_root/docs/PRIVACY.md"
out="$(CBUILD_GATES_ROOT="$logs_root" CBUILD_GATES_ONLY=51 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 51 refused a document that lists every log line:"; echo "$out"; status=1
fi
count=$((count + 3))
# A class that logs through RouteGuard::failed() or ::around() is held to a Log row naming it or its mark, though a row
# names RouteGuard, which writes the line (the 1.11.0 audit's NF-1, D-3640).
mkdir -p "$logs_root/src/Rest" "$logs_root/src/Front"
printf '<?php\nfinal class RouteGuard {\n\tpublic static function failed() { $logger?->hourly( $mark, "error", $said ); }\n}\n' > "$logs_root/src/Rest/RouteGuard.php"
printf '<?php\nRouteGuard::failed( $logger, '"'"'graphic_form_'"'"', '"'"'The form could not answer.'"'"', $failure );\n' > "$logs_root/src/Front/FormAnswer.php"
printf '<?php\nreturn RouteGuard::around( $callback, $logger, '"'"'graphic_route_'"'"', '"'"'The route could not answer.'"'"' );\n' > "$logs_root/src/Rest/Guard.php"
printf -- '- **Export.** The archive stops at 1,000 orders.\n\n| Log | Source | Something (`graphic_route_<hash>`). Written by `Service\\Quiet`, `Talks`, `BilledGraphics` and `Rest\\RouteGuard`. | No |\n' > "$logs_root/docs/PRIVACY.md"
out="$(CBUILD_GATES_ROOT="$logs_root" CBUILD_GATES_ONLY=51 bash "$tools/gates.sh" 2>&1 || true)"
unlisted='src/Front/FormAnswer.php: logs through RouteGuard by the mark `graphic_form_`, and no Log row of docs/PRIVACY.md names `FormAnswer` or the mark'
if ! grep -q '^Gate 51: ' <<<"$out" || ! grep -qF -- "$unlisted" <<<"$out" || [ -n "$(grep -E 'Guard\.php' <<<"$out" || true)" ]; then
	echo "Gates self-test: gate 51 did not refuse a class that logs through RouteGuard with no row naming it or its mark, alone:"; echo "$out"; status=1
fi
printf -- '- **Export.** The archive stops at 1,000 orders.\n\n| Log | Source | Something (`graphic_route_<hash>`, `graphic_form_<hash>`). Written by `Service\\Quiet`, `Talks`, `BilledGraphics` and `Rest\\RouteGuard`. | No |\n' > "$logs_root/docs/PRIVACY.md"
out="$(CBUILD_GATES_ROOT="$logs_root" CBUILD_GATES_ONLY=51 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 51 refused a document naming every mark RouteGuard logs by:"; echo "$out"; status=1
fi
count=$((count + 2))
# A file that logs through RouteGuard twice is held to a row for each mark, not the first alone (the 1.11.0 audit 2's
# N2-5, D-3664): the second call's mark, named by no row, is refused.
printf '<?php\nRouteGuard::failed( $logger, '"'"'graphic_form_'"'"', '"'"'The form could not answer.'"'"', $failure );\nRouteGuard::failed( $logger, '"'"'graphic_proof_'"'"', '"'"'The proof could not answer.'"'"', $failure );\n' > "$logs_root/src/Front/FormAnswer.php"
out="$(CBUILD_GATES_ROOT="$logs_root" CBUILD_GATES_ONLY=51 bash "$tools/gates.sh" 2>&1 || true)"
unlisted='src/Front/FormAnswer.php: logs through RouteGuard by the mark `graphic_proof_`, and no Log row of docs/PRIVACY.md names `FormAnswer` or the mark'
if ! grep -q '^Gate 51: ' <<<"$out" || ! grep -qF -- "$unlisted" <<<"$out" || [ -n "$(grep -F 'graphic_form_' <<<"$out" || true)" ]; then
	echo "Gates self-test: gate 51 did not refuse a second RouteGuard call whose mark no row names, alone:"; echo "$out"; status=1
fi
count=$((count + 1))
rm -rf "$logs_root"

# Gate 52 (the 1.11.0 audit's P-1, D-3606): a 1.11.0 section with the server's budgets alone is refused, each missing
# part named; 1.10.0's section, before the rule, is not; a whole 1.11.0 section passes.
bench_root="$(mktemp -d)"
mkdir -p "$bench_root/docs"
printf '<?php\ndefine( '"'"'CBUILD_VERSION'"'"', '"'"'1.11.0'"'"' );\n' > "$bench_root/creative-skateboard-builder.php"
printf '# Changelog\n\n## [1.10.0] - 2026-12-14\n' > "$bench_root/CHANGELOG.md"
printf '# Benchmarks\n\n## v1.10.0\n\nA table.\n\n## v1.11.0\n\n### The server'"'"'s budgets\n\nA table.\n' > "$bench_root/docs/BENCHMARK.md"
out="$(CBUILD_GATES_ROOT="$bench_root" CBUILD_GATES_ONLY=52 bash "$tools/gates.sh" 2>&1 || true)"
for said in "v1.11.0 has no \"### The builder's files\"" 'v1.11.0 has no "### Lighthouse on the builder page"' 'v1.11.0 has no "### With Redis"'; do
	if ! grep -q '^Gate 52: ' <<<"$out" || ! grep -qF -- "$said" <<<"$out"; then
		echo "Gates self-test: gate 52 did not refuse a release's section without its measures ($said):"; echo "$out"; status=1
	fi
done
if grep -qF 'v1.10.0' <<<"$out"; then
	echo "Gates self-test: gate 52 held a section from before 1.11.0:"; echo "$out"; status=1
fi
# A Lighthouse table without its SEO score is refused (the 1.11.0 audit's NF-4, D-3643).
printf '# Benchmarks\n\n## v1.11.0\n\n### The builder'"'"'s files\n\n### Lighthouse on the builder page\n\n| Page | LCP | TBT | CLS | Held to |\n| --- | --- | --- | --- | --- |\n\n### With Redis\n\n## v1.10.0\n' > "$bench_root/docs/BENCHMARK.md"
out="$(CBUILD_GATES_ROOT="$bench_root" CBUILD_GATES_ONLY=52 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gate 52: ' <<<"$out" || ! grep -qF 'v1.11.0'"'"'s Lighthouse table has no SEO column' <<<"$out"; then
	echo "Gates self-test: gate 52 did not refuse a Lighthouse table without its SEO score:"; echo "$out"; status=1
fi
printf '# Benchmarks\n\n## v1.11.0\n\n### The builder'"'"'s files\n\n### Lighthouse on the builder page\n\n| Page | LCP | TBT | CLS | SEO | Held to |\n| --- | --- | --- | --- | --- | --- |\n\n### With Redis\n\n## v1.10.0\n' > "$bench_root/docs/BENCHMARK.md"
out="$(CBUILD_GATES_ROOT="$bench_root" CBUILD_GATES_ONLY=52 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 52 refused a whole section:"; echo "$out"; status=1
fi
count=$((count + 6))
rm -rf "$bench_root"

# Gate 55 (D-3991): a template's string with no entry in the translation is refused, named; a fuzzy one too; and
# translated, in a script, a context and a plural as well, it passes.
strings_root="$(mktemp -d)"
mkdir -p "$strings_root/templates" "$strings_root/languages" "$strings_root/assets/src/builder"
printf "<?php\necho esc_html__( 'Words with no French', 'creative-skateboard-builder' );\n" > "$strings_root/templates/probe.php"
printf 'msgid ""\nmsgstr ""\n"Plural-Forms: nplurals=2; plural=(n > 1);\\n"\n' > "$strings_root/languages/creative-skateboard-builder-fr_CA.po"
out="$(CBUILD_GATES_ROOT="$strings_root" CBUILD_GATES_ONLY=55 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gate 55: ' <<<"$out" || ! grep -qF '"Words with no French" has no entry, given at templates/probe.php:2' <<<"$out"; then
	echo "Gates self-test: gate 55 did not refuse a string with no translation:"; echo "$out"; status=1
fi
printf '\n#, fuzzy\nmsgid "Words with no French"\nmsgstr "Des mots"\n' >> "$strings_root/languages/creative-skateboard-builder-fr_CA.po"
out="$(CBUILD_GATES_ROOT="$strings_root" CBUILD_GATES_ONLY=55 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -qF '"Words with no French" is fuzzy' <<<"$out"; then
	echo "Gates self-test: gate 55 did not refuse a fuzzy translation:"; echo "$out"; status=1
fi
printf "import { _n, _x } from '@wordpress/i18n';\nexport const a = _x( 'Deck', 'part', 'creative-skateboard-builder' );\nexport const b = ( n: number ) => _n(\n\t'%%s wheel',\n\t'%%s wheels',\n\tn,\n\t'creative-skateboard-builder'\n);\n" > "$strings_root/assets/src/builder/probe.ts"
printf 'msgid ""\nmsgstr ""\n"Plural-Forms: nplurals=2; plural=(n > 1);\\n"\n\nmsgid "Words with no French"\nmsgstr "Des mots"\n\nmsgctxt "part"\nmsgid "Deck"\nmsgstr "Planche"\n\nmsgid "%%s wheel"\nmsgid_plural "%%s wheels"\nmsgstr[0] "%%s roue"\nmsgstr[1] ""\n' > "$strings_root/languages/creative-skateboard-builder-fr_CA.po"
out="$(CBUILD_GATES_ROOT="$strings_root" CBUILD_GATES_ONLY=55 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -qF '"%s wheel" is not translated in every form, given at assets/src/builder/probe.ts:3' <<<"$out"; then
	echo "Gates self-test: gate 55 did not read a script's plural:"; echo "$out"; status=1
fi
if grep -qF '"Deck"' <<<"$out"; then
	echo "Gates self-test: gate 55 did not read a script's context:"; echo "$out"; status=1
fi
sed -i.bak 's/^msgstr\[1\] ""$/msgstr[1] "%s roues"/' "$strings_root/languages/creative-skateboard-builder-fr_CA.po"
out="$(CBUILD_GATES_ROOT="$strings_root" CBUILD_GATES_ONLY=55 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 55 refused strings each translated:"; echo "$out"; status=1
fi
count=$((count + 4))
rm -rf "$strings_root"

# Gate 57 (#447, D-4280): an item a Deprecated section names, still declared with no @deprecated, is refused, named; a
# name after "home" is where it went and an item gone from src/ is history; tagged, it passes; and a member
# docs/HOOKS.md makes public is refused until it calls _deprecated_function().
deprecated_root="$(mktemp -d)"
mkdir -p "$deprecated_root/src/Front" "$deprecated_root/changelog.d" "$deprecated_root/docs"
printf '<?php\ndeclare( strict_types=1 );\nfinal class Probe {\n\t/**\n\t * Old.\n\t */\n\tpublic function gone(): void {}\n}\n' > "$deprecated_root/src/Front/Probe.php"
printf '### Deprecated\n\n- `Front\\Probe::gone()` waits, and `Front\\Gone` went; its home is `Front\\Home`.\n' > "$deprecated_root/changelog.d/probe.md"
out="$(CBUILD_GATES_ROOT="$deprecated_root" CBUILD_GATES_ONLY=57 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gate 57: ' <<<"$out" || ! grep -qF "Front\\Probe::gone(), named in changelog.d/probe.md's Deprecated, has no @deprecated" <<<"$out"; then
	echo "Gates self-test: gate 57 did not refuse a deprecated item with no tag:"; echo "$out"; status=1
fi
if grep -qF 'Front\Home' <<<"$out"; then
	echo "Gates self-test: gate 57 held an item's home as deprecated:"; echo "$out"; status=1
fi
perl -pi -e 's/^\t \* Old\.$/\t * Old.\n\t *\n\t * \@deprecated 1.16.0 Use `Front\\Home`./' "$deprecated_root/src/Front/Probe.php"
out="$(CBUILD_GATES_ROOT="$deprecated_root" CBUILD_GATES_ONLY=57 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 57 refused a deprecated item with its tag:"; echo "$out"; status=1
fi
printf '| `Probe::gone()` | 1.0.0 | A public method. |\n' > "$deprecated_root/docs/HOOKS.md"
out="$(CBUILD_GATES_ROOT="$deprecated_root" CBUILD_GATES_ONLY=57 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -qF 'Front\Probe::gone() is public (docs/HOOKS.md) and does not call _deprecated_function()' <<<"$out"; then
	echo "Gates self-test: gate 57 did not refuse a public deprecated method with no notice:"; echo "$out"; status=1
fi
perl -pi -e 's/public function gone\(\): void \{\}/public function gone(): void {\n\t\t_deprecated_function( __METHOD__, "1.16.0" );\n\t}/' "$deprecated_root/src/Front/Probe.php"
out="$(CBUILD_GATES_ROOT="$deprecated_root" CBUILD_GATES_ONLY=57 bash "$tools/gates.sh" 2>&1 || true)"
if ! grep -q '^Gates: clean.$' <<<"$out"; then
	echo "Gates self-test: gate 57 refused a public deprecated method that says so:"; echo "$out"; status=1
fi
count=$((count + 4))
rm -rf "$deprecated_root"

if [ "$status" -eq 0 ]; then echo "Gates self-test: ${count} snippets, each rejected by its gate (and the clean one passed)."; fi
exit "$status"
