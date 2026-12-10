#!/usr/bin/env bash
# The self-test of tools/no-git-stash.sh, the PreToolUse hook that refuses git stash in any form (Zach, 8 Dec; D-2490).
# Each case is a Bash tool call as Claude Code hands it to the hook on stdin. A refusal is exit 2, which blocks the call.
set -euo pipefail
cd "$(dirname "$0")/.."
fail=0
call() { jq -cn --arg c "$1" '{tool_name: "Bash", tool_input: {command: $c}}'; }
refused() {
	local rc=0
	call "$1" | bash tools/no-git-stash.sh >/dev/null 2>&1 || rc=$?
	if [ "$rc" -eq 2 ]; then echo "ok: refuses: $1"; else echo "FAILED: refuses (exit ${rc}): $1"; fail=1; fi
}
allowed() {
	local rc=0
	call "$1" | bash tools/no-git-stash.sh >/dev/null 2>&1 || rc=$?
	if [ "$rc" -eq 0 ]; then echo "ok: allows: $1"; else echo "FAILED: allows (exit ${rc}): $1"; fail=1; fi
}

refused 'git stash'
refused 'git stash list'
refused 'git stash pop'
refused 'git stash push -m wip'
refused 'git -C ../csb-k stash list'
refused 'git -C "/tmp/a b" stash'
refused 'git --no-pager stash list'
refused 'git -c core.pager=cat stash show'
refused 'cd ../csb-k && git stash'
refused 'ls; git stash'
refused 'true || git stash'
refused 'git status | git stash'
refused 'echo "$(git stash list)"'
refused '(git stash)'
refused 'GIT_DIR=x git stash'
refused 'env -u GIT_DIR git stash'
refused 'if true; then git stash; fi'
refused "$(printf 'cd /tmp\ngit stash list')"
# What the shared parse of what runs (tools/hook-code.awk, #313) must still find: code beside, around and after the text
# it drops, a quoted subcommand, git by its path, behind sudo or nohup, its options with = or a separate argument, and a
# line continued with a backslash.
refused 'x=$(git stash list)'
refused 'echo `git stash list`'
refused 'echo "files: $(git -C ../csb-k stash list)"'
refused 'git "stash" list'
refused "git 'stash'"
refused '/usr/bin/git stash'
refused 'sudo git stash'
refused 'nohup git stash pop'
refused 'git --git-dir=.git stash list'
refused 'git --git-dir .git --work-tree . stash'
refused "$(printf 'git \\\nstash list')"
refused "$(printf 'cat <<EOF\nnotes\nEOF\ngit stash')"
refused "$(printf 'echo one # a comment\ngit stash drop')"
refused 'git commit -m "a message" && git stash'

allowed 'git status'
allowed 'git stash-like-name-is-not-a-command'
allowed 'git commit -m "the hook refuses git stash in any form"'
allowed "grep -n 'git stash' docs/DECISIONS.md"
allowed 'echo git stash'
# The words alone, in text that never runs (#313): a here-document's body, a commit message, an echo, a grep's pattern,
# a comment and an issue's body, each with a separator before the words that a match on the raw text took for code.
allowed "$(printf 'cat > brief.md <<'"'"'EOF'"'"'\ngit stash is never run here, in any form\nEOF')"
allowed "$(printf 'cat <<-EOF\n\tgit stash list\n\tEOF\necho written')"
allowed 'git commit -m "Tools: never git stash; (git stash list) is refused too"'
allowed 'echo "the hook refuses: git stash | git stash pop"'
allowed "grep -nE '(^|;) *git stash' tools/*.sh"
allowed "$(printf '# then: git stash\ngit status')"
allowed 'gh issue create --title "A hook" --body "It refused (git stash list) in a heredoc"'

# A call with no command, as another tool's would be, is let through.
rc=0
echo '{"tool_name":"Read","tool_input":{"file_path":"/x"}}' | bash tools/no-git-stash.sh >/dev/null 2>&1 || rc=$?
if [ "$rc" -eq 0 ]; then echo 'ok: allows a call with no command'; else echo "FAILED: allows a call with no command (exit ${rc})"; fail=1; fi

# The refusal says why and what to do instead.
message="$(call 'git stash' | bash tools/no-git-stash.sh 2>&1 >/dev/null || true)"
if grep -q 'worktree' <<<"$message"; then echo 'ok: the refusal names what to do instead'; else echo "FAILED: the refusal names what to do instead: ${message}"; fail=1; fi

# The project's settings run the hook on every Bash call.
if jq -e '.hooks.PreToolUse[] | select(.matcher == "Bash") | .hooks[] | select(.command | test("tools/no-git-stash\\.sh"))' .claude/settings.json >/dev/null; then
	echo 'ok: .claude/settings.json runs the hook before each Bash call'
else
	echo 'FAILED: .claude/settings.json runs the hook before each Bash call'
	fail=1
fi
exit "$fail"
