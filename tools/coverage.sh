#!/usr/bin/env bash
# The unit suite with coverage (composer test:coverage), then the domain's floors: 100 % of src/Domain's lines and
# branches (docs/AUDIT.md: Unit tests). The 95 % floor on all of src/ is read from both suites together, by
# tools/coverage-all.sh (D-050). pcov measures lines; Xdebug's path
# coverage measures the domain's branches in a second run, since pcov measures lines only (D-030). That run leaves out
# the seeded invariant (group invariant): path coverage makes its walks take minutes, and the floor is the case tests'
# to meet (D-059).
set -euo pipefail
cd "$(dirname "$0")/.."
# The path run's shard count, when set: a number from 1 up, checked before anything runs. Its name is its own:
# CBUILD_COVERAGE_SHARDS is tools/coverage-all.sh's, the folder of CI's shard reports, and was read here as the count
# (ALL-J-2, D-2867).
case "${CBUILD_COVERAGE_DOMAIN_SHARDS:-1}" in
	'' | 0* | *[!0-9]*)
		echo "CBUILD_COVERAGE_DOMAIN_SHARDS is a number of shards from 1 up, not ${CBUILD_COVERAGE_DOMAIN_SHARDS}." >&2
		exit 2
		;;
esac
# shellcheck source=tools/domain-present.sh
source tools/domain-present.sh
mkdir -p tmp
# shellcheck source=tools/coverage-driver.sh
source tools/coverage-driver.sh
rm -f tmp/coverage.key
unit_run --coverage-clover tmp/coverage.xml --coverage-text=tmp/coverage.txt
unit_key > tmp/coverage.key
# The path run is the unit step's longest, and it can only change with what it measures (D-3741): when nothing that does
# changed since the base, the line floors are read from the unit run and the path run is left. CBUILD_COVERAGE_PATH=always
# runs it whatever changed, as CI's full run and every run on main and tags do.
if verdict="$(bash tools/coverage-path-pick.sh)"; then
	echo "Domain path coverage runs (${verdict#run: })."
else
	echo "$verdict"
	rm -f tmp/coverage-domain.xml tmp/coverage-domain-*.cov tmp/coverage-domain-*.txt tmp/coverage-domain-*.log
	php tools/coverage-floor.php tmp/coverage.xml
	exit 0
fi
if ! has xdebug; then
	echo "Xdebug is not loaded; src/Domain's branch coverage cannot be measured." >&2
	exit 1
fi
# The path run is most of the time (some 270 s on one core), and its tests are independent, so it runs as shards, each
# with its own files, and their coverage is merged (tools/coverage-domain-merge.php). Files go
# to the shard with the least so far, largest first, by size. CBUILD_COVERAGE_DOMAIN_SHARDS=1 runs it as one.
rm -f tmp/coverage-domain.xml tmp/coverage-domain-*.cov tmp/coverage-domain-*.txt tmp/coverage-domain-*.log
# Sixteen shards by default, whatever the cores: the path run's time grows faster than its tests. On ARM's runner of four
# cores, four shards of about 125 tests took 12 minutes at one commit and over 21 at the next, from the same tests and
# source, only dealt differently by file size; sixteen of about 30 took 4 at the longest, the whole run 8 (D-3736).
# The processes share the cores, each holding some 500 MB.
shards="${CBUILD_COVERAGE_DOMAIN_SHARDS:-16}"
# Every shard loads the domain in one order first, so each compiles it alike (tests/bootstrap-domain.php).
# shellcheck source=tools/domain-phpunit.sh
source tools/domain-phpunit.sh
domain=(env CBUILD_COVERAGE_PRELOAD=1 "${domain_phpunit[@]}")
# A read loop, not mapfile: macOS's bash is 3.2.
files=()
while IFS= read -r file; do files+=("$file"); done < <("${domain[@]}" --list-test-files | grep -E '\.php$' | sed -E 's/^ *- *//')
if [ "${#files[@]}" -eq 0 ]; then
	echo "No domain test files listed." >&2
	exit 1
fi
load=()
for (( i = 1; i <= shards; i++ )); do load[i]=0; : > "tmp/coverage-domain-${i}.txt"; done
while read -r size file; do
	least=1
	for (( i = 2; i <= shards; i++ )); do (( load[i] < load[least] )) && least=$i; done
	load[least]=$(( load[least] + size ))
	echo "$file" >> "tmp/coverage-domain-${least}.txt"
done < <(for f in "${files[@]}"; do printf '%s %s\n' "$(wc -c < "$f" | tr -d ' ')" "$f"; done | sort -rn)
# Each shard has a time limit of its own, below the CI job's (25 minutes, the unit suite and the checks before it taking
# half): a shard that hangs is stopped and named, with its files and the tail of its log, not left for the job's
# timeout to cancel, which says nothing (D-3736). CBUILD_COVERAGE_SHARD_SECONDS sets it.
limit="${CBUILD_COVERAGE_SHARD_SECONDS:-720}"
case "$limit" in '' | 0* | *[!0-9]*) echo "CBUILD_COVERAGE_SHARD_SECONDS is a number of seconds from 1 up, not ${limit}." >&2; exit 2 ;; esac
pids=()
timers=()
for (( i = 1; i <= shards; i++ )); do
	[ -s "tmp/coverage-domain-${i}.txt" ] || continue
	rm -f "tmp/coverage-domain-${i}.timeout"
	"${domain[@]}" --path-coverage --test-files-file "tmp/coverage-domain-${i}.txt" --coverage-php "tmp/coverage-domain-${i}.cov" > "tmp/coverage-domain-${i}.log" 2>&1 &
	pid=$!
	pids+=("$i:$pid:$SECONDS")
	( sleep "$limit" & wait $!; : > "tmp/coverage-domain-${i}.timeout"; kill -TERM "$pid" 2> /dev/null; sleep 5; kill -KILL "$pid" 2> /dev/null ) > /dev/null 2>&1 &
	timers+=("$!")
done
failed=0
for entry in "${pids[@]}"; do
	i="${entry%%:*}"
	rest="${entry#*:}"
	pid="${rest%%:*}"
	if wait "$pid"; then
		echo "Domain path-coverage shard ${i}: $(wc -l < "tmp/coverage-domain-${i}.txt" | tr -d ' ') files, done."
	else
		if [ -e "tmp/coverage-domain-${i}.timeout" ]; then
			echo "The domain's path-coverage shard ${i} ran past its ${limit} seconds and was stopped (CBUILD_COVERAGE_SHARD_SECONDS)." >&2
		else
			echo "The domain's path-coverage shard ${i} failed:" >&2
		fi
		echo "Its test files:" >&2
		sed 's/^/  /' "tmp/coverage-domain-${i}.txt" >&2
		echo "The end of its log:" >&2
		tail -n 40 "tmp/coverage-domain-${i}.log" >&2
		failed=1
	fi
done
for timer in "${timers[@]}"; do
	pkill -P "$timer" 2> /dev/null || true
	kill "$timer" 2> /dev/null || true
	{ wait "$timer"; } 2> /dev/null || true
done
[ "$failed" -eq 0 ] || exit 1
php -d memory_limit=1G tools/coverage-domain-merge.php tmp/coverage-domain.xml tmp/coverage-domain-*.cov
php tools/coverage-floor.php tmp/coverage.xml tmp/coverage-domain.xml
