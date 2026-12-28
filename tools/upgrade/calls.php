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
 * The same pass records each `new Name(` the release writes for a class of its own, with how many arguments it passes
 * (D-1450). A value class is no service, so the services' list never held it, yet the previous release's code, loaded
 * before the files were replaced, still builds it from this release's class: its constructor must take what that code
 * passes. A class building itself (`new self`, `new static`, or its own name inside itself) runs its own old code and
 * is left out, as is a call that unpacks its arguments, whose count cannot be read.
 *
 * Run alone, it rebuilds the committed fixtures with no site:
 *   git archive v1.6.0 | tar -x -C <folder>
 *   php tools/upgrade/calls.php <folder> tests/Fixtures/previous-release/services.json \
 *     tests/Fixtures/previous-release/constructions.json tests/Fixtures/previous-release/members.json
 * The list is read, narrowed and written back as graph.php writes it, so upgrade.sh's comparison still holds. The third
 * argument, when given, is where the constructions go, and the fourth where each class's constants and methods go
 * (D-1351).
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
 * Whether a file only aliases a class: it calls `class_alias()` and declares no class, interface, trait or enum of its
 * own (D-2581, D-2608). Its name is the class it aliases, so graph.php's services pass, which builds each file's name
 * from the container, would list it under its own name, and the list would keep the alias's file alive into the next
 * release. A `::class` is a name, not a declaration.
 *
 * @param string $code The file's code.
 */
function cbuild_calls_alias_only( string $code ): bool {
	$tokens  = PhpToken::tokenize( $code );
	$aliases = false;
	foreach ( $tokens as $at => $token ) {
		if ( $token->is( array( T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM ) ) ) {
			$before = $at - 1;
			while ( $before >= 0 && $tokens[ $before ]->isIgnorable() ) {
				--$before;
			}
			if ( $before < 0 || ! $tokens[ $before ]->is( T_DOUBLE_COLON ) ) {
				return false;
			}
		}
		if ( $token->is( array( T_STRING, T_NAME_FULLY_QUALIFIED ) ) && 'class_alias' === strtolower( ltrim( $token->text, '\\' ) ) ) {
			$aliases = true;
		}
	}
	return $aliases;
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
 * The tokens a class's name is written in, plain, qualified or relative.
 *
 * @return list<int>
 */
function cbuild_calls_name_tokens(): array {
	return array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE );
}

/**
 * A file's code as the readers walk it: its tokens without whitespace, comments, the open and close tags or the HTML
 * between them. Each reader here and `Tests\Support\PreviousReaches` asks it (the 1.11.0 release audit's ALL-K-9).
 *
 * @param string $code The file's code.
 * @return list<PhpToken>
 */
function cbuild_calls_tokens( string $code ): array {
	return array_values( array_filter( PhpToken::tokenize( $code ), static fn( PhpToken $t ): bool => ! $t->isIgnorable() && ! $t->is( array( T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_CLOSE_TAG, T_INLINE_HTML ) ) ) );
}

/**
 * Walks a file's tokens as both passes read them, `cbuild_calls_in()` and `cbuild_calls_members_in()` (the 1.11.0
 * audit's ALL-I2-7, D-3368): it keeps the namespace, the top-level `use` lines, the braces and the classes the walk is
 * inside, and yields every other token with where it stands. A class's declaration is yielded with the class it
 * declares, whose body is the next brace.
 *
 * @param list<PhpToken> $tokens The file's tokens, from cbuild_calls_tokens().
 * @return Generator<int, array{token: PhpToken, prev: ?PhpToken, next: ?PhpToken, after: ?PhpToken, space: string, uses: array<string, string>, classes: list<array{0: string, 1: int}>, depth: int, declares: ?array{0: string, 1: string}}>
 *     Each token's index, with the token, the two before and after it (D-3469), the namespace, the `use` aliases, the classes it is inside with the depth of each
 *     body, the brace depth, and for a declaration the class lower case and as written.
 */
