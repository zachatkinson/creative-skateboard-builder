<?php
/**
 * The class a method call's receiver holds, where the previous release's own types say it (D-4281).
 *
 * `cbuild_calls_narrow()` keeps, of each service's public methods, those the previous release can call on it in the
 * request that replaces the files (D-208, D-1271). Kept by name alone, a method stayed while that release called any
 * method of the name on any object, so a delegate named `sent()`, `key()` or `since()` was held by every unrelated
 * `->sent(` and could never go. This file reads, for each call, what PHP itself guarantees the receiver is:
 *
 * - `$this`, `self::`, `static::` and `parent::`: the class's own code, which runs on the class it was loaded as;
 * - a variable: the union of its parameter's native type and of every value assigned to it in the function, read
 *   without regard to order, so a variable any source of which is unknown is unknown;
 * - `$this->name` and `self::$name`: the property's native type, declared or promoted, in the class or what it extends
 *   or uses;
 * - `( $this->name )()`: the class a `Closure(): Name` property gives, from its `@var` or the constructor's `@param`,
 *   which PHPStan held at level 9 when that release was built;
 * - `$this->m()`, `self::m()`, `static::m()`: the method's native return type, as the class's own code returns it;
 * - `new Name(`, `( new Name( ... ) )`, `( clone $x )`, a `catch`'s variable and a variadic parameter's elements;
 * - another object's or a class's method's result, by the native return type (or the `@return list<Name>` of what a
 *   `foreach` walks) the previous release declared. That method may be this release's, so each such reliance is
 *   recorded (`receivers.json`'s `relied`), and `PreviousReturnsTest` fails if this release's method returns anything
 *   but that class or one below it (`cbuild_receivers_unheld()`).
 *
 * A receiver of a type PHP enforces cannot hold anything else, so a call on it reaches only a class related to that
 * type. Anything else (an untyped, `mixed` or `object` parameter, a `foreach` value with no listed type, a template's
 * variable, a class named by a string) is unknown, and the call keeps the method by name on every service, as before,
 * listed as a fallback so the list can be shrunk.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test tool outside the plugin, run by PHP alone or by graph.php under WP-CLI.

/**
 * A file's tokens as `cbuild_calls_tokens()` gives them, with each doc comment joined to the token after it.
 *
 * @param string $code The file's code.
 * @return array{0: list<PhpToken>, 1: array<int, string>} The tokens, and each doc comment by the index of the token
 *     it stands before.
 */
function cbuild_receivers_tokens( string $code ): array {
	$tokens  = array();
	$docs    = array();
	$pending = '';
	foreach ( PhpToken::tokenize( $code ) as $token ) {
		if ( $token->is( T_DOC_COMMENT ) ) {
			$pending .= $token->text;
			continue;
		}
		if ( $token->isIgnorable() || $token->is( array( T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_CLOSE_TAG, T_INLINE_HTML ) ) ) {
			continue;
		}
		if ( '' !== $pending ) {
			$docs[ count( $tokens ) ] = $pending;
			$pending                  = '';
		}
		$tokens[] = $token;
	}
	return array( $tokens, $docs );
}

/**
 * Each bracket's partner, both ways: `(` and `)`, `[` (and `#[`) and `]`, `{` (and `{$`, `${`) and `}`.
 *
 * @param list<PhpToken> $tokens The file's tokens.
 * @return array<int, int>
 */
