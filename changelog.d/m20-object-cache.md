### Fixed

- For developers: `bash tools/lane.sh <n> reset` deletes the once-an-hour log keys that are whole names under a persistent object cache too, and My builds' query count test starts each count from a cold request, so both pass on the object cache's integration leg (#322, D-3070).
