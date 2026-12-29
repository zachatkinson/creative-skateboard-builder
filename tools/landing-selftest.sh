#!/usr/bin/env bash
# The no-conflict landing's tools, held to what they promise (D-462 to D-464), in a throwaway repository:
# - two branches that each add decisions and index lines merge with no conflict, in number order, and two that add the
#   same number, side by side or apart, or change an old line differently, still conflict, the driver saying why;
# - two branches that each add translations merge with no conflict, and one entry changed differently on both fails;
# - two lane commits that each changed the .po cherry-pick with no conflict, and tools/land-i18n.sh commits the POT,
#   .mo, .l10n.php and JSON made again from them, alone, in its i18n: commit, which gate 30 accepts (D-922);
# - the changelog's fragments are checked, and assembled into [Unreleased] or a release with its compare link;
# - tools/handback.sh runs every step on a lane's diff, red when one is, and runs or names each command CI's static, js
#   and mutation jobs run (W0-2, D-1832), and focused.sh's landing mode runs it against origin/main (W0-3, D-1836);
#   among its steps, a decision on the wave base lost at HEAD fails it (#314, D-2787).
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
# The scaffold: $root, $work, check() and the throwaway repository (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
# A hook's literal paths would read the throwaway's `:!languages` as a file name.
unset GIT_LITERAL_PATHSPECS
# A handback's fallback /verify runs this self-test with its base and its browser setting set; the handbacks below
# would read them as their own (D-3766, D-3777).
unset CBUILD_DIFF_BASE CBUILD_VERIFY_BROWSER
selftest_repo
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
check "two lanes adding the same number still conflict" "! git merge -q --no-edit three > '$work/merge-three.out' 2>&1"
check "and the driver says why: two different entries share the number (#314)" "grep -q 'D-470 is two different entries' '$work/merge-three.out'"
git merge --abort
# Two lanes give one number to two entries in different places, which git's own merge joins with no conflict, as it
# did on the A4 lane (#314, D-2788): the driver leaves a conflict, and says why.
git switch -q main
git switch -qc seven
awk '/^### D-1 / { print "### D-470 · Seven"; print ""; print "From seven."; print "" } { print }' docs/DECISIONS.md > d.tmp && mv d.tmp docs/DECISIONS.md
git commit -qam seven
git switch -q one
check "two entries sharing a number in different places conflict" "! git merge -q --no-edit seven > '$work/merge-seven.out' 2>&1"
check "and the driver names the number and both entries" "grep -q 'D-470 is two different entries' '$work/merge-seven.out' && grep -q 'D-470 · Lane one' '$work/merge-seven.out' && grep -q 'D-470 · Seven' '$work/merge-seven.out'"
git merge --abort 2>/dev/null || git reset -q --hard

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

# A side that also adds to the last entry both have, above its own new entry, is no addition alone: it conflicts for a
# person, and neither side's entry is dropped (the 1.9.0 audit's ALL-H2-1, D-2318; the driver kept only the other
# side's entry, and exited 0).
git switch -q main
git switch -qc extends
printf '\nMore on the first.\n\n### D-470 · Extends\n\nFrom extends.\n' >> docs/DECISIONS.md
git commit -qam extends
git switch -q main
git switch -qc adds
printf '\n### D-490 · Adds\n\nFrom adds.\n' >> docs/DECISIONS.md
git commit -qam adds
check "a side that changes the entry above its own conflicts" "! git merge -q --no-edit extends >/dev/null 2>&1"
check "and keeps both sides' entries for the person" "grep -q '^### D-470 · Extends' docs/DECISIONS.md && grep -q '^### D-490 · Adds' docs/DECISIONS.md && grep -q '^More on the first.' docs/DECISIONS.md"
git merge --abort 2>/dev/null || git reset -q --hard

# The decisions one file each (D-3780): two lanes that each add a decision's file, and write both indexes and the
# numbers they leave with tools/gate-decisions.php, merge with no conflict, as the driver settles the index lines of
# docs/DECISIONS.md and docs/decisions/README.md, and the two lists of numbers not given as sets; --fix then takes
# off the number the other lane gave, and gate 44 passes.
git switch -q main
git switch -qc split-base
printf 'docs/DECISIONS.md merge=decisions\ndocs/decisions/README.md merge=decisions\nlanguages/*.po merge=po\n' > .gitattributes
mkdir -p docs/decisions
printf '# Decisions\n\n## Index by area\n\n### One area\n\n### Another area\n\n## Numbers not given\n\nNone yet.\n' > docs/DECISIONS.md
decision() { # <number> <title> <area>: a decision's file
	printf -- '---\nstatus: accepted\ndate: 2026-12-19\nrelease: 1.12.0\narea: "%s"\n---\n\n# D-%s · %s · 2026-12-19\n\nWhy.\n' "$3" "$1" "$2" > "docs/decisions/$(printf 'D-%04d.md' "$1")"
}
decision 1 One 'One area'
php "$root/tools/gate-decisions.php" --fix docs/decisions > /dev/null
git add -A && git commit -qm split-base
git switch -qc split-one
decision 470 'Lane one' 'One area'
printf -- '- D-2 to D-469\n' >> docs/DECISIONS.md
php "$root/tools/gate-decisions.php" --fix docs/decisions > /dev/null
git add -A && git commit -qm split-one
git switch -q split-base
git switch -qc split-two
decision 490 'Lane two' 'One area'
printf -- '- D-2 to D-489\n' >> docs/DECISIONS.md
php "$root/tools/gate-decisions.php" --fix docs/decisions > /dev/null
git add -A && git commit -qm split-two
check "each split lane is in step on its own" "[ -z \"\$(php '$root/tools/gate-decisions.php' docs/decisions)\" ]"
check "two split lanes' decisions and indexes merge with no conflict" "git merge -q --no-edit split-one >/dev/null 2>&1"
check "their index lines are in number order in both indexes" "[ \"\$(grep -o '^- \[D-[0-9]*' docs/DECISIONS.md | tr '\n' ' ')\" = '- [D-1 - [D-470 - [D-490 ' ] && [ \"\$(grep -o '^- \[D-[0-9]*' docs/decisions/README.md | tr '\n' ' ')\" = '- [D-1 - [D-470 - [D-490 ' ]"
# shellcheck disable=SC2034 # read through check's eval
gate44="$(php "$root/tools/gate-decisions.php" docs/decisions || true)"
check "the numbers not given are joined, and gate 44 names the one lane one gave" "grep -qx -- '- D-2 to D-489' docs/DECISIONS.md && grep -q 'lists D-470, which a decision has' <<<\"\$gate44\""
php "$root/tools/gate-decisions.php" --fix docs/decisions > /dev/null
check "--fix takes it off, and gate 44 passes" "grep -qx -- '- D-2 to D-469' docs/DECISIONS.md && grep -qx -- '- D-471 to D-489' docs/DECISIONS.md && [ -z \"\$(php '$root/tools/gate-decisions.php' docs/decisions)\" ]"
git reset -q --hard
git switch -q split-base
git switch -qc split-same
decision 470 'The same number' 'Another area'
printf -- '- D-2 to D-469\n' >> docs/DECISIONS.md
php "$root/tools/gate-decisions.php" --fix docs/decisions > /dev/null
git add -A && git commit -qm split-same
check "two split lanes that give one number twice conflict" "! git merge -q --no-edit split-one >/dev/null 2>&1"
git merge --abort 2>/dev/null || git reset -q --hard
git switch -q main

