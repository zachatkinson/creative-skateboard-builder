<?php
/**
 * What the previous release's code reaches of the plugin's classes by name, read from that release's files.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use PhpToken;

require_once __DIR__ . '/../../tools/upgrade/calls.php';

/**
 * D-1610: the previous release's code reaching a member this release took away. A request that began on the previous
 * release keeps the classes it has loaded and, once the files are replaced, loads this release's for the rest (D-208).
 * Its code then stops with "Call to undefined method" or "Undefined constant" on a member this release removed:
 * 1.6.0's StepShelf on `Shelf::named()`, which 1.7.0's Shelf no longer has.
 *
 * Two kinds of reach, each by name in the previous release's `src/` and `templates/`:
 * - `Name::CONST`, `Name::m(` and the callback `array( Name::class, 'm' )`, read by `cbuild_calls_members_in()`
 *   (`tools/upgrade/calls.php`, D-1351);
 * - `$this->prop->m(` and `$param->m(`, where the property or the parameter is typed with one of the plugin's classes,
 *   read here: the scanner reads no types.
 *
 * A reach a class makes on itself runs that class's own old code, so it is left out, as `calls.php` leaves it out.
 */
final class PreviousReaches {

	/**
	 * The previous release's reaches and template includes, written by `tests/Support/write-previous-reaches.php`.
	 */
	public const FIXTURE = __DIR__ . '/../Fixtures/previous-release/reaches.json';

	/**
	 * The plugin's namespace, as written: the scanners here and in `MethodSignatures` read it from this one place.
	 */
	public const ROOT = 'CreativeBranding\\SkateboardBuilder\\';

	/**
	 * The types that name no class.
	 */
	private const BUILT_IN = array( 'array', 'bool', 'callable', 'false', 'float', 'int', 'iterable', 'mixed', 'never', 'null', 'object', 'parent', 'self', 'static', 'string', 'true', 'void' );

	/**
	 * The fixture for the release in a folder: its version, its reaches (`of()`), its template includes
	 * (`TemplateScopes::of()`), its public methods' signatures (`MethodSignatures::of()`) and the types its templates
	 * say they are given (`TemplateTypes::of()`, D-1762).
	 *
	 * @param string $root    The release's folder.
	 * @param string $release Its version.
	 * @return array{release: string, members: array<string, list<string>>, templates: list<array{template: string, from: string, variables: list<string>}>, signatures: array<string, string>, types: array<string, array<string, string>>}
	 */
	public static function fixture( string $root, string $release ): array {
		return array(
			'release'    => $release,
			'members'    => self::of( $root ),
			'templates'  => TemplateScopes::of( $root ),
			'signatures' => MethodSignatures::of( $root ),
			'types'      => TemplateTypes::of( $root ),
		);
	}

	/**
	 * Each reach of the release in a folder: `Class::CONST`, `Class::m()` or `Class->m()`, the class as the release
	 * declares it without the plugin's namespace, with the classes or templates that reach it.
	 *
	 * @param string $root The release's folder.
	 * @return array<string, list<string>>
	 */
	public static function of( string $root ): array {
		$named = array();
		foreach ( array_keys( cbuild_calls_members( $root ) ) as $class ) {
			$named[ strtolower( $class ) ] = $class;
		}
		$reaches = array();
		$fluent  = self::fluent( $root );
		foreach ( cbuild_calls_files( $root ) as $file ) {
			$code  = (string) file_get_contents( $file );
			$where = substr( $file, strlen( rtrim( $root, '/' ) ) + 1 );
			$found = array();
			foreach ( cbuild_calls_members_in( $code )['reached'] as $reach ) {
				$found[] = array( $reach['from'], $reach['class'], $reach['member'] . ( $reach['method'] ? '()' : '' ), '::' );
			}
			foreach ( self::calls( $code, $fluent ) as $call ) {
				$found[] = array( $call['from'], $call['class'], $call['method'] . '()', '->' );
			}
			foreach ( $found as [ $from, $class, $member, $how ] ) {
				if ( $from === $class || ! isset( $named[ $class ] ) ) {
					continue;
				}
				$key               = self::short( $named[ $class ] ) . $how . $member;
				$reaches[ $key ][] = '' === $from ? $where : self::short( $named[ $from ] ?? $from );
			}
		}
		foreach ( $reaches as $key => $from ) {
			$from = array_values( array_unique( $from ) );
			sort( $from );
			$reaches[ $key ] = $from;
		}
		ksort( $reaches );
		return $reaches;
	}

