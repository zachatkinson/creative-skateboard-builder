#!/usr/bin/env bash
# tools/mutate-js.sh's --diff, held to what it promises (D-1081), in a throwaway repository with a stand-in for
# StrykerJS that notes its arguments:
# - each changed hunk is a mutation range on its new lines, a new file (committed or not) is mutated whole, and a
#   type declaration, a removal and a file outside assets/src are not;
# - the base is the merge base, so a commit on the base branch after the fork is not the branch's change;
# - with no TypeScript line changed it runs nothing and passes; without --diff it mutates every file;
# - a base that is not a commit is a usage error, and StrykerJS's own options pass through.
set -euo pipefail
# A hook's git variables would point this at the checkout that runs it, not at its throwaway repository (D-1048).
unset GIT_DIR GIT_INDEX_FILE GIT_WORK_TREE GIT_PREFIX GIT_COMMON_DIR GIT_OBJECT_DIRECTORY GIT_ALTERNATE_OBJECT_DIRECTORIES
# The scaffold: $root, $work, check() and the throwaway repository (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
selftest_repo
mkdir -p tools assets/src/builder assets/src/admin src
cp "$root/tools/mutate-js.sh" tools/
cat > "$work/stryker" <<'STUB'
#!/usr/bin/env bash
printf '%s\n' "$*" >> "$CBUILD_STUB_LOG"
STUB
export CBUILD_STRYKER="bash $work/stryker"
export CBUILD_STUB_LOG="$work/stryker.log"
for n in 1 2 3 4 5 6 7 8 9 10; do echo "export const a${n} = ${n};"; done > assets/src/builder/view.ts
for n in 1 2 3 4 5; do echo "export const g${n} = ${n};"; done > assets/src/admin/gone.ts
echo 'export type T = number;' > assets/src/builder/types.d.ts
echo '<?php' > src/Probe.php
git add -A && git commit -qm base
git switch -qc lane
sed -i.bak 's/a3 = 3/a3 = 33/' assets/src/builder/view.ts
sed -i.bak 's/a9 = 9;/a9 = 9;\nexport const b1 = 1;\nexport const b2 = 2;/' assets/src/builder/view.ts
sed -i.bak '/a6 = 6/d' assets/src/builder/view.ts
rm assets/src/builder/view.ts.bak
printf 'export const c1 = 1;\nexport const c2 = 2;\n' > assets/src/admin/added.ts
git rm -q assets/src/admin/gone.ts
echo 'export type U = string;' >> assets/src/builder/types.d.ts
echo '// php' >> src/Probe.php
git add -A && git commit -qm lane
# main moves on after the fork: its change is not the lane's.
git switch -q main
echo "export const m1 = 1;" > assets/src/builder/main-only.ts
git add -A && git commit -qm "main moves on"
git switch -q lane
printf 'export const n1 = 1;\n' > assets/src/admin/new.ts

run() { : > "$CBUILD_STUB_LOG"; bash tools/mutate-js.sh "$@" > "$work/out" 2>&1; }
check "--diff passes" "run --diff main"
expected='run stryker.config.mjs --mutate assets/src/admin/added.ts:1-2,assets/src/builder/view.ts:3-3,assets/src/builder/view.ts:9-10,assets/src/admin/new.ts'
check "each changed hunk is a range, a new file whole, and a removal, a .d.ts and PHP are left out" "[ \"\$(cat '$CBUILD_STUB_LOG')\" = '$expected' ]"
check "main's commit after the fork is not mutated" "! grep -q main-only '$CBUILD_STUB_LOG'"
check "it says how many ranges and files" "grep -q 'StrykerJS on the lines changed since main: 4 range(s) in 3 file(s).' '$work/out'"
check "StrykerJS's own options pass through" "run --diff main --concurrency 2 && grep -q -- '--concurrency 2\$' '$CBUILD_STUB_LOG'"
check "without --diff every file is mutated" "run && [ \"\$(cat '$CBUILD_STUB_LOG')\" = 'run stryker.config.mjs' ]"
check "--incremental still passes through" "run --incremental && [ \"\$(cat '$CBUILD_STUB_LOG')\" = 'run stryker.config.mjs --incremental' ]"
rm assets/src/admin/new.ts
check "with no TypeScript line changed it runs nothing and passes" "run --diff HEAD && [ ! -s '$CBUILD_STUB_LOG' ] && grep -q 'nothing to mutate' '$work/out'"
mkdir -p tests/js && echo "import { a1 } from '../e2e/support/net';" > tests/js/net.test.ts
check "with no TypeScript line changed but a test added, StrykerJS's initial run is made alone" "run --diff HEAD && [ \"\$(cat '$CBUILD_STUB_LOG')\" = 'run stryker.config.mjs --dryRunOnly' ] && grep -q 'initial run alone' '$work/out'"
git add tests/js/net.test.ts && git commit -qm 'a test'
check "and so for a test committed since the base" "run --diff HEAD~1 && [ \"\$(cat '$CBUILD_STUB_LOG')\" = 'run stryker.config.mjs --dryRunOnly' ]"
check "a base that is not a commit is a usage error" "! run --diff no-such-ref && [ ! -s '$CBUILD_STUB_LOG' ] && grep -q 'no-such-ref is not a commit' '$work/out'"
check "--diff with no base is a usage error" "! run --diff && [ ! -s '$CBUILD_STUB_LOG' ]"

if [ "$fail" -ne 0 ]; then
	echo "mutate-js selftest: FAILED"
	exit 1
fi
echo "mutate-js selftest: every case holds."
