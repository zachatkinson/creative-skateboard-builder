#!/usr/bin/env bash
# The zip is reproducible (OpenSSF Best Practices silver, build_reproducible; D-2645): `composer build` run twice on the
# same tree, each time from nothing (the assets built again, the zip not reused), makes the same bytes. CI's mutation
# job runs it beside the release dry run; by hand:
# bash tools/zip-reproducible.sh
# On a difference it lists the entries whose names, sizes, CRCs, times or modes differ, from `zipinfo`.
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p tmp
made=()
for round in 1 2; do
	rm -f tmp/creative-skateboard-builder-*.zip tmp/creative-skateboard-builder-*.zip.key
	zip="$(bash tools/build-zip.sh)"
	cp "$zip" "tmp/reproducible-${round}.zip"
	made+=("tmp/reproducible-${round}.zip")
done
first="$(shasum -a 256 "${made[0]}" | cut -d' ' -f1)"
second="$(shasum -a 256 "${made[1]}" | cut -d' ' -f1)"
if [ "$first" != "$second" ]; then
	echo "FAILED: the zip is not reproducible: two builds of this tree differ (${first} and ${second})." >&2
	for round in 0 1; do
		zipinfo -v "${made[$round]}" | grep -vE '^(Archive|  [a-z ]*offset)' > "tmp/reproducible-${round}.txt" || true
	done
	diff tmp/reproducible-0.txt tmp/reproducible-1.txt > tmp/reproducible.diff || true
	head -n 40 tmp/reproducible.diff >&2
	echo "(the whole difference: tmp/reproducible.diff)" >&2
	exit 1
fi
rm -f "${made[@]}"
echo "The zip is reproducible: two builds of this tree are the same bytes (sha256 ${first})."