	/**
	 * Each reach the class it names in this release does not answer: the member gone, no longer public, or a static
	 * call on a method no longer static. A class this release removed is reported where it is named with `::`; with
	 * `->`, only the previous release's own copy of it can be the object, so the call runs its own code.
	 *
	 * @param array<string, list<string>>                                        $reaches  The previous release's reaches, as `of()` gives them.
	 * @param array<string, array{constants?: list<string>, methods?: list<string>}> $previous The previous release's members (`members.json`), by class.
	 * @return list<string> Each, with what reaches it.
	 */
	public static function unanswered( array $reaches, array $previous = array() ): array {
		$missing = array();
		foreach ( $reaches as $reach => $from ) {
			preg_match( '/^(.+?)(::|->)(\w+)(\(\))?$/', $reach, $parts );
			$class  = self::ROOT . $parts[1];
			$method = isset( $parts[4] );
			// A call on an object whose type, in the previous release itself, had no such method: that release's code
			// narrowed the object first (`$files instanceof GraphicStems && $files->adopt()`), which the scan does not
			// follow, and PHPStan held, so the call is on the narrower type's method, not this one's (D-3180).
			$was = $previous[ $class ] ?? null;
			if ( $method && '->' === $parts[2] && is_array( $was ) && ! in_array( strtolower( $parts[3] ), (array) ( $was['methods'] ?? array() ), true ) ) {
				continue;
			}
			$answer = self::answers( $class, $parts[3], $method, '::' === $parts[2] );
			if ( null === $answer && '::' === $parts[2] ) {
				$missing[] = $reach . ': the class is gone (' . implode( ', ', $from ) . ')';
			} elseif ( false === $answer ) {
				$missing[] = $reach . ' (' . implode( ', ', $from ) . ')';
			}
		}
		return $missing;
	}

	/**
	 * Whether this release's class has the member, public, and static where it is called statically; null where this
	 * release has no such class.
	 *
	 * @param string $class  The class, in full.
	 * @param string $member The member's name.
	 * @param bool   $method A method, not a constant.
	 * @param bool   $static Called with `::`.
	 */
	private static function answers( string $class, string $member, bool $method, bool $static ): ?bool {
		try {
			$reflected = new \ReflectionClass( $class );
		} catch ( \Throwable ) {
			return self::declared( $class, $member, $method );
		}
		if ( ! $method ) {
			$constant = $reflected->getReflectionConstant( $member );
			return false !== $constant && $constant->isPublic();
		}
		if ( ! $reflected->hasMethod( $member ) ) {
			return false;
		}
		$found = $reflected->getMethod( $member );
		return $found->isPublic() && ( ! $static || $found->isStatic() );
	}

	/**
	 * For a class that can't be loaded without WordPress or WooCommerce (its parent is theirs): whether its file
	 * declares the member, public. Null where no file of this release declares the class.
	 *
	 * @param string $class  The class, in full.
	 * @param string $member The member's name.
	 * @param bool   $method A method, not a constant.
	 */
	private static function declared( string $class, string $member, bool $method ): ?bool {
		static $members = null;
		$members ??= cbuild_calls_members( dirname( __DIR__, 2 ) );
		$known       = $members[ $class ] ?? null;
		if ( null === $known ) {
			return null;
		}
		return $method ? in_array( strtolower( $member ), $known['methods'], true ) : in_array( $member, $known['constants'], true );
	}

