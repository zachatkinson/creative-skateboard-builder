#!/usr/bin/env bash
# A PreToolUse hook on Claude Code's Bash tool, run by .claude/settings.json: it refuses a command that waits on
# pgrep -f inside an until or while loop (Zach, 9 Dec 2026; D-2776). pgrep -f matches every process's whole command
# line, the waiting shell's own among them, and that line holds the name it waits for, so the loop never ends: about
# 40 such waits ran for up to six days before 9 December.
#
# It reads the tool call's JSON on stdin and exits 2, which blocks the call and hands stderr to Claude, when pgrep is
# run in a command position with -f among its flags (-f, -fl, -lf, --full) anywhere inside an until or while loop: in
# its condition, its body, a subshell or $( ) in either, or a loop nested in a for. It reads only the code:
# tools/hook-code.awk, shared with tools/no-git-stash.sh, drops what never runs first, here-document bodies, comments,
# and quoted text but for the $( ) and backquotes inside double quotes. So a one-off pgrep -f, pgrep -x or a kill -0
# loop, and the words in an echo, a grep or a commit message, are let through. tools/no-self-wait-selftest.sh holds the cases.
set -euo pipefail
command="$(jq -r '.tool_input.command // empty')"
[ -n "$command" ] || exit 0
# What runs, as words: tools/hook-code.awk drops what never runs (#313, D-2785). A parse that fails lets the call
# through, as one here would block every Bash call; the self-test in composer gates is what catches it.
code="$(awk -f "$(dirname "$0")/hook-code.awk" <<<"$command")" || exit 0
rc=0
awk '
function separator(w) { return w == ";" }
{
	nt = split($0, tok, /[ \t]+/)
	# Walk the words: a loop keyword in a command position opens a loop, done closes the innermost.
	cmdpos = 1; sp = 0; waits = 0
	for (k = 1; k <= nt; k++) {
		w = tok[k]
		if (w == "") continue
		if (separator(w)) { cmdpos = 1; continue }
		if (!cmdpos) continue
		if (w ~ /^[A-Za-z_][A-Za-z0-9_]*=/ || w ~ /^(!|sudo|command|exec|env|time|then|else|do|if|elif)$/) continue
		if (w == "while" || w == "until") { kind[++sp] = 1; waits++; continue }
		if (w == "for" || w == "select") { kind[++sp] = 0; cmdpos = 0; continue }
		if (w == "done") { if (sp > 0) { waits -= kind[sp]; sp-- }; cmdpos = 0; continue }
		if (waits > 0 && (w == "pgrep" || w ~ /\/pgrep$/)) {
			for (m = k + 1; m <= nt && !separator(tok[m]); m++) {
				if (tok[m] ~ /^-[A-Za-z]*f/ || tok[m] == "--full") exit 3
			}
		}
		cmdpos = 0
	}
}' <<<"$code" || rc=$?
if [ "$rc" -eq 3 ]; then
	cat >&2 <<'MESSAGE'
Refused: a loop that waits on pgrep -f never ends (Zach, 9 Dec 2026; D-2776). pgrep -f matches whole command lines,
and the waiting shell's own command line holds the name it waits for, so pgrep always finds the wait itself. About
40 such loops ran for up to six days.
Instead: run the job with the Bash tool's run_in_background and wait for its notice, or wait on its PID:
while kill -0 "$pid" 2>/dev/null; do sleep 10; done. A one-off pgrep -f check, outside a loop, is fine.
MESSAGE
	exit 2
fi
exit 0
