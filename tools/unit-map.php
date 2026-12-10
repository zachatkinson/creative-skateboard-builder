<?php
/**
 * A map of the codebase's units, one line each, for a lane's audit to search before it calls new code new (D-2778):
 *
 *   path:line Kind Name: the first sentence of its docblock
 *
 * PHP, read with the tokenizer as tools/api-surface.php reads the code: every class, interface, trait and enum in
 * src/, and each one's public and protected methods (a method with no visibility is public), named Class::method.
 * Anonymous classes, closures, private methods and properties are left out. TypeScript: every top-level exported
 * function, class and const in assets/src, and the JSDoc right above it, past any line comments; types, interfaces,
 * tests and .d.ts declarations are left out. A unit with no docblock says "(no docblock)", which is not a gate.
 *
 * The first sentence runs to the first full stop followed by a space or the end, over the docblock's lines up to a
 * blank line or a tag. Lines are sorted by path, then line, so two runs on one tree print the same map.
 *
 *   php tools/unit-map.php [--root <dir>] [--out <file>]
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput -- A build script, run outside WordPress.

$cbuild_root = dirname( __DIR__ );
$cbuild_out  = null;
$cbuild_args = array_slice( $argv, 1 );
while ( array() !== $cbuild_args ) {
	$cbuild_arg = (string) array_shift( $cbuild_args );
	if ( in_array( $cbuild_arg, array( '--root', '--out' ), true ) && array() !== $cbuild_args ) {
		$cbuild_value = (string) array_shift( $cbuild_args );
		if ( '--root' === $cbuild_arg ) {
			$cbuild_root = rtrim( $cbuild_value, '/' );
		} else {
			$cbuild_out = $cbuild_value;
		}
		continue;
	}
	fwrite( STDERR, "Usage: php tools/unit-map.php [--root <dir>] [--out <file>]\n" );
	exit( 2 );
}

/**
 * Every file under a directory whose name ends in a suffix, relative to the root, sorted.
 *
 * @param string $root   The repository.
 * @param string $dir    The directory, relative to the root.
 * @param string $suffix The file suffix.
 * @return string[]
 */
function cbuild_map_files( string $root, string $dir, string $suffix ): array {
	$files = array();
	if ( ! is_dir( $root . '/' . $dir ) ) {
		return $files;
	}
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/' . $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		$path = substr( (string) $file, strlen( $root ) + 1 );
		if ( str_ends_with( $path, $suffix ) ) {
			$files[] = $path;
		}
	}
	sort( $files, SORT_STRING );
	return $files;
}

/**
 * A docblock's first sentence, or "(no docblock)".
 *
 * @param string|null $doc The docblock, comment marks and all.
 * @return string
 */
function cbuild_map_sentence( ?string $doc ): string {
	$words = array();
	foreach ( explode( "\n", (string) $doc ) as $line ) {
		$line = trim( (string) preg_replace( '#^\s*(/\*\*|\*/|\*)?#', '', $line ) );
		$line = trim( (string) preg_replace( '#\*/$#', '', $line ) );
		if ( str_starts_with( $line, '@' ) || ( '' === $line && array() !== $words ) ) {
			break;
		}
		if ( '' !== $line ) {
			$words[] = $line;
		}
	}
	$text = implode( ' ', $words );
	if ( '' === $text ) {
		return '(no docblock)';
	}
	return preg_match( '/^.*?\.(?=\s|$)/', $text, $match ) ? $match[0] : $text;
}

/**
 * The PHP units of one file.
 *
 * @param string $path The file, relative to the root.
 * @param string $code Its code.
 * @return array<int, array{0: string, 1: int, 2: string}> Each unit's line, path, line and the rest.
 */
