#!/usr/bin/env bash
# Whether the domain's Xdebug path coverage has anything new to measure (D-3741). Exit 0 and "run: <why>" when it does,
# exit 1 and "Domain path coverage: skipped, nothing it measures changed since <base>" when it cannot have changed.
#
# What it measures: src/Domain, the unit tests that exercise it, how PHPUnit loads them, the scripts that run and merge
# the shards, the dependencies and the PHP version. It runs when the change since the base touches
#   - src/Domain/ or tests/Unit/Domain/;
#   - a unit test that names a class under CreativeBranding\SkateboardBuilder\Domain;
#   - phpunit*.xml*, tests/bootstrap*.php, composer.lock, or a "php" line of composer.json (the PHP version);
#   - tools/coverage.sh or the scripts it runs (coverage-driver.sh, domain-phpunit.sh, domain-present.sh,
#     coverage-domain-merge.php, coverage-floor.php) and this one.
# The base is CBUILD_DIFF_BASE, else the branch's upstream, else origin/main, as tools/focused.sh finds it; the change is
# the working tree, with untracked files, against the base's merge base with HEAD. With no base to read, or CBUILD_COVERAGE_PATH=always
# (CI's full run, main and tags), it runs.
set -euo pipefail
cd "$(dirname "$0")/.."
if [ "${CBUILD_COVERAGE_PATH:-}" = always ]; then
	echo "run: CBUILD_COVERAGE_PATH=always"
	exit 0
fi
base="${CBUILD_DIFF_BASE:-}"
[ -n "$base" ] || base="$(git rev-parse --abbrev-ref --symbolic-full-name '@{upstream}' 2> /dev/null || echo origin/main)"
if ! git rev-parse --verify --quiet "${base}^{commit}" > /dev/null; then
	echo "run: no base to compare with (${base} is not a commit)"
	exit 0
fi
since="$(git merge-base "$base" HEAD 2> /dev/null || git rev-parse "$base")"
changed="$( { git diff --name-only "$since"; git ls-files --others --exclude-standard; } | sort -u)"
ns="CreativeBranding\\SkateboardBuilder\\Domain\\"
while IFS= read -r file; do
	[ -n "$file" ] || continue
	case "$file" in
		src/Domain/* | tests/Unit/Domain/* | phpunit*.xml* | tests/bootstrap*.php | composer.lock | tools/coverage.sh | tools/coverage-path-pick.sh | tools/coverage-driver.sh | tools/domain-phpunit.sh | tools/domain-present.sh | tools/coverage-domain-merge.php | tools/coverage-floor.php)
			echo "run: ${file} changed since ${base}"
			exit 0
			;;
		tests/Unit/*.php)
			if [ -f "$file" ] && grep -qF -e "$ns" "$file"; then
				echo "run: ${file} names a domain class"
				exit 0
			fi
			;;
		composer.json)
			if git diff "$since" -- composer.json | grep -E '^[+-].*"(php|platform)"' > /dev/null; then
				echo "run: the PHP version in composer.json changed since ${base}"
				exit 0
			fi
			;;
	esac
done <<< "$changed"
echo "Domain path coverage: skipped, nothing it measures changed since ${base}"
exit 1
