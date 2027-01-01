#!/usr/bin/env bash
# .githooks/pre-commit's readers of a staged doc (D-921, D-1031), in a throwaway worktree of this commit that shares
# this checkout's vendor/ and node_modules/:
# - M15's break (d49f4179): a class row in a table of docs/HOOKS.md that Options::cssClasses() does not hold, staged,
#   is refused, naming OptionsTest;
# - a doc no test reads (docs/SETTINGS.md), staged, runs no reader and is let through;
# - a changelog fragment runs the changelog's own check, and one under a heading Keep a Changelog does not name is refused;
# - a staged Markdown file runs the gates that read a document, and one that breaks them is refused (CI-2, D-2864);
# - a staged integration test that reads a variable it never set is refused by the tests' analysis (gate 56, D-4020).
# Skipped, saying so, where the hook's own tools are not installed on a developer's machine (D-1041). Under CI it fails
# instead: the static job installs npm's packages as well as Composer's since D-1477, so a missing tool there is a
# broken install, not a machine without the hook's tools (D-1566).
set -euo pipefail
# A hook's git variables would point its worktree commands at the index of the commit being made (D-1048, D-1553).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
cd "$(dirname "$0")/.."
here="$PWD"
for tool in node_modules/.bin/prettier node_modules/.bin/markdownlint-cli2 vendor/bin/phpunit; do
	if [ ! -x "$tool" ]; then
		if [ -n "${CI:-}" ]; then
			echo "FAILED: pre-commit-selftest: $tool is not installed, and under CI every tool the hook runs is (D-1566)."
			exit 1
		fi
		echo "pre-commit-selftest: $tool is not installed; skipped (D-1041)."
		exit 0
	fi
done
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; sed 's/^/    hook: /' "$tree.out" | tail -n 8; fi
}
tree="$(mktemp -d)/tree"
# The worktree holds this checkout as it stands, its changes and new files too, as a commit no ref names: its tests
# are read against the src/ the shared vendor/ loads, which is this checkout's. At HEAD alone, a change that removed a
# member read HEAD's tests against the changed src/, and a file it added was missing (D-4281).
index="$(mktemp)"
cp "$(git rev-parse --git-path index)" "$index"
GIT_INDEX_FILE="$index" git add -A
# The commit is the script's own, never kept: it names its own author, as a runner with no identity refuses one.
as_it_stands="$(GIT_AUTHOR_NAME=selftest GIT_AUTHOR_EMAIL=selftest@example.com GIT_COMMITTER_NAME=selftest \
	GIT_COMMITTER_EMAIL=selftest@example.com git commit-tree "$(GIT_INDEX_FILE="$index" git write-tree)" -p HEAD -m 'pre-commit-selftest: the checkout as it stands')"
rm -f "$index"
git worktree add -q --detach "$tree" "$as_it_stands"
trap 'git -C "$here" worktree remove --force "$tree" > /dev/null 2>&1 || true' EXIT
ln -s "$here/vendor" "$tree/vendor"
ln -s "$here/node_modules" "$tree/node_modules"
# PHPUnit 9.6, which the tests' analysis reads, installed here first and shared as vendor/ is (D-4020).
bash "$here/tools/integration-install.sh" > /dev/null 2>&1
mkdir -p "$tree/tools/integration"
ln -s "$here/tools/integration/vendor" "$tree/tools/integration/vendor"

hook() { # runs this checkout's hook on what is staged in the worktree; echoes its exit code
	# Copied each time: a reset puts the worktree's own copy back to the commit's.
	cp "$here/.githooks/pre-commit" "$tree/.githooks/pre-commit"
	cp "$here/tools/gates.sh" "$here/tools/plugin-version.sh" "$here/tools/js-scope.sh" "$tree/tools/"
	# And the gates' scanners, as gates.sh runs them by name: one this checkout adds, not yet in HEAD, was missing from
	# the worktree, and its gate said it could not be checked (gate 50, D-3600).
	cp "$here"/tools/gate-*.php "$here/tools/decisions-lib.php" "$here/tools/i18n-strings.php" "$here/tools/i18n-lib.php" "$tree/tools/"
	# And the tests' analysis (gate 56, D-4020), with its configs.
	cp "$here/tools/integration-install.sh" "$tree/tools/"
	cp "$here"/tools/phpstan/analyse*.sh "$here"/tools/phpstan/tests-* "$tree/tools/phpstan/"
	cp "$here"/phpstan-tests*.neon "$tree/"
	set +e
	( cd "$tree" && unset CBUILD_PRE_COMMIT_READERS && bash .githooks/pre-commit ) > "$tree.out" 2>&1
	echo $?
	set -e
}
reset() { git -C "$tree" reset -q --hard; git -C "$tree" clean -qfd -e vendor -e node_modules; }

