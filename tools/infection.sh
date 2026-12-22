#!/usr/bin/env bash
# Mutation testing (composer infection): 98 % outside the domain (infection.json5), 100 % inside it
# (infection-domain.json5). Both runs pass --with-uncovered, so a mutant on a line no unit test runs is one no test
# kills and counts against the floor; a class only WordPress can run is on infection.json5's exclude list instead
# (D-2018, D-2140). The domain's run fails when the domain has no file, and when static analysis alone caught a mutant
# that tools/infection-static-allowed.txt does not list.
# One unit run with coverage serves both configurations (D-3738): it writes the coverage-xml folder and junit.xml
# Infection reads into tmp/infection-coverage, and each run takes it with --coverage and --skip-initial-tests. The
# report is the tree's when its key is: the commit, the changes to it and the untracked files, this PHP and its
# loaded extensions, and the test options. Any other tree makes it again, so a report from before an edit never says which tests cover a line.
# CBUILD_INFECTION, CBUILD_INFECTION_COVER and CBUILD_INFECTION_REPORT stand in for Infection, the coverage run and the
# domain's report in tools/gates-selftest.sh. CBUILD_INFECTION_COVERAGE is the report's folder.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/domain-present.sh
source tools/domain-present.sh
mkdir -p tmp
infection="${CBUILD_INFECTION:-php -d xdebug.mode=off -d memory_limit=1G vendor/bin/infection}"
report="${CBUILD_INFECTION_REPORT:-tmp/infection-domain.json}"
coverage="${CBUILD_INFECTION_COVERAGE:-tmp/infection-coverage}"
# Infection's "max" is every core but one, which is one thread on a runner with two. CI names its own count (D-107).
threads="${CBUILD_INFECTION_THREADS:-max}"
# The unit suite as both configurations name it: the domain's seeded invariant is left out of the domain's run, and
# only the domain's tests cover it, so leaving it out here changes no other class's tests.
options=(--testsuite=unit --exclude-group=benchmark --exclude-group=invariant)
cover="${CBUILD_INFECTION_COVER:-php -d xdebug.mode=off -d pcov.enabled=1 -d memory_limit=1G vendor/bin/phpunit -c phpunit.xml.dist ${options[*]} --coverage-xml=$coverage/coverage-xml --log-junit=$coverage/junit.xml}"
tree_key() {
	{
		git rev-parse HEAD
		git diff HEAD --binary
		git ls-files --others --exclude-standard -z | xargs -0 shasum 2> /dev/null
		php -r 'echo PHP_VERSION, "\n";'
		# The extensions loaded, sorted: a report made before one was installed (Imagick, 21 Dec) counts its branches as
		# lines no test runs (D-3991).
		php -m | LC_ALL=C sort
		echo "${options[*]}"
	} | shasum | cut -d' ' -f1
}
key="$(tree_key)"
if [ "$(cat "$coverage/tree.key" 2> /dev/null || true)" != "$key" ]; then
	rm -rf "$coverage"
	mkdir -p "$coverage"
	$cover
	printf '%s\n' "$key" > "$coverage/tree.key"
fi
run=("--threads=${threads}" --with-uncovered "--coverage=${coverage}" --skip-initial-tests)
$infection "${run[@]}" --configuration=infection.json5 "$@"
# An earlier run's report must not stand in for this one's.
rm -f "$report"
$infection "${run[@]}" --configuration=infection-domain.json5 "$@"
# A mutant only static analysis caught must be one the list allows (D-063). A pull request that changes no line of the
# domain has nothing to mutate there: Infection says so, succeeds and writes no report, and there is nothing to hold.
if [ -f "$report" ]; then
	php tools/infection-static.php "$report" tools/infection-static-allowed.txt
else
	echo "The domain's run wrote no report: nothing was mutated there, so no static-analysis kill to check."
fi
