<?php
/**
 * The previous release's services, narrowed to the public methods its own code reaches from outside each class (C-57,
 * D-1271).
 *
 * In the request that replaces the plugin's files, the previous release's code goes on calling the services its
 * container builds from this release's classes (D-208). Only a call that release makes can break there: a method it
 * reaches only from inside its own class (`$this->`, `self::`, `static::`, `parent::`) runs the new class's own code
 * on the new class. So graph.php's `services` pass keeps, of each service's public methods, those this file finds the
 * release reaching, and PreviousContainerTest and `npm run upgrade` pin only them. A delegate a split left behind can
 * then go once no release a shop updates from calls it.
 *
 * Read with PHP's tokenizer, over the release's own PHP (its main files, `src/` and `templates/`: what both its zip and
 * `git archive` hold, so either gives the same list). A method is kept when the release:
 * - calls it by name on any receiver but `$this`: `$x->m(`, `$x?->m(`, `$x->m(...)`, `$class::m(`;
 * - calls it statically on that exact class, `Name::m(`, the name resolved through the file's namespace and its `use`
 *   lines, but not through `self::`, `static::`, `parent::` or the class naming itself;
 * - names it as a callback: `'Name::m'`, or an identifier string that ends a list after a comma, as in
 *   `array( $x, 'm' )` or `[ Name::class, 'm' ]` (this keeps more than it must, on purpose);
 * - or it is a magic method (`__*`).
 *
 * Run alone, it rebuilds the committed fixture with no site:
 *   git archive v1.6.0 | tar -x -C <folder>
 *   php tools/upgrade/calls.php <folder> tests/Fixtures/previous-release/services.json
 * The list is read, narrowed and written back as graph.php writes it, so upgrade.sh's comparison still holds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test tool outside the plugin, run by PHP alone or by graph.php under WP-CLI.

/**
 * The release's own PHP files: its main files, and everything under `src/` and `templates/`.
 *
 * @param string $root The release's folder.
 * @return list<string>
 */
function cbuild_calls_files( string $root ): array {
	$files = glob( $root . '/*.php' );
	$files = false === $files ? array() : $files;
	foreach ( array( 'src', 'templates' ) as $folder ) {
		if ( ! is_dir( $root . '/' . $folder ) ) {
			continue;
		}
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/' . $folder, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file instanceof SplFileInfo && 'php' === $file->getExtension() ) {
				$files[] = $file->getPathname();
			}
		}
	}
	sort( $files );
	return $files;
}

/**
 * A class name as written, resolved as PHP resolves it in that file.
 *
 * @param PhpToken              $name      The name's token.
 * @param string                $namespace The file's namespace at that point.
 * @param array<string, string> $uses      Each `use` alias, lower case, and the class it names.
 * @return string The class, lower case, with no leading backslash.
 */
function cbuild_calls_resolve( PhpToken $name, string $namespace, array $uses ): string {
	$text = $name->text;
	if ( $name->is( T_NAME_FULLY_QUALIFIED ) ) {
		return strtolower( ltrim( $text, '\\' ) );
	}
	if ( $name->is( T_NAME_RELATIVE ) ) {
		$text = substr( $text, strlen( 'namespace\\' ) );
		return strtolower( '' === $namespace ? $text : $namespace . '\\' . $text );
	}
	$parts = explode( '\\', $text, 2 );
	$first = strtolower( $parts[0] );
	if ( isset( $uses[ $first ] ) ) {
		return strtolower( $uses[ $first ] . ( isset( $parts[1] ) ? '\\' . $parts[1] : '' ) );
	}
	return strtolower( '' === $namespace ? $text : $namespace . '\\' . $text );
}

/**
 * A top-level `use` statement's class aliases, from the token after `use` to its `;`.
 *
 * @param list<PhpToken> $tokens The file's tokens, without whitespace and comments.
 * @param int            $at     The token after `use`.
 * @return array<string, string> Each alias, lower case, and the class it names.
 */
