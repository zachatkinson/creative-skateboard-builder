<?php
/**
 * Gate 31's scanner (the 1.6.0 audit's S14-3, O17; D-1251): what SECURITY.md cites must still be there to be read. Its
 * walks are kept release after release, and a citation that no longer leads anywhere says the walk checked something
 * nobody can find. Prints one problem a line, as `<file>:<line>: <what>`; prints nothing when all is well.
 *
 * - No `file:line`. A line number drifts with the next commit above it, which is how 16 of them went wrong; a walk
 *   cites a class, a method or a function, which move only on purpose.
 * - A path in backticks names a file that is there: a tracked file whose path ends with it. One under `build/` is made
 *   by the build and is left alone.
 * - `Class::method()` names a method its class declares, the class being the plugin's own file of that name under
 *   src/. A class with an underscore in its name is WordPress's or WooCommerce's and is left alone.
 * - `` `name()` in `path` `` names a function, or a method, that the file declares.
 *
 * Run: git ls-files | php tools/gate-security-cites.php SECURITY.md docs/SECURITY.md [--living <doc>…]
 *
 * After `--living`, the living documents (CLAUDE.md, the readmes, docs/ but its history) are read by
 * cbuild_cites_living() alone (D-1502).
 *
 * The list of files comes in on standard input, one a line, so the self-test's tree, which is no repository, can give
 * its own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

const CBUILD_CITES_EXTENSIONS = 'php|ts|tsx|mts|js|mjs|cjs|sh|scss|css|json|jsonc|yml|yaml|txt|md|xml|neon|awk|po|pot';

/**
 * Every path in the list whose end is the given path, at a folder's boundary.
 *
 * @param string        $cbuild_cited The path cited.
 * @param array<string> $cbuild_files The tracked files.
 * @return array<string>
 */
function cbuild_cites_files( string $cbuild_cited, array $cbuild_files ): array {
	$cbuild_cited = ltrim( $cbuild_cited, './' );
	return array_values(
		array_filter(
			$cbuild_files,
			static fn( string $cbuild_file ): bool => $cbuild_file === $cbuild_cited || str_ends_with( $cbuild_file, '/' . $cbuild_cited )
		)
	);
}

/**
 * Whether one of the files declares the function or method: `function name`, `const name =`, or a line that opens
 * with the name after a modifier, or with the name and its parameters and then a brace.
 *
 * @param string        $cbuild_name  The function's name.
 * @param array<string> $cbuild_paths The files.
 * @param string        $cbuild_root  The tree the paths are in.
 */
