#!/usr/bin/env bash
# The dead-code detector's cache survives a mutant's analysis (D-1443). Infection checks each domain mutant with
# phpstan-domain.neon, --tmp-file and --instead-of: a run that saves no result cache. With its usages offloaded to
# tmpDir/dcd, the detector's gc() deleted the files that run did not read, which the saved cache still named, and the
# next analysis stopped with "DCD cache file not found". Each config is run as a lane runs it: analysed, a mutant
# analysed, analysed again, in a tmpDir of its own so the checkout's cache is untouched.
# Usage: dcd-cache-selftest.sh [config…]. With none it runs both. composer gates runs phpstan-domain.neon alone, the
# config Infection runs on each mutant, in about 5 seconds; phpstan.neon's case analyses all of src/ three times (35 s).
set -euo pipefail
cd "$(dirname "$0")/.."
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

# A copy of a domain class that already reads members, with one more class constant read: its usages, and the hash they
# are kept under, change, so the original's file is one the mutant's run does not read.
target=src/Domain/Guide/ReadyBuilds.php
mutant="$work/ReadyBuilds.php"
sed 's/^final readonly class ReadyBuilds {$/&\n\tprivate const string SELFTEST = \\CreativeBranding\\SkateboardBuilder\\Domain\\Kit\\SlotKey::DECK;/' "$target" > "$mutant"
if cmp -s "$target" "$mutant"; then
	echo "dcd-cache-selftest.sh: the mutant of $target is the file; point the case at a class it can change." >&2
	exit 1
fi

configs=("$@")
[ "${#configs[@]}" -gt 0 ] || configs=(phpstan-domain.neon phpstan.neon)
failed=0
for config in "${configs[@]}"; do
	cat > "$work/$config" <<EOF
includes:
    - $PWD/$config
parameters:
    tmpDir: $work/cache-$config
EOF
	# Each run's exit is kept: a PHPStan that could not run at all, as with a config it cannot read, printed no DCD error
	# either, and the case passed (the 1.9.0 audit's ALL-H2-5, D-2327). The tree's own runs must be clean; the mutant's
	# may report the mutant, but must have analysed (PHPStan's 1, errors found, not its 255, a crash).
	run() {
		set +e
		said="$(php -d memory_limit=2G vendor/bin/phpstan analyse --no-progress --memory-limit=2G --configuration="$work/$config" "$@" 2>&1)"
		code=$?
		set -e
	}
	run
	if [ "$code" -ne 0 ]; then
		echo "FAIL: $config: the first analysis did not run clean (exit $code): ${said:0:400}"
		failed=1
		continue
	fi
	run --tmp-file="$mutant" --instead-of="$target"
	if [ "$code" -gt 1 ]; then
		echo "FAIL: $config: the mutant's analysis did not run (exit $code): ${said:0:400}"
		failed=1
		continue
	fi
	run
	if [[ "$said" == *'DCD cache file not found'* ]]; then
		echo "FAIL: $config: the analysis after a mutant's lost the dead-code detector's cache (D-1443)"
		failed=1
	elif [ "$code" -ne 0 ]; then
		echo "FAIL: $config: the analysis after a mutant's did not run clean (exit $code): ${said:0:400}"
		failed=1
	else
		echo "ok: $config: the analysis after a mutant's finds its cache"
	fi
done
[ "$failed" -eq 0 ] || exit 1
echo "dcd-cache-selftest.sh: every case holds."