# A .po with an obsolete entry (`#~`) keeps its header and that entry through a merge of two lanes' additions (the 1.9.0
# audit's ALL-H2-2, D-2319): both keyed to the header's '' before, so the header, Plural-Forms with it, was lost.
git switch -q main
git switch -qc obsolete
printf 'msgid ""\nmsgstr ""\n"Plural-Forms: nplurals=2; plural=(n > 1);\\n"\n\n#: a.php:1\nmsgid "Deck"\nmsgstr "Planche"\n\n#~ msgid "Old words"\n#~ msgstr "Vieux mots"\n' > languages/fr.po
git commit -qam obsolete
git switch -qc obsolete-one
printf '\n#: b.php:1\nmsgid "Trucks"\nmsgstr "Trucks"\n' >> languages/fr.po
git commit -qam obsolete-one
git switch -q obsolete
git switch -qc obsolete-two
printf '\n#: c.php:1\nmsgid "Wheels"\nmsgstr "Roues"\n' >> languages/fr.po
git commit -qam obsolete-two
check "two lanes' translations merge beside an obsolete entry" "git merge -q --no-edit obsolete-one >/dev/null 2>&1"
check "the header keeps its Plural-Forms, first" "[ \"\$(sed -n 1p languages/fr.po)\" = 'msgid \"\"' ] && grep -q '^\"Plural-Forms: ' languages/fr.po"
check "the obsolete entry is kept once, and both lanes' entries" "[ \"\$(grep -c '^#~ msgid \"Old words\"' languages/fr.po)\" = 1 ] && grep -q 'msgstr \"Trucks\"' languages/fr.po && grep -q 'msgstr \"Roues\"' languages/fr.po"
git merge --abort 2>/dev/null || true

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
		# A template's strings into the POT the copy gate reads, as make-pot finds them (D-3990).
		if compgen -G 'templates/*.php' > /dev/null; then
			sed -nE "s/.*__\( '([^']*)'.*/msgid \"\1\"/p" templates/*.php > languages/creative-skateboard-builder.pot
		fi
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
# The copy gates (8, 8b), the repository's own, read in the throwaway tree (D-3990).
gates_here="env CBUILD_GATES_ROOT=$i18n bash $root/tools/gates.sh"
land() { CBUILD_COMPOSER="bash $stub" CBUILD_NPM="bash $npm_stub" CBUILD_GATES="$gates_here" bash tools/land-i18n.sh; }
git init -q -b main "$i18n"
cd "$i18n"
git config user.email selftest@example.com
git config user.name selftest
git config commit.gpgsign false
git config merge.po.driver "php $root/tools/merge-po.php %O %A %B"
mkdir -p tools languages
cp "$root/tools/land-i18n.sh" "$root/tools/ci-i18n.sh" "$root/tools/ports.sh" "$root/tools/i18n-translators.sh" tools/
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

# CI's i18n check (D-3865): on a lane's branch, the lane form makes the generated files as the landing does and checks
# what it made, committing nothing; on main, a tag and a pull request into main, the strict check alone, on the
# committed files. The form is read from GitHub's variables, never a branch's name.
ci_i18n() { # <event> <ref> [<base>]: tools/ci-i18n.sh as that run would run it
	GITHUB_EVENT_NAME="$1" GITHUB_REF="$2" GITHUB_BASE_REF="${3:-}" CBUILD_I18N_BASE="${CBUILD_I18N_BASE:-main}" \
		CBUILD_COMPOSER="bash $stub" CBUILD_NPM="bash $npm_stub" CBUILD_GATES="$gates_here" bash tools/ci-i18n.sh
}
printf '\n#: e.php:1\nmsgid "Grip"\nmsgstr "Antiderapant"\n' >> languages/fr.po
git commit -qam "Lane four: the grip's word"
# shellcheck disable=SC2034 # read by check's eval.
lane_head="$(git rev-parse HEAD)"
: > "$CBUILD_STUB_LOG"
check "a manual run on a branch, a lane's, takes the lane form: the landing's steps on CI's build, then the check of what they made (D-3865)" "ci_i18n workflow_dispatch refs/heads/m23-lane >/dev/null 2>&1 && [ \"\$(tr '\n' ' ' < \"\$CBUILD_STUB_LOG\")\" = 'i18n:pot i18n:po i18n:compile i18n:check-po ' ]"
check "it commits nothing and stages nothing" "[ \"\$(git rev-parse HEAD)\" = '$lane_head' ] && git diff --cached --quiet"
check "what it made is in the tree, and tmp/i18n-made/differs.txt names the files that differ from the committed ones" "grep -q Antiderapant languages/fr.mo && grep -q 'languages/fr.mo' tmp/i18n-made/differs.txt"
git checkout -q -- languages && git clean -qfd languages
: > "$CBUILD_STUB_LOG"
check "a pull request into a branch that is not main takes the lane form too" "ci_i18n pull_request refs/pull/9/merge m23-ux >/dev/null 2>&1 && grep -qx i18n:check-po '$CBUILD_STUB_LOG' && ! grep -qx i18n:check '$CBUILD_STUB_LOG'"
git checkout -q -- languages && git clean -qfd languages
check "a lane form whose check of what it made fails is red" "! CBUILD_STUB_FAIL=i18n:check-po ci_i18n workflow_dispatch refs/heads/m23-lane >/dev/null 2>&1"
git checkout -q -- languages && git clean -qfd languages
land >/dev/null 2>&1
: > "$CBUILD_STUB_LOG"
check "a branch whose landing's i18n: commit has its .po changes behind it, a milestone's once landed, takes the strict form" "ci_i18n workflow_dispatch refs/heads/m23-ux >/dev/null 2>&1 && [ \"\$(cat '$CBUILD_STUB_LOG')\" = i18n:check ]"
landed_tip="$(git rev-parse HEAD)"
git switch -qc lane-five "$base_i18n"
printf '\n#: f.php:1\nmsgid "Nose"\nmsgstr "Nez"\n' >> languages/fr.po
git commit -qam "Lane five: the nose's word"
git merge -q --no-edit landing >/dev/null 2>&1
: > "$CBUILD_STUB_LOG"
check "a lane whose .po change came in beside the landing, merged after it, keeps the lane form" "ci_i18n workflow_dispatch refs/heads/m23-lane >/dev/null 2>&1 && grep -qx i18n:check-po '$CBUILD_STUB_LOG' && ! grep -qx i18n:check '$CBUILD_STUB_LOG'"
git checkout -q -- languages && git clean -qfd languages && rm -rf tmp
git switch -qc lane-six "$base_i18n"
printf 'x\n' > six.txt && git add six.txt && git commit -qm "Lane six: no words"
git merge -q --no-edit landing >/dev/null 2>&1
: > "$CBUILD_STUB_LOG"
check "a lane that merged the landed branch and changed no .po takes the strict form" "ci_i18n workflow_dispatch refs/heads/m23-lane >/dev/null 2>&1 && [ \"\$(cat '$CBUILD_STUB_LOG')\" = i18n:check ]"
git switch -q landing
[ "$(git rev-parse HEAD)" = "$landed_tip" ]
check "where what it made matches the committed files, no file says they differ" "CBUILD_I18N_BASE=HEAD ci_i18n workflow_dispatch refs/heads/m23-ux >/dev/null 2>&1 && [ ! -e tmp/i18n-made/differs.txt ] && [ -z \"\$(git status --porcelain -- languages)\" ]"
for strict_run in 'push refs/heads/main' 'pull_request refs/pull/9/merge main' 'workflow_dispatch refs/heads/main' 'push refs/tags/v1.13.0'; do
	read -r -a strict_args <<< "$strict_run"
	: > "$CBUILD_STUB_LOG"
	check "${strict_run} takes the strict form: composer i18n:check alone, nothing made" "ci_i18n ${strict_args[*]} >/dev/null 2>&1 && [ \"\$(cat '$CBUILD_STUB_LOG')\" = i18n:check ] && [ ! -e tmp/i18n-made/differs.txt ]"
done
check "a run this can't place (no event) takes the strict form" ": > '$CBUILD_STUB_LOG' && ci_i18n '' '' >/dev/null 2>&1 && [ \"\$(cat '$CBUILD_STUB_LOG')\" = i18n:check ]"
check "the strict form is red where the check is" "! CBUILD_STUB_FAIL=i18n:check ci_i18n pull_request refs/pull/9/merge main >/dev/null 2>&1"
check "--form names the form and runs nothing" ": > '$CBUILD_STUB_LOG' && [ \"\$(GITHUB_EVENT_NAME=workflow_dispatch GITHUB_REF=refs/heads/m23-lane bash tools/ci-i18n.sh --form)\" = lane ] && [ \"\$(GITHUB_EVENT_NAME=push GITHUB_REF=refs/heads/main bash tools/ci-i18n.sh --form)\" = strict ] && [ ! -s '$CBUILD_STUB_LOG' ]"
# F7-1 (D-3990): a lane's banned word reached the landing, as gate 8 first read the POT land-i18n.sh made and
# committed. Now the landing, and CI's lane form with it, run the copy gates on what they made and stop there.
before_banned="$(git rev-parse HEAD)"
mkdir -p templates
printf "<?php\necho esc_html__( 'The best deck for you', 'creative-skateboard-builder' );\n" > templates/deck.php
printf '\n#: templates/deck.php:2\nmsgid "The best deck for you"\nmsgstr "La planche pour vous"\n' >> languages/fr.po
git add -A && git commit -qm "Lane seven: a template's words"
banned_head="$(git rev-parse HEAD)"
check "a banned word in a template's string fails the landing at the copy gates, with nothing committed (D-3990)" "! land > '$work/land-banned.out' 2>&1 && grep -qF \"Gate 8: banned word 'best' in the POT.\" '$work/land-banned.out' && grep -qF 'the copy gates refused' '$work/land-banned.out' && [ \"\$(git rev-parse HEAD)\" = '$banned_head' ]"
git checkout -q -- languages && git clean -qfd languages
check "and CI's lane form is red on it too (D-3990)" "! ci_i18n workflow_dispatch refs/heads/m23-lane > '$work/ci-banned.out' 2>&1 && grep -qF \"Gate 8: banned word 'best'\" '$work/ci-banned.out'"
git checkout -q -- languages && git clean -qfd languages && rm -rf tmp
git reset -q --hard "$before_banned" && git clean -qfd
rm -rf tmp

# The marker of a run that passed only in the lane form, its made files differing from the committed ones, does not
# stand for code a strict run would check: a pull request into main, or main's push, runs everything again (D-3865).
cd "$root"
gh_stub="$work/gh-stub.sh"
cat > "$gh_stub" <<'STUB'
#!/usr/bin/env bash
case "$2" in
	*'artifacts?name=passed-code-'*) echo 41 ;;
	*'runs/41/artifacts?name=i18n-made') echo "${CBUILD_STUB_I18N_MADE:-0}" ;;
	*'runs/41') echo success ;;
	*) exit 1 ;;
esac
STUB
# The form is read from the event alone here: a base git can't read keeps the checkout's own history, whose landing
# may be in, out of the answer (ci-i18n.sh's landed(); this checkout's tree failed the third case once its landing's
# i18n: commit was on top, CI run 50981515936).
passed() { CBUILD_I18N_BASE=refs/heads/cbuild-no-such-base GITHUB_REPOSITORY=example/repo GITHUB_RUN_ID=50 CBUILD_GH="bash $gh_stub" bash tools/ci-code-passed.sh abc 2> /dev/null; }
check "a passed run's marker stands for its code" "[ \"\$(GITHUB_EVENT_NAME=push GITHUB_REF=refs/heads/main passed)\" = 41 ]"
check "but not, for main's push or a pull request into main, a run whose lane form made files that differ (D-3865)" "! CBUILD_STUB_I18N_MADE=1 GITHUB_EVENT_NAME=push GITHUB_REF=refs/heads/main passed >/dev/null && ! CBUILD_STUB_I18N_MADE=1 GITHUB_EVENT_NAME=pull_request GITHUB_REF=refs/pull/9/merge GITHUB_BASE_REF=main passed >/dev/null"
check "while a pull request into another branch still takes it" "[ \"\$(CBUILD_STUB_I18N_MADE=1 GITHUB_EVENT_NAME=pull_request GITHUB_REF=refs/pull/9/merge GITHUB_BASE_REF=m23-ux passed)\" = 41 ]"
cd "$i18n"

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

# The handback (W0-2, D-1832): what every lane agent runs on its own diff before it reports, in a throwaway repository,
# with stand-ins for Composer, npm, focused.sh and verify.sh that log what they were asked and fail the step named.
cd "$root"
hb="$work/handback"
hb_log="$work/handback.log"
hb_stub() { # <name> <what it logs and does>
	printf '#!/usr/bin/env bash\nset -euo pipefail\n%s\n' "$2" > "$work/$1-stub.sh"
}
# Each logs its command, with the diff base the run hands Infection and /verify; a step is named "composer <script>",
# "npm run <script>", "focused" or "verify". The named one fails.
hb_stub composer 'echo "composer $* ${CBUILD_DIFF_BASE:+base=$CBUILD_DIFF_BASE}" | sed "s/ *$//" >> "$CBUILD_STUB_LOG"
case "$1" in i18n:*) ;; *) s="$(perl -MTime::HiRes=time -e '"'"'printf "%.3f", time'"'"')"; sleep "${CBUILD_STUB_SLEEP:-0}"; [ "${CBUILD_STUB_SLEEP:-0}" = 0 ] || echo "$s $(perl -MTime::HiRes=time -e '"'"'printf "%.3f", time'"'"')" >> "$CBUILD_STUB_LOG.spans" ;; esac
echo "${COMPOSER_PROCESS_TIMEOUT-unset}" >> "$CBUILD_STUB_LOG.timeouts"
if [ "$1" = check ] && [ -n "${CBUILD_STUB_LEAVE:-}" ]; then mkdir -p tests/Support/left && echo x > tests/Support/left/inline.php; fi
if [ "$1" = i18n:pot ]; then echo made >> languages/plugin.pot; fi
if [ "$1" = i18n:pot ] && [ -n "${CBUILD_STUB_BANNED:-}" ]; then printf "msgid \"The best deck\"\nmsgstr \"\"\n" > languages/creative-skateboard-builder.pot; fi
if [ "$1" = i18n:compile ]; then echo made > languages/plugin.l10n.php; fi
[ "composer $1" != "${CBUILD_STUB_FAIL:-}" ] || { echo "the stand-in fails composer $1"; exit 1; }'
hb_stub npm 'echo "npm $*" >> "$CBUILD_STUB_LOG"
s="$(perl -MTime::HiRes=time -e '"'"'printf "%.3f", time'"'"')"; sleep "${CBUILD_STUB_SLEEP:-0}"; [ "${CBUILD_STUB_SLEEP:-0}" = 0 ] || echo "$s $(perl -MTime::HiRes=time -e '"'"'printf "%.3f", time'"'"')" >> "$CBUILD_STUB_LOG.spans"
[ "npm $1 ${2:-}" != "${CBUILD_STUB_FAIL:-}" ] || { echo "the stand-in fails npm $1 ${2:-}"; exit 1; }'
# Its dry run, the handback's look at the browser plan (D-3777), exits 3 for a change it can't map, as --browser-only
# does, and prints the whole Chromium step's command under CBUILD_STUB_WHOLE.
hb_stub focused 'echo "focused $*" >> "$CBUILD_STUB_LOG"
case " $* " in
	*" --dry-run "*)
		[ -z "${CBUILD_STUB_UNMAPPED:-}" ] || { echo "Not run: a change above can'"'"'t be mapped to some of the tests. Run the full /verify."; exit 3; }
		[ -z "${CBUILD_STUB_WHOLE:-}" ] || echo "+ npx playwright test --project=chromium-desktop --project=chromium-phone"
		exit 0 ;;
esac
[ -z "${CBUILD_STUB_UNMAPPED:-}" ] || echo "Not run: a change above can'"'"'t be mapped to some of the tests. Run the full /verify."
# Reads what it was given on its standard input, as a Playwright or wp-env run under /verify may.
[ -z "${CBUILD_STUB_READS:-}" ] || cat > /dev/null
[ focused != "${CBUILD_STUB_FAIL:-}" ]'
hb_stub verify 'echo "verify $* ${CBUILD_DIFF_BASE:+base=$CBUILD_DIFF_BASE} ${CBUILD_VERIFY_BROWSER:+browser=$CBUILD_VERIFY_BROWSER}" | sed "s/  */ /g; s/ *$//" >> "$CBUILD_STUB_LOG"
[ verify != "${CBUILD_STUB_FAIL:-}" ]'
hb_stub workflow-lint 'echo "workflow-lint" >> "$CBUILD_STUB_LOG"'
# The lane's sites, as curl finds them: up, unless CBUILD_STUB_SITES_DOWN is set (D-3776).
mkdir -p "$work/hb-bin"
printf '#!/usr/bin/env bash\n[ -z "${CBUILD_STUB_SITES_DOWN:-}" ]\n' > "$work/hb-bin/curl"
chmod +x "$work/hb-bin/curl"
# gh, for the CI run a handback is given (D-3777): the run's JSON from CBUILD_STUB_RUN, its artifacts' names from
# CBUILD_STUB_ARTIFACTS. With CBUILD_STUB_GH_502=<n>, its first n reads of each answer fail as GitHub's API did in turn
# on a run of 74 jobs (29 Dec), the count kept in CBUILD_STUB_GH_TRIES.
hb_stub gh 'if [ -n "${CBUILD_STUB_GH_502:-}" ]; then
	tries=$(( $(cat "$CBUILD_STUB_GH_TRIES.$1" 2> /dev/null || echo 0) + 1 ))
	echo "$tries" > "$CBUILD_STUB_GH_TRIES.$1"
	if [ "$tries" -le "$CBUILD_STUB_GH_502" ]; then echo "HTTP 502: Server Error (https://api.github.com/repos/o/r/actions/runs/7/jobs?per_page=100)" >&2; exit 1; fi