	/**
	 * Each instance method one file's code calls on a typed property of its class, `$this->prop->m(`, or on a typed
	 * parameter of the function it is in, `$param->m(`, the type one of the plugin's classes.
	 *
	 * A call's chain is followed while each method returns its own class, `Field::rows( … )->listed( … )->words( … )`,
	 * from a static call or from one of those, each link a call on that class.
	 *
	 * @param string                      $code   The file's code.
	 * @param array<string, list<string>> $fluent Each class's methods that return the class (`self` or `static`),
	 *                                            lower case, as `fluent()` reads them.
	 * @return list<array{from: string, class: string, method: string}> The classes lower case; `from` is '' outside a
	 *     class.
	 */
	public static function calls( string $code, array $fluent = array() ): array {
		$tokens  = cbuild_calls_tokens( $code );
		$count   = count( $tokens );
		$space   = '';
		$uses    = array();
		$depth   = 0;
		$parens  = 0;
		$class   = null;
		$body    = 0;
		$pending = null;
		$props   = array();
		$scopes  = array();
		$calls   = array();
		$arrow   = array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR );
		for ( $i = 0; $i < $count; $i++ ) {
			$token = $tokens[ $i ];
			$prev  = $tokens[ $i - 1 ] ?? null;
			$next  = $tokens[ $i + 1 ] ?? null;
			while ( array() !== $scopes && end( $scopes )['end'] < $i ) {
				array_pop( $scopes );
			}
			if ( $token->is( T_NAMESPACE ) && null !== $next && $next->is( array( T_STRING, T_NAME_QUALIFIED ) ) ) {
				$space = $next->text;
				$uses  = array();
			} elseif ( $token->is( T_USE ) && null === $class && null !== $next && ! $next->is( '(' ) && ( null === $prev || ! $prev->is( ')' ) ) ) {
				$uses = cbuild_calls_uses( $tokens, $i + 1 ) + $uses;
			} elseif ( $token->is( array( T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM ) ) && ( null === $prev || ! $prev->is( T_DOUBLE_COLON ) ) && null !== $next && $next->is( T_STRING ) ) {
				$pending = strtolower( '' === $space ? $next->text : $space . '\\' . $next->text );
			} elseif ( $token->is( array( '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ) ) ) {
				++$depth;
				if ( null !== $pending ) {
					$class   = $pending;
					$body    = $depth;
					$pending = null;
					$props   = array();
				}
			} elseif ( $token->is( '}' ) ) {
				if ( array() !== $scopes && end( $scopes )['depth'] === $depth ) {
					array_pop( $scopes );
				}
				if ( null !== $class && $depth === $body ) {
					$class = null;
				}
				--$depth;
			} elseif ( $token->is( ';' ) && array() !== $scopes && $depth === $body ) {
				// An abstract or an interface's method: no body.
				$scopes = array();
			} elseif ( $token->is( '(' ) ) {
				++$parens;
			} elseif ( $token->is( ')' ) ) {
				--$parens;
			} elseif ( $token->is( array( T_FUNCTION, T_FN ) ) ) {
				$open = $i + 1;
				while ( $open < $count && ! $tokens[ $open ]->is( '(' ) ) {
					++$open;
				}
				$found = self::parameters( $tokens, $open, $space, $uses );
				if ( null !== $class && $depth === $body && null !== $next && '__construct' === strtolower( $next->text ) ) {
					$props = $found['promoted'] + $props;
				}
				// A function's parameters hold in its body; an arrow function's, to the end of its expression.
				$scopes[] = array(
					'types' => $found['types'],
					'depth' => $token->is( T_FN ) ? -1 : $depth + 1,
					'end'   => $token->is( T_FN ) ? self::end( $tokens, $found['close'] ) : PHP_INT_MAX,
				);
			} elseif ( null !== $class && $depth === $body && 0 === $parens && array() === $scopes && $token->is( T_VARIABLE ) ) {
				$type = self::type( $tokens, $i, $space, $uses );
				if ( null !== $type ) {
					$props[ substr( $token->text, 1 ) ] = $type;
				}
			} elseif ( $token->is( T_VARIABLE ) && null !== $next && $next->is( $arrow ) ) {
				$third  = $tokens[ $i + 2 ] ?? null;
				$fourth = $tokens[ $i + 3 ] ?? null;
				$fifth  = $tokens[ $i + 4 ] ?? null;
				$sixth  = $tokens[ $i + 5 ] ?? null;
				$on     = null;
				$name   = null;
				$at     = 0;
				if ( '$this' === $token->text && null !== $third && $third->is( T_STRING ) && null !== $fourth && $fourth->is( $arrow ) && cbuild_calls_named( $fifth ) && null !== $sixth && $sixth->is( '(' ) ) {
					$on   = $props[ $third->text ] ?? null;
					$name = $fifth;
					$at   = $i + 4;
				} elseif ( '$this' !== $token->text && cbuild_calls_named( $third ) && null !== $fourth && $fourth->is( '(' ) ) {
					$on   = self::typed( $scopes, $token->text );
					$name = $third;
					$at   = $i + 2;
				}
				if ( null !== $on && null !== $name ) {
					$calls[] = array(
						'from'   => $class ?? '',
						'class'  => $on,
						'method' => $name->text,
					);
					$calls   = array_merge( $calls, self::chain( $tokens, $at + 1, $on, $name->text, $fluent, $class ?? '' ) );
				}
			} elseif ( $token->is( array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE, T_STATIC ) ) && null !== $next && $next->is( T_DOUBLE_COLON ) && cbuild_calls_named( $tokens[ $i + 2 ] ?? null ) && ( $tokens[ $i + 3 ] ?? null )?->is( '(' ) ) {
				$on    = in_array( strtolower( $token->text ), array( 'self', 'static' ), true ) ? $class : cbuild_calls_resolve( $token, $space, $uses );
				$calls = null === $on ? $calls : array_merge( $calls, self::chain( $tokens, $i + 3, $on, $tokens[ $i + 2 ]->text, $fluent, $class ?? '' ) );
				// `$field = Field::rows( … );` then `$field->carries( … )`: a local assigned from a static call that
				// returns its class is typed with it in the function it is in (D-1900's note, the 1.13.0 release audit's
				// ADM-12, D-3899).
				$assigned = $tokens[ $i - 2 ] ?? null;
				if ( null !== $on && array() !== $scopes && null !== $prev && $prev->is( '=' ) && null !== $assigned && $assigned->is( T_VARIABLE ) && in_array( strtolower( $tokens[ $i + 2 ]->text ), $fluent[ $on ] ?? array(), true ) ) {
					$scopes[ count( $scopes ) - 1 ]['types'][ $assigned->text ] = $on;
				}
			}
		}
		return $calls;
	}

