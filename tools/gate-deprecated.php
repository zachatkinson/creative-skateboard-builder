<?php
/**
 * Gate 57's scanner (#447, D-4280): what the changelog says is deprecated carries `@deprecated` where it is declared,
 * so an IDE, PHPStan's deprecation rules and a reader of the code see it before it goes; and where docs/HOOKS.md
 * makes it public, it says so to a caller at run time, `_deprecated_function()` for a function or a method and
 * `_deprecated_hook()` (or `apply_filters_deprecated()`, `do_action_deprecated()`) for a hook.
 *
 * Read: each `### Deprecated` section of changelog.d's fragments, and of CHANGELOG.md's [Unreleased] entry and the
 * entry of the version the plugin's header names, once its fragments are assembled there; an earlier release's entry is
 * history, and its items are named again by the release that holds them on. Each name a bullet writes in backticks is
 * an item: `Front\Words` a class, `Front\PageTitle::asking()` a method, `Support\BoardForKeys::REQUEST` a constant, and
 * `::base()` a member of the class named before it. A name written after the word "home" in the same sentence is
 * where the item went, not the item, and one after a parameter (`$boardFor`) owns the parameter, which has no tag of
 * its own (its `@param` says it is deprecated); a namespace (`Words\`) is not declared on its own;
 * and an item src/ no longer declares has gone, so none of these is held. A short class name (`ComposedPictures`) is
 * read as the one file under src/ of that name.
 *
 * Prints one problem a line and nothing when all is well.
 *
 * Run: php tools/gate-deprecated.php <the plugin's root>
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

/**
 * The `### Deprecated` sections' text the gate holds.
 *
 * @param string $cbuild_root The plugin's root.
 * @return array<string, string> Where each was read, to its text.
 */
function cbuild_deprecated_sections( string $cbuild_root ): array {
	$cbuild_texts = array();
	foreach ( glob( $cbuild_root . '/changelog.d/*.md' ) ?: array() as $cbuild_file ) {
		$cbuild_texts[ 'changelog.d/' . basename( $cbuild_file ) ] = (string) file_get_contents( $cbuild_file );
	}
	$cbuild_log = is_file( $cbuild_root . '/CHANGELOG.md' ) ? (string) file_get_contents( $cbuild_root . '/CHANGELOG.md' ) : '';
	$cbuild_main    = is_file( $cbuild_root . '/creative-skateboard-builder.php' ) ? (string) file_get_contents( $cbuild_root . '/creative-skateboard-builder.php' ) : '';
	$cbuild_version = 1 === preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', $cbuild_main, $cbuild_header ) ? $cbuild_header[1] : '';
	preg_match_all( '/^## \[([^\]]+)\][^\n]*\n(.*?)(?=^## \[|^\[[^\]]+\]: |\z)/sm', $cbuild_log, $cbuild_entries, PREG_SET_ORDER );
	foreach ( $cbuild_entries as $cbuild_entry ) {
		if ( 'Unreleased' === $cbuild_entry[1] || $cbuild_version === $cbuild_entry[1] ) {
			$cbuild_texts[ 'CHANGELOG.md [' . $cbuild_entry[1] . ']' ] = $cbuild_entry[2];
		}
	}
	$cbuild_sections = array();
	foreach ( $cbuild_texts as $cbuild_where => $cbuild_text ) {
		if ( 1 === preg_match( '/^### Deprecated\s*\n(.*?)(?=^### |^## |\z)/sm', $cbuild_text, $cbuild_found ) ) {
			$cbuild_sections[ $cbuild_where ] = $cbuild_found[1];
		}
	}
	return $cbuild_sections;
}

/**
 * The items a section names, each as a class and, for a member, its name.
 *
 * @param string $cbuild_section The section's text.
 * @return list<array{string, string}> Class, then `name()`, `NAME` or ''.
 */