function cbuild_map_php( string $path, string $code ): array {
	$units   = array();
	$tokens  = PhpToken::tokenize( $code );
	$depth   = 0;
	$classes = array();
	$pending = null;
	$doc     = null;
	$private = false;
	$kinds   = array(
		T_CLASS     => 'class',
		T_INTERFACE => 'interface',
		T_TRAIT     => 'trait',
		T_ENUM      => 'enum',
	);
	$count   = count( $tokens );
	for ( $i = 0; $i < $count; $i++ ) {
		$token = $tokens[ $i ];
		if ( $token->is( array( T_WHITESPACE, T_COMMENT ) ) ) {
			continue;
		}
		if ( $token->is( T_DOC_COMMENT ) ) {
			$doc = $token->text;
			continue;
		}
		if ( $token->is( array( '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ) ) ) {
			++$depth;
			if ( null !== $pending && '{' === $token->text ) {
				$classes[ $depth ] = $pending;
				$pending           = null;
			}
			$doc     = null;
			$private = false;
			continue;
		}
		if ( $token->is( array( '}', ';' ) ) ) {
			if ( '}' === $token->text ) {
				unset( $classes[ $depth ] );
				--$depth;
			}
			$doc     = null;
			$private = false;
			continue;
		}
		if ( $token->is( T_PRIVATE ) ) {
			$private = true;
			continue;
		}
		if ( $token->is( array_keys( $kinds ) ) ) {
			$before = cbuild_map_previous( $tokens, $i );
			$name   = cbuild_map_next( $tokens, $i );
			if ( null === $before || ! $before->is( array( T_NEW, T_DOUBLE_COLON ) ) ) {
				if ( null !== $name && $name->is( T_STRING ) ) {
					$pending = $name->text;
					$units[] = array( $path, $token->line, $kinds[ $token->id ] . ' ' . $name->text . ': ' . cbuild_map_sentence( $doc ) );
				}
			} elseif ( $before->is( T_NEW ) ) {
				$pending = '';
			}
			continue;
		}
		if ( $token->is( T_FUNCTION ) && isset( $classes[ $depth ] ) && '' !== $classes[ $depth ] && ! $private ) {
			$name = cbuild_map_next( $tokens, $i );
			if ( null !== $name && $name->is( '&' ) ) {
				$name = cbuild_map_next( $tokens, array_search( $name, $tokens, true ) );
			}
			if ( null !== $name && ! $name->is( '(' ) ) {
				$units[] = array( $path, $token->line, 'method ' . $classes[ $depth ] . '::' . $name->text . ': ' . cbuild_map_sentence( $doc ) );
			}
		}
	}
	return $units;
}

/**
 * The token before one, past whitespace and comments.
 *
 * @param PhpToken[] $tokens The file's tokens.
 * @param int        $i      The token's index.
 * @return PhpToken|null
 */
function cbuild_map_previous( array $tokens, int $i ): ?PhpToken {
	for ( $j = $i - 1; $j >= 0; $j-- ) {
		if ( ! $tokens[ $j ]->isIgnorable() ) {
			return $tokens[ $j ];
		}
	}
	return null;
}

/**
 * The token after one, past whitespace and comments.
 *
 * @param PhpToken[] $tokens The file's tokens.
 * @param int|false  $i      The token's index.
 * @return PhpToken|null
 */
function cbuild_map_next( array $tokens, int|false $i ): ?PhpToken {
	if ( false === $i ) {
		return null;
	}
	$count = count( $tokens );
	for ( $j = $i + 1; $j < $count; $j++ ) {
		if ( ! $tokens[ $j ]->isIgnorable() ) {
			return $tokens[ $j ];
		}
	}
	return null;
}

/**
 * The TypeScript units of one file: its top-level exported functions, classes and consts.
 *
 * @param string $path The file, relative to the root.
 * @param string $code Its code.
 * @return array<int, array{0: string, 1: int, 2: string}>
 */
function cbuild_map_ts( string $path, string $code ): array {
	$units = array();
	$lines = explode( "\n", $code );
	$kinds = array(
		'function' => '/^export\s+(?:default\s+)?(?:async\s+)?function\s*\*?\s*([A-Za-z_$][\w$]*)/',
		'class'    => '/^export\s+(?:default\s+)?(?:abstract\s+)?class\s+([A-Za-z_$][\w$]*)/',
		'const'    => '/^export\s+const\s+([A-Za-z_$][\w$]*)/',
	);
	foreach ( $lines as $index => $line ) {
		foreach ( $kinds as $kind => $pattern ) {
			if ( preg_match( $pattern, $line, $match ) ) {
				$units[] = array( $path, $index + 1, $kind . ' ' . $match[1] . ': ' . cbuild_map_sentence( cbuild_map_jsdoc( $lines, $index ) ) );
				break;
			}
		}
	}
	return $units;
}

/**
 * The JSDoc right above a line, past blank lines and line comments, or null.
 *
 * @param string[] $lines The file's lines.
 * @param int      $index The line's index.
 * @return string|null
 */
function cbuild_map_jsdoc( array $lines, int $index ): ?string {
	$end = $index - 1;
	while ( $end >= 0 && ( '' === trim( $lines[ $end ] ) || str_starts_with( trim( $lines[ $end ] ), '//' ) ) ) {
		--$end;
	}
	if ( $end < 0 || ! str_ends_with( trim( $lines[ $end ] ), '*/' ) ) {
		return null;
	}
	for ( $start = $end; $start >= 0; $start-- ) {
		if ( str_starts_with( trim( $lines[ $start ] ), '/**' ) ) {
			return implode( "\n", array_slice( $lines, $start, $end - $start + 1 ) );
		}
		if ( $start < $end && str_contains( $lines[ $start ], '*/' ) ) {
			return null;
		}
	}
	return null;
}

$cbuild_units = array();
foreach ( cbuild_map_files( $cbuild_root, 'src', '.php' ) as $cbuild_path ) {
	array_push( $cbuild_units, ...cbuild_map_php( $cbuild_path, (string) file_get_contents( $cbuild_root . '/' . $cbuild_path ) ) );
}
foreach ( cbuild_map_files( $cbuild_root, 'assets/src', '.ts' ) as $cbuild_path ) {
	if ( str_ends_with( $cbuild_path, '.d.ts' ) || str_ends_with( $cbuild_path, '.test.ts' ) ) {
		continue;
	}
	array_push( $cbuild_units, ...cbuild_map_ts( $cbuild_path, (string) file_get_contents( $cbuild_root . '/' . $cbuild_path ) ) );
}
usort(
	$cbuild_units,
	static fn( array $a, array $b ): int => array( $a[0], $a[1], $a[2] ) <=> array( $b[0], $b[1], $b[2] )
);
$cbuild_map = '';
foreach ( $cbuild_units as $cbuild_unit ) {
	$cbuild_map .= $cbuild_unit[0] . ':' . $cbuild_unit[1] . ' ' . $cbuild_unit[2] . "\n";
}
if ( null === $cbuild_out ) {
	echo $cbuild_map;
} elseif ( false === file_put_contents( $cbuild_out, $cbuild_map ) ) {
	fwrite( STDERR, "unit-map: could not write {$cbuild_out}.\n" );
	exit( 1 );
}