fi
# With CBUILD_STUB_GH_JOBS_502 set, a read that asks for the jobs of the run at 100 a page fails every time, as GitHub
# did for run 52485779743 (29 Dec); the jobs at 25 a page are read.
if [ -n "${CBUILD_STUB_GH_JOBS_502:-}" ] && [ "$1" = run ] && grep -q jobs <<< "$*"; then
	echo "HTTP 502: Server Error (https://api.github.com/repos/o/r/actions/runs/7/jobs?per_page=100)" >&2; exit 1
fi
case "$1" in
	run) cat "$CBUILD_STUB_RUN" ;;
	api) if grep -q "/jobs?" <<< "$*"; then jq -c ".jobs[]" "$CBUILD_STUB_RUN"; else printf "%s\n" "${CBUILD_STUB_ARTIFACTS:-}"; fi ;;
esac'
export CBUILD_STUB_LOG="$hb_log"
handback() {
	( cd "$hb" && PATH="$work/hb-bin:$PATH" CBUILD_PORT=9990 CBUILD_TESTS_PORT=9991 CBUILD_COMPOSER="bash $work/composer-stub.sh" \
		CBUILD_NPM="bash $work/npm-stub.sh" CBUILD_FOCUSED="bash $work/focused-stub.sh" \
		CBUILD_VERIFY="${hb_verify:-bash $work/verify-stub.sh}" CBUILD_WORKFLOW_LINT="bash $work/workflow-lint-stub.sh" \
		CBUILD_GH="bash $work/gh-stub.sh" CBUILD_GH_WAIT=0 CBUILD_GATES="env CBUILD_GATES_ROOT=$hb bash $root/tools/gates.sh" \
		bash tools/handback.sh "$@" )
}
git init -q -b main "$hb"
(
	cd "$hb"
	git config user.email selftest@example.com
	git config user.name selftest
	git config commit.gpgsign false
	mkdir -p tools src/Domain assets/src docs tests/Unit languages
	printf 'msgid ""\n' > languages/plugin.pot
	cp "$root/tools/handback.sh" "$root/tools/ports.sh" "$root/tools/decisions-kept.sh" "$root/tools/gate-decisions.php" "$root/tools/decisions-lib.php" "$root/tools/ci-code-hash.sh" "$root/tools/run-history.mjs" "$root/tools/i18n-strings.php" "$root/tools/i18n-lib.php" tools/
	printf '/tmp/\n' > .gitignore
	printf '<?php\n' > src/Domain/Fit.php
	printf '<?php\n' > src/Cart.php
	printf 'export const a = 1;\n' > assets/src/view.ts
	printf 'Words.\n' > docs/x.md
	git add -A && git commit -qm base
	git switch -qc lane
	printf 'More words.\n' >> docs/x.md
	git commit -qam "Docs alone"
)
hb_base="$(git -C "$hb" rev-parse main)"
: > "$hb_log"
handback main > "$work/hb-docs.out" 2>&1 && hb_code=0 || hb_code=$?
# D-3779: the block ends with the Tokens line the lane agent fills in, and the run leaves its line in the history.
check "the block ends with the Tokens line, after the verdict" "[ \"\$(tail -n 1 '$work/hb-docs.out')\" = 'Tokens: <fill in: the tokens this lane has used>' ]"
check "and the run appends its line to tmp/verify/history.jsonl" "[ \"\$(tail -n 1 '$hb/tmp/verify/history.jsonl' | jq -r '[.tool, .exit, (.steps | length)] | map(tostring) | join(\" \")')\" = 'handback 0 16' ]"
check "a lane whose every step passes hands back green" "[ '$hb_code' = 0 ] && [ \"\$(tail -n 2 '$work/hb-docs.out' | sed -n 1p)\" = 'Handback: green.' ]"
check "it runs composer check, npm run check, the types, the build, the i18n check and focused.sh against the base" "grep -qx 'composer check' '$hb_log' && grep -qx 'npm run check' '$hb_log' && grep -qx 'npm run types' '$hb_log' && grep -qx 'npm run build' '$hb_log' && grep -qx 'composer i18n:check' '$hb_log' && grep -qx 'focused $hb_base' '$hb_log'"
# A lane commits only its .po; the landing makes the POT and the compiled files (D-922). So the i18n check reads them
# made in the tree, as tools/land-i18n.sh makes them, and the tree is put back after (D-1837).
check "the i18n check runs on the POT and compiled files made as the landing makes them, after i18n:pot, i18n:po and i18n:compile" "[ \"\$(grep -E '^composer i18n:' '$hb_log' | tr '\n' ' ')\" = 'composer i18n:pot composer i18n:po composer i18n:compile composer i18n:check ' ]"
check "and leaves languages/ as the commit holds it" "[ -z \"\$(git -C '$hb' status --porcelain)\" ]"
# F7-1 (D-3990): the copy gates read the POT the check makes, so a lane's banned word stops its handback, not the landing.
: > "$hb_log"
CBUILD_STUB_BANNED=1 handback main > "$work/hb-banned.out" 2>&1 && hb_code=0 || hb_code=$?
check "a banned word in the POT the i18n check makes fails the handback at that step, and languages/ is put back (D-3990)" "[ '$hb_code' = 1 ] && grep -qE '^  FAILED +composer i18n:check ' '$work/hb-banned.out' && [ -z \"\$(git -C '$hb' status --porcelain)\" ]"
check "a docs change skips the domain's coverage, Infection, StrykerJS, the budget, the benchmarks, the audits, the workflows' lint and CI's full set, each with its reason" "! grep -qE 'test:coverage|infection|mutate:js|budget|test:benchmark|audit:deps|workflow-lint' '$hb_log' && [ \"\$(grep -c '^  skipped ' '$work/hb-docs.out')\" = 8 ] && grep -qE \"^  skipped +CI's full set +the browser step runs on the lane's sites\" '$work/hb-docs.out'"
(
	cd "$hb"
	printf '<?php // changed\n' > src/Domain/Fit.php
	printf 'export const a = 2;\n' > assets/src/view.ts
	mkdir -p .github/workflows
	printf 'name: CI\n' > .github/workflows/ci.yml
	git add -A
	git commit -qam "The domain, a script and a workflow"
	git switch -q main
	printf 'On main since.\n' >> docs/x.md
	git commit -qam "Main moves on"
	git switch -q lane
)
: > "$hb_log"
handback main > "$work/hb-code.out" 2>&1 && hb_code=0 || hb_code=$?
check "a change to src/Domain runs the domain's coverage, its path step picked by the change since the lane's merge base, not since its upstream, which a pushed lane has already reached (#410's CI)" "[ '$hb_code' = 0 ] && grep -qx 'composer test:coverage base=$hb_base' '$hb_log'"
check "Infection runs CI's diff run (composer infection:diff) on the lines changed since the lane's merge base, not the base's tip" "grep -qx 'composer infection:diff base=$hb_base' '$hb_log'"
check "StrykerJS runs CI's diff run on the same lines" "grep -qx 'npm run mutate:js -- --diff $hb_base' '$hb_log'"
check "a change to a workflow runs the workflows' lint, as CI's scope job does (CI-3)" "grep -qx 'workflow-lint' '$hb_log'"
check "a change under assets/ runs the budget, after the build" "[ \"\$(grep -xE 'npm run (build|budget)' '$hb_log' | tr '\n' ' ')\" = 'npm run build npm run budget ' ]"
: > "$hb_log"
CBUILD_STUB_FAIL='composer infection:diff' handback main > "$work/hb-red.out" 2>&1 && hb_code=0 || hb_code=$?
check "a red step fails the handback, named in its block" "[ '$hb_code' = 1 ] && grep -qE '^  FAILED +composer infection:diff ' '$work/hb-red.out' && [ \"\$(tail -n 2 '$work/hb-red.out' | sed -n 1p)\" != 'Handback: green.' ]"
check "the red step's output is shown, and every other step still runs" "grep -q 'the stand-in fails composer infection:diff' '$work/hb-red.out' && grep -q '^focused ' '$hb_log' && grep -qx 'npm run budget' '$hb_log'"
# D-3734: the independent steps run side by side, not one group after another. Each stand-in takes two seconds; the code
# change above runs nine of them (composer check, test:coverage, test:benchmark and infection:diff; npm types, check,
# mutate:js, build and budget), 18 seconds one after another and 12 in the old two groups with the build after them.
# Side by side the longest chain is the types, the build and the budget, 6. What is held is how many ran at once, read
# from each stand-in's start and end, not the wall clock, which a loaded machine stretches (the M22 landing, 19 Dec: a
# run beside paratest's processes took 10 s): one group after another runs one at a time, the old two groups two.
hb_most_at_once() { # <spans file>: the most stand-ins running at one moment
	awk '{ print $1, 1; print $2, -1 }' "$1" | sort -k1,1n -k2,2n | awk '{ n += $2; if (n > m) m = n } END { print m + 0 }'
}
: > "$hb_log"
: > "$hb_log.spans"
CBUILD_STUB_SLEEP=2 handback main > "$work/hb-fast.out" 2>&1 && hb_code=0 || hb_code=$?
hb_at_once="$(hb_most_at_once "$hb_log.spans")"
check "the independent steps overlap: of the nine two-second steps, at least four run at once (D-3734)" "[ '$hb_code' = 0 ] && [ '$hb_at_once' -ge 4 ] && [ \"\$(wc -l < '$hb_log.spans')\" -ge 9 ] && grep -qx 'npm run budget' '$hb_log'"
check "the block keeps its steps in their order, each with its time, and says green" "[ \"\$(grep -E '^  (ok|skipped) ' '$work/hb-fast.out' | sed -E 's/^  (ok|skipped) +//; s/ +([0-9]+m[0-9]+s|no .*)\$//' | awk 'NR <= 14' | tr '\n' ',')\" = 'composer check,composer test:coverage,composer test:benchmark,composer audit:deps,composer infection:diff,bash tools/decisions-kept.sh,bash tools/workflow-lint.sh,npm run types,npm run check,npm run mutate:js,npm run build,npm run budget,composer i18n:check,bash tools/focused.sh,' ] && grep -qE '^  ok +composer check +0m0[0-9]s' '$work/hb-fast.out' && [ \"\$(tail -n 2 '$work/hb-fast.out' | sed -n 1p)\" = 'Handback: green.' ]"
: > "$hb_log"
: > "$hb_log.spans"
CBUILD_STUB_SLEEP=2 CBUILD_STUB_FAIL='composer test:coverage' handback main > "$work/hb-fast-red.out" 2>&1 && hb_code=0 || hb_code=$?
hb_at_once="$(hb_most_at_once "$hb_log.spans")"
check "a failing step beside the others is named, its tail shown, the others still run, and the handback is red (D-3734)" "[ '$hb_code' = 1 ] && [ '$hb_at_once' -ge 4 ] && grep -qE '^  FAILED +composer test:coverage ' '$work/hb-fast-red.out' && grep -q 'the stand-in fails composer test:coverage' '$work/hb-fast-red.out' && grep -qx 'npm run budget' '$hb_log' && grep -q '^focused ' '$hb_log' && grep -q '^Handback: red, 1 step failed' '$work/hb-fast-red.out'"
: > "$hb_log"
CBUILD_STUB_UNMAPPED=1 handback main > "$work/hb-unmapped.out" 2>&1 && hb_code=0 || hb_code=$?
check "a change focused.sh can't map runs the full /verify, as focused.sh asks, against the base, its browser step left to CI's full set (D-3753, D-3777)" "grep -qx 'verify base=$hb_base browser=ci' '$hb_log' && grep -qE \"^  FAILED +CI's full set \" '$work/hb-unmapped.out' && [ '$hb_code' = 1 ]"