function cbuild_receivers_pairs( array $tokens ): array {
	$pairs = array();
	$open  = array();
	foreach ( $tokens as $i => $token ) {
		if ( $token->is( array( '(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE ) ) ) {
			$open[] = $i;
		} elseif ( $token->is( array( ')', ']', '}' ) ) && array() !== $open ) {
			$from           = array_pop( $open );
			$pairs[ $from ] = $i;
			$pairs[ $i ]    = $from;
		}
	}
	return $pairs;
}

/**
 * A class name written as text (a doc comment's), resolved as PHP would resolve it as code in that file.
 *
 * @param string                $name      The name.
 * @param string                $namespace The file's namespace.
 * @param array<string, string> $uses      Each `use` alias, lower case, and the class it names.
 */
function cbuild_receivers_resolve_text( string $name, string $namespace, array $uses ): string {
	$id = str_starts_with( $name, '\\' ) ? T_NAME_FULLY_QUALIFIED : ( str_contains( $name, '\\' ) ? T_NAME_QUALIFIED : T_STRING );
	return cbuild_calls_resolve( new PhpToken( $id, $name ), $namespace, $uses );
}

/**
 * The classes a type, written as tokens, allows, with '' where it allows a string, which may name one: null when it
 * allows an object of any class.
 *
 * @param list<PhpToken> $tokens    The type's tokens.
 * @param string         $namespace The file's namespace.
 * @param array<string, string> $uses The file's `use` aliases.
 * @param string|null    $own       The class the type is written in, lower case, for `self` and `static`.
 * @param string|null    $parent    That class's parent, lower case.
 * @return list<string>|null
 */
function cbuild_receivers_type( array $tokens, string $namespace, array $uses, ?string $own, ?string $parent ): ?array {
	$classes = array();
	$named   = false;
	foreach ( $tokens as $token ) {
		if ( $token->is( array( '?', '|', '&', '(', ')' ) ) ) {
			continue;
		}
		$word = strtolower( $token->text );
		if ( 'string' === $word ) {
			// A string may name a class, as `$name::m()` or `array( $name, 'm' )` call it: '' stands for it.
			$classes[] = '';
			$named     = true;
			continue;
		}
		if ( in_array( $word, array( 'null', 'false', 'true', 'bool', 'int', 'float', 'array', 'void', 'never' ), true ) ) {
			$named = true;
			continue;
		}
		if ( in_array( $word, array( 'object', 'mixed', 'callable', 'iterable' ), true ) ) {
			return null;
		}
		if ( in_array( $word, array( 'self', 'static' ), true ) ) {
			if ( null === $own ) {
				return null;
			}
			$classes[] = $own;
		} elseif ( 'parent' === $word ) {
			if ( null === $parent ) {
				return null;
			}
			$classes[] = $parent;
		} elseif ( $token->is( cbuild_calls_name_tokens() ) ) {
			$classes[] = cbuild_calls_resolve( $token, $namespace, $uses );
		} else {
			return null;
		}
		$named = true;
	}
	return $named ? array_values( array_unique( $classes ) ) : null;
}

/**
 * What a `Closure(): Name` in a doc comment gives, for the property or parameter named: null when the comment says
 * none.
 *
 * @param string                $doc       The doc comment.
 * @param string                $name      The variable's name with its `$`; '' for a property's `@var` with no name.
 * @param string                $namespace The file's namespace.
 * @param array<string, string> $uses      The file's `use` aliases.
 * @return list<string>|null
 */
function cbuild_receivers_closure_gives( string $doc, string $name, string $namespace, array $uses ): ?array {
	$pattern = '/@(?:param|var)\s+\(?\s*\\\\?Closure\s*\(\s*\)\s*:\s*([?\\\\\w|]+)\s*\)?(\|null)?' . ( '' === $name ? '(?:\s|\*)' : '\s+' . preg_quote( $name, '/' ) . '\b' ) . '/i';
	if ( 1 !== preg_match( $pattern, $doc, $found ) ) {
		return null;
	}
	$classes = array();
	foreach ( explode( '|', ltrim( $found[1], '?' ) ) as $part ) {
		if ( in_array( strtolower( $part ), array( 'null', 'void', 'false' ), true ) ) {
			continue;
		}
		if ( in_array( strtolower( $part ), array( 'mixed', 'object', 'callable', 'iterable', 'self', 'static', 'parent' ), true ) ) {
			return null;
		}
		if ( 1 === preg_match( '/^(bool|int|float|string|array|true)$/i', $part ) ) {
			continue;
		}
		$classes[] = cbuild_receivers_resolve_text( $part, $namespace, $uses );
	}
	return array() === $classes ? null : $classes;
}

/**
 * The class each element is of, by a method's `@return list<Name>`, `array<Key, Name>` or `Name[]`, which PHPStan held
 * at level 9 when the release was built: null when the comment says no class, or more than classes.
 *
 * @param string                $doc       The method's doc comment.
 * @param string                $namespace The file's namespace.
 * @param array<string, string> $uses      The file's `use` aliases.
 * @return list<string>|null
 */
function cbuild_receivers_listed( string $doc, string $namespace, array $uses ): ?array {
	if ( 1 !== preg_match( '/@return\s+(?:(?:non-empty-)?(?:list|array|iterable)<(?:[\w\\\\-]+,\s*)?([\\\\\w]+)>|([\\\\\w]+)\[\])(?=\s|\*)/', $doc, $found ) ) {
		return null;
	}
	$name = '' !== $found[1] ? $found[1] : ( $found[2] ?? '' );
	if ( 1 === preg_match( '/^(mixed|object|callable|iterable|self|static|parent|bool|int|float|string|array|null|true|false|non-empty-string|positive-int)$/i', $name ) ) {
		return null;
	}
	return array( cbuild_receivers_resolve_text( $name, $namespace, $uses ) );
}

/**
 * A function's parameters, from its `(`: each variable with its type's tokens, whether it is promoted, whether it is
 * passed by reference or variadic, whose type is not the variable's, and whether it is variadic, whose type is each
 * element's.
 *
 * @param list<PhpToken> $tokens The file's tokens.
 * @param array<int, int> $pairs Each bracket's partner.
 * @param int            $open   The parameters' `(`.
 * @return list<array{at: int, name: string, type: list<PhpToken>, promoted: bool, plain: bool, variadic: bool}>
 */
function cbuild_receivers_params( array $tokens, array $pairs, int $open ): array {
	$close  = $pairs[ $open ] ?? $open;
	$params = array();
	$start  = $open + 1;
	for ( $i = $open + 1; $i <= $close; $i++ ) {
		if ( $i < $close && isset( $pairs[ $i ] ) && $pairs[ $i ] > $i ) {
			$i = $pairs[ $i ];
			continue;
		}
		if ( $i < $close && ! $tokens[ $i ]->is( ',' ) ) {
			continue;
		}
		$type     = array();
		$promoted = false;
		$plain    = true;
		$variadic = false;
		for ( $j = $start; $j < $i; $j++ ) {
			$token = $tokens[ $j ];
			if ( $token->is( T_VARIABLE ) ) {
				$params[] = array(
					'at'       => $j,
					'name'     => $token->text,
					'type'     => $type,
					'promoted' => $promoted,
					'plain'    => $plain,
					'variadic' => $variadic,
				);
				break;
			}
			if ( $token->is( array( T_PUBLIC, T_PROTECTED, T_PRIVATE, T_READONLY ) ) || in_array( strtolower( $token->text ), array( 'private(set)', 'protected(set)', 'public(set)' ), true ) ) {
				$promoted = true;
			} elseif ( $token->is( array( T_ELLIPSIS, T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG, T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG, '&' ) ) && isset( $tokens[ $j + 1 ] ) && $tokens[ $j + 1 ]->is( array( T_VARIABLE, T_ELLIPSIS ) ) ) {
				$plain    = false;
				$variadic = $variadic || $token->is( T_ELLIPSIS );
			} elseif ( ! $token->is( T_ATTRIBUTE ) ) {
				$type[] = $token;
			} elseif ( isset( $pairs[ $j ] ) ) {
				$j = $pairs[ $j ];
			}
		}
		$start = $i + 1;
	}
	return $params;
}

/**
 * Where a function's parameters and body are, from its `function` or `fn`: null for one with no body.
 *
 * @param list<PhpToken>  $tokens The file's tokens.
 * @param array<int, int> $pairs  Each bracket's partner.
 * @param int             $at     The `function` or `fn`.
 * @return array{open: int, close: int, uses: array{0: int, 1: int}|null, body: int, end: int}|null
 */
function cbuild_receivers_function( array $tokens, array $pairs, int $at ): ?array {
	$count = count( $tokens );
	$open  = $at + 1;
	while ( $open < $count && ! $tokens[ $open ]->is( '(' ) ) {
		++$open;
	}
	if ( ! isset( $pairs[ $open ] ) ) {
		return null;
	}
	$close = $pairs[ $open ];
	$uses  = null;
	$i     = $close + 1;
	if ( isset( $tokens[ $i ] ) && $tokens[ $i ]->is( T_USE ) && isset( $tokens[ $i + 1 ], $pairs[ $i + 1 ] ) ) {
		$uses = array( $i + 1, $pairs[ $i + 1 ] );
		$i    = $pairs[ $i + 1 ] + 1;
	}
	if ( $tokens[ $at ]->is( T_FN ) ) {
		while ( $i < $count && ! $tokens[ $i ]->is( T_DOUBLE_ARROW ) ) {
			++$i;
		}
		$end = $i + 1;
		while ( $end < $count && ! $tokens[ $end ]->is( array( ',', ';', ')', ']', '}' ) ) ) {
			$end = isset( $pairs[ $end ] ) && $pairs[ $end ] > $end ? $pairs[ $end ] + 1 : $end + 1;
		}
		return array(
			'open'  => $open,
			'close' => $close,
			'uses'  => null,
			'body'  => $i + 1,
			'end'   => $end - 1,
		);
	}
	while ( $i < $count && ! $tokens[ $i ]->is( array( '{', ';' ) ) ) {
		++$i;
	}
	if ( ! isset( $tokens[ $i ] ) || $tokens[ $i ]->is( ';' ) || ! isset( $pairs[ $i ] ) ) {
		return null;
	}
	return array(
		'open'  => $open,
		'close' => $close,
		'uses'  => $uses,
		'body'  => $i,
		'end'   => $pairs[ $i ],
	);
}

/**
 * What one file declares of its classes for the receivers' reading: each class's parents (what it extends, implements
 * and uses), its properties' types with what a `Closure(): Name` one gives, and its methods' return types.
 *
 * @param string $code The file's code.
 * @return array<string, array{parents: list<string>, extends: string|null, props: array<string, array{is: list<string>|null, gives: list<string>|null}>, returns: array<string, list<string>|null>}>
 */
function cbuild_receivers_declared( string $code ): array {
	[ $tokens, $docs ] = cbuild_receivers_tokens( $code );
	$pairs             = cbuild_receivers_pairs( $tokens );
	$count             = count( $tokens );
	$declared          = array();
	$names_t           = cbuild_calls_name_tokens();
	foreach ( cbuild_calls_walk( $tokens ) as $i => $at ) {
		[ 'token' => $token, 'space' => $space, 'uses' => $uses, 'classes' => $classes ] = $at;
		if ( null !== $at['declares'] ) {
			$name              = $at['declares'][0];
			$declared[ $name ] = array(
				'parents' => array(),
				'extends' => null,
				'props'    => array(),
				'returns'  => array(),
				'elements' => array(),
			);
			$extends           = false;
			for ( $j = $i + 2; $j < $count && ! $tokens[ $j ]->is( '{' ); $j++ ) {
				if ( $tokens[ $j ]->is( T_EXTENDS ) ) {
					$extends = true;
				} elseif ( $tokens[ $j ]->is( T_IMPLEMENTS ) ) {
					$extends = false;
				} elseif ( $tokens[ $j ]->is( $names_t ) ) {
					$parent                          = cbuild_calls_resolve( $tokens[ $j ], $space, $uses );
					$declared[ $name ]['parents'][]  = $parent;
					$declared[ $name ]['extends']  ??= $extends && $token->is( T_CLASS ) ? $parent : null;
				}
			}
			continue;
		}
		$body = array() !== $classes && end( $classes )[1] === $at['depth'] ? end( $classes )[0] : null;
		if ( null === $body || ! isset( $declared[ $body ] ) ) {
			continue;
		}
		$parent = $declared[ $body ]['extends'];
		if ( $token->is( T_USE ) ) {
			array_push( $declared[ $body ]['parents'], ...cbuild_calls_names_until( $tokens, $i + 1, array( ';', '{' ), $space, $uses ) );
		} elseif ( $token->is( T_FUNCTION ) ) {
			$named = $tokens[ $i + 1 ]->is( '&' ) ? ( $tokens[ $i + 2 ] ?? null ) : ( $tokens[ $i + 1 ] ?? null );
			for ( $open = $i + 1; $open < $count && ! $tokens[ $open ]->is( '(' ); $open++ ) {
			}
			$close = $pairs[ $open ] ?? null;
			if ( null === $named || null === $close || ! cbuild_calls_named( $named ) ) {
				continue;
			}
			$type = array();
			if ( isset( $tokens[ $close + 1 ] ) && $tokens[ $close + 1 ]->is( ':' ) ) {
				for ( $j = $close + 2; $j < $count && ! $tokens[ $j ]->is( array( '{', ';' ) ); $j++ ) {
					$type[] = $tokens[ $j ];
				}
			}
			$declared[ $body ]['returns'][ strtolower( $named->text ) ] = array() === $type ? null : cbuild_receivers_type( $type, $space, $uses, $body, $parent );
			if ( 1 === count( $type ) && in_array( strtolower( $type[0]->text ), array( 'array', 'iterable' ), true ) ) {
				$declared[ $body ]['elements'][ strtolower( $named->text ) ] = cbuild_receivers_listed( cbuild_receivers_doc_before( $docs, $tokens, $i ), $space, $uses );
			}
			if ( '__construct' === strtolower( $named->text ) ) {
				$doc = cbuild_receivers_doc_before( $docs, $tokens, $i );
				foreach ( cbuild_receivers_params( $tokens, $pairs, $open ) as $param ) {
					if ( $param['promoted'] ) {
						$declared[ $body ]['props'][ substr( $param['name'], 1 ) ] = array(
							'is'    => cbuild_receivers_type( $param['type'], $space, $uses, $body, $parent ),
							'gives' => cbuild_receivers_closure_gives( $doc, $param['name'], $space, $uses ),
						);
					}
				}
			}
		} elseif ( $token->is( array( T_PUBLIC, T_PROTECTED, T_PRIVATE, T_VAR, T_READONLY, T_STATIC ) ) && ( null === $at['prev'] || ! $at['prev']->is( array( T_PUBLIC, T_PROTECTED, T_PRIVATE, T_VAR, T_READONLY, T_STATIC, T_FINAL, T_ABSTRACT, '(', ',' ) ) ) ) {
			// A property's declaration; a promoted parameter, after `(` or `,`, is read with its constructor.
			$type = array();
			for ( $j = $i + 1; $j < $count && ! $tokens[ $j ]->is( array( T_VARIABLE, T_FUNCTION, T_CONST, ';', '=' ) ); $j++ ) {
				if ( ! $tokens[ $j ]->is( array( T_PUBLIC, T_PROTECTED, T_PRIVATE, T_VAR, T_READONLY, T_STATIC, T_FINAL ) ) ) {
					$type[] = $tokens[ $j ];
				}
			}
			if ( isset( $tokens[ $j ] ) && $tokens[ $j ]->is( T_VARIABLE ) ) {
				$declared[ $body ]['props'][ substr( $tokens[ $j ]->text, 1 ) ] = array(
					'is'    => array() === $type ? null : cbuild_receivers_type( $type, $space, $uses, $body, $parent ),
					'gives' => cbuild_receivers_closure_gives( $docs[ $i ] ?? '', '', $space, $uses ),
				);
			}
		}
	}
	return $declared;
}

/**
 * The doc comment before a member's first modifier or attribute, from its `function`.
 *
 * @param array<int, string> $docs   Each doc comment by the token it stands before.
 * @param list<PhpToken>     $tokens The file's tokens.
 * @param int                $at     The `function`.
 */
function cbuild_receivers_doc_before( array $docs, array $tokens, int $at ): string {
	for ( $i = $at; $i >= 0; $i-- ) {
		if ( isset( $docs[ $i ] ) ) {
			return $docs[ $i ];
		}
		if ( $i < $at && ! $tokens[ $i ]->is( array( T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_FINAL, T_ABSTRACT ) ) ) {
			return '';
		}
	}
	return '';
}

/**
 * Every class the release declares, for the receivers' reading, with each one's ancestors: what it extends, implements
 * or uses, through every level the release declares, and whether that line leaves the release.
 *
 * @param list<string> $files The release's PHP files.
 * @return array<string, array{parents: list<string>, extends: string|null, props: array<string, array{is: list<string>|null, gives: list<string>|null}>, returns: array<string, list<string>|null>, ancestors: list<string>, outside: bool}>
 */
function cbuild_receivers_index( array $files ): array {
	$declared = array();
	foreach ( $files as $file ) {
		$declared = cbuild_receivers_declared( (string) file_get_contents( $file ) ) + $declared;
	}
	$index = array();
	foreach ( $declared as $name => $class ) {
		$seen    = array();
		$outside = false;
		$queue   = $class['parents'];
		while ( array() !== $queue ) {
			$next = array_shift( $queue );
			if ( isset( $seen[ $next ] ) ) {
				continue;
			}
			$seen[ $next ] = true;
			if ( isset( $declared[ $next ] ) ) {
				$queue = array_merge( $queue, $declared[ $next ]['parents'] );
			} else {
				$outside = true;
			}
		}
		$index[ $name ] = $class + array(
			'ancestors' => array_keys( $seen ),
			'outside'   => $outside,
		);
	}
	return $index;
}

/**
 * Whether a service may be the object a call on a receiver of this type holds: the same class, one above or below it,
 * or, for a type outside the release, a service whose ancestors leave the release, as one of them may be that type.
 *
 * @param array<string, array{ancestors: list<string>, outside: bool}> $index   The release's classes.
 * @param string                                                       $service The service, lower case.
 * @param string                                                       $type    The receiver's class, lower case.
 */
function cbuild_receivers_related( array $index, string $service, string $type ): bool {
	if ( $service === $type ) {
		return true;
	}
	if ( '' === $type ) {
		return false;
	}
	if ( in_array( $type, $index[ $service ]['ancestors'] ?? array(), true ) || in_array( $service, $index[ $type ]['ancestors'] ?? array(), true ) ) {
		return true;
	}
	return ! isset( $index[ $type ] ) && ( $index[ $service ]['outside'] ?? true );
}

/**
 * A member of a class or of what it extends or uses, as the release declares it.
 *
 * @param array<string, array<string, mixed>> $index The release's classes.
 * @param string                              $class The class, lower case.
 * @param string                              $kind  'props' or 'returns'.
 * @param string                              $name  The member's name, a method's lower case.
 * @return mixed|null Null when no class of the release declares it.
 */
function cbuild_receivers_member( array $index, string $class, string $kind, string $name ): mixed {
	foreach ( array_merge( array( $class ), (array) ( $index[ $class ]['ancestors'] ?? array() ) ) as $owner ) {
		$members = (array) ( $index[ $owner ][ $kind ] ?? array() );
		if ( array_key_exists( $name, $members ) ) {
			return array( $members[ $name ] );
		}
	}
	return null;
}

/**
 * One file read for its calls' receivers: its tokens, each bracket's partner, its functions' scopes, and what each
 * variable in each scope is given.
 *
 * @param string                              $code  The file's code.
 * @param array<string, array<string, mixed>> $index The release's classes.
 * @return array<string, mixed>
 */
function cbuild_receivers_file( string $code, array $index ): array {
	[ $tokens ] = cbuild_receivers_tokens( $code );
	$pairs      = cbuild_receivers_pairs( $tokens );
	$count      = count( $tokens );
	$file       = array(
		'tokens'  => $tokens,
		'pairs'   => $pairs,
		'index'   => $index,
		'own'     => array_fill( 0, $count, null ),
		'scope'   => array_fill( 0, $count, 0 ),
		'scopes'  => array(
			array(
				'parent' => null,
				'kind'   => 'file',
				'vars'   => array(),
				'elements' => array(),
				'uses'   => array(),
				'wild'   => false,
			),
		),
		'space'   => array_fill( 0, $count, '' ),
		'aliases' => array_fill( 0, $count, array() ),
		'defaults' => array(),
		'relied'   => array(),
		'memo'     => array(),
	);
	$anonymous = array();
	foreach ( cbuild_calls_walk( $tokens ) as $i => $at ) {
		$file['space'][ $i ]   = $at['space'];
		$file['aliases'][ $i ] = $at['uses'];
		$file['own'][ $i ]     = array() === $at['classes'] ? null : end( $at['classes'] )[0];
		if ( $at['token']->is( T_CLASS ) && null !== $at['prev'] && $at['prev']->is( T_NEW ) ) {
			// An anonymous class: `$this` in its body is none of the release's classes.
			for ( $j = $i + 1; $j < $count && ! $tokens[ $j ]->is( '{' ); $j++ ) {
				if ( isset( $pairs[ $j ] ) && $pairs[ $j ] > $j ) {
					$j = $pairs[ $j ];
				}
			}
			if ( isset( $pairs[ $j ] ) ) {
				$anonymous[] = array( $j, $pairs[ $j ] );
			}
		}
	}
	foreach ( $anonymous as list( $from, $to ) ) {
		for ( $j = $from; $j <= $to; $j++ ) {
			$file['own'][ $j ] = '';
		}
	}
	// The functions, outer first, each painting its parameters and body as its scope.
	foreach ( $tokens as $i => $token ) {
		if ( ! $token->is( array( T_FUNCTION, T_FN ) ) ) {
			continue;
		}
		$shape = cbuild_receivers_function( $tokens, $pairs, $i );
		if ( null === $shape ) {
			continue;
		}
		$outer                    = $file['scope'][ $i ];
		$id                       = count( $file['scopes'] );
		$file['scopes'][ $id ]    = array(
			'parent' => $outer,
			'kind'   => $token->is( T_FN ) ? 'fn' : 'function',
			'vars'   => array(),
			'elements' => array(),
			'uses'   => array(),
			'wild'   => false,
		);
		for ( $j = $shape['open']; $j <= $shape['end']; $j++ ) {
			$file['scope'][ $j ] = $id;
			if ( $j < $shape['close'] && $tokens[ $j ]->is( '=' ) ) {
				$file['defaults'][ $j ] = true;
			}
		}
		$own = $file['own'][ $i ];
		foreach ( cbuild_receivers_params( $tokens, $pairs, $shape['open'] ) as $param ) {
			$type = $param['plain'] && array() !== $param['type'] ? cbuild_receivers_type( $param['type'], $file['space'][ $i ], $file['aliases'][ $i ], '' === $own ? null : $own, null === $own || '' === $own ? null : ( $index[ $own ]['extends'] ?? null ) ) : null;
			$file['scopes'][ $id ]['vars'][ $param['name'] ][] = array( 'type', $type );
			if ( $param['variadic'] && array() !== $param['type'] ) {
				// `Name ...$list`: PHP holds each element to the type, as a `foreach` over it reads them.
				$file['scopes'][ $id ]['elements'][ $param['name'] ] = cbuild_receivers_type( $param['type'], $file['space'][ $i ], $file['aliases'][ $i ], '' === $own ? null : $own, null );
			}
		}
		if ( null !== $shape['uses'] ) {
			for ( $j = $shape['uses'][0] + 1; $j < $shape['uses'][1]; $j++ ) {
				if ( $tokens[ $j ]->is( T_VARIABLE ) ) {
					$file['scopes'][ $id ]['uses'][ $tokens[ $j ]->text ] = true;
					if ( $tokens[ $j - 1 ]->is( array( '&', T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG, T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG ) ) ) {
						// Written by reference inside the closure, it may hold anything outside it.
						$file['scopes'][ $outer ]['vars'][ $tokens[ $j ]->text ][] = array( 'type', null );
					}
				}
			}
		}
	}
	return cbuild_receivers_sources( $file );
}

/**
 * Each variable's sources in each scope: its parameter, each assignment, and what makes it unknown (a `foreach`'s
 * value, a destructuring, `global`, `static`, `catch`'s types), and each scope that cannot be read (one that includes
 * a file, calls `extract()` or names a variable by a variable).
 *
 * @param array<string, mixed> $file The file, from cbuild_receivers_file().
 * @return array<string, mixed>
 */
function cbuild_receivers_sources( array $file ): array {
	$tokens = $file['tokens'];
	$pairs  = $file['pairs'];
	$count  = count( $tokens );
	$as     = null;
	$as_open = 0;
	foreach ( $tokens as $i => $token ) {
		$scope = $file['scope'][ $i ];
		if ( $token->is( array( T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE ) ) || ( $token->is( T_STRING ) && 'extract' === strtolower( $token->text ) && isset( $tokens[ $i + 1 ] ) && $tokens[ $i + 1 ]->is( '(' ) ) || ( $token->is( '$' ) ) ) {
			$file['scopes'][ $scope ]['wild'] = true;
			continue;
		}
		if ( $token->is( T_FOREACH ) && isset( $pairs[ $i + 1 ] ) ) {
			$as      = $pairs[ $i + 1 ];
			$as_open = $i + 1;
		}
		if ( $token->is( T_AS ) && null !== $as && $i < $as ) {
			// `foreach ( $list as $value )` over a variadic parameter never set again: each value is of its type.
			// `foreach ( $this->m() as $value )`, or over another receiver's call: each value is what the method's
			// `@return list<Name>` says (cbuild_receivers_returned()).
			$over  = $tokens[ $i - 1 ];
			$value = $as === $i + 2 && $tokens[ $i + 1 ]->is( T_VARIABLE );
			$each  = $value && $tokens[ $i - 2 ]->is( '(' ) && $over->is( T_VARIABLE );
			$call  = $value && $over->is( ')' ) && isset( $pairs[ $i - 1 ] ) && cbuild_calls_named( $tokens[ $pairs[ $i - 1 ] - 1 ] ) && $tokens[ $pairs[ $i - 1 ] - 2 ]->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON ) );
			for ( $j = $i + 1; $j < $as; $j++ ) {
				if ( $tokens[ $j ]->is( T_VARIABLE ) ) {
					$file['scopes'][ $file['scope'][ $j ] ]['vars'][ $tokens[ $j ]->text ][] = match ( true ) {
						$each   => array( 'each', $scope, $over->text ),
						$call   => array( 'iter', $pairs[ $i - 1 ], $as_open + 1 ),
						default => array( 'type', null ),
					};
				}
			}
			$as = null;
			continue;
		}
		if ( $token->is( array( T_GLOBAL, T_STATIC ) ) && isset( $tokens[ $i + 1 ] ) && $tokens[ $i + 1 ]->is( T_VARIABLE ) ) {
			for ( $j = $i + 1; $j < $count && ! $tokens[ $j ]->is( ';' ); $j++ ) {
				if ( $tokens[ $j ]->is( T_VARIABLE ) ) {
					$file['scopes'][ $scope ]['vars'][ $tokens[ $j ]->text ][] = array( 'type', null );
				}
			}
			continue;
		}
		if ( $token->is( T_CATCH ) && isset( $pairs[ $i + 1 ] ) ) {
			$type = array();
			for ( $j = $i + 2; $j < $pairs[ $i + 1 ]; $j++ ) {
				if ( $tokens[ $j ]->is( T_VARIABLE ) ) {
					$file['scopes'][ $scope ]['vars'][ $tokens[ $j ]->text ][] = array( 'type', cbuild_receivers_type( $type, $file['space'][ $i ], $file['aliases'][ $i ], null, null ) );
				} else {
					$type[] = $tokens[ $j ];
				}
			}
			continue;
		}
		if ( $token->is( array( '=', T_COALESCE_EQUAL ) ) && ! isset( $file['defaults'][ $i ] ) && ! ( 0 === $scope && null !== $file['own'][ $i ] ) ) {
			// Not a parameter's default, nor a property's or a constant's in a class's body.
			$file = cbuild_receivers_assigned( $file, $i );
		}
	}
	return $file;
}

