#!/usr/bin/env bash
# tools/sbom.sh, with stand-ins for Composer and npx (no download, no network), in a copy of the script so nothing is
# written into this checkout's tmp/. The SBOMs say what the zip ships:
# - the npm SBOM lists the packages the build recorded as bundled into build/ (tools/bundled-packages.cjs), nested
#   ones included, and none webpack leaves to WordPress (react, react-dom, moment, @wordpress/components; #206);
# - its dependency graph names only listed packages, a bundled package reached through an external one included;
# - a bundled package the npm SBOM does not hold fails the run, and so does a build that recorded nothing;
# - the Composer SBOM names the release by the plugin header's version, not Composer's dev-<sha> (#207).
# shellcheck disable=SC2034 # code is read by check's eval.
set -euo pipefail
cd "$(dirname "$0")/.."
# shellcheck source=tools/plugin-version.sh
. tools/plugin-version.sh
version="$(plugin_header_version)"
fixtures="$PWD/tests/Fixtures/sbom"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
tree="$work/tree"
mkdir -p "$tree/tools" "$work/bin"
for tool in tools/sbom.sh tools/sbom-*.mjs; do
	[ -f "$tool" ] && cp "$tool" "$tree/tools/"
done
fail=0
check() {
	if eval "$2"; then echo "ok: $1"; else echo "FAILED: $1"; fail=1; fi
}

# Composer's stand-in answers CycloneDX:make-sbom as the plugin does: the root package's version is --mc-version's, or,
# for a tag checked out in CI, dev-<sha>. Every other command (the plugin's install) succeeds and does nothing.
cat > "$work/bin/composer" <<'EOF'
#!/usr/bin/env bash
[ "CycloneDX:make-sbom" = "$1" ] || exit 0
mc="dev-596605919000cc64abb2753b8fc02214dea9ec99"
for arg in "$@"; do
	case "$arg" in
		--output-file=*) out="${arg#--output-file=}" ;;
		--mc-version=*) mc="${arg#--mc-version=}" ;;
	esac
done
printf '{"bomFormat":"CycloneDX","specVersion":"1.6","metadata":{"component":{"name":"creative-skateboard-builder","version":"%s"}},"components":[]}\n' "$mc" > "$out"
EOF
# npx's stand-in writes the fixture's npm SBOM, every production dependency in it, where --output-file says.
cat > "$work/bin/npx" <<'EOF'
#!/usr/bin/env bash
while [ "$#" -gt 0 ]; do
	if [ "--output-file" = "$1" ]; then cp "$SBOM_FIXTURE" "$2"; fi
	shift
done
EOF
chmod +x "$work/bin/composer" "$work/bin/npx"

# run <name> <npm SBOM fixture> <recorded build files...>: sbom.sh's exit code in $code, its log in $work/<name>.log.
run() {
	local name="$1" fixture="$2"
	shift 2
	rm -rf "$tree/tmp"
	mkdir -p "$tree/tmp/bundled"
	for recorded in "$@"; do cp "$fixtures/$recorded" "$tree/tmp/bundled/"; done
	set +e
	PATH="$work/bin:$PATH" SBOM_FIXTURE="$fixture" bash "$tree/tools/sbom.sh" "$version" > "$work/$name.log" 2>&1
	code=$?
	set -e
}
npm_sbom="$tree/tmp/creative-skateboard-builder-${version}.npm.cdx.json"
composer_sbom="$tree/tmp/creative-skateboard-builder-${version}.composer.cdx.json"
# names: every component's name@version, nested ones included, one a line.
names() {
	node -e 'const s=JSON.parse(require("fs").readFileSync(process.argv[1],"utf8"));const w=(cs)=>{for(const c of cs||[]){console.log(`${c.group?c.group+"/":""}${c.name}@${c.version}`);w(c.components)}};w(s.components)' "$1"
}
# graph: each dependency entry as ref>dependsOn,dependsOn, one a line.
graph() {
	node -e 'const s=JSON.parse(require("fs").readFileSync(process.argv[1],"utf8"));for(const d of s.dependencies||[]){console.log(`${d.ref}>${(d.dependsOn||[]).join(",")}`)}' "$1"
}

run built "$fixtures/npm.cdx.json" bundled.json bundled-modules.json
check "sbom.sh succeeds on a build that recorded its bundled packages" '[ "$code" = 0 ]'
listed="$(names "$npm_sbom" 2> /dev/null | sort | tr '\n' ' ' || true)"
check "the npm SBOM lists the bundled packages, a nested one included" \
	'[ "$listed" = "@wordpress/dataviews@22.0.0 clsx@2.1.1 three@0.187.0 tslib@2.8.1 " ]'
check "the npm SBOM lists no package webpack leaves to WordPress" \
	'! grep -qE "(^| )(react|react-dom|moment|@wordpress/components|path-to-regexp)@" <<< "$listed"'
edges="$(graph "$npm_sbom" 2> /dev/null || true)"
check "the dependency graph names only listed packages" \
	'! grep -qE "react|moment|@wordpress/components@44.0.0(>|,|$)" <<< "$edges"'
check "a bundled package reached through an external one keeps its edge" \
	'grep -qxF "root|@wordpress/dataviews@22.0.0>root|@wordpress/components@44.0.0|clsx@2.1.1,root|tslib@2.8.1" <<< "$edges"'
mc="$(node -p 'JSON.parse(require("fs").readFileSync(process.argv[1],"utf8")).metadata.component.version' "$composer_sbom" 2> /dev/null || true)"
check "the Composer SBOM names the release ${version}, the plugin header's version (got ${mc})" '[ "$mc" = "$version" ]'

missing="$work/missing.cdx.json"
node -e 'const f=require("fs");const s=JSON.parse(f.readFileSync(process.argv[1],"utf8"));s.components=s.components.filter((c)=>c.name!=="three");f.writeFileSync(process.argv[2],JSON.stringify(s))' "$fixtures/npm.cdx.json" "$missing"
run missing "$missing" bundled.json bundled-modules.json
check "a bundled package the npm SBOM does not hold fails the run, naming it" \
	'[ "$code" != 0 ] && grep -q "three@0.187.0" "$work/missing.log"'

run unrecorded "$fixtures/npm.cdx.json"
check "a build that recorded no bundled packages fails the run" '[ "$code" != 0 ]'

if [ "$fail" -ne 0 ]; then
	echo "sbom-selftest: FAILED."
	exit 1
fi
echo "sbom-selftest: tools/sbom.sh lists what the zip ships."
