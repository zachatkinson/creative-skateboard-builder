#!/usr/bin/env bash
# Sourced, not run: the browser specs tools/browser-map.json gives a builder module, the one place the map is read, by
# focused.sh as by verify.sh (W5-cov). The map is made from a coverage run by tools/browser-map.mjs.
# CBUILD_BROWSER_MAP names another map, for the self-tests.
browser_map="${CBUILD_BROWSER_MAP:-tools/browser-map.json}"

# The specs that ran a module's code, one a line, each still a file. Nothing for a module the map runs whole, one it
# doesn't know, or a map that isn't there: each of those runs every builder spec.
browser_map_specs() {
	local spec
	[ -f "$browser_map" ] || return 0
	for spec in $(jq -r --arg module "$1" '(.modules[$module] // [])[]' "$browser_map" 2> /dev/null || true); do
		[ -f "$spec" ] && printf '%s\n' "$spec"
	done
	return 0
}