function cbuild_calls_walk( array $tokens ): Generator {
	$count   = count( $tokens );
	$space   = '';
	$uses    = array();
	$depth   = 0;
	$classes = array();
	$pending = null;
	for ( $i = 0; $i < $count; $i++ ) {
		$token    = $tokens[ $i ];
		$prev     = $tokens[ $i - 1 ] ?? null;
		$next     = $tokens[ $i + 1 ] ?? null;
		$declares = null;
		if ( $token->is( T_NAMESPACE ) && null !== $next && $next->is( array( T_STRING, T_NAME_QUALIFIED ) ) ) {
			$space = $next->text;
			$uses  = array();
			continue;
		}
		if ( $token->is( T_USE ) && array() === $classes && null !== $next && ! $next->is( '(' ) && ( null === $prev || ! $prev->is( ')' ) ) ) {
			$uses = cbuild_calls_uses( $tokens, $i + 1 ) + $uses;
			continue;
		}
		if ( $token->is( array( '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ) ) ) {
			++$depth;
			if ( null !== $pending ) {
				$classes[] = array( $pending, $depth );
				$pending   = null;
			}
			continue;
		}
		if ( $token->is( '}' ) ) {
			if ( array() !== $classes && end( $classes )[1] === $depth ) {
				array_pop( $classes );
			}
			--$depth;
			continue;
		}
		if ( $token->is( array( T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM ) ) && ( null === $prev || ! $prev->is( T_DOUBLE_COLON ) ) && null !== $next && $next->is( T_STRING ) ) {
			$name     = '' === $space ? $next->text : $space . '\\' . $next->text;
			$pending  = strtolower( $name );
			$declares = array( $pending, $name );
		}
		yield $i => array(
			'token'    => $token,
			'prev'     => $prev,
			'next'     => $next,
			'after'    => $tokens[ $i + 2 ] ?? null,
			'space'    => $space,
			'uses'     => $uses,
			'classes'  => $classes,
			'depth'    => $depth,
			'declares' => $declares,
		);
	}
}

/**
 * What one file's code reaches from outside each class.
 *
 * @param string $code The file's code.
 * @return array{names: array<string, true>, statics: array<string, true>, news: list<array{0: string, 1: int}>, declared: array<string, string>, classes: array<string, true>}
 *     The methods called by name on any receiver but `$this`, lower case; each `class::method` called statically on
 *     that exact class, lower case; each `new Name(` outside that class, the class lower case with the number of
 *     arguments passed; the classes the file declares, lower case to as written; and every name it writes, resolved
 *     as a class, lower case, with each namespaced name a string holds (DOM-8).
 */
function cbuild_calls_in( string $code ): array {
	$names    = array();
	$statics  = array();
	$news     = array();
	$declared = array();
	$written  = array();
	$tokens   = cbuild_calls_tokens( $code );
	$names_t  = cbuild_calls_name_tokens();
	foreach ( cbuild_calls_walk( $tokens ) as $i => $at ) {
		[ 'token' => $token, 'prev' => $prev, 'next' => $next, 'after' => $after, 'space' => $space, 'uses' => $uses, 'classes' => $classes ] = $at;
		if ( $token->is( $names_t ) ) {
			$written[ cbuild_calls_resolve( $token, $space, $uses ) ] = true;
		} elseif ( $token->is( T_CONSTANT_ENCAPSED_STRING ) && 1 === preg_match( '/^\\\\?((?:[A-Za-z_]\w*\\\\+)+[A-Za-z_]\w*)/', substr( $token->text, 1, -1 ), $string ) ) {
			$written[ strtolower( (string) preg_replace( '/\\\\+/', '\\', $string[1] ) ) ] = true;
		}
		if ( null !== $at['declares'] ) {
			$declared[ $at['declares'][0] ] = $at['declares'][1];
		} elseif ( $token->is( T_NEW ) && null !== $next && $next->is( $names_t ) && null !== $after && $after->is( '(' ) && ! in_array( strtolower( $next->text ), array( 'self', 'static', 'parent' ), true ) ) {
			$class  = cbuild_calls_resolve( $next, $space, $uses );
			$passed = cbuild_calls_arguments( $tokens, $i + 2 );
			if ( null !== $passed && ( array() === $classes || end( $classes )[0] !== $class ) ) {
				$news[] = array( $class, $passed );
			}
		} elseif ( $token->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR ) ) && cbuild_calls_named( $next ) && null !== $after && $after->is( '(' ) ) {
			if ( null === $prev || ! ( $prev->is( T_VARIABLE ) && '$this' === $prev->text ) ) {
				$names[ strtolower( $next->text ) ] = true;
			}
		} elseif ( $token->is( T_DOUBLE_COLON ) && cbuild_calls_named( $next ) && null !== $after && $after->is( '(' ) && null !== $prev ) {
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
		'names'    => $names,
		'statics'  => $statics,
		'news'     => $news,
		'declared' => $declared,
		'classes'  => $written,
	);
}

/**
 * How many arguments a call passes, from its opening bracket: null when one is unpacked (`...$list`), whose count the
 * code does not say.
 *
 * @param list<PhpToken> $tokens The file's tokens, without whitespace and comments.
 * @param int            $open   The call's `(`.
 */
function cbuild_calls_arguments( array $tokens, int $open ): ?int {
	$depth  = 0;
	$commas = 0;
	$count  = count( $tokens );
	for ( $i = $open; $i < $count; $i++ ) {
		$token = $tokens[ $i ];
		if ( $token->is( array( '(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ) ) ) {
			++$depth;
		} elseif ( $token->is( array( ')', ']', '}' ) ) ) {
			--$depth;
			if ( 0 === $depth ) {
				$empty    = $i === $open + 1;
				$trailing = $tokens[ $i - 1 ]->is( ',' );
				return $empty ? 0 : $commas + 1 - ( $trailing ? 1 : 0 );
			}
		} elseif ( 1 === $depth && $token->is( ',' ) ) {
			++$commas;
		} elseif ( 1 === $depth && $token->is( T_ELLIPSIS ) ) {
			return null;
		}
	}
	return null;
}

/**
 * Each class of the release's own that its code builds with `new` from outside the class, as declared, with every
 * number of arguments it is built with, smallest first.
 *
 * @param string $root The release's folder.
 * @return array<string, list<int>>
 */
function cbuild_calls_constructions( string $root ): array {
	$news     = array();
	$declared = array();
	foreach ( cbuild_calls_files( $root ) as $file ) {
		$found    = cbuild_calls_in( (string) file_get_contents( $file ) );
		$news     = array_merge( $news, $found['news'] );
		$declared = $found['declared'] + $declared;
	}
	$built = array();
	foreach ( $news as list( $class, $passed ) ) {
		if ( isset( $declared[ $class ] ) ) {
			$built[ $declared[ $class ] ][ $passed ] = $passed;
		}
	}
	ksort( $built );
	foreach ( $built as $class => $counts ) {
		sort( $counts );
		$built[ $class ] = array_values( $counts );
	}
	return $built;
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
	$classes = array();
	foreach ( cbuild_calls_files( $root ) as $file ) {
		$found   = cbuild_calls_in( (string) file_get_contents( $file ) );
		$names   = $found['names'] + $names;
		$statics = $found['statics'] + $statics;
		// The classes the file names, less those it declares: a class naming itself asks nothing of the container.
		$classes = array_diff_key( $found['classes'], $found['declared'] ) + $classes;
	}
	// A class the release names in no file but its own is no service a callback can ask for: the container builds it,
	// but nothing asks. Listed, it would keep itself, and its file, on every later release's list (DOM-8, D-4119).
	$services = array_filter( $services, static fn( string $class ): bool => isset( $classes[ strtolower( $class ) ] ), ARRAY_FILTER_USE_KEY );
	foreach ( $services as $class => $methods ) {
		$services[ $class ] = array_filter(
			$methods,
			static fn( string $method ): bool => str_starts_with( $method, '__' ) || isset( $names[ strtolower( $method ) ] ) || isset( $statics[ strtolower( $class . '::' . $method ) ] ),
			ARRAY_FILTER_USE_KEY
		);
	}
	return $services;
}

/**
 * What one file declares and what it reaches by name: each class it declares, with its constants (an enum's cases with
 * them) and its methods; and each `Name::CONST` and `Name::method(` it writes, from inside which class (D-1351).
 *
 * A request that began on an earlier release keeps that release's classes it has already loaded, and loads this
 * release's for the rest once the files are replaced. A class loaded then that reads a constant or calls a static
 * method an earlier class lacks stops with "Undefined constant" or "Call to undefined method".
 *
 * @param string $code The file's code.
 * @return array{declared: array<string, array{class: string, constants: list<string>, methods: list<string>}>, reached: list<array{from: string, class: string, member: string, method: bool}>}
 *     The classes declared, lower case, as written with their members; and each reach, the classes lower case, from ''
 *     outside any class.
 */
function cbuild_calls_members_in( string $code ): array {
	$tokens   = cbuild_calls_tokens( $code );
	$count    = count( $tokens );
	$declared = array();
	$reached  = array();
	$names_t  = cbuild_calls_name_tokens();
	foreach ( cbuild_calls_walk( $tokens ) as $i => $at ) {
		[ 'token' => $token, 'prev' => $prev, 'next' => $next, 'after' => $after, 'space' => $space, 'uses' => $uses, 'classes' => $classes ] = $at;
		$body    = array() !== $classes && end( $classes )[1] === $at['depth'] ? end( $classes )[0] : null;
		// The method a callback names after `Name::class`, when this is one.
		$callback = $token->is( T_DOUBLE_COLON ) && null !== $next && 'class' === strtolower( $next->text ) ? cbuild_calls_callback( $tokens, $i + 2 ) : null;
		if ( null !== $at['declares'] ) {
			$pending = $at['declares'][0];
			// An enum has PHP's own `cases()`, and a backed one `from()` and `tryFrom()`: listed for every enum.
			$declared[ $pending ] = array(
				'class'     => $at['declares'][1],
				'constants' => array(),
				'methods'   => $token->is( T_ENUM ) ? array( 'cases', 'from', 'tryfrom' ) : array(),
				'parents'   => array(),
			);
			// What it extends and implements, up to its body: their members are its own too (D-1559).
			for ( $j = $i + 2; $j < $count && ! $tokens[ $j ]->is( '{' ); $j++ ) {
				if ( $tokens[ $j ]->is( $names_t ) ) {
					$declared[ $pending ]['parents'][] = cbuild_calls_resolve( $tokens[ $j ], $space, $uses );
				}
			}
		} elseif ( null !== $body && $token->is( T_USE ) ) {
			// A trait the class uses: its members are the class's too (D-1559).
			for ( $j = $i + 1; $j < $count && ! $tokens[ $j ]->is( array( ';', '{' ) ); $j++ ) {
				if ( $tokens[ $j ]->is( $names_t ) ) {
					$declared[ $body ]['parents'][] = cbuild_calls_resolve( $tokens[ $j ], $space, $uses );
				}
			}
		} elseif ( null !== $body && $token->is( T_CONST ) && ! cbuild_calls_hidden( $tokens, $i ) ) {
			// `const NAME = …`, typed or not, and `const A = 1, B = 2`: each name is the one before its `=`.
			for ( $j = $i + 1; $j < $count && ! $tokens[ $j ]->is( ';' ); $j++ ) {
				if ( $tokens[ $j ]->is( '=' ) && cbuild_calls_named( $tokens[ $j - 1 ] ) ) {
					$declared[ $body ]['constants'][] = $tokens[ $j - 1 ]->text;
				}
			}
		} elseif ( null !== $body && $token->is( T_CASE ) && cbuild_calls_named( $next ) ) {
			$declared[ $body ]['constants'][] = $next->text;
		} elseif ( null !== $body && $token->is( T_FUNCTION ) && null !== $next && ! cbuild_calls_hidden( $tokens, $i ) ) {
			$name = $next->is( '&' ) ? $after : $next;
			if ( cbuild_calls_named( $name ) ) {
				$declared[ $body ]['methods'][] = strtolower( $name->text );
			}
		} elseif ( $token->is( T_DOUBLE_COLON ) && null !== $prev && $prev->is( $names_t ) && null !== $callback && ! in_array( strtolower( $prev->text ), array( 'self', 'static', 'parent' ), true ) ) {
			// A callback, `array( Name::class, 'm' )`, `[ Name::class, 'm', ]` or `Name::class . '::m'`: a static call
			// made later (D-1559).
			$reached[] = array(
				'from'   => array() === $classes ? '' : end( $classes )[0],
				'class'  => cbuild_calls_resolve( $prev, $space, $uses ),
				'member' => $callback,
				'method' => true,
			);
		} elseif ( $token->is( T_CONSTANT_ENCAPSED_STRING ) && 1 === preg_match( '/^\\\\?((?:[A-Za-z_]\w*\\\\+)*[A-Za-z_]\w*)::([A-Za-z_]\w*)$/', substr( $token->text, 1, -1 ), $named ) ) {
			// A callback written as a string, `'Name\\Class::m'`: the class is named in full, as PHP reads it there
			// (D-1559).
			$reached[] = array(
				'from'   => array() === $classes ? '' : end( $classes )[0],
				'class'  => strtolower( preg_replace( '/\\\\+/', '\\', $named[1] ) ),
				'member' => $named[2],
				'method' => true,
			);
		} elseif ( $token->is( T_DOUBLE_COLON ) && null !== $prev && $prev->is( $names_t ) && cbuild_calls_named( $next ) && ! in_array( strtolower( $prev->text ), array( 'self', 'static', 'parent' ), true ) && 'class' !== strtolower( $next->text ) ) {
			$reached[] = array(
				'from'   => array() === $classes ? '' : end( $classes )[0],
				'class'  => cbuild_calls_resolve( $prev, $space, $uses ),
				'member' => $next->text,
				'method' => null !== $after && $after->is( '(' ),
			);
		}
	}
	return array(
		'declared' => $declared,
		'reached'  => $reached,
	);
}

/**
 * The method a callback names after `Name::class`, from the token after `class`: `, 'm' )` or `, 'm', ]` in an array,
 * or `. '::m'`; null when it is none of those (D-1559).
 *
 * @param list<PhpToken> $tokens The file's tokens, without whitespace and comments.
 * @param int            $at     The token after `class`.
 */
function cbuild_calls_callback( array $tokens, int $at ): ?string {
	$one = $tokens[ $at ] ?? null;
	$two = $tokens[ $at + 1 ] ?? null;
	if ( null === $one || null === $two || ! $two->is( T_CONSTANT_ENCAPSED_STRING ) ) {
		return null;
	}
	$text = substr( $two->text, 1, -1 );
	if ( $one->is( '.' ) ) {
		return 1 === preg_match( '/^::([A-Za-z_]\w*)$/', $text, $named ) ? $named[1] : null;
	}
	$end = $tokens[ $at + 2 ] ?? null;
	if ( null !== $end && $end->is( ',' ) ) {
		$end = $tokens[ $at + 3 ] ?? null;
	}
	return $one->is( ',' ) && null !== $end && $end->is( array( ')', ']' ) ) && cbuild_calls_named( new PhpToken( T_STRING, $text ) ) ? $text : null;
}

/**
 * Whether a token is a name where a member's name stands: a plain name, or a keyword PHP takes as one there, such as
 * `print`, `for`, `empty` or `list` (D-1352).
 *
 * @param PhpToken|null $token The token.
 */
function cbuild_calls_named( ?PhpToken $token ): bool {
	return null !== $token && 1 === preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $token->text );
}

/**
 * Whether the member a `const` or `function` token starts is private or protected: one no other class can reach, so
 * not among what it may reach of the previous release's class (D-1352).
 *
 * @param list<PhpToken> $tokens The file's tokens, without whitespace and comments.
 * @param int            $at     Where the `const` or `function` is.
 */
function cbuild_calls_hidden( array $tokens, int $at ): bool {
	for ( $i = $at - 1; $i >= 0 && $tokens[ $i ]->is( array( T_PUBLIC, T_PRIVATE, T_PROTECTED, T_STATIC, T_FINAL, T_ABSTRACT, T_READONLY ) ); $i-- ) {
		if ( $tokens[ $i ]->is( array( T_PRIVATE, T_PROTECTED ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * A declared class's members with those of each class, interface and trait of the release's it extends, implements or
 * uses, so a constant or static method a class inherits is on its list (D-1559). One outside the release, PHP's or
 * WordPress's, adds nothing: the previous release had it as this one does.
 *
 * @param array<string, array{class: string, constants: list<string>, methods: list<string>, parents: list<string>}> $declared Each class declared, lower case.
 * @param string                                                                                                    $name     The class, lower case.
 * @param array<string, true>                                                                                       $seen     The classes already folded in, against a loop.
 * @return array{class: string, constants: list<string>, methods: list<string>}|null
 */
function cbuild_calls_inherited( array $declared, string $name, array $seen ): ?array {
	if ( ! isset( $declared[ $name ] ) || isset( $seen[ $name ] ) ) {
		return null;
	}
	$found         = $declared[ $name ];
	$seen[ $name ] = true;
	foreach ( $found['parents'] as $parent ) {
		$more = cbuild_calls_inherited( $declared, $parent, $seen );
		if ( null !== $more ) {
			$found['constants'] = array_merge( $found['constants'], $more['constants'] );
			$found['methods']   = array_merge( $found['methods'], $more['methods'] );
		}
	}
	return array(
		'class'     => $found['class'],
		'constants' => $found['constants'],
		'methods'   => $found['methods'],
	);
}

/**
 * Each class the release declares, as written, with its constants and its methods, lower case: what this release's
 * code may reach of a class of the previous release's that a request already loaded (D-1351).
 *
 * @param string $root The release's folder.
 * @return array<string, array{constants: list<string>, methods: list<string>}>
 */
function cbuild_calls_members( string $root ): array {
	$declared = array();
	foreach ( cbuild_calls_files( $root ) as $file ) {
		$declared = cbuild_calls_members_in( (string) file_get_contents( $file ) )['declared'] + $declared;
	}
	$members = array();
	foreach ( array_keys( $declared ) as $name ) {
		$found = cbuild_calls_inherited( $declared, $name, array() );
		if ( null !== $found ) {
			$constants = array_values( array_unique( $found['constants'] ) );
			$methods   = array_values( array_unique( $found['methods'] ) );
			sort( $constants );
			sort( $methods );
			$members[ $found['class'] ] = array(
				'constants' => $constants,
				'methods'   => $methods,
			);
		}
	}
	ksort( $members );
	return $members;
}

// Run alone: php tools/upgrade/calls.php <the release's folder> <services.json>.
if ( 'cli' === PHP_SAPI && isset( $_SERVER['argv'][0] ) && realpath( (string) $_SERVER['argv'][0] ) === __FILE__ ) {
	$cbuild_root = (string) ( $_SERVER['argv'][1] ?? '' );
	$cbuild_list = (string) ( $_SERVER['argv'][2] ?? '' );
	$cbuild_news = (string) ( $_SERVER['argv'][3] ?? '' );
	$cbuild_have = (string) ( $_SERVER['argv'][4] ?? '' );
	if ( ! is_dir( $cbuild_root . '/src' ) || ! is_file( $cbuild_list ) ) {
		fwrite( STDERR, "Usage: php tools/upgrade/calls.php <the previous release's folder> <services.json> [<constructions.json> [<members.json>]]\n" );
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
	if ( '' !== $cbuild_news ) {
		$cbuild_built = cbuild_calls_constructions( $cbuild_root );
		file_put_contents( $cbuild_news, (string) json_encode( $cbuild_built, JSON_PRETTY_PRINT ) );
		printf( "%d of the release's own classes are built with new from outside themselves, in %s.\n", count( $cbuild_built ), $cbuild_news );
	}
	if ( '' !== $cbuild_have ) {
		$cbuild_members = cbuild_calls_members( $cbuild_root );
		file_put_contents( $cbuild_have, (string) json_encode( $cbuild_members, JSON_PRETTY_PRINT ) );
		printf( "%d of the release's own classes, with their constants and methods, in %s.\n", count( $cbuild_members ), $cbuild_have );
	}
}
