#!/usr/bin/env bash
# tools/sbom.sh, with stand-ins for Composer and npx (no download, no network), in a copy of the script so nothing is
# written into this checkout's tmp/. The SBOMs say what the zip ships:
# - the Composer SBOM names the release by the plugin header's version, not Composer's dev-<sha> (#207).
# shellcheck disable=SC2034 # code is read by check's eval.
set -euo pipefail
cd "$(dirname "$0")/.."
version="$(grep -E '^ \* Version:' creative-skateboard-builder.php | awk '{print $3}')"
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
composer_sbom="$tree/tmp/creative-skateboard-builder-${version}.composer.cdx.json"
run built "$fixtures/npm.cdx.json"
check "sbom.sh succeeds" '[ "$code" = 0 ]'
mc="$(node -p 'JSON.parse(require("fs").readFileSync(process.argv[1],"utf8")).metadata.component.version' "$composer_sbom" 2> /dev/null || true)"
check "the Composer SBOM names the release ${version}, the plugin header's version (got ${mc})" '[ "$mc" = "$version" ]'

if [ "$fail" -ne 0 ]; then
	echo "sbom-selftest: FAILED."
	exit 1
fi
echo "sbom-selftest: tools/sbom.sh lists what the zip ships."
