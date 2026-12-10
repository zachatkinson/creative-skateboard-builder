### Added

- For developers: the two hooks on Claude Code's Bash tool share one parse of what a command runs, `tools/hook-code.awk`, and the stash hook checks only that, so a here-document, a commit message, an echo or a grep that names the stash is let through while running it in any form is still refused (#313, D-2785).
- For developers: gate 44 holds `docs/DECISIONS.md` in step: one heading a number, one index line a heading, and both in number order (#314, D-2786).
- For developers: the handback, and so the landing's run, fails when a decision on the wave base is lost or renamed at HEAD (`tools/decisions-kept.sh`, #314, D-2787), and the decisions merge driver never joins two different entries that share a number, and says why (D-2788).
- For developers: `php tools/gate-decisions.php --fix` puts `docs/DECISIONS.md` in step in place, moving entries and index lines into number order and writing each missing index line, and refuses a number given twice (D-2789).
