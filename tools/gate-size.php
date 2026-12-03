<?php
/**
 * Gate 27's scanner (D-895, D-1062): every class, interface, trait and enum in a folder's PHP files over 600 lines,
 * and every function or method over 60, counted from the line of its keyword to its closing brace. One that is over
 * passes only where tools/size-allowed.txt lists it with a decision, and no longer than the lines listed there, so a
 * listed one may shrink and never grow. A listed one that is under its ceiling now, or that is gone, is printed too:
 * its line comes out of the list, which only shrinks. Prints one problem a line; prints nothing when all is well.
 *
 * Run: php tools/gate-size.php src tools/size-allowed.txt
 *
 * Each line of the list: `<file>::<Class>` or `<file>::<Class>::<method>`, its lines, the decision, and a reason,
 * such as `src/Front/BuilderView.php::BuilderView 2743 D-1062 the builder's view, split in M17`.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

const CBUILD_SIZE_CLASS  = 600;
const CBUILD_SIZE_METHOD = 60;

/**
 * Each class-like and function in a file over its ceiling, as `<file>::<Class>[::<method>]` => its lines and its
 * ceiling; with `$cbuild_all`, every one, over or not.
 *
 * @param string $cbuild_path The file.
 * @param bool   $cbuild_all  Whether to give every one.
 * @return array<string, array{int, int}>
 */
function cbuild_size_measure( string $cbuild_path, bool $cbuild_all = false ): array {
	$cbuild_tokens  = token_get_all( (string) file_get_contents( $cbuild_path ) );
	$cbuild_stack   = array();
	$cbuild_pending = null;
	$cbuild_classes = array();
	$cbuild_found   = array();
	$cbuild_line    = 1;
	foreach ( $cbuild_tokens as $cbuild_at => $cbuild_token ) {
		$cbuild_id   = is_array( $cbuild_token ) ? $cbuild_token[0] : null;
		$cbuild_text = is_array( $cbuild_token ) ? $cbuild_token[1] : $cbuild_token;
		// A string token is on the line the token before it ends on.
		$cbuild_line = is_array( $cbuild_token ) ? $cbuild_token[2] : $cbuild_line;
		$cbuild_ends = $cbuild_line + substr_count( $cbuild_text, "\n" );
		if ( in_array( $cbuild_id, array( T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_FUNCTION ), true ) ) {
			$cbuild_name = cbuild_size_name( $cbuild_tokens, $cbuild_at );
			// `::class`, an anonymous class and a closure have no name: their lines are their holder's.
			if ( null !== $cbuild_name ) {
				$cbuild_pending = array( T_FUNCTION === $cbuild_id ? 'function' : 'class', $cbuild_name, $cbuild_line );
			}
		}
		if ( ';' === $cbuild_text && null !== $cbuild_pending && 'function' === $cbuild_pending[0] ) {
			// An abstract method, or one an interface declares: no body.
			$cbuild_pending = null;
		}
		$cbuild_at_line = $cbuild_line;
		$cbuild_line    = $cbuild_ends;
		if ( '{' === $cbuild_text || T_CURLY_OPEN === $cbuild_id || T_DOLLAR_OPEN_CURLY_BRACES === $cbuild_id ) {
			$cbuild_stack[] = '{' === $cbuild_text ? $cbuild_pending : null;
			if ( '{' === $cbuild_text && null !== $cbuild_pending && 'class' === $cbuild_pending[0] ) {
				$cbuild_classes[] = $cbuild_pending[1];
			}
			$cbuild_pending = '{' === $cbuild_text ? null : $cbuild_pending;
			continue;
		}
		if ( '}' !== $cbuild_text ) {
			continue;
		}
		$cbuild_open = array_pop( $cbuild_stack );
		if ( null === $cbuild_open ) {
			continue;
		}
		$cbuild_lines = $cbuild_at_line - $cbuild_open[2] + 1;
		if ( 'class' === $cbuild_open[0] ) {
			array_pop( $cbuild_classes );
			$cbuild_key = $cbuild_path . '::' . $cbuild_open[1];
			$cbuild_max = CBUILD_SIZE_CLASS;
		} else {
			$cbuild_holder = end( $cbuild_classes );
			$cbuild_key    = $cbuild_path . '::' . ( false === $cbuild_holder ? '' : $cbuild_holder . '::' ) . $cbuild_open[1];
			$cbuild_max    = CBUILD_SIZE_METHOD;
		}
		if ( $cbuild_all || $cbuild_lines > $cbuild_max ) {
			$cbuild_found[ $cbuild_key ] = array( $cbuild_lines, $cbuild_max );
		}
	}
	return $cbuild_found;
}

/**
 * The name after a class-like or function keyword, or null for one with none.
 *
 * @param array<int, array{0: int, 1: string, 2: int}|string> $cbuild_tokens The file's tokens.
 * @param int                                                 $cbuild_at     The keyword.
 */
