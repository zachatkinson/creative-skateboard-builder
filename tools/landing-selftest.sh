#!/usr/bin/env bash
# The no-conflict landing's tools, held to what they promise (D-462 to D-464), in a throwaway repository:
# - two branches that each add decisions and index lines merge with no conflict, in number order, and two that add the
#   same number, or change an old line differently, still conflict;
# - two branches that each add translations merge with no conflict, and one entry changed differently on both fails;
# - two lane commits that each changed the .po cherry-pick with no conflict, and tools/land-i18n.sh commits the POT,
#   .mo, .l10n.php and JSON made again from them, alone, in its i18n: commit, which gate 30 accepts (D-922);
# - the changelog's fragments are checked, and assembled into [Unreleased] or a release with its compare link.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
# And its literal paths would read the throwaway's `:!languages` as a file name.
unset GIT_LITERAL_PATHSPECS
cd "$(dirname "$0")/.."
root="$PWD"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}

repo="$work/repo"
git init -q -b main "$repo"
cd "$repo"
git config user.email selftest@example.com
git config user.name selftest
git config commit.gpgsign false
git config merge.decisions.driver "php $root/tools/merge-decisions.php %O %A %B"
git config merge.po.driver "php $root/tools/merge-po.php %O %A %B"
printf 'docs/DECISIONS.md merge=decisions\nlanguages/*.po merge=po\n' > .gitattributes
mkdir -p docs languages
cat > docs/DECISIONS.md <<'EOF'
# Decisions

## Index