# D-3777: where the browser step is longer than a lane can run, the handback hands it to CI's full set on the lane's
# branch by design, never silently: a change to the browser tests' shared support (every spec reads it, some 10 hours
# on one lane), and a plan focused.sh would run whole (its dry run, --browser-only, exits 3 or names no spec). It prints
# the run's command, and passes once given a green full run (its passed-code marker) at the lane's HEAD.
hb_run() { # <head sha> <status> <conclusion> [<failed job>:<failed step>]: CBUILD_STUB_RUN's JSON
	# As CI's: the group's check (e2e-merge) mirrors the update job's result in its own first step, so it is red
	# whenever that job is, whatever the shards did.
	jq -n --arg sha "$1" --arg status "$2" --arg conclusion "$3" --arg failed "${4:-}" '
		def red($name; $step): $failed == "\($name):\($step)";
		def job($name; $step): {name: $name, conclusion: (if red($name; $step) then "failure" else "success" end),
			steps: [{name: $step, conclusion: (if red($name; $step) then "failure" else "success" end)}]};
		($failed | startswith("Plugin Check, the zip and the update (newest):")) as $update_red
		| {workflowName: "CI", headSha: $sha, status: $status, conclusion: $conclusion,
		 jobs: [job("Browser shard (newest, chromium-desktop, 1 of 3)"; "The shard'"'"'s spec files"),
		        job("Plugin Check, the zip and the update (newest)"; "The i18n check (the POT current, the translations complete)"),
		        {name: "Plugin Check, the zip, browser (newest)", conclusion: (if $update_red then "failure" else "success" end),
		         steps: [{name: "Plugin Check, the zip and the update passed", conclusion: (if $update_red then "failure" else "success" end)},
		                 {name: "Each shard passed and ran its part", conclusion: "success"}]}]}' > "$work/run.json"
}
(
	cd "$hb"
	mkdir -p tests/e2e/support
	printf 'export const x = 1;\n' > tests/e2e/support/state.ts
	git add -A
	git commit -qm "The tests' support"
)
hb_head="$(git -C "$hb" rev-parse HEAD)"
hb_branch="$(git -C "$hb" rev-parse --abbrev-ref HEAD)"
# shellcheck disable=SC2034 # read by check's eval.
hb_marker="passed-code-$(cd "$hb" && bash tools/ci-code-hash.sh)"
: > "$hb_log"
handback main > "$work/hb-support.out" 2>&1 && hb_code=0 || hb_code=$?
check "a change to the browser tests' support hands the browser step to CI's full set: red until its run is read (D-3777)" "[ '$hb_code' = 1 ] && grep -qE \"^  FAILED +CI's full set \" '$work/hb-support.out' && grep -q 'tests/e2e/support/state.ts' '$work/hb-support.out'"
check "printing the run's exact command and how to hand back with it" "grep -qxF 'Push the branch, then run: gh workflow run ci.yml --ref $hb_branch -f job=all' '$work/hb-support.out' && grep -qF 'bash tools/handback.sh main --ci-run <id>' '$work/hb-support.out'"
check "and focused.sh runs the integration tests alone on the lane's sites" "grep -qx 'focused --integration-only $hb_base' '$hb_log' && ! grep -qx 'focused $hb_base' '$hb_log'"
hb_run "$hb_head" completed success
: > "$hb_log"
CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-green.out" 2>&1 && hb_code=0 || hb_code=$?
check "given a green full run at HEAD, the handback is green, its CI step naming the run" "[ '$hb_code' = 0 ] && grep -qE \"^  ok +CI's full set \" '$work/hb-ci-green.out' && grep -q 'CI run 7 passed' '$work/hb-ci-green.out' && [ \"\$(tail -n 2 '$work/hb-ci-green.out' | sed -n 1p)\" = 'Handback: green.' ]"
# GitHub's API answered a run's read with 502 in turn (29 Dec): both lanes' handbacks failed their CI step on green runs
# and ran focused.sh's 18 minutes for nothing. A read is tried again, three times at most (D-4167).
rm -f "$work/gh-tries".*
CBUILD_STUB_GH_502=2 CBUILD_STUB_GH_TRIES="$work/gh-tries" CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-502.out" 2>&1 && hb_code=0 || hb_code=$?
check "a run's read that GitHub answers with 502 twice is tried again, and the green run counts" "[ '$hb_code' = 0 ] && grep -q 'CI run 7 passed' '$work/hb-ci-502.out'"
CBUILD_STUB_GH_JOBS_502=1 CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-jobs.out" 2>&1 && hb_code=0 || hb_code=$?
check "a run whose jobs GitHub won't give 100 a page is read 25 a page, and the green run counts" "[ '$hb_code' = 0 ] && grep -q 'CI run 7 passed' '$work/hb-ci-jobs.out'"
hb_run "$hb_head" completed failure 'Browser shard (newest, chromium-desktop, 1 of 3):The shard'"'"'s spec files'
CBUILD_STUB_GH_JOBS_502=1 CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-jobs-red.out" 2>&1 && hb_code=0 || hb_code=$?
check "read 25 a page, a red run still fails it, naming the failed job" "[ '$hb_code' = 1 ] && grep -qF 'run 7 ended failure: Browser shard (newest, chromium-desktop, 1 of 3)' '$work/hb-ci-jobs-red.out'"
hb_run "$hb_head" completed success
rm -f "$work/gh-tries".*
CBUILD_STUB_GH_502=9 CBUILD_STUB_GH_TRIES="$work/gh-tries" CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-502s.out" 2>&1 && hb_code=0 || hb_code=$?
check "a read GitHub keeps refusing fails it, saying so" "[ '$hb_code' = 1 ] && grep -q 'gh could not read run 7: HTTP 502' '$work/hb-ci-502s.out'"
hb_run 0123456789abcdef0123456789abcdef01234567 completed success
CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-sha.out" 2>&1 && hb_code=0 || hb_code=$?
check "a run on another commit than HEAD fails it, saying so" "[ '$hb_code' = 1 ] && grep -q 'run 7 ran on 012345678, not HEAD' '$work/hb-ci-sha.out'"
hb_run "$hb_head" in_progress ''
CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-running.out" 2>&1 && hb_code=0 || hb_code=$?
check "a run still going fails it, saying how to wait" "[ '$hb_code' = 1 ] && grep -qF 'run 7 is still in_progress: wait for it (gh run watch 7)' '$work/hb-ci-running.out'"
hb_run "$hb_head" completed success
CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS='passed-code-0000' handback main --ci-run 7 > "$work/hb-ci-part.out" 2>&1 && hb_code=0 || hb_code=$?
check "a green run that is not the full set (no marker of HEAD's code) fails it" "[ '$hb_code' = 1 ] && grep -q 'run 7 is not CI.s full set' '$work/hb-ci-part.out'"
hb_run "$hb_head" completed failure 'Browser shard (newest, chromium-desktop, 1 of 3):The shard'"'"'s spec files'
CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-red.out" 2>&1 && hb_code=0 || hb_code=$?
check "a red run fails it, naming the failed job" "[ '$hb_code' = 1 ] && grep -qF 'run 7 ended failure: Browser shard (newest, chromium-desktop, 1 of 3)' '$work/hb-ci-red.out'"
# A step that reads its standard input took the steps listed after it, CI's among them, and a red run handed back
# "Handback: green." (m24-a, 22 Dec): no step reads the list.
CBUILD_STUB_READS=1 CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-stdin.out" 2>&1 && hb_code=0 || hb_code=$?
check "a step that reads its standard input leaves the steps after it to run: the red run still fails it" "[ '$hb_code' = 1 ] && grep -qE \"^  FAILED +CI's full set \" '$work/hb-ci-stdin.out'"
# A lane commits its .po alone (D-922), so CI's strict i18n check is red on a lane's branch that changed a string, and
# the steps after it in its job do not run. The browser shards are the step handed over: green, they pass it, and the
# handback's own i18n check, on the POT made as the landing makes it, still runs.
hb_run "$hb_head" completed failure 'Plugin Check, the zip and the update (newest):The i18n check (the POT current, the translations complete)'
: > "$hb_log"
CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-i18n.out" 2>&1 && hb_code=0 || hb_code=$?
check "a run red only at CI's strict i18n check passes the browser step, and the handback's own i18n check still runs (D-922)" "[ '$hb_code' = 0 ] && grep -qE \"^  ok +CI's full set \" '$work/hb-ci-i18n.out' && grep -qx 'composer i18n:check' '$hb_log'"
# D-3777: a green full run at HEAD has run every test focused.sh would pick, and the i18n check: with it, the site
# steps take CI as their site, so a lane whose sites are down, or busy elsewhere, can hand back.
hb_run "$hb_head" completed success
: > "$hb_log"
CBUILD_STUB_SITES_DOWN=1 CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-site.out" 2>&1 && hb_code=0 || hb_code=$?
check "with the sites down and a green full run at HEAD, the site steps read CI's run, and run nothing here (D-3777)" "[ '$hb_code' = 0 ] && grep -qE '^  ok +composer i18n:check +CI run 7 ran it at HEAD' '$work/hb-ci-site.out' && grep -qE '^  ok +bash tools/focused.sh +CI run 7 ran it at HEAD' '$work/hb-ci-site.out' && ! grep -qE '^composer i18n:|^focused --integration' '$hb_log'"
hb_run "$hb_head" completed failure 'Plugin Check, the zip and the update (newest):The i18n check (the POT current, the translations complete)'
CBUILD_STUB_SITES_DOWN=1 CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="$hb_marker" handback main --ci-run 7 > "$work/hb-ci-site-i18n.out" 2>&1 && hb_code=0 || hb_code=$?
check "a run red at its i18n check leaves the site steps owed: down, they fail (D-3777)" "[ '$hb_code' = 1 ] && grep -qE \"^  FAILED +composer i18n:check +the lane's sites are down\" '$work/hb-ci-site-i18n.out'"
check "with --ci-run and no ID, it stops with its usage" "! handback main --ci-run > /dev/null 2>&1"
git -C "$hb" reset -q --hard HEAD~1
: > "$hb_log"
CBUILD_STUB_WHOLE=1 handback main > "$work/hb-whole.out" 2>&1 && hb_code=0 || hb_code=$?
check "a plan focused.sh would run whole hands the browser step to CI's full set too (D-3777)" "[ '$hb_code' = 1 ] && grep -qE \"^  FAILED +CI's full set \" '$work/hb-whole.out' && grep -q 'the whole browser step' '$work/hb-whole.out' && grep -qx 'focused --integration-only $hb_base' '$hb_log'"
# A run red only at its i18n check covers no site step, so the fallback /verify runs here, and its failure counts.
hb_run "$(git -C "$hb" rev-parse HEAD)" completed failure 'Plugin Check, the zip and the update (newest):The i18n check (the POT current, the translations complete)'
: > "$hb_log"
CBUILD_STUB_UNMAPPED=1 CBUILD_STUB_FAIL=verify CBUILD_STUB_RUN="$work/run.json" CBUILD_STUB_ARTIFACTS="passed-code-$(cd "$hb" && bash tools/ci-code-hash.sh)" CBUILD_STUB_SITES_DOWN='' handback main --ci-run 7 > "$work/hb-verify-red.out" 2>&1 && hb_code=0 || hb_code=$?
check "and a red /verify fails the handback" "[ '$hb_code' = 1 ] && grep -qE '^  FAILED +bash tools/focused.sh ' '$work/hb-verify-red.out'"
printf 'x\n' >> "$hb/docs/x.md"
: > "$hb_log"
handback main > /dev/null 2>&1 && hb_code=0 || hb_code=$?
check "a tree with changes is refused, with nothing run: the handback reports a commit" "[ '$hb_code' = 1 ] && [ ! -s '$hb_log' ]"
git -C "$hb" checkout -q -- docs/x.md
# W0-4 (D-1835): a test that leaves a file behind under tests/ fails the handback, which names it.
: > "$hb_log"
CBUILD_STUB_LEAVE=1 handback main > "$work/hb-left.out" 2>&1 && hb_code=0 || hb_code=$?
check "a step that leaves an untracked file under tests/ fails the handback, which names the file" "[ '$hb_code' = 1 ] && grep -qE '^  FAILED +nothing left in tests/ +tests/Support/left/inline.php' '$work/hb-left.out'"
rm -rf "$hb/tests/Support/left"
check "with nothing left behind, the block says so" "grep -qE '^  ok +nothing left in tests/' '$work/hb-docs.out'"
# No decision lost (#314, D-2787): the handback holds every decision on its wave base to HEAD, so a lane that settles a
# merge by dropping one is red before it reports.
check "it checks every decision on the wave base is still here" "grep -qE '^  ok +bash tools/decisions-kept.sh' '$work/hb-docs.out'"
(
	cd "$hb"
	git switch -q main
	printf '### D-1 · The lead%ss\n' "'" > docs/DECISIONS.md
	git add -A && git commit -qm "The lead's decision"
	git switch -q lane
	git merge -q -s ours --no-edit main
)
: > "$hb_log"
handback main > "$work/hb-lost.out" 2>&1 && hb_code=0 || hb_code=$?
check "a lane that lost a decision on the wave base fails the handback, which names it" "[ '$hb_code' = 1 ] && grep -qE '^  FAILED +bash tools/decisions-kept.sh ' '$work/hb-lost.out' && grep -q 'D-1, \"D-1 · The lead' '$work/hb-lost.out'"
: > "$hb_log"
# D-3695: the checkout's sites running in another lane stop the handback before its first step, naming the lane's command.
cat > "$work/docker-stub.sh" << 'FAKE'
#!/usr/bin/env bash
case "$1" in
	ps) echo held ;;
	inspect) echo "$CBUILD_STUB_HERE" ;;
	port) echo "0.0.0.0:${CBUILD_STUB_HELD_PORT}" ;;
