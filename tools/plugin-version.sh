# shellcheck shell=bash
# The plugin's version and schema as the source says them, read one way for every tool (the 1.11.0 audit's ALL-I-8,
# D-3365): the gates, the update checks, the zip's build and its lifecycle each read them by a sed of their own, with
# three patterns between them. Sourced; each function prints nothing where the file or the line is not there.

# The version CBUILD_VERSION is defined as, on its own line of a plugin's main file.
#   plugin_version [<main file>]   (default: creative-skateboard-builder.php)
plugin_version() {
	sed -nE "s/^define\( 'CBUILD_VERSION', '([^']+)' \);$/\1/p" "${1:-creative-skateboard-builder.php}" 2> /dev/null | sed -n 1p
}

# The version the plugin header's ` * Version:` line gives, which WordPress and the update read (the 1.11.0 audit's G-6,
# D-3602): release.yml, the zip's build and the SBOM's self-test each read it by a grep of their own.
#   plugin_header_version [<main file>]   (default: creative-skateboard-builder.php)
plugin_header_version() {
	sed -nE 's/^ \* Version:[[:space:]]+([^[:space:]]+)[[:space:]]*$/\1/p' "${1:-creative-skateboard-builder.php}" 2> /dev/null | sed -n 1p
}

# The version where it is a release's, x.y.z, else nothing: what the gates that look for a release's sections read.
#   plugin_release [<main file>]
plugin_release() {
	plugin_version "$@" | sed -nE '/^[0-9]+\.[0-9]+\.[0-9]+$/p'
}

# The schema version a fresh install ends at: the migration registry's, its constant typed or not (D-3474).
#   plugin_schema [<registry file>]   (default: src/Install/Migrations/MigrationRegistry.php)
plugin_schema() {
	sed -nE "s/.*const( [a-z]+)? VERSION = '([0-9]+)';.*/\2/p" "${1:-src/Install/Migrations/MigrationRegistry.php}" 2> /dev/null | sed -n 1p
}