/**
 * What an assignment gives the variable, or the variables, on its left.
 *
 * @param array<string, mixed> $file The file, from cbuild_receivers_file().
 * @param int                  $at   The `=` or `??=`.
 * @return array<string, mixed>
 */
function cbuild_receivers_assigned( array $file, int $at ): array {
	$tokens = $file['tokens'];
	$pairs  = $file['pairs'];
	$left   = $tokens[ $at - 1 ] ?? null;
	if ( null === $left ) {
		return $file;
	}
	if ( $left->is( T_VARIABLE ) ) {
		$before = $tokens[ $at - 2 ] ?? null;
		if ( null !== $before && $before->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON ) ) ) {
			return $file;
		}
		$end = $at + 1;
		while ( isset( $tokens[ $end ] ) && ! $tokens[ $end ]->is( array( ';', ',', ')', ']', '}', T_AS, T_DOUBLE_ARROW ) ) ) {
			$end = isset( $pairs[ $end ] ) && $pairs[ $end ] > $end ? $pairs[ $end ] + 1 : $end + 1;
		}
		$file['scopes'][ $file['scope'][ $at - 1 ] ]['vars'][ $left->text ][] = array( 'expr', $at + 1, $end - 1 );
		return $file;
	}
	if ( $left->is( array( ']', ')' ) ) && isset( $pairs[ $at - 1 ] ) ) {
		// A destructuring, `[ $a, $b ] =` or `list( $a ) =`: each variable in it may be anything. An element's write,
		// `$a[0] =` or `$a->b[0] =`, after a variable, a name or a bracket, sets no variable.
		$open   = $pairs[ $at - 1 ];
		$before = $tokens[ $open - 1 ] ?? null;
		$list   = $tokens[ $open ]->is( '(' ) ? null !== $before && $before->is( T_LIST ) : null === $before || ! ( $before->is( array( T_VARIABLE, ']', ')', '}' ) ) || cbuild_calls_named( $before ) );
		for ( $j = $open + 1; $list && $j < $at - 1; $j++ ) {
			if ( $tokens[ $j ]->is( T_VARIABLE ) ) {
				$file['scopes'][ $file['scope'][ $j ] ]['vars'][ $tokens[ $j ]->text ][] = array( 'type', null );
			}
		}
	}
	return $file;
}