esac
FAKE
: > "$hb_log"
CBUILD_DOCKER="bash $work/docker-stub.sh" CBUILD_STUB_HERE="$hb" CBUILD_STUB_HELD_PORT=8900 handback main > "$work/hb-lane.out" 2>&1 && hb_code=0 || hb_code=$?
check "sites held in another lane stop the handback before its first step, naming the right command" "[ '$hb_code' = 1 ] && [ ! -s '$hb_log' ] && grep -q 'already run on :8900' '$work/hb-lane.out' && grep -q 'Run: bash tools/lane.sh 2 bash tools/handback.sh main' '$work/hb-lane.out'"
CBUILD_DOCKER="bash $work/docker-stub.sh" CBUILD_STUB_HERE="$hb" CBUILD_STUB_HELD_PORT=9990 handback main > "$work/hb-own.out" 2>&1 && hb_code=0 || hb_code=$?
check "sites in this run's own lane let it go on: the steps run" "! grep -q 'already run on' '$work/hb-own.out' && [ -s '$hb_log' ]"
: > "$hb_log"
# D-3695: Composer's 30-minute script limit is lifted for each of its steps, as CI's jobs lift it.
handback main > /dev/null 2>&1 || true
check "every Composer step of the handback runs with Composer's process limit lifted (D-3695)" "[ -s '$hb_log.timeouts' ] && ! grep -qvx 0 '$hb_log.timeouts'"
: > "$hb_log"
check "with no base, it stops with its usage" "! handback > /dev/null 2>&1 && [ ! -s '$hb_log' ]"
# D-3776: a step that needs the lane's sites is owed while they are down. The i18n check and focused.sh fail, saying so
# plainly, and run nothing; the steps that need no site still run, so one run shows every red line. Twice on 19 Dec a
# landing's two site checks went red only because the lane's sites had been stopped, and /verify's fallback, which skips
# its site steps with both sites down, would have passed.
: > "$hb_log"
CBUILD_STUB_SITES_DOWN=1 handback main > "$work/hb-down.out" 2>&1 && hb_code=0 || hb_code=$?
check "with the lane's sites down, the handback is red (D-3776)" "[ '$hb_code' = 1 ] && grep -q '^Handback: red, ' '$work/hb-down.out'"
check "and the i18n check and focused.sh each fail, saying the sites are down and how to start them" "grep -qE \"^  FAILED +composer i18n:check +the lane's sites are down: start them \\(npm run env:start in this lane\\)\$\" '$work/hb-down.out' && grep -qE \"^  FAILED +bash tools/focused.sh +the lane's sites are down: start them \\(npm run env:start in this lane\\)\$\" '$work/hb-down.out'"
check "with neither run, and the steps that need no site still run" "! grep -qE '^composer i18n:|^focused [^-]' '$hb_log' && grep -qx 'composer check' '$hb_log' && grep -qx 'npm run build' '$hb_log'"
check "and it says so before its first step, naming the ports" "grep -q \"^The lane's sites are down (the browser site on :9990 and the integration site on :9991)\" '$work/hb-down.out'"
# /verify, the fallback for a change focused.sh can't map, passes with both sites down, its site steps skipped: the
# handback reads that line as the sites being down, never as a pass (D-3776).
hb_stub verify-down 'echo "VERIFIED, but wp-env is down on :9990 and :9991: the integration suite, i18n, Plugin Check and the browsers were skipped"'
: > "$hb_log"
CBUILD_STUB_UNMAPPED=1 hb_verify="bash $work/verify-down-stub.sh" handback main > "$work/hb-verify-down.out" 2>&1 && hb_code=0 || hb_code=$?
check "a fallback /verify that skipped its site steps fails the handback, saying the sites are down (D-3776)" "[ '$hb_code' = 1 ] && grep -qE '^  FAILED +bash tools/focused.sh ' '$work/hb-verify-down.out' && grep -q \"the lane's sites are down: start them (npm run env:start in this lane)\" '$work/hb-verify-down.out'"

