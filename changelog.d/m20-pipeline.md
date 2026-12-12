### Changed

- For developers: `tools/lane.sh` refuses a lane whose ports another checkout's containers hold, lock or no lock, naming that checkout and its own stop command (D-2600).
- For developers: `bash tools/lane.sh <n> reset` empties a lane's sites of the shoppers' graphics no order holds and the upload, placement and minute counts, so a long-lived lane never refuses uploads for its age (D-2601).
- For developers: a lane's start brings each site's database up to its WordPress and fails when it is still behind, and WP-CLI runs on both sites at the site's memory limit from its first line (#283, #270, D-2602).
- For developers: the weekly canary fails when WordPress has a newer release, beta or release candidate than readme.txt's "Tested up to", so the pin move is planned before Plugin Check fails on it (D-2607).
- For developers: the update check's services list leaves out a name that only aliases a class, so an alias no longer keeps itself listed from release to release (D-2608).

### Fixed

- For developers: CI's Playwright install switches any regional Ubuntu mirror, EC2's among them, to Ubuntu's own after a failed try (#290, D-2604).
- For developers: the phone and site-tools self-tests take ports the system gives them, so two checkouts running the gates at once no longer meet on a fixed port (#281, #285, D-2605, D-2606).
- For developers: each integration test starts with no REST server and gives its own back, so routes no longer pile up on one server; the suite's peak fell from 1.56 GB to 303 MB (#274, D-2603).
- For developers: a test's network must-use file and shoppers' graphics' files go after it, and the purge's benchmark counts its own files alone, so a long-lived lane's site no longer fails tests on another test's leftovers (#284, #289, D-2609).