function cbuild_calls_uses( array $tokens, int $at ): array {
	if ( isset( $tokens[ $at ] ) && $tokens[ $at ]->is( array( T_FUNCTION, T_CONST ) ) ) {
		return array();
	}
	$uses   = array();
	$prefix = '';
	$name   = '';
	$count  = count( $tokens );
	for ( $i = $at; $i < $count && ! $tokens[ $i ]->is( ';' ); $i++ ) {
		$token = $tokens[ $i ];
		if ( $token->is( array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED ) ) ) {
			$name = ltrim( $token->text, '\\' );
		} elseif ( $token->is( T_NS_SEPARATOR ) ) {
			$prefix = $name . '\\';
			$name   = '';
		} elseif ( $token->is( T_AS ) && isset( $tokens[ $i + 1 ] ) ) {
			$uses[ strtolower( $tokens[ $i + 1 ]->text ) ] = $prefix . $name;
			$name = '';
			++$i;
		} elseif ( $token->is( array( ',', '}' ) ) && '' !== $name ) {
			$uses[ strtolower( substr( (string) strrchr( '\\' . $name, '\\' ), 1 ) ) ] = $prefix . $name;
			$name = '';
		}
	}
	if ( '' !== $name ) {
		$uses[ strtolower( substr( (string) strrchr( '\\' . $name, '\\' ), 1 ) ) ] = $prefix . $name;
	}
	return $uses;
}

/**
 * What one file's code reaches from outside each class.
 *
 * @param string $code The file's code.
 * @return array{names: array<string, true>, statics: array<string, true>} The methods called by name on any receiver
 *     but `$this`, lower case, and each `class::method` called statically on that exact class, lower case.
 */
function cbuild_calls_in( string $code ): array {
	$names   = array();
	$statics = array();
	$tokens  = array_values( array_filter( PhpToken::tokenize( $code ), static fn( PhpToken $t ): bool => ! $t->isIgnorable() && ! $t->is( array( T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_CLOSE_TAG, T_INLINE_HTML ) ) ) );
	$count   = count( $tokens );
	$space   = '';
	$uses    = array();
	$depth   = 0;
	$classes = array();
	$pending = null;
	$names_t = array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE );
	for ( $i = 0; $i < $count; $i++ ) {
		$token = $tokens[ $i ];
		$prev  = $tokens[ $i - 1 ] ?? null;
		$next  = $tokens[ $i + 1 ] ?? null;
		$after = $tokens[ $i + 2 ] ?? null;
		if ( $token->is( T_NAMESPACE ) && null !== $next && $next->is( array( T_STRING, T_NAME_QUALIFIED ) ) ) {
			$space = $next->text;
			$uses  = array();
		} elseif ( $token->is( T_USE ) && array() === $classes && null !== $next && ! $next->is( '(' ) && ( null === $prev || ! $prev->is( ')' ) ) ) {
			$uses = cbuild_calls_uses( $tokens, $i + 1 ) + $uses;
		} elseif ( $token->is( array( T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM ) ) && ( null === $prev || ! $prev->is( T_DOUBLE_COLON ) ) && null !== $next && $next->is( T_STRING ) ) {
			$pending = strtolower( '' === $space ? $next->text : $space . '\\' . $next->text );
		} elseif ( $token->is( array( '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ) ) ) {
			++$depth;
			if ( null !== $pending ) {
				$classes[] = array( $pending, $depth );
				$pending   = null;
			}
		} elseif ( $token->is( '}' ) ) {
			if ( array() !== $classes && end( $classes )[1] === $depth ) {
				array_pop( $classes );
			}
			--$depth;
		} elseif ( $token->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR ) ) && null !== $next && $next->is( T_STRING ) && null !== $after && $after->is( '(' ) ) {
			if ( null === $prev || ! ( $prev->is( T_VARIABLE ) && '$this' === $prev->text ) ) {
				$names[ strtolower( $next->text ) ] = true;
			}
		} elseif ( $token->is( T_DOUBLE_COLON ) && null !== $next && $next->is( T_STRING ) && null !== $after && $after->is( '(' ) && null !== $prev ) {
			$method = strtolower( $next->text );
			if ( $prev->is( T_STATIC ) || ( $prev->is( T_STRING ) && in_array( strtolower( $prev->text ), array( 'self', 'parent', 'static' ), true ) ) || ( $prev->is( T_VARIABLE ) && '$this' === $prev->text ) ) {
				continue;
			}
			if ( $prev->is( $names_t ) ) {
				$class = cbuild_calls_resolve( $prev, $space, $uses );
				if ( array() === $classes || end( $classes )[0] !== $class ) {
					$statics[ $class . '::' . $method ] = true;
				}
				continue;
			}
			$names[ $method ] = true;
		} elseif ( $token->is( T_CONSTANT_ENCAPSED_STRING ) ) {
			$text = substr( $token->text, 1, -1 );
			if ( 1 === preg_match( '/^\\\\?((?:[A-Za-z_]\w*\\\\)*[A-Za-z_]\w*)::([A-Za-z_]\w*)$/', $text, $named ) ) {
				$statics[ strtolower( str_replace( '\\\\', '\\', $named[1] ) . '::' . $named[2] ) ] = true;
			} elseif ( 1 === preg_match( '/^[A-Za-z_]\w*$/', $text ) && null !== $prev && $prev->is( ',' ) && null !== $next && $next->is( array( ')', ']' ) ) ) {
				$names[ strtolower( $text ) ] = true;
			}
		}
	}
	return array(
		'names'   => $names,
		'statics' => $statics,
	);
}

