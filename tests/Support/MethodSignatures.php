<?php
/**
 * The public methods of a release's classes, each with what it takes, read from its files.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use PhpToken;

require_once dirname( __DIR__, 2 ) . '/tools/upgrade/calls.php';

/**
 * A method both releases have is called by either's code on either's copy of its class across an update (D-208): the
 * previous release's code on this release's class after the files are swapped, and this release's code on a copy the
 * previous release loaded. So each takes the same arguments in both: as many required, each of the same type. A
 * parameter this release adds at the end, with a default, is safe: the previous release's callers leave it out, and
 * its copy ignores it when this release's callers pass it. 1.7.0's `Field::rows()` took a `Rows` where 1.6.0's took an
 * id and columns, and no check saw it (D-1614).
 */
final class MethodSignatures {

	/**
	 * Each public method of the release's classes, `Class::method` lower case without the plugin's namespace, with how
	 * many arguments it needs and each parameter's type, its class names short and lower case, unions sorted:
	 * `2|string,int|null` (as `said()` reads it back).
	 *
	 * @param string $root The release's folder.
	 * @return array<string, string>
	 */
	public static function of( string $root ): array {
		$found = array();
		foreach ( cbuild_calls_files( $root ) as $file ) {
			if ( ! str_contains( $file, '/src/' ) ) {
				continue;
			}
			$found += self::in( (string) file_get_contents( $file ) );
		}
		ksort( $found );
		return array_map( static fn( array $sig ): string => $sig['needs'] . '|' . implode( ',', $sig['takes'] ), $found );
	}

	/**
	 * Each method the previous release had that this release's copy of the class takes differently.
	 *
	 * @param array<string, string> $was What the previous release's took, as `of()` gives it.
	 * @param array<string, string> $is  What this release's take.
	 * @return list<string> Each, with both.
	 */
	public static function unfit( array $was, array $is ): array {
		$unfit = array();
		foreach ( $was as $method => $said ) {
			if ( ! isset( $is[ $method ] ) || '::__construct' === substr( $method, -13 ) ) {
				continue;
			}
			$then = self::said( $said );
			$now  = self::said( $is[ $method ] );
			$shared = array_slice( $now['takes'], 0, count( $then['takes'] ) );
			if ( $now['needs'] !== $then['needs'] || $shared !== array_slice( $then['takes'], 0, count( $shared ) ) || count( $now['takes'] ) < count( $then['takes'] ) ) {
				$unfit[] = sprintf( '%s took (%s), needing %d, and takes (%s), needing %d', $method, implode( ', ', $then['takes'] ), $then['needs'], implode( ', ', $now['takes'] ), $now['needs'] );
			}
		}
		return $unfit;
	}

	/**
	 * A method's signature as `of()` writes it.
	 *
	 * @param string $said `2|string,int|null`.
	 * @return array{needs: int, takes: list<string>}
	 */
	private static function said( string $said ): array {
		[ $needs, $takes ] = explode( '|', $said, 2 );
		return array(
			'needs' => (int) $needs,
			'takes' => '' === $takes ? array() : explode( ',', $takes ),
		);
	}

