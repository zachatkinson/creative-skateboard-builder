#!/usr/bin/env bash
# Sourced, not run: deps_digest prints one digest of composer.lock and package-lock.json, which verify.sh,
# full-set.sh and linux-lane.sh each keep in a mark file to reinstall the packages once a lock file changes. Each wrote
# its own pipe, one of them with another hash (the 1.11.0 audit's ALL-I2-5, D-3354). SHA-256, through sha256sum where
# there is one (Linux) and shasum on a Mac.
deps_digest() {
	local sum=(sha256sum)
	command -v sha256sum > /dev/null || sum=(shasum -a 256)
	cat composer.lock package-lock.json | "${sum[@]}" | cut -d' ' -f1
}
