### Added

- For developers: a PreToolUse hook, `tools/no-self-wait.sh`, refuses a Bash call that waits on `pgrep -f` inside an `until` or `while` loop, which matches the waiting shell's own command line and never ends, and names the fixes: `run_in_background`, or a wait on a PID with `kill -0` (D-2776).
- For developers: `tools/tidy.sh --report` also lists this user's shells sleeping in a loop for over an hour, with their age and what they wait on, and stops none (D-2777).