/**
 * The classes a variable may hold in a scope: null when any of its sources is unknown, or it has none there.
 *
 * @param array<string, mixed> $file  The file.
 * @param int                  $scope The scope's index.
 * @param string               $name  The variable, with its `$`.
 * @param array<string, true>  $seen  The variables being read, against a loop.
 * @return list<string>|null
 */
function cbuild_receivers_variable( array &$file, int $scope, string $name, array $seen ): ?array {
	$here = $file['scopes'][ $scope ];
	if ( isset( $file['memo'][ $scope . $name ] ) ) {
		return $file['memo'][ $scope . $name ];
	}
	if ( $here['wild'] || isset( $seen[ $scope . $name ] ) ) {
		return null;
	}
	$seen[ $scope . $name ] = true;
	$sources                = $here['vars'][ $name ] ?? array();
	// An arrow function reads a variable it does not set from the scope around it; a closure, one it `use`s.
	$outer = null !== $here['parent'] && ( 'fn' === $here['kind'] ? array() === $sources : isset( $here['uses'][ $name ] ) );
	if ( array() === $sources && ! $outer ) {
		return null;
	}
	$classes = array();
	foreach ( $sources as $source ) {
		$found = match ( $source[0] ) {
			'type'  => $source[1],
			'each'  => 1 === count( $file['scopes'][ $source[1] ]['vars'][ $source[2] ] ?? array() ) ? ( $file['scopes'][ $source[1] ]['elements'][ $source[2] ] ?? null ) : null,
			'iter'  => cbuild_receivers_iterated( $file, $source[1], $source[2], $seen ),
			default => cbuild_receivers_expression( $file, $source[2], $source[1], $seen ),
		};
		if ( null === $found ) {
			return null;
		}
		$classes = array_merge( $classes, $found );
	}
	if ( $outer ) {
		$found = cbuild_receivers_variable( $file, (int) $here['parent'], $name, $seen );
		if ( null === $found ) {
			return null;
		}
		$classes = array_merge( $classes, $found );
	}
	// Only what was read whole is kept for the next read: a read cut short by a loop is not the variable's.
	$file['memo'][ $scope . $name ] = array_values( array_unique( $classes ) );
	return $file['memo'][ $scope . $name ];
}

