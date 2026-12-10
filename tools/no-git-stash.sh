#!/usr/bin/env bash
# A PreToolUse hook on Claude Code's Bash tool, run by .claude/settings.json: it refuses any command that runs
# git stash, in any form (Zach, 8 Dec 2026; D-2490). The stash list is one list shared by every worktree of the
# repository, so one agent's stash or pop takes or drops another checkout's work.
#
# It reads the tool call's JSON on stdin and exits 2, which blocks the call and hands stderr to Claude, when git is run
# in a command position (the start of a line, or after ; & | && || ( { $( or a backquote, or then, do, else, ! or the
# like), by its name or a path to it, with any variable assignments, sudo, nohup, env, command, exec or time before it
# and any of git's own options after it, then stash, quoted or not. It reads only the code: tools/hook-code.awk drops
# what never runs first, here-document bodies, comments and quoted text but for the $( ) and backquotes inside double
# quotes (#313, D-2785). So git stash named in a commit message, a here-document, a grep or an echo is let through.
# A git behind a variable, eval or bash -c gets past it; the rule still holds there. tools/no-git-stash-selftest.sh
# holds the cases.
set -euo pipefail
command="$(jq -r '.tool_input.command // empty')"
[ -n "$command" ] || exit 0
# A parse that fails leaves the command whole to walk, so a broken helper refuses more, never less.
code="$(awk -f "$(dirname "$0")/hook-code.awk" <<<"$command")" || code="$command"
rc=0
awk '
{
	nt = split($0, tok, /[ \t]+/)
	cmdpos = 1; flags = 0
	for (k = 1; k <= nt; k++) {
		w = tok[k]
		if (w == "") continue
		if (w == ";") { cmdpos = 1; flags = 0; continue }
		if (!cmdpos) continue
		# A prefix command is followed by its own options, and some take a value: sudo -u root, env -u NAME, nice -n 5.
		if (flags && w ~ /^-/) { if (w ~ /^-[ugCSn]$/) k++; continue }
		if (w ~ /^[A-Za-z_][A-Za-z0-9_]*=/ || w ~ /^(!|then|else|do|if|elif|while|until|time)$/) continue
		if (w ~ /^(sudo|nohup|env|command|exec|nice)$/) { flags = 1; continue }
		if (w == "git" || w ~ /\/git$/) {
			for (m = k + 1; m <= nt && tok[m] != ";"; m++) {
				t = tok[m]
				if (t ~ /^(-C|-c|--git-dir|--work-tree|--namespace|--exec-path|--config-env)$/) { m++; continue }
				if (t ~ /^-/) continue
				if (t == "stash") exit 3
				break
			}
		}
		cmdpos = 0; flags = 0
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
