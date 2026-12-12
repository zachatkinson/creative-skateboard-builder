#!/usr/bin/env bash
# Milestone 3's server work at a catalogue's size (composer test:benchmark:integration): tests/Benchmark, on real
# WordPress in the integration site, with Xdebug off as a shop's PHP has it. It is outside the integration suite, which
# runs with coverage on and would time that instead. The numbers it prints go into docs/BENCHMARK.md at each tag.
# CBUILD_BENCHMARK_SHARED=1, which CI sets, scales the time budgets by the runner's speed against the Mac's, at most
# 2.5 times, and holds the queries to the same counts as anywhere (D-124, D-171). Without it the budgets hold as set.
set -euo pipefail
cd "$(dirname "$0")/.."
if [ ! -f tools/integration/vendor/bin/phpunit ]; then
	composer install --working-dir=tools/integration --no-interaction --quiet
fi
# The group own-process runs in a PHP process of its own, after the rest: GraphicUploadBenchmarkTest measures GD's
# memory from a request that starts as a shop's does, which the 2,000-part benchmarks' leavings would not (D-2240).
# PHPUnit 9.6's @runInSeparateProcess fails here, as wp-env's config defines WP_MEMORY_LIMIT before the core suite's
# bootstrap does, and a child's warning on stderr fails its test. Both runs go; either failing fails the script.
# CBUILD_HPOS=off: the budgets were measured with orders as posts, which the suite's site ran by itself until the
# integration suite's default became HPOS on (ALL-T-5, D-2966). With HPOS on WooCommerce asks its orders' table four
# times for every post deleted, of any type, so the purge of 2,000 graphics takes 34,016 queries against a budget of
# 26,030 measured without them. Holding the benchmarks to HPOS on moves that budget, which is the owner's call.
benchmarks() {
	npx wp-env run cli --config=.wp-env.tests.json --env-cwd=wp-content/plugins/creative-skateboard-builder -- env WORDPRESS_TABLE_PREFIX=wptests_ XDEBUG_MODE=off CBUILD_HPOS=off "CBUILD_BENCHMARK_SHARED=${CBUILD_BENCHMARK_SHARED:-0}" php -d xdebug.mode=off -d memory_limit=512M tools/integration/vendor/bin/phpunit -c phpunit-integration.xml.dist tests/Benchmark "$@"
}
status=0
benchmarks --exclude-group own-process "$@" || status=$?
benchmarks --group own-process "$@" || status=$?
exit "$status"