	/**
	 * The public methods one file's class declares.
	 *
	 * @param string $code The file's code.
	 * @return array<string, array{needs: int, takes: list<string>}>
	 */
	private static function in( string $code ): array {
		$tokens = array_values( array_filter( PhpToken::tokenize( $code ), static fn( PhpToken $t ): bool => ! $t->isIgnorable() ) );
		$count  = count( $tokens );
		$space  = '';
		$uses   = array();
		$class  = null;
		$found  = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$token = $tokens[ $i ];
			$next  = $tokens[ $i + 1 ] ?? null;
			if ( $token->is( T_NAMESPACE ) && null !== $next ) {
				$space = $next->text;
			} elseif ( $token->is( T_USE ) && null === $class ) {
				$uses = cbuild_calls_uses( $tokens, $i + 1 ) + $uses;
			} elseif ( $token->is( array( T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM ) ) && null !== $next && $next->is( T_STRING ) && ! ( $tokens[ $i - 1 ] ?? null )?->is( T_DOUBLE_COLON ) ) {
				$class = strtolower( str_ireplace( 'CreativeBranding\\SkateboardBuilder\\', '', $space . '\\' . $next->text ) );
			} elseif ( null !== $class && $token->is( T_FUNCTION ) && null !== $next && $next->is( T_STRING ) && self::isPublic( $tokens, $i ) ) {
				$found[ $class . '::' . strtolower( $next->text ) ] = self::parameters( $tokens, $i + 2, $space, $uses );
			}
		}
		return $found;
	}

	/**
	 * Whether a method is public: no `private` or `protected` before its `function`.
	 *
	 * @param list<PhpToken> $tokens The file's tokens.
	 * @param int            $at     Its `function`.
	 */
	private static function isPublic( array $tokens, int $at ): bool {
		for ( $i = $at - 1; $i >= 0 && $tokens[ $i ]->is( array( T_PUBLIC, T_PRIVATE, T_PROTECTED, T_STATIC, T_FINAL, T_ABSTRACT ) ); $i-- ) {
			if ( $tokens[ $i ]->is( array( T_PRIVATE, T_PROTECTED ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * A method's parameters, from its `(`.
	 *
	 * @param list<PhpToken>        $tokens The file's tokens.
	 * @param int                   $open   The `(`.
	 * @param string                $space  The file's namespace.
	 * @param array<string, string> $uses   The file's `use` aliases.
	 * @return array{needs: int, takes: list<string>}
	 */
	private static function parameters( array $tokens, int $open, string $space, array $uses ): array {
		$params = array( array() );
		$depth  = 0;
		$count  = count( $tokens );
		for ( $i = $open; $i < $count; $i++ ) {
			$token  = $tokens[ $i ];
			$depth += $token->is( array( '(', '[', T_ATTRIBUTE ) ) ? 1 : ( $token->is( array( ')', ']' ) ) ? -1 : 0 );
			if ( 0 === $depth ) {
				break;
			}
			if ( 1 === $depth && $token->is( ',' ) ) {
				$params[] = array();
			} elseif ( ! ( $i === $open ) ) {
				$params[ count( $params ) - 1 ][] = $token;
			}
		}
		$needs = 0;
		$takes = array();
		foreach ( array_filter( $params, static fn( array $p ): bool => array() !== $p ) as $param ) {
			$var    = 0;
			$type   = array();
			$single = true;
			foreach ( $param as $at => $token ) {
				if ( $token->is( T_VARIABLE ) ) {
					$var = $at;
					break;
				}
				if ( $token->is( array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_ARRAY, T_CALLABLE, T_STATIC ) ) ) {
					$name   = strtolower( $token->text );
					$type[] = in_array( $name, array( 'array', 'bool', 'callable', 'false', 'float', 'int', 'iterable', 'mixed', 'null', 'object', 'self', 'static', 'string', 'true' ), true ) ? $name : self::short( cbuild_calls_resolve( $token, $space, $uses ) );
				} elseif ( $token->is( '?' ) ) {
					$type[] = 'null';
				} elseif ( $token->is( T_ELLIPSIS ) ) {
					$single = false;
				}
			}
			$rest = array_slice( $param, $var + 1 );
			if ( $single && ! array_filter( $rest, static fn( PhpToken $t ): bool => $t->is( '=' ) ) ) {
				++$needs;
			}
			sort( $type );
			$takes[] = ( $single ? '' : '...' ) . ( array() === $type ? 'mixed' : implode( '|', array_unique( $type ) ) );
		}
		return array(
			'needs' => $needs,
			'takes' => $takes,
		);
	}

	/**
	 * A class's name without its namespace.
	 *
	 * @param string $class The class, lower case.
	 */
	private static function short( string $class ): string {
		$at = strrpos( $class, '\\' );
		return false === $at ? $class : substr( $class, $at + 1 );
	}
}