function cbuild_deprecated_items( string $cbuild_section ): array {
	$cbuild_items = array();
	$cbuild_class = '';
	foreach ( preg_split( '/(?<=[.;])\s+(?=[A-Z`])|\n/', $cbuild_section ) ?: array() as $cbuild_sentence ) {
		$cbuild_home  = stripos( $cbuild_sentence, 'home' );
		$cbuild_owner = false;
		preg_match_all( '/`([^`]+)`/', $cbuild_sentence, $cbuild_names, PREG_OFFSET_CAPTURE );
		foreach ( $cbuild_names[1] as [ $cbuild_name, $cbuild_at ] ) {
			if ( ( false !== $cbuild_home && $cbuild_at > $cbuild_home ) || $cbuild_owner ) {
				continue;
			}
			if ( str_starts_with( $cbuild_name, '$' ) ) {
				$cbuild_owner = true;
				continue;
			}
			if ( 1 === preg_match( '/^((?:[A-Z]\w*\\\\)*[A-Z]\w*)?(?:::(\w+(?:\(\))?))?$/', $cbuild_name, $cbuild_parts ) && '' !== $cbuild_name ) {
				$cbuild_named  = (string) ( $cbuild_parts[1] ?? '' );
				$cbuild_member = (string) ( $cbuild_parts[2] ?? '' );
				if ( '' !== $cbuild_named ) {
					$cbuild_class = $cbuild_named;
				}
				if ( '' !== $cbuild_class && ( '' !== $cbuild_named || '' !== $cbuild_member ) ) {
					$cbuild_items[] = array( $cbuild_class, $cbuild_member );
				}
			}
		}
	}
	return $cbuild_items;
}

/**
 * The file under src/ that declares a class, or '' where none does.
 *
 * @param string $cbuild_root  The plugin's root.
 * @param string $cbuild_class The class, from under the plugin's namespace, or its short name.
 */
function cbuild_deprecated_file( string $cbuild_root, string $cbuild_class ): string {
	$cbuild_path = $cbuild_root . '/src/' . str_replace( '\\', '/', $cbuild_class ) . '.php';
	if ( is_file( $cbuild_path ) ) {
		return $cbuild_path;
	}
	if ( str_contains( $cbuild_class, '\\' ) ) {
		return '';
	}
	$cbuild_found = array();
	$cbuild_walk  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cbuild_root . '/src', FilesystemIterator::SKIP_DOTS ) );
	foreach ( $cbuild_walk as $cbuild_file ) {
		if ( $cbuild_file->getFilename() === $cbuild_class . '.php' ) {
			$cbuild_found[] = $cbuild_file->getPathname();
		}
	}
	return 1 === count( $cbuild_found ) ? $cbuild_found[0] : '';
}

/**
 * The docblock above a declaration and the declaration's body to its next declaration, or null where none is found.
 *
 * @param string $cbuild_code   The file.
 * @param string $cbuild_class  The class's short name.
 * @param string $cbuild_member `name()`, `NAME` or ''.
 * @return array{string, string}|null
 */
function cbuild_deprecated_declared( string $cbuild_code, string $cbuild_class, string $cbuild_member ): ?array {
	if ( '' === $cbuild_member ) {
		$cbuild_pattern = '/^(?:(?:final|abstract|readonly)\s+)*(?:class|interface|trait|enum)\s+' . preg_quote( $cbuild_class, '/' ) . '\b/m';
	} elseif ( str_ends_with( $cbuild_member, '()' ) ) {
		$cbuild_pattern = '/^\s*(?:(?:public|protected|private|static|final|abstract)\s+)*function\s+' . preg_quote( substr( $cbuild_member, 0, -2 ), '/' ) . '\s*\(/m';
	} else {
		$cbuild_pattern = '/^\s*(?:(?:public|protected|private|final)\s+)*const\s+(?:[\w?|\\\\]+\s+)?' . preg_quote( $cbuild_member, '/' ) . '\s*=/m';
	}
	if ( 1 !== preg_match( $cbuild_pattern, $cbuild_code, $cbuild_found, PREG_OFFSET_CAPTURE ) ) {
		return null;
	}
	$cbuild_at     = (int) $cbuild_found[0][1];
	$cbuild_before = substr( $cbuild_code, 0, $cbuild_at );
	$cbuild_doc    = '';
	if ( 1 === preg_match( '/(\/\*\*(?:(?!\*\/).)*\*\/)\s*(?:#\[[^\n]*\]\s*)*$/s', $cbuild_before, $cbuild_block ) ) {
		$cbuild_doc = $cbuild_block[1];
	}
	$cbuild_rest = substr( $cbuild_code, $cbuild_at + strlen( $cbuild_found[0][0] ) );
	$cbuild_next = preg_match( '/\n\s*\/\*\*/', $cbuild_rest, $cbuild_end, PREG_OFFSET_CAPTURE ) ? (int) $cbuild_end[0][1] : strlen( $cbuild_rest );
	return array( $cbuild_doc, substr( $cbuild_rest, 0, $cbuild_next ) );
}