- [D-1 · One](#d-1)

## Entries

### D-1 · One

The first.
EOF
cat > languages/fr.po <<'EOF'
msgid ""
msgstr ""
"POT-Creation-Date: 2026-11-26\n"

#: a.php:1
msgid "Deck"
msgstr "Planche"
EOF
git add -A && git commit -qm base

git switch -qc one
sed -i.bak 's/^- \[D-1 · One\](#d-1)$/- [D-1 · One](#d-1)\n- [D-470 · Lane one](#d-470)/' docs/DECISIONS.md && rm docs/DECISIONS.md.bak
printf '\n### D-470 · Lane one\n\nFrom lane one.\n' >> docs/DECISIONS.md
sed -i.bak 's/2026-11-26/2026-11-27/' languages/fr.po && rm languages/fr.po.bak
printf '\n#: b.php:1\nmsgid "Trucks"\nmsgstr "Trucks"\n' >> languages/fr.po
git commit -qam one

git switch -q main
git switch -qc two
sed -i.bak 's/^- \[D-1 · One\](#d-1)$/- [D-1 · One](#d-1)\n- [D-490 · Lane two](#d-490)/' docs/DECISIONS.md && rm docs/DECISIONS.md.bak
printf '\n### D-490 · Lane two\n\nFrom lane two.\n' >> docs/DECISIONS.md
sed -i.bak 's/2026-11-26/2026-11-28/' languages/fr.po && rm languages/fr.po.bak
printf '\n#: c.php:1\nmsgid "Wheels"\nmsgstr "Roues"\n' >> languages/fr.po
git commit -qam two

git switch -q one
check "two lanes' decisions and translations merge with no conflict" "git merge -q --no-edit two >/dev/null 2>&1"
check "the index lines are in number order" "grep -A2 '^- \[D-1 ' docs/DECISIONS.md | tr '\n' ' ' | grep 'D-1 .*D-470 .*D-490' > /dev/null"
check "the entries are in number order" "[ \"\$(grep -o '^### D-[0-9]*' docs/DECISIONS.md | tr '\n' ' ')\" = '### D-1 ### D-470 ### D-490 ' ]"
check "every entry has a blank line before it" "[ \"\$(grep -c -B1 '^### D-' docs/DECISIONS.md | sed -n 1p)\" ] && ! grep -B1 '^### D-' docs/DECISIONS.md | grep -v '^### D-' | grep -v '^--$' | grep . > /dev/null"
check "no conflict marker is left" "! grep -q '^<<<<<<<\|^>>>>>>>' docs/DECISIONS.md languages/fr.po"
check "both lanes' translations are kept" "grep -q 'msgstr \"Trucks\"' languages/fr.po && grep -q 'msgstr \"Roues\"' languages/fr.po"
check "the base's translation is kept once" "[ \"\$(grep -c 'msgid \"Deck\"' languages/fr.po)\" = 1 ]"

git switch -q main
git switch -qc three
printf '\n### D-470 · Another lane one\n\nThe same number.\n' >> docs/DECISIONS.md
sed -i.bak 's/msgstr "Planche"/msgstr "Plateau"/' languages/fr.po && rm languages/fr.po.bak
git commit -qam three
git switch -q main
git switch -qc four
sed -i.bak 's/msgstr "Planche"/msgstr "Board"/' languages/fr.po && rm languages/fr.po.bak
git commit -qam four
git switch -q three
check "one entry translated differently on both sides still conflicts" "! git merge -q --no-edit four >/dev/null 2>&1"
git merge --abort
git switch -q one
check "two lanes adding the same number still conflict" "! git merge -q --no-edit three >/dev/null 2>&1"
git merge --abort

# Two lanes add entries in the middle, above an entry both already have: each side's blank line can come at its end, and
# the entry after the settled ones must still have a blank line before it (lane 1's run on into D-490, M14).
git switch -q main
git switch -qc mid
printf '\n### D-490 · Later\n\nAlready there.\n' >> docs/DECISIONS.md
git commit -qam mid
git switch -qc five
awk '/^### D-490/ { print "### D-470 · Five"; print ""; print "From five."; print "" } { print }' docs/DECISIONS.md > d.tmp && mv d.tmp docs/DECISIONS.md
git commit -qam five
git switch -q mid
git switch -qc six
awk '/^### D-490/ { print "### D-480 · Six"; print ""; print "From six."; print "" } { print }' docs/DECISIONS.md > d.tmp && mv d.tmp docs/DECISIONS.md
git commit -qam six
check "two lanes' entries above a shared one merge with no conflict" "git merge -q --no-edit five >/dev/null 2>&1"
check "those entries are in number order" "[ \"\$(grep -o '^### D-[0-9]*' docs/DECISIONS.md | tr '\n' ' ')\" = '### D-1 ### D-470 ### D-480 ### D-490 ' ]"
check "the shared entry after them still has a blank line before it" "! grep -B1 '^### D-' docs/DECISIONS.md | grep -v '^### D-' | grep -v '^--$' | grep . > /dev/null"

# The translations' landing (D-922): two lane commits that each changed only the .po are cherry-picked onto one tree
# with no conflict, and tools/land-i18n.sh, with a stand-in for Composer, commits the generated files alone, as a
# fresh compile of the landed .po makes them. The stand-in's compile writes each file from the .po's translations.
i18n="$work/i18n"
stub="$work/composer-stub.sh"
cat > "$stub" <<'STUB'
#!/usr/bin/env bash
set -euo pipefail
echo "$1" >> "$CBUILD_STUB_LOG"
[ "$1" != "${CBUILD_STUB_FAIL:-}" ] || exit 1
case "$1" in
	i18n:pot)
		grep -h '^msgid ' languages/*.po | sort -u > languages/x.pot
		if [ -n "${CBUILD_STUB_WARN:-}" ]; then
			echo 'Warning: The string "%s left" contains placeholders but has no "translators:" comment to clarify their meaning. (src/a.php:3)'
		fi
		;;
	i18n:compile)
		rm -f languages/*.mo languages/*.l10n.php languages/*.json
		for po in languages/*.po; do
			grep '^msgstr ' "$po" | sort > "${po%.po}.mo"
			sed 's#^#// #' "${po%.po}.mo" > "${po%.po}.l10n.php"
			grep -c '^msgstr ' "$po" > "${po%.po}-script.json"
		done
		;;
esac
STUB
export CBUILD_STUB_LOG="$work/composer.log"
npm_stub="$work/npm-stub.sh"
printf '#!/usr/bin/env bash\necho "$2" >> "$CBUILD_STUB_LOG"\n[ "$2" != "${CBUILD_STUB_FAIL:-}" ]\n' > "$npm_stub"
unset CBUILD_BUILT
land() { CBUILD_COMPOSER="bash $stub" CBUILD_NPM="bash $npm_stub" bash tools/land-i18n.sh "$@"; }
git init -q -b main "$i18n"
cd "$i18n"
git config user.email selftest@example.com
git config user.name selftest
git config commit.gpgsign false
git config merge.po.driver "php $root/tools/merge-po.php %O %A %B"
mkdir -p tools languages
cp "$root/tools/land-i18n.sh" "$root/tools/ports.sh" "$root/tools/i18n-translators.sh" tools/
printf 'languages/*.po merge=po\n.distignore export-ignore\n.gitattributes export-ignore\n' > .gitattributes
printf '.distignore\n.gitattributes\n' > .distignore
printf '<?php\ndeclare( strict_types=1 );\n' > creative-skateboard-builder.php
cp creative-skateboard-builder.php uninstall.php
printf 'msgid ""\nmsgstr ""\n"POT-Creation-Date: 2026-12-01\\n"\n\n#: a.php:1\nmsgid "Deck"\nmsgstr "Planche"\n' > languages/fr.po
bash "$stub" i18n:pot && bash "$stub" i18n:compile
git add -A && git commit -qm base
base_i18n="$(git rev-parse HEAD)"
git switch -qc lane-one
printf '\n#: b.php:1\nmsgid "Trucks"\nmsgstr "Essieux"\n' >> languages/fr.po
git commit -qam "Lane one: the trucks' word"
git switch -q main
git switch -qc lane-two
printf '\n#: c.php:1\nmsgid "Wheels"\nmsgstr "Roues"\n' >> languages/fr.po
git commit -qam "Lane two: the wheels' word" -m 'Co-Authored-By: Selftest <selftest@example.com>'
git switch -q main
git switch -qc landing
check "two lane commits that each changed the .po cherry-pick with no conflict" "git cherry-pick lane-one lane-two >/dev/null 2>&1"
: > "$CBUILD_STUB_LOG"
check "land-i18n.sh passes on the landed tree" "land >/dev/null 2>&1"
check "it builds, then runs i18n:pot, i18n:po, i18n:compile and the check of the POT it made, in that order (B2, S7)" "[ \"\$(tr '\n' ' ' < \"\$CBUILD_STUB_LOG\")\" = 'build i18n:pot i18n:po i18n:compile i18n:check-po ' ]"
check "its commit is the i18n: commit" "[ \"\$(git log -1 --format=%s)\" = 'i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes' ]"
check "its message says how it was made, and ends with the trailer of the commit it lands on (G3)" "grep -q 'Made by tools/land-i18n.sh' <<< \"\$(git log -1 --format=%B)\" && [ \"\$(git log -1 --format=%B | sed '/^\$/d' | tail -n 1)\" = 'Co-Authored-By: Selftest <selftest@example.com>' ]"
check "its commit holds the generated files and nothing outside languages/" "[ -n \"\$(git diff --name-only HEAD~1 HEAD -- languages/fr.mo)\" ] && [ -z \"\$(git diff --name-only HEAD~1 HEAD -- . ':!languages')\" ]"
fresh="$work/fresh"
mkdir -p "$fresh/languages"
cp languages/fr.po "$fresh/languages/"
( cd "$fresh" && bash "$stub" i18n:compile )
check "the committed files match a fresh compile of the landed .po" "diff -r -x '*.po' -x '*.pot' '$fresh/languages' languages >/dev/null && git diff --quiet HEAD"
check "both lanes' words reached the compiled file" "grep -q Essieux languages/fr.mo && grep -q Roues languages/fr.mo"
landed="$(git rev-parse HEAD)"
check "a second run commits nothing" "land >/dev/null 2>&1 && [ \"\$(git rev-parse HEAD)\" = '$landed' ]"
echo ' ' >> languages/fr.po
check "a tree with changes is refused, with nothing run" ": > '$CBUILD_STUB_LOG' && ! land >/dev/null 2>&1 && [ ! -s '$CBUILD_STUB_LOG' ]"
git checkout -q -- languages/fr.po
echo staged > staged.txt && git add staged.txt
check "a staged change outside languages/ is refused too (G3)" ": > '$CBUILD_STUB_LOG' && ! land >/dev/null 2>&1 && [ ! -s '$CBUILD_STUB_LOG' ]"
git rm -q --cached staged.txt && rm staged.txt
printf '\n#: d.php:1\nmsgid "Bearings"\nmsgstr "Roulements"\n' >> languages/fr.po
git commit -qam "Lane three: the bearings' word"
check "a failed check commits nothing" "! CBUILD_STUB_FAIL=i18n:check-po land >/dev/null 2>&1 && [ \"\$(git log -1 --format=%s)\" = \"Lane three: the bearings' word\" ]"
git checkout -q -- languages && git clean -qfd languages
check "a make-pot warning, as composer i18n:check reads it, stops the landing before i18n:po, with nothing committed (CI on 6115b57e)" ": > '$CBUILD_STUB_LOG' && ! CBUILD_STUB_WARN=1 land >/dev/null 2>&1 && ! grep -qx i18n:po '$CBUILD_STUB_LOG' && [ \"\$(git log -1 --format=%s)\" = \"Lane three: the bearings' word\" ]"
git checkout -q -- languages && git clean -qfd languages
check "a failed build commits nothing, with no POT made (B2)" ": > '$CBUILD_STUB_LOG' && ! CBUILD_STUB_FAIL=build land >/dev/null 2>&1 && ! grep -q i18n:pot '$CBUILD_STUB_LOG'"
echo scratch > scratch.txt
check "an untracked file outside languages/ is no bar, and stays out of the commit (G3)" "land >/dev/null 2>&1 && [ \"\$(git log -1 --format=%s)\" = 'i18n: the POT, .mo, .l10n.php and JSON made again for the landed lanes' ] && [ -z \"\$(git diff --name-only HEAD~1 HEAD -- scratch.txt)\" ] && [ -f scratch.txt ]"
rm scratch.txt
git checkout -q -- languages && git clean -qfd languages
# shellcheck disable=SC2034 # read by check's eval.
gated="$(CBUILD_GATES_ROOT="$i18n" CBUILD_I18N_BASE=main CBUILD_I18N_FLOOR="$base_i18n" bash "$root/tools/gates.sh" 2>&1 || true)"
check "the landed tree passes gate 30, and every gate ran" "! grep -q '^Gate 30' <<<\"\$gated\" && grep -q '^Gates: clean.$' <<<\"\$gated\""

cd "$root"
frag="$work/frag"
mkdir -p "$frag/changelog.d" "$frag/tools"
cp tools/changelog.php "$frag/tools/"
cat > "$frag/CHANGELOG.md" <<'EOF'
# Changelog

## [1.3.0] - 2026-11-26

### Added

- Old.

[1.3.0]: https://github.com/example/repo/compare/v1.2.0...v1.3.0
EOF
printf '### Fixed\n\n- A fix (`cbuild_x`).\n\n### Added\n\n- A thing.\n' > "$frag/changelog.d/l1-a.md"
printf '### Added\n\n- Another thing.\n' > "$frag/changelog.d/l2-b.md"
check "good fragments pass the check" "php '$frag/tools/changelog.php' --check >/dev/null"
printf 'Loose words.\n### Added\n\n- x\n' > "$frag/changelog.d/l3-bad.md"
check "words before a heading fail the check" "! php '$frag/tools/changelog.php' --check >/dev/null 2>&1"
printf '### Improved\n\n- x\n' > "$frag/changelog.d/l3-bad.md"
check "a heading Keep a Changelog doesn't name fails the check" "! php '$frag/tools/changelog.php' --check >/dev/null 2>&1"
rm "$frag/changelog.d/l3-bad.md"
php "$frag/tools/changelog.php" --assemble 1.4.0 2026-12-01 >/dev/null
check "assembly names the release with its date" "grep -q '^## \[1.4.0\] - 2026-12-01$' '$frag/CHANGELOG.md'"
check "Added comes before Fixed, with both lanes' bullets" "awk '/^## \[1.4.0\]/,/^## \[1.3.0\]/' '$frag/CHANGELOG.md' | tr '\n' ' ' | grep '### Added  - A thing. - Another thing.  ### Fixed  - A fix' > /dev/null"
check "the release's compare link is added" "grep -q '^\[1.4.0\]: https://github.com/example/repo/compare/v1.3.0...v1.4.0$' '$frag/CHANGELOG.md'"
check "the fragments are removed" "[ -z \"\$(ls '$frag/changelog.d')\" ]"
check "the old entry is kept" "grep -q '^- Old.$' '$frag/CHANGELOG.md'"

if [ "$fail" -ne 0 ]; then
	echo "Landing selftest: FAILED"
	exit 1
fi
echo "Landing selftest: every case holds."
