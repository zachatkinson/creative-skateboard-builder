#!/usr/bin/env bash
# The self-test of `php tools/gate-decisions.php --fix` (#314, D-2789): docs/DECISIONS.md put back in step by moving
# entries and index lines and writing the missing index lines, nothing else changed. Every file it works on is a copy in
# a temporary folder: gate 44's snippets, and the decisions as HEAD holds them (or $CBUILD_DECISIONS_REF's: a commit
# or a tree; the pre-commit hook passes the staged tree, D-3950).
set -euo pipefail
# The scaffold: $root, $work, check() (tools/lib/selftest.sh).
# shellcheck source=tools/lib/selftest.sh
source "$(dirname "$0")/lib/selftest.sh"
fix() { php "$root/tools/gate-decisions.php" --fix "$1" > "$work/out" 2>&1; }
in_step() { [ -z "$(php "$root/tools/gate-decisions.php" "$1" || true)" ]; }
# shellcheck disable=SC2329,SC2317 # run through check's eval
same_lines() { # <before> <after> <added>: the after's non-blank lines are the before's and the added, as multisets
	# GNU grep given an empty pattern file prints no count at all where BSD grep prints 0, so an empty <added> takes
	# no grep -f, and each count is wc -l's, which both print alike (D-2789).
	if [ -s "$3" ]; then
		# shellcheck disable=SC2126 # grep -c is the count that differs between GNU and BSD with -f; wc -l doesn't
		diff <(grep -v '^$' "$1" | LC_ALL=C sort) <(grep -v '^$' "$2" | grep -vxFf "$3" | LC_ALL=C sort) > /dev/null \
			&& [ "$(grep -v '^$' "$2" | { grep -xFf "$3" || true; } | wc -l)" -eq "$(grep -v '^$' "$3" | wc -l)" ]
	else
		diff <(grep -v '^$' "$1" | LC_ALL=C sort) <(grep -v '^$' "$2" | LC_ALL=C sort) > /dev/null
	fi
}
# shellcheck disable=SC2329,SC2317 # run through check's eval
added() { # <before> <after>: the lines the after has and the before hasn't
	LC_ALL=C comm -13 <(grep -v '^$' "$1" | LC_ALL=C sort) <(grep -v '^$' "$2" | LC_ALL=C sort) > "$work/added"
}

fixtures=tests/Fixtures/gates
for name in 44-a-heading-out-of-order 44-a-heading-with-no-index-line 44-an-index-line-out-of-order; do
	cp "$fixtures/$name.decisions.md.fixture" "$work/$name.md"
	cp "$work/$name.md" "$work/$name.before"
	check "$name: fixed" "fix '$work/$name.md'"
	check "$name: the result passes the gate" "in_step '$work/$name.md'"
	added "$work/$name.before" "$work/$name.md"
	check "$name: no line changed, only moved or added" "same_lines '$work/$name.before' '$work/$name.md' '$work/added'"
	cp "$work/$name.md" "$work/$name.once"
	check "$name: a second run changes nothing" "fix '$work/$name.md' && cmp -s '$work/$name.once' '$work/$name.md'"
done
check "the missing index line is written as the others are, in its neighbour's area" \
	"[ \"\$(grep -A1 -xF -- '- [D-1 · Decision 1 · 2026-12-09](#d-1--decision-1--2026-12-09)' '$work/44-a-heading-with-no-index-line.md' | sed -n 2p)\" = '- [D-2 · Decision 2 · 2026-12-09](#d-2--decision-2--2026-12-09)' ]"
check "the headings come in number order, each with its body" \
	"[ \"\$(grep -A2 '^### D-' '$work/44-a-heading-out-of-order.md' | grep -v '^--$' | tr '\n' '|')\" = '### D-1 · Decision 1 · 2026-12-09||Why 1.|### D-2 · Decision 2 · 2026-12-09||Why 2.|### D-3 · Decision 3 · 2026-12-09||Why 3.|' ]"
for name in 44-a-heading-twice 44-an-index-line-twice 44-an-index-line-with-no-heading; do
	cp "$fixtures/$name.decisions.md.fixture" "$work/$name.md"
	check "$name: refused for a person, the file untouched" \
		"! fix '$work/$name.md' && grep -q 'a person' '$work/out' && cmp -s '$fixtures/$name.decisions.md.fixture' '$work/$name.md'"
done
cp "$fixtures/0-clean-decisions-in-step.decisions.md.fixture" "$work/clean.md"
check "a file in step is left as it is" "fix '$work/clean.md' && cmp -s '$fixtures/0-clean-decisions-in-step.decisions.md.fixture' '$work/clean.md'"

# The commit's own decisions, so the cases are the same on every machine and after the milestone's branch is gone (CI-4,
# D-2865): the branch's ref was read where a checkout had it and HEAD's where it had not. A ref given by hand that
# cannot be read fails, and is never swapped for another. Since the split (D-3780) a commit holds one file a decision
# under docs/decisions/ and the two indexes, and the fix is run on that folder; a ref from before it holds the single
# docs/DECISIONS.md, which is fixed as before. The folder is copied through an index of the test's own, as git archive
# leaves out what .gitattributes export-ignores, docs/ with it.
ref="${CBUILD_DECISIONS_REF:-HEAD}"
if ! git rev-parse --verify --quiet "${ref}^{tree}" > /dev/null; then
	echo "FAILED: ${ref} is neither a commit nor a tree."
	exit 1
fi
if git cat-file -e "${ref}:docs/decisions" 2> /dev/null; then
	export GIT_INDEX_FILE="$work/index"
	git read-tree "$ref"
	{ echo docs/DECISIONS.md; git ls-tree -r --name-only "$ref" -- docs/decisions; } \
		| git checkout-index --prefix="$work/real/" --stdin
	unset GIT_INDEX_FILE
	cp -R "$work/real" "$work/real.before"
	check "the commit's decisions: fixed" "fix '$work/real/docs/decisions'"
	cat "$work/out"
	check "the commit's decisions: the result passes the gate" "in_step '$work/real/docs/decisions'"
	check "the commit's decisions: in step, so nothing changed" "diff -r '$work/real.before' '$work/real' > /dev/null"
	check "the commit's decisions: a second run changes nothing" \
		"fix '$work/real/docs/decisions' && diff -r '$work/real.before' '$work/real' > /dev/null"
else
	if ! git show "${ref}:docs/DECISIONS.md" > "$work/real.md" 2> /dev/null; then
		echo "FAILED: ${ref} holds neither docs/decisions/ nor docs/DECISIONS.md to fix."
		exit 1
	fi
	cp "$work/real.md" "$work/real.before"
	check "the commit's decisions: fixed" "fix '$work/real.md'"
	cat "$work/out"
	check "the commit's decisions: the result passes the gate" "in_step '$work/real.md'"
	added "$work/real.before" "$work/real.md"
	check "the commit's decisions: no line changed, only moved, and what is added is index lines" \
		"same_lines '$work/real.before' '$work/real.md' '$work/added' && ! grep -qv '^- \[D-' '$work/added'"
	cp "$work/real.md" "$work/real.once"
	check "the commit's decisions: a second run changes nothing" "fix '$work/real.md' && cmp -s '$work/real.once' '$work/real.md'"
fi

if [ "$fail" -ne 0 ]; then
	echo "Decisions fix self-test: FAILED"
	exit 1
fi
echo "Decisions fix self-test: every case holds."