function cbuild_cites_declares( string $cbuild_name, array $cbuild_paths, string $cbuild_root ): bool {
	$cbuild_name     = preg_quote( $cbuild_name, '/' );
	$cbuild_patterns = array(
		'/\bfunction\s*\*?\s*&?\s*' . $cbuild_name . '\s*[(<]/',
		'/\b(?:const|let|var)\s+' . $cbuild_name . '\s*[=:]/',
		'/^\s*(?:(?:export|public|private|protected|static|async|override|readonly|abstract|get|set)\s+)+' . $cbuild_name . '\s*[(<]/m',
		'/^\s*' . $cbuild_name . '\s*\([^;]*\)\s*(?::[^;{]*)?\{\s*$/m',
	);
	foreach ( $cbuild_paths as $cbuild_path ) {
		$cbuild_text = (string) file_get_contents( $cbuild_root . '/' . $cbuild_path );
		foreach ( $cbuild_patterns as $cbuild_pattern ) {
			if ( 1 === preg_match( $cbuild_pattern, $cbuild_text ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Whether a path cited under one of the repository's own folders leads to a tracked file, or to a folder that holds one.
 * A path with a placeholder or a pattern in it (`<n>`, `*`, `{…}`) names many and is left alone.
 *
 * @param string        $cbuild_cited The path cited.
 * @param array<string> $cbuild_files The tracked files.
 */
function cbuild_cites_path( string $cbuild_cited, array $cbuild_files ): bool {
	if ( 1 === preg_match( '/[<>*{}]/', $cbuild_cited ) ) {
		return true;
	}
	$cbuild_cited = rtrim( $cbuild_cited, '/.' );
	foreach ( $cbuild_files as $cbuild_file ) {
		if ( $cbuild_file === $cbuild_cited || str_starts_with( $cbuild_file, $cbuild_cited . '/' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * The plugin's files under src/ that declare a class of the name, by its path under the namespace where one is given.
 *
 * @param string        $cbuild_space The namespace cited, with backslashes, or ''.
 * @param string        $cbuild_name  The class's short name.
 * @param array<string> $cbuild_files The tracked files.
 * @return array<string>
 */
function cbuild_cites_classes( string $cbuild_space, string $cbuild_name, array $cbuild_files ): array {
	$cbuild_space = (string) preg_replace( '/^\\\\?CreativeBranding\\\\SkateboardBuilder\\\\?/', '', $cbuild_space );
	$cbuild_path  = str_replace( '\\', '/', $cbuild_space ) . $cbuild_name . '.php';
	return array_values(
		array_filter(
			cbuild_cites_files( $cbuild_path, $cbuild_files ),
			static fn( string $cbuild_file ): bool => str_starts_with( $cbuild_file, 'src/' )
		)
	);
}

/**
 * Whether one of the files declares the constant, or the enum's case, of the name.
 *
 * @param string        $cbuild_name  The constant's name.
 * @param array<string> $cbuild_paths The files.
 * @param string        $cbuild_root  The tree the paths are in.
 */
function cbuild_cites_constant( string $cbuild_name, array $cbuild_paths, string $cbuild_root ): bool {
	foreach ( $cbuild_paths as $cbuild_path ) {
		$cbuild_text = (string) file_get_contents( $cbuild_root . '/' . $cbuild_path );
		if ( 1 === preg_match( '/\b(?:const(?:\s+[A-Za-z_?|\\\\]+)?|case)\s+' . preg_quote( $cbuild_name, '/' ) . '\s*[=;]/', $cbuild_text ) ) {
			return true;
		}
	}
	return false;
}

/**
 * A living document's citations (gate 31 over CLAUDE.md, the readmes and docs/, D-1502): each path under the
 * repository's own folders is there, and each `Class::member` of a class the plugin declares names a method or a
 * constant it has. A class the plugin does not declare, such as WooCommerce's or a browser's, is left alone, and so is
 * a line number: these documents may point at a line of WordPress's own source.
 *
 * @param string        $cbuild_line  The line.
 * @param string        $cbuild_at    Where it is, for the report.
 * @param array<string> $cbuild_files The tracked files.
 * @param string        $cbuild_root  The tree the paths are in.
 */
function cbuild_cites_living( string $cbuild_line, string $cbuild_at, array $cbuild_files, string $cbuild_root ): void {
	if ( preg_match_all( '/(?:`|\]\()((?:src|assets\/src|tools|templates|tests)\/[^`\s)]*)[`)]/', $cbuild_line, $cbuild_found ) ) {
		foreach ( $cbuild_found[1] as $cbuild_cite ) {
			$cbuild_cite = (string) preg_replace( '/:\d+(?:-\d+)?$/', '', $cbuild_cite );
			if ( ! cbuild_cites_path( $cbuild_cite, $cbuild_files ) ) {
				echo $cbuild_at . 'no tracked file or folder is ' . $cbuild_cite . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
			}
		}
	}
	if ( ! preg_match_all( '/`(?:\\\\)?((?:[A-Za-z0-9]+\\\\)*)([A-Z][A-Za-z0-9]*)::(\$?[A-Za-z_][A-Za-z0-9_]*)(\(\))?/', $cbuild_line, $cbuild_found, PREG_SET_ORDER ) ) {
		return;
	}
	foreach ( $cbuild_found as $cbuild_match ) {
		$cbuild_paths = cbuild_cites_classes( $cbuild_match[1], $cbuild_match[2], $cbuild_files );
		$cbuild_name  = $cbuild_match[3];
		if ( array() === $cbuild_paths && '' !== $cbuild_match[1] && ( array() !== cbuild_cites_classes( '', $cbuild_match[2], $cbuild_files ) || str_starts_with( ltrim( $cbuild_match[1], '\\' ), 'CreativeBranding' ) ) ) {
			echo $cbuild_at . 'no class ' . $cbuild_match[1] . $cbuild_match[2] . " in src/\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
			continue;
		}
		if ( array() === $cbuild_paths || 'class' === $cbuild_name || str_starts_with( $cbuild_name, '$' ) ) {
			continue;
		}
		$cbuild_constant = '' === ( $cbuild_match[4] ?? '' ) && 1 === preg_match( '/^[A-Z][A-Za-z0-9_]*$/', $cbuild_name ) && ( strtoupper( $cbuild_name ) === $cbuild_name || cbuild_cites_constant( $cbuild_name, $cbuild_paths, $cbuild_root ) );
		$cbuild_there    = $cbuild_constant ? cbuild_cites_constant( $cbuild_name, $cbuild_paths, $cbuild_root ) : cbuild_cites_declares( $cbuild_name, $cbuild_paths, $cbuild_root );
		if ( ! $cbuild_there ) {
			echo $cbuild_at . $cbuild_match[2] . ' declares no ' . $cbuild_name . ( $cbuild_constant ? '' : '()' ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
		}
	}
}

$cbuild_root   = (string) getcwd();
$cbuild_files  = array_values( array_filter( array_map( 'trim', explode( "\n", (string) stream_get_contents( STDIN ) ) ) ) );
$cbuild_docs   = array_slice( $argv, 1 );
$cbuild_living = array();
$cbuild_flag   = array_search( '--living', $cbuild_docs, true );
if ( false !== $cbuild_flag ) {
	$cbuild_living = array_slice( $cbuild_docs, (int) $cbuild_flag + 1 );
	$cbuild_docs   = array_slice( $cbuild_docs, 0, (int) $cbuild_flag );
}
foreach ( $cbuild_living as $cbuild_doc ) {
	if ( is_file( $cbuild_doc ) ) {
		foreach ( explode( "\n", (string) file_get_contents( $cbuild_doc ) ) as $cbuild_index => $cbuild_line ) {
			cbuild_cites_living( $cbuild_line, $cbuild_doc . ':' . ( $cbuild_index + 1 ) . ': ', $cbuild_files, $cbuild_root );
		}
	}
}
foreach ( $cbuild_docs as $cbuild_doc ) {
	if ( ! is_file( $cbuild_doc ) ) {
		continue;
	}
	$cbuild_lines = explode( "\n", (string) file_get_contents( $cbuild_doc ) );
	foreach ( $cbuild_lines as $cbuild_index => $cbuild_line ) {
		$cbuild_at = $cbuild_doc . ':' . ( $cbuild_index + 1 ) . ': ';
		// A file and a line: `Foo.php:12`, `Foo.php`:12 or Foo.php:12-14.
		if ( preg_match_all( '/[A-Za-z0-9_.\/-]+\.(?:' . CBUILD_CITES_EXTENSIONS . ')`?:\d+/', $cbuild_line, $cbuild_found ) ) {
			foreach ( $cbuild_found[0] as $cbuild_cite ) {
				echo $cbuild_at . 'a line number, ' . $cbuild_cite . "; cite the class, method or function\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
			}
		}
		// A path in backticks.
		if ( preg_match_all( '/`([A-Za-z0-9_.\/-]+\.(?:' . CBUILD_CITES_EXTENSIONS . '))`/', $cbuild_line, $cbuild_found ) ) {
			foreach ( $cbuild_found[1] as $cbuild_cite ) {
				if ( ! str_starts_with( $cbuild_cite, 'build/' ) && array() === cbuild_cites_files( $cbuild_cite, $cbuild_files ) ) {
					echo $cbuild_at . 'no tracked file is ' . $cbuild_cite . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
				}
			}
		}
		// Class::method(), the class the plugin's own.
		if ( preg_match_all( '/`((?:[A-Za-z0-9]+\\\\)*)([A-Z][A-Za-z0-9]*)::([A-Za-z_][A-Za-z0-9_]*)\(\)`/', $cbuild_line, $cbuild_found, PREG_SET_ORDER ) ) {
			foreach ( $cbuild_found as $cbuild_match ) {
				$cbuild_class = str_replace( '\\', '/', $cbuild_match[1] ) . $cbuild_match[2];
				$cbuild_paths = array_values(
					array_filter(
						cbuild_cites_files( $cbuild_class . '.php', $cbuild_files ),
						static fn( string $cbuild_file ): bool => str_starts_with( $cbuild_file, 'src/' )
					)
				);
				if ( array() === $cbuild_paths ) {
					echo $cbuild_at . 'no class ' . $cbuild_match[2] . ' in src/, for ' . $cbuild_match[0] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
				} elseif ( ! cbuild_cites_declares( $cbuild_match[3], $cbuild_paths, $cbuild_root ) ) {
					echo $cbuild_at . $cbuild_match[2] . ' declares no ' . $cbuild_match[3] . '(), for ' . $cbuild_match[0] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
				}
			}
		}
		// `name()` in `path`.
		if ( preg_match_all( '/`([A-Za-z_$][A-Za-z0-9_$]*)\(\)` in `([A-Za-z0-9_.\/-]+\.(?:' . CBUILD_CITES_EXTENSIONS . '))`/', $cbuild_line, $cbuild_found, PREG_SET_ORDER ) ) {
			foreach ( $cbuild_found as $cbuild_match ) {
				$cbuild_paths = cbuild_cites_files( $cbuild_match[2], $cbuild_files );
				if ( array() !== $cbuild_paths && ! cbuild_cites_declares( $cbuild_match[1], $cbuild_paths, $cbuild_root ) ) {
					echo $cbuild_at . $cbuild_match[2] . ' declares no ' . $cbuild_match[1] . "()\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- a command-line report.
				}
			}
		}
	}
}
