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
	 * The plugin's namespace, lower case, as the scanner resolves names.
	 */
	private const SPACE = 'creativebranding\\skateboardbuilder\\';

	/**
	 * The types that name no class.
	 */
	private const BUILT_IN = array( 'array', 'bool', 'callable', 'false', 'float', 'int', 'iterable', 'mixed', 'never', 'null', 'object', 'parent', 'self', 'static', 'string', 'true', 'void' );

	/**
	 * The fixture for the release in a folder: its version, its reaches (`of()`) and its template includes
	 * (`TemplateScopes::of()`).
	 *
	 * @param string $root    The release's folder.
	 * @param string $release Its version.
	 * @return array{release: string, members: array<string, list<string>>, templates: list<array{template: string, from: string, variables: list<string>}>}
	 */
	public static function fixture( string $root, string $release ): array {
		return array(
			'release'   => $release,
			'members'   => self::of( $root ),
			'templates' => TemplateScopes::of( $root ),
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
		foreach ( cbuild_calls_files( $root ) as $file ) {
			$code  = (string) file_get_contents( $file );
			$where = substr( $file, strlen( rtrim( $root, '/' ) ) + 1 );
			$found = array();
			foreach ( cbuild_calls_members_in( $code )['reached'] as $reach ) {
				$found[] = array( $reach['from'], $reach['class'], $reach['member'] . ( $reach['method'] ? '()' : '' ), '::' );
			}
			foreach ( self::calls( $code ) as $call ) {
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
	 * @param array<string, list<string>> $reaches The previous release's reaches, as `of()` gives them.
	 * @return list<string> Each, with what reaches it.
	 */
	public static function unanswered( array $reaches ): array {
		$missing = array();
		foreach ( $reaches as $reach => $from ) {
			preg_match( '/^(.+?)(::|->)(\w+)(\(\))?$/', $reach, $parts );
			$class  = 'CreativeBranding\\SkateboardBuilder\\' . $parts[1];
			$method = isset( $parts[4] );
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
	 * @param string $code The file's code.
	 * @return list<array{from: string, class: string, method: string}> The classes lower case; `from` is '' outside a
	 *     class.
	 */
	public static function calls( string $code ): array {
		$tokens  = array_values( array_filter( PhpToken::tokenize( $code ), static fn( PhpToken $t ): bool => ! $t->isIgnorable() && ! $t->is( array( T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_CLOSE_TAG, T_INLINE_HTML ) ) ) );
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
				if ( '$this' === $token->text && null !== $third && $third->is( T_STRING ) && null !== $fourth && $fourth->is( $arrow ) && cbuild_calls_named( $fifth ) && null !== $sixth && $sixth->is( '(' ) ) {
					$on   = $props[ $third->text ] ?? null;
					$name = $fifth;
				} elseif ( '$this' !== $token->text && cbuild_calls_named( $third ) && null !== $fourth && $fourth->is( '(' ) ) {
					$on   = self::typed( $scopes, $token->text );
					$name = $third;
				}
				if ( null !== $on && null !== $name ) {
					$calls[] = array(
						'from'   => $class ?? '',
						'class'  => $on,
						'method' => $name->text,
					);
				}
			}
		}
		return $calls;
	}

	/**
	 * A function's parameters typed with one of the plugin's classes, from its `(`: each by its variable, and the
	 * promoted ones (a visibility before the type) by their property's name.
	 *
	 * @param list<PhpToken>        $tokens The file's tokens.
	 * @param int                   $open   The list's `(`.
	 * @param string                $space  The file's namespace.
	 * @param array<string, string> $uses   The file's `use` aliases.
	 * @return array{types: array<string, string>, promoted: array<string, string>}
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
				if ( str_starts_with( $class, self::SPACE ) ) {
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
		return str_ireplace( 'CreativeBranding\\SkateboardBuilder\\', '', $class );
	}
}