# The handback runs what CI's scope, static, js and mutation jobs run, so the two can't drift: each command those jobs
# run (a Composer or npm script, a tools/ script, php -l, the secrets scan) is one the handback runs, or reaches through
# composer.json's or package.json's scripts, or one it names as not run, with its reason. The scope job was left out
# until the 1.10.0 audit (CI-3, D-2865): its workflow lint and secrets scan were in neither list.
ci_commands() { # <ci.yml>: the commands the scope, static, js and mutation jobs run, and the scope job's secrets scan
	awk '
		/^  [a-z][a-z-]*:$/ { job = $1; sub(/:$/, "", job); inrun = 0; next }
		job != "scope" && job != "static" && job != "js" && job != "mutation" { next }
		inrun && match($0, /^ */) && RLENGTH > runindent { print; next }
		{ inrun = 0 }
		/^ *(- )?run: *\|/ { inrun = 1; match($0, /^ */); runindent = RLENGTH; next }
		/^ *(- )?run: / { sub(/^ *(- )?run: */, ""); print }
		/^ *- uses: gitleaks\// { print "gitleaks" }
	' "$1" | sed 's/#.*//' | grep -oE 'composer [a-z][a-z0-9:-]*|npm (ci|run [a-z][a-z0-9:-]*)|bash tools/[A-Za-z0-9_-]+\.sh|php -l|^gitleaks$' | sort -u
}
expand_command() { # <command>: it, and what composer.json's or package.json's scripts run under it
	local line name
	echo "$1"
	case "$1" in
		"composer "*)
			name="${1#composer }"
			while IFS= read -r line; do
				case "$line" in
					"@php "*) ;;
					@*) expand_command "composer ${line#@}" ;;
				esac
				grep -oE 'bash tools/[A-Za-z0-9_-]+\.sh' <<< "$line" || true
			done <<< "$(jq -r --arg n "$name" '.scripts[$n] // empty | if type == "array" then .[] else . end' composer.json)"
			;;
		"npm run "*)
			name="${1#npm run }"
			while IFS= read -r line; do
				line="$(sed -E 's/^ +//; s/ +$//' <<< "$line")"
				case "$line" in
					"npm run "*) expand_command "$(cut -d' ' -f1-3 <<< "$line")" ;;
				esac
				grep -oE 'bash tools/[A-Za-z0-9_-]+\.sh' <<< "$line" || true
			done <<< "$(jq -r --arg n "$name" '.scripts[$n] // empty' package.json | sed 's/&&/\
/g')"
			;;
	esac
}
drift() { # <ci.yml>: the commands CI's jobs run that the handback neither runs nor names
	local covered command
	covered="$work/covered"
	: > "$covered"
	while IFS="$(printf '\t')" read -r kind command _; do
		if [ "$kind" = run ]; then expand_command "$command" >> "$covered"; else echo "$command" >> "$covered"; fi
	done <<< "$(bash tools/handback.sh --steps)"
	ci_commands "$1" | while IFS= read -r command; do
		grep -qxF "$command" "$covered" || echo "$command"
	done
}
check "CI's jobs run commands the selftest can read (composer check's parts, npm run check, Infection, StrykerJS)" "[ \"\$(ci_commands .github/workflows/ci.yml | grep -cE '^(composer (lint|gates|test:coverage)|npm run (check|budget|mutate:js)|bash tools/infection.sh)$')\" = 7 ]"
# shellcheck disable=SC2034 # read by check's eval.
drifted="$(drift .github/workflows/ci.yml)"
# shellcheck disable=SC2034 # read by check's eval.
read_commands="$(ci_commands .github/workflows/ci.yml)"
check "the scope job's lint and scan are among them (CI-3)" "grep -qx 'bash tools/workflow-lint.sh' <<< \"\$read_commands\" && grep -qx gitleaks <<< \"\$read_commands\""
check "every command CI's scope, static, js and mutation jobs run, the handback runs or names as not run with its reason" "[ -z \"\$drifted\" ] || { echo \"\$drifted\"; false; }"
awk '{ print } /^      - run: composer api:check$/ { print "      - run: composer api:new" }' .github/workflows/ci.yml > "$work/ci-drifted.yml"
check "a step added to CI's static job that the handback doesn't run is found" "[ \"\$(drift '$work/ci-drifted.yml')\" = 'composer api:new' ]"
check "every command the handback names as not run has its reason" "bash tools/handback.sh --steps | awk -F '\t' '\$1 == \"not\" && \$3 == \"\" { bad = 1 } END { exit bad }'"

