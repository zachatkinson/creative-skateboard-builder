#!/usr/bin/env bash
# The self-test of tools/no-self-wait.sh, the PreToolUse hook that refuses a loop waiting on pgrep -f (Zach, 9 Dec;
# D-2776). Each case is a Bash tool call as Claude Code hands it to the hook on stdin. A refusal is exit 2, which blocks
# the call.
set -euo pipefail
cd "$(dirname "$0")/.."
fail=0
call() { jq -cn --arg c "$1" '{tool_name: "Bash", tool_input: {command: $c}}'; }
refused() {
	local rc=0
	call "$1" | bash tools/no-self-wait.sh >/dev/null 2>&1 || rc=$?
	if [ "$rc" -eq 2 ]; then echo "ok: refuses: $1"; else echo "FAILED: refuses (exit ${rc}): $1"; fail=1; fi
}
allowed() {
	local rc=0
	call "$1" | bash tools/no-self-wait.sh >/dev/null 2>&1 || rc=$?
	if [ "$rc" -eq 0 ]; then echo "ok: allows: $1"; else echo "FAILED: allows (exit ${rc}): $1"; fail=1; fi
}

# The loops that ran for days on 9 Dec, and their kin.
refused 'until ! pgrep -f "wp-env start"; do sleep 30; done'
refused 'while pgrep -f playwright >/dev/null; do sleep 10; done'
refused 'until ! pgrep -f verify.sh; do sleep 60; done; echo done'
refused 'while pgrep -fl infection; do sleep 5; done'
refused 'while pgrep -lf infection; do sleep 5; done'
refused 'while pgrep -u "$USER" -f stryker > /dev/null; do sleep 5; done'
refused 'while pgrep --full stryker; do sleep 5; done'
refused "until ! pgrep -f 'tools/verify.sh --full'; do sleep 30; done"
refused 'cd /tmp && until ! pgrep -f "npm run mutate:js" > /dev/null 2>&1; do sleep 20; done && echo finished'
refused 'while pgrep -f x > /dev/null && true; do sleep 1; done'
refused '(until ! pgrep -f phpunit; do sleep 15; done)'
refused 'until [ -z "$(pgrep -f composer)" ]; do sleep 15; done'
refused 'while true; do pgrep -f verify.sh > /dev/null || break; sleep 30; done'
refused 'for i in $(seq 1 58); do while pgrep -f x; do sleep 1; done; done'
refused "$(printf 'cd /tmp\nuntil ! pgrep -f "focused.sh"\ndo\n  sleep 30\ndone')"
refused 'until ! /usr/bin/pgrep -f playwright; do sleep 10; done'
# pgrep behind a command that runs it or a redirection, a loop after a line that only names a here-document's start,
# a loop a shell reads from its -c or a here-document, and a for with no condition, which is a while (CI-1, ALL-N-3,
# D-2860).
refused 'while timeout 5 pgrep -f verify.sh; do sleep 5; done'
refused 'while 2>/dev/null pgrep -f verify.sh; do sleep 5; done'
refused "$(printf 'echo "<<EOF"\nuntil ! pgrep -f x; do sleep 1; done')"
refused "bash -c 'until ! pgrep -f verify.sh; do sleep 10; done'"
refused "$(printf 'bash <<EOF\nwhile pgrep -f x; do sleep 1; done\nEOF')"
refused 'for ((;;)); do pgrep -f x || break; sleep 5; done'
refused 'for (( i = 0; ; i++ )); do pgrep -f x || break; sleep 5; done'

# One-off checks, other waits and mentions.
allowed 'pgrep -f "wp-env start"'
allowed 'pgrep -fl playwright || echo none'
allowed 'while read -r line; do echo "$line"; done < list.txt; pgrep -f verify.sh'
allowed 'until ! pgrep -x php; do sleep 5; done'
allowed 'while pgrep -u "$USER" node > /dev/null; do sleep 5; done'
allowed 'while kill -0 "$pid" 2>/dev/null; do sleep 10; done'
allowed 'for p in 1 2 3; do pgrep -f "worker-$p"; done'
allowed 'echo until pgrep -f x; do sleep 1; done'
allowed "echo 'until ! pgrep -f x; do sleep 1; done'"
allowed 'git commit -m "Never wait with until ! pgrep -f name; do sleep 5; done: the loop matches itself"'
allowed "$(printf 'git commit -F - <<'"'"'EOF'"'"'\nThe hook refuses\nwhile pgrep -f x; do sleep 1; done\nEOF')"
allowed "grep -n 'while pgrep -f' docs/DECISIONS.md"
allowed '# until pgrep -f x; do sleep 1; done
pgrep -f x'
allowed 'timeout 5 pgrep -f verify.sh'
allowed 'for (( i = 0; i < 5; i++ )); do pgrep -f "worker-$i"; done'
allowed "bash -c 'pgrep -f verify.sh || echo none'"
# The limit D-2776 decided and D-2860 keeps: a pgrep behind a variable or eval is not read.
allowed 'p=pgrep; while $p -f x; do sleep 1; done'

# A call with no command, as another tool's would be, is let through.
rc=0
echo '{"tool_name":"Read","tool_input":{"file_path":"/x"}}' | bash tools/no-self-wait.sh >/dev/null 2>&1 || rc=$?
if [ "$rc" -eq 0 ]; then echo 'ok: allows a call with no command'; else echo "FAILED: allows a call with no command (exit ${rc})"; fail=1; fi

# The refusal names the cause and the two ways to wait instead.
message="$(call 'until ! pgrep -f x; do sleep 1; done' | bash tools/no-self-wait.sh 2>&1 >/dev/null || true)"
for word in 'own command line' 'run_in_background' 'kill -0'; do
	if grep -qF -- "$word" <<<"$message"; then echo "ok: the refusal says ${word}"; else echo "FAILED: the refusal says ${word}: ${message}"; fail=1; fi
done

# The project's settings run the hook on every Bash call.
if jq -e '.hooks.PreToolUse[] | select(.matcher == "Bash") | .hooks[] | select(.command | test("tools/no-self-wait\\.sh"))' .claude/settings.json >/dev/null; then
	echo 'ok: .claude/settings.json runs the hook before each Bash call'
else
	echo 'FAILED: .claude/settings.json runs the hook before each Bash call'
	fail=1
fi
exit "$fail"