/**
 * The classes the expression ending at a token may hold, read backwards from it: null when unknown, or when it does
 * not start at `$start` (-1: anywhere).
 *
 * @param array<string, mixed> $file  The file.
 * @param int                  $end   The expression's last token.
 * @param int                  $start Where it must start; -1 for anywhere.
 * @param array<string, true>  $seen  The variables being read, against a loop.
 * @return list<string>|null
 */
function cbuild_receivers_expression( array &$file, int $end, int $start, array $seen = array() ): ?array {
	$read = cbuild_receivers_read( $file, $end, $seen );
	if ( null === $read || ( -1 !== $start && $read[1] !== $start ) ) {
		return null;
	}
	return $read[0];
}

/**
 * The classes the expression ending at a token may hold, with where it starts: null when unknown.
 *
 * @param array<string, mixed> $file The file.
 * @param int                  $end  The expression's last token.
 * @param array<string, true>  $seen The variables being read, against a loop.
 * @return array{0: list<string>, 1: int}|null
 */
function cbuild_receivers_read( array &$file, int $end, array $seen ): ?array {
	$tokens = $file['tokens'];
	$token  = $tokens[ $end ] ?? null;
	$prev   = $tokens[ $end - 1 ] ?? null;
	$own    = $file['own'][ $end ] ?? null;
	$own    = '' === $own ? null : $own;
	if ( null === $token ) {
		return null;
	}
	if ( $token->is( T_VARIABLE ) ) {
		if ( null !== $prev && $prev->is( T_DOUBLE_COLON ) ) {
			// `self::$name` and `static::$name`: a static property of the class's own.
			$class = $tokens[ $end - 2 ] ?? null;
			if ( null === $own || null === $class || ! in_array( strtolower( $class->text ), array( 'self', 'static' ), true ) ) {
				return null;
			}
			$prop = cbuild_receivers_member( $file['index'], $own, 'props', substr( $token->text, 1 ) );
			return null === $prop || null === $prop[0]['is'] ? null : array( $prop[0]['is'], $end - 2 );
		}
		if ( null !== $prev && $prev->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, '$' ) ) ) {
			return null;
		}
		if ( '$this' === $token->text ) {
			return null === $own ? null : array( array( $own ), $end );
		}
		$found = cbuild_receivers_variable( $file, $file['scope'][ $end ], $token->text, $seen );
		return null === $found ? null : array( $found, $end );
	}
	if ( cbuild_calls_named( $token ) && null !== $prev && $prev->is( T_NEW ) ) {
		return cbuild_receivers_built( $file, $end, $end - 1, $own );
	}
	if ( cbuild_calls_named( $token ) && null !== $prev && $prev->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR ) ) ) {
		// `$this->name`: the property's declared type. Another object's property is this release's, whose type the
		// previous release's code does not hold it to.
		if ( null === $own || ! $tokens[ $end - 2 ]->is( T_VARIABLE ) || '$this' !== $tokens[ $end - 2 ]->text ) {
			return null;
		}
		$prop = cbuild_receivers_member( $file['index'], $own, 'props', $token->text );
		return null === $prop || null === $prop[0]['is'] ? null : array( $prop[0]['is'], $end - 2 );
	}
	if ( $token->is( ')' ) && isset( $file['pairs'][ $end ] ) ) {
		return cbuild_receivers_called( $file, $file['pairs'][ $end ], $end, $own, $seen );
	}
	return null;
}

