#!/usr/bin/env bash
# Sourced by tools/coverage.sh and tools/coverage-all.sh: sets `lines` to the php flags that measure line coverage with
# pcov when it is loaded and Xdebug otherwise, and defines has() for the loaded modules. CBUILD_COVERAGE_DRIVER=pcov or
# xdebug asks for one, and fails when this PHP does not load it (tools/coverage-all.sh gives the integration half the
# same driver).
# Read once: grep -q in a pipe closes it early, and under pipefail php's SIGPIPE then reads as "not loaded".
modules="$(php -m)"
has() { grep -qi "^$1$" <<<"$modules"; }
case "${CBUILD_COVERAGE_DRIVER:-}" in
	'') ;;
	pcov | xdebug)
		if ! has "$CBUILD_COVERAGE_DRIVER"; then
			echo "CBUILD_COVERAGE_DRIVER is ${CBUILD_COVERAGE_DRIVER}, which this PHP does not load." >&2
			exit 1
		fi
		;;
	*)
		echo "CBUILD_COVERAGE_DRIVER is pcov or xdebug, not ${CBUILD_COVERAGE_DRIVER}." >&2
		exit 1
		;;
esac
# shellcheck disable=SC2034 # lines is read by the script that sources this one (tools/coverage.sh).
if [ "${CBUILD_COVERAGE_DRIVER:-}" = xdebug ]; then
	lines=(-d pcov.enabled=0 -d xdebug.mode=coverage)
elif has pcov; then
	lines=(-d xdebug.mode=off -d pcov.enabled=1)
elif has xdebug; then
	lines=(-d xdebug.mode=coverage)
else
	echo "Neither pcov nor Xdebug is loaded; coverage cannot be measured." >&2
	exit 1
fi

# The unit suite's report is this tree's when its key is: the commit, the changes to it and the untracked files, this
# PHP and the driver's flags. tools/coverage.sh writes it beside tmp/coverage.xml, and tools/coverage-all.sh reuses that
# report while the key holds, so a /verify runs the unit suite once, not twice (S1, D-1524).
unit_key() {
	{
		git rev-parse HEAD
		git diff HEAD --binary
		git ls-files --others --exclude-standard -z | xargs -0 shasum 2> /dev/null
		php -r 'echo PHP_VERSION, "\n";'
		echo "${lines[*]}"
	} | shasum | cut -d' ' -f1
}

# The unit suite under coverage, its events written as they happen, so a run PHP itself ends (CI's segmentation faults
# from 73574983 on, which PHPUnit cannot report) still names the test it was in (D-2188).
unit_run() {
	local code=0
	php "${lines[@]}" vendor/bin/phpunit -c phpunit.xml.dist --testsuite unit --exclude-group benchmark --log-events-text tmp/unit-events.txt "$@" || code=$?
	if [ "$code" -ne 0 ]; then
		echo "The unit suite ended with exit code $code. The last tests it started:" >&2
		grep 'Test Prepared' tmp/unit-events.txt 2> /dev/null | tail -n 3 | sed 's/^.*Test Prepared (/  /; s/)$//' >&2 || true
	fi
	return "$code"
}
