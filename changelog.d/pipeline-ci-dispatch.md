### Added

- For developers: CI runs one job by hand, `gh workflow run ci.yml --ref <branch> -f job=<job> [-f part=<text>]`, and `tools/linux-lane.sh` runs a command in OrbStack's Ubuntu 26.04 machine, as CI's runners are (D-1082, D-1083).