/**
 * What a method call returns, from its `(`, with where the call starts.
 *
 * `$this->m()`, `self::m()` and `static::m()` run the class's own code, which returns what it declares. A call on
 * another receiver, or statically on another class, may run this release's class of the name, loaded once the files
 * were replaced: the previous release's declared return type holds only while this release's method declares the same
 * or narrower, so each such call is recorded in `relied`, and `PreviousReturnsTest` holds this release to it.
 *
 * @param array<string, mixed> $file The file.
 * @param int                  $open The call's `(`, after the method's name.
 * @param string|null          $own  The class the code is in, lower case.
 * @param array<string, true>  $seen The variables being read, against a loop.
 * @param string               $kind 'returns' for what the call returns; 'elements' for what each element of the list
 *                                   it returns is, by its `@return list<Name>`, recorded as `class::method[]`.
 * @return array{0: list<string>, 1: int}|null
 */
function cbuild_receivers_returned( array &$file, int $open, ?string $own, array $seen, string $kind = 'returns' ): ?array {
	$tokens = $file['tokens'];
	$method = strtolower( $tokens[ $open - 1 ]->text );
	$static = $tokens[ $open - 2 ]->is( T_DOUBLE_COLON );
	$on     = $tokens[ $open - 3 ] ?? null;
	if ( null === $on ) {
		return null;
	}
	$word = strtolower( $on->text );
	if ( ( ! $static && $on->is( T_VARIABLE ) && '$this' === $on->text ) || ( $static && in_array( $word, array( 'self', 'static' ), true ) ) ) {
		if ( null === $own ) {
			return null;
		}
		$gives = cbuild_receivers_member( $file['index'], $own, $kind, $method );
		return null === $gives || null === $gives[0] ? null : array( $gives[0], $open - 3 );
	}
	if ( $static && $on->is( cbuild_calls_name_tokens() ) && 'parent' !== $word ) {
		$receiver = array( array( cbuild_calls_resolve( $on, $file['space'][ $open - 3 ], $file['aliases'][ $open - 3 ] ) ), $open - 3 );
	} else {
		$receiver = cbuild_receivers_read( $file, $open - 3, $seen );
	}
	if ( null === $receiver || array() === $receiver[0] ) {
		return null;
	}
	$classes = array();
	foreach ( $receiver[0] as $class ) {
		$gives = cbuild_receivers_member( $file['index'], $class, $kind, $method );
		if ( null === $gives || null === $gives[0] ) {
			return null;
		}
		$file['relied'][ $class . '::' . $method . ( 'elements' === $kind ? '[]' : '' ) ] = $gives[0];
		$classes                                    = array_merge( $classes, $gives[0] );
	}
	return array( array_values( array_unique( $classes ) ), $receiver[1] );
}