function cbuild_size_name( array $cbuild_tokens, int $cbuild_at ): ?string {
	for ( $cbuild_before = $cbuild_at - 1; $cbuild_before >= 0 && is_array( $cbuild_tokens[ $cbuild_before ] ) && T_WHITESPACE === $cbuild_tokens[ $cbuild_before ][0]; --$cbuild_before ) {
		continue;
	}
	if ( $cbuild_before >= 0 && is_array( $cbuild_tokens[ $cbuild_before ] ) && in_array( $cbuild_tokens[ $cbuild_before ][0], array( T_DOUBLE_COLON, T_NEW ), true ) ) {
		return null;
	}
	$cbuild_count = count( $cbuild_tokens );
	for ( $cbuild_after = $cbuild_at + 1; $cbuild_after < $cbuild_count; ++$cbuild_after ) {
		$cbuild_token = $cbuild_tokens[ $cbuild_after ];
		if ( is_array( $cbuild_token ) && in_array( $cbuild_token[0], array( T_WHITESPACE, T_COMMENT ), true ) ) {
			continue;
		}
		if ( '&' === $cbuild_token || ( is_array( $cbuild_token ) && T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG === $cbuild_token[0] ) ) {
			continue;
		}
		// A method may be named as a keyword (`print`, `for`, `empty`, `list`, `default`, `parent`), which the tokenizer
		// gives as that keyword's token after `function` (D-1573).
		return is_array( $cbuild_token ) && 1 === preg_match( '/\A[A-Za-z_][A-Za-z0-9_]*\z/', $cbuild_token[1] ) ? $cbuild_token[1] : null;
	}
	return null;
}

$cbuild_dir  = $argv[1] ?? '';
$cbuild_list = $argv[2] ?? '';
if ( ! is_dir( $cbuild_dir ) ) {
	exit( 0 );
}
$cbuild_over = array();
$cbuild_all  = array();
$cbuild_dirs = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cbuild_dir, FilesystemIterator::SKIP_DOTS ) );
foreach ( $cbuild_dirs as $cbuild_file ) {
	if ( $cbuild_file instanceof SplFileInfo && 'php' === $cbuild_file->getExtension() ) {
		$cbuild_path  = str_replace( '\\', '/', $cbuild_file->getPathname() );
		$cbuild_all += cbuild_size_measure( $cbuild_path, true );
	}
}
// Measured once, every one, and those over their ceilings taken from them (D-1573).
$cbuild_over = array_filter( $cbuild_all, static fn( array $cbuild_size ): bool => $cbuild_size[0] > $cbuild_size[1] );
ksort( $cbuild_over );

$cbuild_allowed = array();
foreach ( is_file( $cbuild_list ) ? (array) file( $cbuild_list, FILE_IGNORE_NEW_LINES ) : array() as $cbuild_number => $cbuild_entry ) {
	$cbuild_entry = (string) $cbuild_entry;
	if ( '' === trim( $cbuild_entry ) || str_starts_with( $cbuild_entry, '#' ) ) {
		continue;
	}
	if ( 1 !== preg_match( '/\A(\S+::\S+) ([0-9]+) D-[0-9]+ \S.*\z/', $cbuild_entry, $cbuild_parts ) ) {
		printf( "%s:%d: not <file>::<name> <lines> D-<n> <reason>: %s\n", basename( $cbuild_list ), $cbuild_number + 1, $cbuild_entry );
		continue;
	}
	$cbuild_allowed[ $cbuild_parts[1] ] = (int) $cbuild_parts[2];
}

foreach ( $cbuild_over as $cbuild_key => [ $cbuild_lines, $cbuild_max ] ) {
	if ( ! isset( $cbuild_allowed[ $cbuild_key ] ) ) {
		printf( "%s: %d lines, over the %d a %s may have; split it, or list it with its decision\n", $cbuild_key, $cbuild_lines, $cbuild_max, CBUILD_SIZE_CLASS === $cbuild_max ? 'class' : 'method' );
	} elseif ( $cbuild_lines > $cbuild_allowed[ $cbuild_key ] ) {
		printf( "%s: %d lines, more than the %d listed; a listed one may only shrink\n", $cbuild_key, $cbuild_lines, $cbuild_allowed[ $cbuild_key ] );
	}
}
foreach ( array_keys( $cbuild_allowed ) as $cbuild_key ) {
	$cbuild_file = strstr( $cbuild_key, '::', true );
	if ( isset( $cbuild_over[ $cbuild_key ] ) || ! str_starts_with( (string) $cbuild_file, rtrim( $cbuild_dir, '/' ) . '/' ) ) {
		continue;
	}
	// A file the tree does not hold is stale only in the repository: the self-test's tree holds a snippet alone.
	if ( is_file( (string) $cbuild_file ) || '1' === getenv( 'CBUILD_SIZE_WHOLE' ) ) {
		printf( "%s: listed, and %s; take its line out of the list\n", $cbuild_key, isset( $cbuild_all[ $cbuild_key ] ) ? 'under its ceiling now' : 'gone' );
	}
}