/**
 * The services' list, each keeping only the public methods the release reaches from outside the class.
 *
 * @param array<string, array<string, mixed>> $services Each service and its public methods, as graph.php reflects them.
 * @param string                              $root     The release's folder.
 * @return array<string, array<string, mixed>>
 */
function cbuild_calls_narrow( array $services, string $root ): array {
	$names   = array();
	$statics = array();
	foreach ( cbuild_calls_files( $root ) as $file ) {
		$found   = cbuild_calls_in( (string) file_get_contents( $file ) );
		$names   = $found['names'] + $names;
		$statics = $found['statics'] + $statics;
	}
	foreach ( $services as $class => $methods ) {
		$services[ $class ] = array_filter(
			$methods,
			static fn( string $method ): bool => str_starts_with( $method, '__' ) || isset( $names[ strtolower( $method ) ] ) || isset( $statics[ strtolower( $class . '::' . $method ) ] ),
			ARRAY_FILTER_USE_KEY
		);
	}
	return $services;
}

// Run alone: php tools/upgrade/calls.php <the release's folder> <services.json>.
if ( 'cli' === PHP_SAPI && isset( $_SERVER['argv'][0] ) && realpath( (string) $_SERVER['argv'][0] ) === __FILE__ ) {
	$cbuild_root = (string) ( $_SERVER['argv'][1] ?? '' );
	$cbuild_list = (string) ( $_SERVER['argv'][2] ?? '' );
	if ( ! is_dir( $cbuild_root . '/src' ) || ! is_file( $cbuild_list ) ) {
		fwrite( STDERR, "Usage: php tools/upgrade/calls.php <the previous release's folder> <services.json>\n" );
		exit( 1 );
	}
	$cbuild_services = json_decode( (string) file_get_contents( $cbuild_list ), true );
	if ( ! is_array( $cbuild_services ) ) {
		fwrite( STDERR, "$cbuild_list is not a services list.\n" );
		exit( 1 );
	}
	$cbuild_before = array_sum( array_map( 'count', $cbuild_services ) );
	$cbuild_kept   = cbuild_calls_narrow( $cbuild_services, $cbuild_root );
	file_put_contents( $cbuild_list, (string) json_encode( $cbuild_kept, JSON_PRETTY_PRINT ) );
	printf( "%d of %d public methods are reached from outside their class, in %s.\n", array_sum( array_map( 'count', $cbuild_kept ) ), $cbuild_before, $cbuild_list );
}
