#!/usr/bin/env bash
# A PreToolUse hook on Claude Code's Bash tool, run by .claude/settings.json: it refuses any command that runs
# git stash, in any form (Zach, 8 Dec 2026; D-2490). The stash list is one list shared by every worktree of the
# repository, so one agent's stash or pop takes or drops another checkout's work.
#
# It reads the tool call's JSON on stdin and exits 2, which blocks the call and hands stderr to Claude, when git is run
# in a command position (the start of a line, or after ; & | ( { $( or a backquote, or then, do or else), with any
# variable assignments, env, sudo, command or exec before it and any of git's own options after it, then stash.
# git stash named in a commit message, a grep or an echo is let through. tools/no-git-stash-selftest.sh holds the cases.
set -euo pipefail
command="$(jq -r '.tool_input.command // empty')"
[ -n "$command" ] || exit 0
word='("[^"]*"|'"'"'[^'"'"']*'"'"'|[^[:space:];&|()]+)'
assign='[A-Za-z_][A-Za-z0-9_]*=[^[:space:]]*[[:space:]]+'
start='(^|[;&|({`]|\$\(|(^|[[:space:]])(then|do|else)[[:space:]])'
prefix="(((sudo|command|exec)[[:space:]]+)|(env([[:space:]]+-[^[:space:]]+([[:space:]]+${word})?)*[[:space:]]+)|${assign})*"
options="([[:space:]]+(-[cC]|--git-dir|--work-tree|--namespace|--exec-path)[[:space:]]+${word}|[[:space:]]+-[^[:space:]]+)*"
re="${start}[[:space:]]*${prefix}git${options}[[:space:]]+stash([^[:alnum:]_-]|$)"
if grep -Eq -- "$re" <<<"$command"; then
	cat >&2 <<'MESSAGE'
Refused: git stash, in any form, list included, is not run in this project (Zach, 8 Dec 2026; D-2490). Every worktree
shares one stash list, so a stash or pop here takes or drops another checkout's work.
Instead: commit work in progress on its own branch, save a patch with git diff > file, or make a clean copy with
git worktree add. To see another checkout's changes, run git -C <checkout> status or git -C <checkout> diff.
MESSAGE
	exit 2
fi
exit 0