/**
 * What each element of the list a method call returns is, when the call is the whole of a `foreach`'s list.
 *
 * @param array<string, mixed> $file  The file.
 * @param int                  $open  The call's `(`.
 * @param int                  $start Where the `foreach`'s list starts.
 * @param array<string, true>  $seen  The variables being read, against a loop.
 * @return list<string>|null
 */
function cbuild_receivers_iterated( array &$file, int $open, int $start, array $seen ): ?array {
	$own   = $file['own'][ $open ] ?? null;
	$found = cbuild_receivers_returned( $file, $open, '' === $own ? null : $own, $seen, 'elements' );
	return null === $found || $found[1] !== $start ? null : $found[0];
}

/**
 * `new Name` and `new Name( ... )`: the class named, `self` and `static` the class's own.
 *
 * @param array<string, mixed> $file  The file.
 * @param int                  $name  The class's name.
 * @param int                  $start The `new`.
 * @param string|null          $own   The class the code is in, lower case.
 * @return array{0: list<string>, 1: int}|null
 */
function cbuild_receivers_built( array $file, int $name, int $start, ?string $own ): ?array {
	$token = $file['tokens'][ $name ];
	$word  = strtolower( $token->text );
	if ( in_array( $word, array( 'self', 'static' ), true ) ) {
		return null === $own ? null : array( array( $own ), $start );
	}
	if ( 'parent' === $word || ! $token->is( cbuild_calls_name_tokens() ) ) {
		return null;
	}
	return array( array( cbuild_calls_resolve( $token, $file['space'][ $name ], $file['aliases'][ $name ] ) ), $start );
}

