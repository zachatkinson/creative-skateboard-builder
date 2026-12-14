#!/usr/bin/env bash
# A PreToolUse hook on Claude Code's Bash tool, run by .claude/settings.json: it refuses any command that runs
# git stash, in any form (Zach, 8 Dec 2026; D-2490). The stash list is one list shared by every worktree of the
# repository, so one agent's stash or pop takes or drops another checkout's work.
#
# It reads the tool call's JSON on stdin and exits 2, which blocks the call and hands stderr to Claude, when a command
# is git, by its name or a path to it, and stash, quoted or not, follows any of git's own options. It reads only what
# runs: tools/hook-code.awk drops what never runs first (here-document bodies no shell reads, comments, and quoted text
# but for the $( ) and backquotes inside double quotes and the text after a shell's -c; #313, D-2785), and what stands
# before a command's name: assignments, redirections, and sudo, env, timeout, xargs, time, find -exec and their kin
# (CI-1, ALL-N-3, D-2860). So git stash named in a commit message, a here-document, a grep or an echo is let through.
# A git behind a variable or eval gets past it; the rule still holds there. tools/no-git-stash-selftest.sh holds the
# cases.
set -euo pipefail
command="$(jq -r '.tool_input.command // empty')"
[ -n "$command" ] || exit 0
# A parse that fails refuses any command that names the stash, so a broken helper refuses more, never less.
if ! code="$(awk -f "$(dirname "$0")/hook-code.awk" <<<"$command")"; then
	code=''
	case "$command" in *stash*) code='git stash' ;; esac
fi
rc=0
awk '
{
	nt = split($0, tok, /[ \t]+/)
	cmdpos = 1
	for (k = 1; k <= nt; k++) {
		w = tok[k]
		if (w == "") continue
		if (w == ";") { cmdpos = 1; continue }
		if (!cmdpos) continue
		cmdpos = 0
		if (w != "git" && w !~ /\/git$/) continue
		for (m = k + 1; m <= nt && tok[m] != ";"; m++) {
			t = tok[m]
			if (t ~ /^(-C|-c|--git-dir|--work-tree|--namespace|--exec-path|--config-env|--attr-source|--super-prefix)$/) { m++; continue }
			if (t ~ /^-/) continue
			if (t == "stash") exit 3
			break
		}
	}
}' <<<"$code" || rc=$?
if [ "$rc" -ne 0 ]; then
	cat >&2 <<'MESSAGE'
Refused: git stash, in any form, list included, is not run in this project (Zach, 8 Dec 2026; D-2490). Every worktree
shares one stash list, so a stash or pop here takes or drops another checkout's work.
Instead: commit work in progress on its own branch, save a patch with git diff > file, or make a clean copy with
git worktree add. To see another checkout's changes, run git -C <checkout> status or git -C <checkout> diff.
MESSAGE
	exit 2
fi
exit 0
