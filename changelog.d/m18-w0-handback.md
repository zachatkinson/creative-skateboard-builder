### Added

- For developers: `tools/handback.sh` runs, on a lane's own change, the checks CI's static, js and mutation jobs run: `composer check`, `npm run check`, the domain's coverage, Infection and StrykerJS on the changed lines, the i18n check with its translators gate, the budget and the focused tests. The gates hold its steps to CI's, so the two can't drift (W0-2, D-1832).