# The landing runs the handback (W0-3, D-1836): focused.sh's landing mode hands the landing tree to it, against
# origin/main unless given a base, so the domain's coverage and composer infection:diff run before the push.
cd "$root"
printf '#!/usr/bin/env bash\necho "handback $*" >> "$CBUILD_STUB_LOG"\n' > "$work/handback-stub.sh"
: > "$hb_log"
check "focused.sh --landing runs the handback against origin/main" "CBUILD_HANDBACK='bash $work/handback-stub.sh' bash tools/focused.sh --landing > /dev/null 2>&1 && [ \"\$(cat '$hb_log')\" = 'handback origin/main' ]"
: > "$hb_log"
check "and against the base it is given" "CBUILD_HANDBACK='bash $work/handback-stub.sh' bash tools/focused.sh --landing m18 > /dev/null 2>&1 && [ \"\$(cat '$hb_log')\" = 'handback m18' ]"
: > "$hb_log"
check "--landing with --dry-run or --browser-only is refused, with nothing run" "! CBUILD_HANDBACK='bash $work/handback-stub.sh' bash tools/focused.sh --landing --dry-run > /dev/null 2>&1 && ! CBUILD_HANDBACK='bash $work/handback-stub.sh' bash tools/focused.sh --browser-only --landing > /dev/null 2>&1 && [ ! -s '$hb_log' ]"

if [ "$fail" -ne 0 ]; then
	echo "Landing selftest: FAILED"
	exit 1
fi
echo "Landing selftest: every case holds."
