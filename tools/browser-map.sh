#!/usr/bin/env bash
# Sourced, not run: the browser tests tools/browser-map.json gives a builder module, the one place the map is read, by
# focused.sh as by verify.sh (W5-cov). The map is made from a coverage run by tools/browser-map.mjs.
# CBUILD_BROWSER_MAP names another map, for the self-tests.
browser_map="${CBUILD_BROWSER_MAP:-tools/browser-map.json}"

# The tests that ran a module's code, a line each: "<spec><TAB>whole" for a spec run whole, or "<spec><TAB><title>"
# for each test of a spec run by its titles (D-1247). Only specs that are still files. Nothing for a module the map
# runs whole, one it doesn't know, or a map that isn't there: each of those runs every builder spec.
browser_map_tests() {
	local spec rest
	[ -f "$browser_map" ] || return 0
	{
		jq -r --arg module "$1" '(.modules[$module] // {}) | to_entries[]
			| if .value == "whole" then "\(.key)\twhole" else (.key as $spec | .value[] | "\($spec)\t\(.)") end' \
			"$browser_map" 2> /dev/null || true
	} | while IFS="$(printf '\t')" read -r spec rest; do
		[ -f "$spec" ] && printf '%s\t%s\n' "$spec" "$rest"
	done
	return 0
}

# The specs that ran a module's code, one a line.
browser_map_specs() {
	browser_map_tests "$1" | cut -f1 | sort -u
}

# How many tests a spec ran in the coverage run, or nothing when the map doesn't say.
browser_map_count() {
	[ -f "$browser_map" ] || return 0
	jq -r --arg spec "$1" '.specs[$spec] // empty' "$browser_map" 2> /dev/null || true
}

# The tests a builder module the map doesn't map inherits from the mapped modules that import it, in the same lines
# as browser_map_tests (tools/browser-inherit.mjs, D-1473). Nothing where that can't be trusted.
browser_map_inherited() {
	local spec rest
	[ -f "$browser_map" ] || return 0
	{ node tools/browser-inherit.mjs "$1" 2> /dev/null || true; } | while IFS="$(printf '\t')" read -r spec rest; do
		[ -f "$spec" ] && printf '%s\t%s\n' "$spec" "$rest"
	done
	return 0
}