	/**
	 * The calls a chain makes after one call on a class, while each returns that class.
	 *
	 * @param list<PhpToken>              $tokens The file's tokens.
	 * @param int                         $open   The first call's `(`.
	 * @param string                      $on     Its class, lower case.
	 * @param string                      $method Its method.
	 * @param array<string, list<string>> $fluent As `calls()` takes it.
	 * @param string                      $from   The class the chain is in, or ''.
	 * @return list<array{from: string, class: string, method: string}>
	 */
	private static function chain( array $tokens, int $open, string $on, string $method, array $fluent, string $from ): array {
		$calls = array();
		$close = self::closing( $tokens, $open );
		while ( in_array( strtolower( $method ), $fluent[ $on ] ?? array(), true ) && ( $tokens[ $close + 1 ] ?? null )?->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR ) ) && cbuild_calls_named( $tokens[ $close + 2 ] ?? null ) && ( $tokens[ $close + 3 ] ?? null )?->is( '(' ) ) {
			$method  = $tokens[ $close + 2 ]->text;
			$calls[] = array(
				'from'   => $from,
				'class'  => $on,
				'method' => $method,
			);
			$close   = self::closing( $tokens, $close + 3 );
		}
		return $calls;
	}

	/**
	 * The `)` that closes a `(`, or the last token.
	 *
	 * @param list<PhpToken> $tokens The file's tokens.
	 * @param int            $open   The `(`.
	 */
	private static function closing( array $tokens, int $open ): int {
		$count = count( $tokens );
		for ( $depth = 0, $i = $open; $i < $count; $i++ ) {
			$depth += $tokens[ $i ]->is( '(' ) ? 1 : ( $tokens[ $i ]->is( ')' ) ? -1 : 0 );
			if ( 0 === $depth ) {
				return $i;
			}
		}
		return $count - 1;
	}

	/**
	 * Each class's methods that return the class itself, `: self` or `: static`, read from a release's files.
	 *
	 * @param string $root The release's folder.
	 * @return array<string, list<string>> Lower case.
	 */
	public static function fluent( string $root ): array {
		$fluent = array();
		foreach ( cbuild_calls_files( $root ) as $file ) {
			$code  = (string) file_get_contents( $file );
			$space = preg_match( '/^namespace\s+([^;]+);/m', $code, $m ) ? $m[1] . '\\' : '';
			if ( ! preg_match( '/^(?:final\s+|abstract\s+|readonly\s+)*class\s+(\w+)/m', $code, $named ) ) {
				continue;
			}
			preg_match_all( '/function\s+(\w+)\s*\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\)\s*:\s*\??(?:self|static)\b/', $code, $methods );
			if ( array() !== $methods[1] ) {
				$fluent[ strtolower( $space . $named[1] ) ] = array_map( 'strtolower', $methods[1] );
			}
		}
		return $fluent;
	}

	/**
	 * A function's parameters typed with one of the plugin's classes, from its `(`: each by its variable, and the
	 * promoted ones (a visibility before the type) by their property's name.
	 *
	 * @param list<PhpToken>        $tokens The file's tokens.
	 * @param int                   $open   The list's `(`.
	 * @param string                $space  The file's namespace.
	 * @param array<string, string> $uses   The file's `use` aliases.
	 * @return array{types: array<string, string>, promoted: array<string, string>, close: int} `close` is the list's
	 *     `)`.
	 */
	private static function parameters( array $tokens, int $open, string $space, array $uses ): array {
		$types    = array();
		$promoted = array();
		$level    = 0;
		$count    = count( $tokens );
		for ( $i = $open; $i < $count; $i++ ) {
			$token = $tokens[ $i ];
			if ( $token->is( array( '(', '[' ) ) ) {
				++$level;
			} elseif ( $token->is( array( ')', ']' ) ) ) {
				if ( 0 === --$level ) {
					break;
				}
			} elseif ( 1 === $level && $token->is( T_VARIABLE ) ) {
				$type = self::type( $tokens, $i, $space, $uses );
				if ( null === $type ) {
					continue;
				}
				$types[ $token->text ] = $type;
				for ( $j = $i - 1; $j > $open && ! $tokens[ $j ]->is( array( ',', '(' ) ); $j-- ) {
					if ( $tokens[ $j ]->is( array( T_PUBLIC, T_PRIVATE, T_PROTECTED, T_READONLY ) ) ) {
						$promoted[ substr( $token->text, 1 ) ] = $type;
						break;
					}
				}
			}
		}
		return array(
			'types'    => $types,
			'promoted' => $promoted,
			'close'    => $i,
		);
	}

	/**
	 * Where an arrow function's expression ends: the last token before the `,`, `;` or closing bracket that ends it.
	 *
	 * @param list<PhpToken> $tokens The file's tokens.
	 * @param int            $close  Its parameters' `)`.
	 */
	private static function end( array $tokens, int $close ): int {
		$count = count( $tokens );
		$level = 0;
		for ( $i = $close + 1; $i < $count; $i++ ) {
			if ( $tokens[ $i ]->is( array( '(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ) ) ) {
				++$level;
			} elseif ( $tokens[ $i ]->is( array( ')', ']', '}' ) ) ) {
				if ( --$level < 0 ) {
					return $i - 1;
				}
			} elseif ( 0 === $level && $tokens[ $i ]->is( array( ',', ';' ) ) ) {
				return $i - 1;
			}
		}
		return $count;
	}

	/**
	 * The plugin class a variable is typed with in the innermost function that declares it, or null.
	 *
	 * @param list<array{types: array<string, string>, depth: int, end: int}> $scopes The functions the code is in, the innermost last.
	 * @param string                                                          $name   The variable, with its `$`.
	 */
	private static function typed( array $scopes, string $name ): ?string {
		foreach ( array_reverse( $scopes ) as $scope ) {
			if ( isset( $scope['types'][ $name ] ) ) {
				return $scope['types'][ $name ];
			}
		}
		return null;
	}

	/**
	 * The one plugin class a variable is declared with, from the names just before it, or null: a built-in type, a
	 * class outside the plugin, or a union of two of the plugin's classes, which names no one class.
	 *
	 * @param list<PhpToken>        $tokens The file's tokens.
	 * @param int                   $at     The variable.
	 * @param string                $space  The file's namespace.
	 * @param array<string, string> $uses   The file's `use` aliases.
	 */
	private static function type( array $tokens, int $at, string $space, array $uses ): ?string {
		$found = array();
		for ( $i = $at - 1; $i >= 0 && $tokens[ $i ]->is( array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE, '?', '|', T_ARRAY, T_CALLABLE, T_STATIC, T_ELLIPSIS, '&', T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG, T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG ) ); $i-- ) {
			if ( $tokens[ $i ]->is( array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE ) ) && ! in_array( strtolower( $tokens[ $i ]->text ), self::BUILT_IN, true ) ) {
				$class = cbuild_calls_resolve( $tokens[ $i ], $space, $uses );
				if ( str_starts_with( $class, strtolower( self::ROOT ) ) ) {
					$found[] = $class;
				}
			}
		}
		return 1 === count( $found ) ? $found[0] : null;
	}

	/**
	 * A class without the plugin's namespace.
	 *
	 * @param string $class The class, in full.
	 */
	private static function short( string $class ): string {
		return str_ireplace( self::ROOT, '', $class );
	}
}