/**
 * An expression ending in `)`: a call of the class's own method, a `Closure(): Name` property called, `new Name( ... )`,
 * or an expression in brackets.
 *
 * @param array<string, mixed> $file  The file.
 * @param int                  $open  The `(`.
 * @param int                  $close The `)`.
 * @param string|null          $own   The class the code is in, lower case.
 * @param array<string, true>  $seen  The variables being read, against a loop.
 * @return array{0: list<string>, 1: int}|null
 */
function cbuild_receivers_called( array &$file, int $open, int $close, ?string $own, array $seen ): ?array {
	$tokens = $file['tokens'];
	$before = $tokens[ $open - 1 ] ?? null;
	$two    = $tokens[ $open - 2 ] ?? null;
	if ( null !== $before && cbuild_calls_named( $before ) && null !== $two && $two->is( T_NEW ) ) {
		return cbuild_receivers_built( $file, $open - 1, $open - 2, $own );
	}
	if ( null !== $before && cbuild_calls_named( $before ) && null !== $two && $two->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON ) ) ) {
		return cbuild_receivers_returned( $file, $open, $own, $seen );
	}
	if ( null !== $before && $before->is( ')' ) && isset( $file['pairs'][ $open - 1 ] ) ) {
		// `( $this->name )( ... )`: what the property's `Closure(): Name` gives.
		$inner = $file['pairs'][ $open - 1 ];
		$name  = $tokens[ $open - 2 ];
		if ( null === $own || $inner + 4 !== $open - 1 || ! $tokens[ $inner + 1 ]->is( T_VARIABLE ) || '$this' !== $tokens[ $inner + 1 ]->text || ! $tokens[ $inner + 2 ]->is( T_OBJECT_OPERATOR ) ) {
			return null;
		}
		$prop = cbuild_receivers_member( $file['index'], $own, 'props', $name->text );
		return null === $prop || null === $prop[0]['gives'] ? null : array( $prop[0]['gives'], $inner );
	}
	if ( null !== $before && ( cbuild_calls_named( $before ) || $before->is( array( T_VARIABLE, ']', '}', '$' ) ) ) && ! $before->is( array( T_RETURN, T_ECHO, T_PRINT, T_YIELD, T_CASE, T_THROW, T_ELSE ) ) ) {
		// A function's call, a variable's, or a keyword's own brackets: nothing the release's types say.
		return null;
	}
	// An expression in brackets: `( new Name( ... ) )`, `( clone $x )`, `( $x )`.
	$from = $open + 1;
	if ( $tokens[ $from ]->is( T_CLONE ) ) {
		++$from;
	}
	$inner = cbuild_receivers_read( $file, $close - 1, $seen );
	return null === $inner || $inner[1] !== $from ? null : array( $inner[0], $open );
}

/**
 * What a call, or a callback's object, reaches: the classes its receiver may hold, or null when they are unknown.
 *
 * @param array<string, mixed> $file The file.
 * @param int                  $end  The receiver's last token.
 * @return list<string>|null
 */
function cbuild_receivers_of( array &$file, int $end ): ?array {
	return cbuild_receivers_expression( $file, $end, -1 );
}

/**
 * What of the return types the previous release's receivers were read from this release no longer holds: each
 * `class::method` (`class::method[]` for a list's elements) whose method this release does not declare on the class or
 * what it extends, or declares returning a class that is not one of those relied on, or below one (D-4281).
 *
 * In the request that replaces the files, the previous release's `$x->m()->n()` may run this release's `m()`. The
 * narrowing kept `n()` on the classes `m()` returned in that release; while this release's `m()` returns those or
 * narrower, the services' list still holds what that call can reach.
 *
 * @param array<string, list<string>>         $relied Each `class::method` relied on, lower case, with its classes.
 * @param array<string, array<string, mixed>> $index  This release's classes, from cbuild_receivers_index().
 * @return list<string> Each one no longer held, with why.
 */
function cbuild_receivers_unheld( array $relied, array $index ): array {
	$unheld = array();
	foreach ( $relied as $key => $classes ) {
		$elements         = str_ends_with( $key, '[]' );
		[ $class, $method ] = explode( '::', $elements ? substr( $key, 0, -2 ) : $key, 2 );
		$now              = cbuild_receivers_member( $index, $class, $elements ? 'elements' : 'returns', $method );
		if ( null === $now || null === $now[0] ) {
			$unheld[] = sprintf( '%s: this release declares no class it returns, as the previous release declared %s.', $key, implode( '|', $classes ) );
			continue;
		}
		foreach ( $now[0] as $returned ) {
			$under = array_intersect( array_merge( array( $returned ), (array) ( $index[ $returned ]['ancestors'] ?? array() ) ), $classes );
			if ( array() === $under ) {
				$unheld[] = sprintf( '%s returns %s, which is not %s nor below it.', $key, $returned, implode( '|', $classes ) );
			}
		}
	}
	return $unheld;
}
