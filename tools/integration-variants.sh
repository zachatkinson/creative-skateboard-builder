#!/usr/bin/env bash
# The six variants of the compatibility matrix, one after another on one wp-env (docs/AUDIT.md: The platform; D-040):
# MySQL 8.4 and MariaDB 10.11 as their own database servers, HPOS off and syncing, a persistent object cache, and
# multisite. Each is a full run of the integration suite, which installs its own tables first, so none depends on the
# one before it. A seventh run is a few seconds: the tests that need Yoast SEO, alone, with Yoast loaded (D-102).
# Every variant runs even when an earlier one fails, and the script fails if any did.
# Run with wp-env started: bash tools/integration-variants.sh [databases|the-rest|<variant>[,<variant>...]]
# `databases` is the two database servers and HPOS off, `the-rest` HPOS syncing, the object cache, Yoast and multisite
# (the two halves CI's checks are named for, D-300). A variant's name, or several joined by commas, runs those alone:
# CI runs each variant in a job of its own, Yoast's few seconds beside HPOS syncing, and each half's check passes once
# its variants' jobs have (D-3864). With no argument, all seven run.
set -uo pipefail
cd "$(dirname "$0")/.." || exit 1

all_variants=(mysql84 mariadb1011 hpos-off hpos-sync object-cache yoast multisite)
half="${1:-all}"
case "$half" in
	all) wanted=("${all_variants[@]}") ;;
	databases) wanted=(mysql84 mariadb1011 hpos-off) ;;
	the-rest) wanted=(hpos-sync object-cache yoast multisite) ;;
	*)
		IFS=, read -r -a wanted <<<"$half"
		for name in "${wanted[@]}"; do
			if [[ " ${all_variants[*]} " != *" ${name} "* ]]; then
				echo "Unknown variant: ${name}. Use databases, the-rest, one or more of ${all_variants[*]} joined by commas, or nothing for all seven." >&2
				exit 2
			fi
		done
		;;
esac
expected="${#wanted[@]}"
# wants <variant>: whether this run runs it.
wants() { [[ " ${wanted[*]} " == *" $1 "* ]]; }

failed=()
ran=0

# The tests a variant runs, when not the whole suite: arguments for PHPUnit.
only=()

# variant <name> [VAR=value ...]: the integration suite with those switches.
variant() {
	local name="$1"
	shift
	echo "::group::Integration: ${name}"
	if env "$@" bash tools/integration.sh ${only[@]+"${only[@]}"}; then
		echo "Variant ${name}: passed."
	else
		echo "Variant ${name}: FAILED."
		failed+=("$name")
	fi
	echo "::endgroup::"
	ran=$((ran + 1))
}

# shellcheck source=tools/ports.sh
source tools/ports.sh

# database <name> <image>: the suite on a database server of its own, removed afterwards. Its name carries the lane's
# integration port, as the Redis server's does (B4, D-1527), so two lanes' runs never share one or remove each other's
# (the 1.9.0 audit's ALL-H2-3, D-2323).
database() {
	local name="$1" image="$2"
	local server="cbuild-${name}-${CBUILD_TESTS_PORT}"
	if bash tools/matrix-db.sh "$image" "$server"; then
		variant "$name" "CBUILD_DB_HOST=${server}"
	else
		echo "Variant ${name}: FAILED (the database server did not start)."
		failed+=("$name")
		ran=$((ran + 1))
	fi
	docker rm -f "$server" >/dev/null 2>&1 || true
}

if wants mysql84; then database mysql84 mysql:8.4; fi
if wants mariadb1011; then database mariadb1011 mariadb:10.11; fi
if wants hpos-off; then variant hpos-off CBUILD_HPOS=off; fi
if wants hpos-sync; then variant hpos-sync CBUILD_HPOS=sync; fi
if wants object-cache; then
	# A Redis server and Redis Object Cache's drop-in, for this variant alone (tools/object-cache.sh, D-066).
	if bash tools/object-cache.sh up; then
		variant object-cache CBUILD_OBJECT_CACHE=persistent
	else
		echo "Variant object-cache: FAILED (the cache server or its drop-in did not start)."
		failed+=("object-cache")
		ran=$((ran + 1))
	fi
	bash tools/object-cache.sh down
fi
if wants yoast; then
	# Yoast SEO in the site's plugins, loaded for its own tests alone (tools/yoast.sh, D-102).
	if bash tools/yoast.sh up; then
		# A skip fails it: its tests skip where Yoast is not loaded (ALL-L2-17).
		only=(--filter "$(bash tools/yoast.sh tests)" --fail-on-skipped)
		variant yoast CBUILD_YOAST=1
		only=()
	else
		echo "Variant yoast: FAILED (Yoast SEO could not be installed)."
		failed+=("yoast")
		ran=$((ran + 1))
	fi
	bash tools/yoast.sh down
fi
# Last: it is the one variant that leaves a network's tables behind it.
if wants multisite; then variant multisite CBUILD_MULTISITE=1; fi

if [ "$ran" -ne "$expected" ]; then
	echo "Expected ${expected} variants, ran ${ran}." >&2
	exit 1
fi
if [ "${#failed[@]}" -gt 0 ]; then
	echo "Failed variants: ${failed[*]}" >&2
	exit 1
fi
echo "Integration variants (${half}): ${ran} ran, ${ran} passed."