/**
 * Each item a Deprecated section names that src/ still declares without its tag, or, public, without its notice.
 *
 * @param string $cbuild_root The plugin's root.
 * @return list<string>
 */
function cbuild_deprecated_problems( string $cbuild_root ): array {
	$cbuild_hooks    = is_file( $cbuild_root . '/docs/HOOKS.md' ) ? (string) file_get_contents( $cbuild_root . '/docs/HOOKS.md' ) : '';
	$cbuild_problems = array();
	foreach ( cbuild_deprecated_sections( $cbuild_root ) as $cbuild_where => $cbuild_section ) {
		foreach ( cbuild_deprecated_items( $cbuild_section ) as [ $cbuild_class, $cbuild_member ] ) {
			$cbuild_file = cbuild_deprecated_file( $cbuild_root, $cbuild_class );
			if ( '' === $cbuild_file ) {
				continue;
			}
			$cbuild_short    = substr( (string) strrchr( '\\' . $cbuild_class, '\\' ), 1 );
			$cbuild_declared = cbuild_deprecated_declared( (string) file_get_contents( $cbuild_file ), $cbuild_short, $cbuild_member );
			if ( null === $cbuild_declared ) {
				continue;
			}
			$cbuild_item = $cbuild_class . ( '' === $cbuild_member ? '' : '::' . $cbuild_member );
			if ( ! str_contains( $cbuild_declared[0], '@deprecated ' ) ) {
				$cbuild_problems[] = $cbuild_item . ', named in ' . $cbuild_where . "'s Deprecated, has no @deprecated <version> where it is declared";
			}
			$cbuild_public = str_ends_with( $cbuild_member, '()' ) && str_contains( $cbuild_hooks, $cbuild_short . '::' . $cbuild_member );
			if ( $cbuild_public && ! str_contains( $cbuild_declared[1], '_deprecated_function(' ) ) {
				$cbuild_problems[] = $cbuild_item . ' is public (docs/HOOKS.md) and does not call _deprecated_function()';
			}
		}
		preg_match_all( '/`(cbuild_\w+)`/', $cbuild_section, $cbuild_named_hooks );
		foreach ( array_unique( $cbuild_named_hooks[1] ) as $cbuild_hook ) {
			if ( ! str_contains( $cbuild_hooks, '`' . $cbuild_hook . '`' ) ) {
				continue;
			}
			$cbuild_said = shell_exec( 'grep -rlE ' . escapeshellarg( "(_deprecated_hook|apply_filters_deprecated|do_action_deprecated)\\([^)]*'" . $cbuild_hook . "'" ) . ' ' . escapeshellarg( $cbuild_root . '/src' ) . ' 2>/dev/null' );
			if ( '' === trim( (string) $cbuild_said ) ) {
				$cbuild_problems[] = $cbuild_hook . ', named in ' . $cbuild_where . "'s Deprecated, is a public hook with no _deprecated_hook() or *_deprecated() call";
			}
		}
	}
	return array_values( array_unique( $cbuild_problems ) );
}

if ( isset( $argv[1] ) && is_dir( $argv[1] ) ) {
	foreach ( cbuild_deprecated_problems( $argv[1] ) as $cbuild_problem ) {
		echo $cbuild_problem, "\n";
	}
}
