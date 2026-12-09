### Changed

- For developers: `tools/lane.sh` refuses a lane whose ports another checkout's containers hold, lock or no lock, naming that checkout and its own stop command (D-2600).
- For developers: `bash tools/lane.sh <n> reset` empties a lane's sites of the shoppers' graphics no order holds and the upload, placement and minute counts, so a long-lived lane never refuses uploads for its age (D-2601).
- For developers: a lane's start brings each site's database up to its WordPress and fails when it is still behind, and WP-CLI runs on both sites at the site's memory limit from its first line (#283, #270, D-2602).