# M15's break: a class HOOKS.md promises a theme that the API's list does not hold.
python3 - "$tree/docs/HOOKS.md" << 'EOF'
import re, sys
p = sys.argv[1]
s = open(p).read()
m = re.search(r'^\| Class \|.*\n\|[- |]+\|\n', s, re.M)
s = s[:m.end()] + '| `cbuild-not-a-class` | 1.6.0 | A class the API does not list. |\n' + s[m.end():]
open(p, 'w').write(s)
EOF
git -C "$tree" add docs/HOOKS.md
# shellcheck disable=SC2034 # read by check's eval.
code="$(hook)"
check "a HOOKS.md row OptionsTest refuses stops the commit" '[ "$code" != 0 ]'
check "it names OptionsTest and says why it ran" 'grep -q "OptionsTest" "$tree.out" && grep -q "failed on the staged docs (D-921)" "$tree.out"'
# F1 (D-1520): the reader's own reason reaches the hook's output, not Composer's "returned with error code 1" alone.
check "it shows PHPUnit's own failure" 'grep -q "FAILURES!" "$tree.out" && grep -q "OptionsTest.php:[0-9]" "$tree.out"'
reset

# A doc no test reads.
# Gate 55 (D-3991): a staged template whose new string has no French stops the commit, naming the string; the same
# string translated in the .po lets it through.
mkdir -p "$tree/templates/probe"
printf "<?php\necho esc_html__( 'A sentence with no French yet.', 'creative-skateboard-builder' );\n" > "$tree/templates/probe/probe.php"
git -C "$tree" add templates/probe/probe.php
code="$(hook)"
check "a staged template with an untranslated string stops the commit (D-3991)" '[ "$code" != 0 ] && grep -qF "\"A sentence with no French yet.\" has no entry, given at templates/probe/probe.php:2" "$tree.out"'
printf '\nmsgid "A sentence with no French yet."\nmsgstr "Une phrase sans français."\n' >> "$tree/languages/creative-skateboard-builder-fr_CA.po"
git -C "$tree" add languages/creative-skateboard-builder-fr_CA.po
code="$(hook)"
check "and translated in the .po, it is let through (D-3991)" '! grep -q "has no entry" "$tree.out"'
reset

# Gate 56 (D-4020): a staged integration test that reads a variable it never set stops the commit, naming it; the test
# that sets it is let through.
printf '<?php\ndeclare( strict_types=1 );\n\nnamespace CreativeBranding\\SkateboardBuilder\\Tests\\Integration;\n\nfinal class ProbeTest extends \\WP_UnitTestCase {\n\tpublic function test_the_base(): void {\n\t\tself::assertSame( 1, $base );\n\t}\n}\n' > "$tree/tests/Integration/ProbeTest.php"
git -C "$tree" add tests/Integration/ProbeTest.php
code="$(hook)"
check "a staged test reading a variable it never set stops the commit (D-4020)" '[ "$code" != 0 ] && grep -qF "Undefined variable: \$base" "$tree.out" && grep -q "gate 56" "$tree.out"'
printf '<?php\ndeclare( strict_types=1 );\n\nnamespace CreativeBranding\\SkateboardBuilder\\Tests\\Integration;\n\nfinal class ProbeTest extends \\WP_UnitTestCase {\n\tpublic function test_the_base(): void {\n\t\t$base = 1;\n\t\tself::assertSame( 1, $base );\n\t}\n}\n' > "$tree/tests/Integration/ProbeTest.php"
git -C "$tree" add tests/Integration/ProbeTest.php
code="$(hook)"
check "and with the variable set, it is let through (D-4020)" '! grep -q "gate 56" "$tree.out"'
reset

echo "One more line." >> "$tree/docs/SETTINGS.md"
git -C "$tree" add docs/SETTINGS.md
# shellcheck disable=SC2034 # read by check's eval.
code="$(hook)"
check "a doc no test reads is let through" '[ "$code" = 0 ]'
check "and runs no reader" '! grep -q "which reads a staged doc\|the unit tests that read" "$tree.out"'
reset

# A doc no test reads, breaking a gate that reads the documents (CI-2, D-2864): CI's paths-ignore leaves a change of
# documents alone to the Docs workflow, and a docs-only commit skips /verify, so the hook runs those gates itself.
printf 'A sentence \342\200\224 with an em dash.\n' >> "$tree/docs/SETTINGS.md"
git -C "$tree" add docs/SETTINGS.md
# shellcheck disable=SC2034 # read by check's eval.
code="$(hook)"
check "a staged doc that breaks a gate on the documents stops the commit (CI-2)" '[ "$code" != 0 ] && grep -q "^Gate 36: " "$tree.out"'
check "and the hook says which gates it ran" 'grep -q "the gates that read a document" "$tree.out"'
reset

# A changelog fragment: the changelog's own check runs, and refuses a heading Keep a Changelog does not name.
mkdir -p "$tree/changelog.d"
printf '### Stuff\n\n- A heading Keep a Changelog does not name.\n' > "$tree/changelog.d/selftest.md"
git -C "$tree" add changelog.d/selftest.md
# shellcheck disable=SC2034 # read by check's eval.
code="$(hook)"
check "a broken changelog fragment is refused by the changelog's check" '[ "$code" != 0 ] && grep -q "composer changelog:check" "$tree.out"'
check "the hook's own self-test is no reader, so the hook never runs itself (D-1034)" '! grep -q "pre-commit-selftest.sh, which reads" "$tree.out"'
reset

[ "$fail" -eq 0 ] && echo "pre-commit's doc readers: every case holds." || exit 1
