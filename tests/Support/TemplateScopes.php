<?php
/**
 * The variables a release gives each template it includes, and those a template reads with no default.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use PhpToken;

/**
 * D-1611: a request that began on the previous release runs that release's `BuilderPage::render()` or
 * `SavedBuildHooks::page()` and, once the files are replaced, includes this release's template (D-1482). The template
 * sees only the variables the old caller set. 1.7.0's `builder.php` read `$root` and `my-builds.php` read `$start`,
 * which 1.6.0's callers never set: a warning, and the builder's root without its `cbuild` class.
 *
 * The scope at an include is read from the release's code: every variable the enclosing function names before the
 * include, its parameters with them, and `$this`. A template a template includes (`require __DIR__ . '/x.php'`) gets
 * its parent's scope and every variable the parent names before that line, followed down from the release's own
 * includes in `src/`. This over-counts a little (a variable set in only one branch counts), never under-counts, so a
 * template is held to no more than the old caller could have given it.
 *
 * A template reads a variable with no default where it names it outside `isset()` and `empty()`, not before `??` or
 * `??=`, and not as the target of an assignment, a `foreach`'s `as`, or a function's parameter, with no such
 * assignment before it.
 */
final class TemplateScopes {

	/**
	 * Variables PHP gives every scope.
	 */
	private const ALWAYS = array( '$this', '$GLOBALS', '$_GET', '$_POST', '$_COOKIE', '$_FILES', '$_SERVER', '$_REQUEST', '$_ENV', '$_SESSION' );

	/**
	 * Each place the release in a folder includes one of its templates, with the variables in scope there: the
	 * template, from the folder; where, as `file:line`, a template's include after the include that reached it; and
	 * the variables, sorted. Places with the same template and variables are given once.
	 *
	 * @param string $root The release's folder.
	 * @return list<array{template: string, from: string, variables: list<string>}>
	 */
	public static function of( string $root ): array {
		$root  = rtrim( $root, '/' );
		$sites = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( ! $file instanceof \SplFileInfo || 'php' !== $file->getExtension() ) {
				continue;
			}
			$where = substr( $file->getPathname(), strlen( $root ) + 1 );
			foreach ( self::includes( (string) file_get_contents( $file->getPathname() ), $where, null ) as $site ) {
				self::follow( $root, $site, $sites, 0 );
			}
		}
		$unique = array();
		foreach ( $sites as $site ) {
			$unique[ $site['template'] . ' ' . implode( ',', $site['variables'] ) ] ??= $site;
		}
		ksort( $unique );
		return array_values( $unique );
	}

	/**
	 * The variables a template, and each template it includes, reads with no default, given the variables in scope
	 * where it is included: each as `template: $name`.
	 *
	 * @param string       $root     This release's folder.
	 * @param string       $template The template, from the folder.
	 * @param list<string> $scope    The variables the caller set.
	 * @return list<string>
	 */
	public static function unset( string $root, string $template, array $scope ): array {
		$root = rtrim( $root, '/' );
		if ( ! is_file( $root . '/' . $template ) ) {
			return array( $template . ': the template is gone' );
		}
		$tokens  = self::tokens( (string) file_get_contents( $root . '/' . $template ) );
		$known   = array_fill_keys( array_merge( $scope, self::ALWAYS ), true );
		$guarded = self::guarded( $tokens );
		$unset   = array();
		$count   = count( $tokens );
		for ( $i = 0; $i < $count; $i++ ) {
			$token = $tokens[ $i ];
			$child = self::target( $tokens, $i, $template );
			if ( null !== $child ) {
				$unset = array_merge( $unset, self::unset( $root, $child, array_keys( $known ) ) );
				continue;
			}
			if ( ! $token->is( T_VARIABLE ) || isset( $known[ $token->text ] ) ) {
				continue;
			}
			if ( ! isset( $guarded[ $i ] ) ) {
				$unset[] = $template . ': ' . $token->text;
			}
			$known[ $token->text ] = true;
		}
		return array_values( array_unique( $unset ) );
	}

	/**
	 * Follow an include into its template, and into each template that one includes.
	 *
	 * @param string                                                              $root  The release's folder.
	 * @param array{template: string, from: string, variables: list<string>}     $site  The include.
	 * @param list<array{template: string, from: string, variables: list<string>}> $sites The includes found so far.
	 * @param int                                                                 $depth How deep, against a loop.
	 */
	private static function follow( string $root, array $site, array &$sites, int $depth ): void {
		$sites[] = $site;
		if ( $depth > 8 || ! is_file( $root . '/' . $site['template'] ) ) {
			return;
		}
		$code = (string) file_get_contents( $root . '/' . $site['template'] );
		foreach ( self::includes( $code, $site['template'], $site['variables'] ) as $child ) {
			$child['from'] = $site['from'] . ' > ' . $child['from'];
			self::follow( $root, $child, $sites, $depth + 1 );
		}
	}

	/**
	 * Each template one file includes, with the variables in scope there.
	 *
	 * @param string            $code   The file's code.
	 * @param string            $where  The file, from the release's folder.
	 * @param list<string>|null $scope  A template's own scope, or null for a class's file, whose scope is its function's.
	 * @return list<array{template: string, from: string, variables: list<string>}>
	 */
	private static function includes( string $code, string $where, ?array $scope ): array {
		$tokens = self::tokens( $code );
		$count  = count( $tokens );
		$starts = array();
		$depth  = 0;
		$found  = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$token = $tokens[ $i ];
			if ( $token->is( T_FUNCTION ) ) {
				$starts[] = array( $i, null );
			} elseif ( $token->is( ';' ) && array() !== $starts && null === end( $starts )[1] && 0 === self::open( $tokens, end( $starts )[0], $i ) ) {
				// An abstract or an interface's method: no body.
				array_pop( $starts );
			} elseif ( $token->is( array( '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ) ) ) {
				++$depth;
				if ( array() !== $starts && null === end( $starts )[1] ) {
					$starts[ count( $starts ) - 1 ][1] = $depth;
				}
			} elseif ( $token->is( '}' ) ) {
				if ( array() !== $starts && end( $starts )[1] === $depth ) {
					array_pop( $starts );
				}
				--$depth;
			}
			$template = self::target( $tokens, $i, $where );
			if ( null === $template ) {
				continue;
			}
			$from      = null === $scope ? ( array() === $starts ? 0 : end( $starts )[0] ) : 0;
			$variables = null === $scope ? array( '$this' ) : $scope;
			for ( $j = $from; $j < $i; $j++ ) {
				if ( $tokens[ $j ]->is( T_VARIABLE ) ) {
					$variables[] = $tokens[ $j ]->text;
				}
			}
			$variables = array_values( array_unique( $variables ) );
			sort( $variables );
			$found[] = array(
				'template'  => $template,
				'from'      => $where . ':' . $token->line,
				'variables' => $variables,
			);
		}
		return $found;
	}

	/**
	 * How many brackets are open between a `function` and a token: a `;` at none ends a method with no body.
	 *
	 * @param list<PhpToken> $tokens The file's tokens.
	 * @param int            $start  The `function`.
	 * @param int            $at     The token.
	 */
	private static function open( array $tokens, int $start, int $at ): int {
		$level = 0;
		for ( $i = $start; $i < $at; $i++ ) {
			if ( $tokens[ $i ]->is( array( '(', '[' ) ) ) {
				++$level;
			} elseif ( $tokens[ $i ]->is( array( ')', ']' ) ) ) {
				--$level;
			}
		}
		return $level;
	}

	/**
	 * The template an include at a token names, from the release's folder, or null where it is no include of one:
	 * `CBUILD_PATH . 'templates/…'` from anywhere, or `__DIR__ . '/…'` from a template.
	 *
	 * @param list<PhpToken> $tokens The file's tokens.
	 * @param int            $at     The token.
	 * @param string         $where  The file, from the release's folder.
	 */
	private static function target( array $tokens, int $at, string $where ): ?string {
		if ( ! $tokens[ $at ]->is( array( T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE ) ) ) {
			return null;
		}
		$base = $tokens[ $at + 1 ] ?? null;
		$dot  = $tokens[ $at + 2 ] ?? null;
		$path = $tokens[ $at + 3 ] ?? null;
		if ( null === $base || null === $dot || null === $path || ! $dot->is( '.' ) || ! $path->is( T_CONSTANT_ENCAPSED_STRING ) ) {
			return null;
		}
		$named = substr( $path->text, 1, -1 );
		if ( 'CBUILD_PATH' === $base->text && str_starts_with( $named, 'templates/' ) ) {
			return $named;
		}
		if ( $base->is( T_DIR ) && str_starts_with( $where, 'templates/' ) ) {
			return dirname( $where ) . $named;
		}
		return null;
	}

	/**
	 * The variables at each token that sets them or reads them with a default, by the token's place.
	 *
	 * @param list<PhpToken> $tokens The file's tokens.
	 * @return array<int, true>
	 */
	private static function guarded( array $tokens ): array {
		$guarded = array();
		$count   = count( $tokens );
		for ( $i = 0; $i < $count; $i++ ) {
			if ( $tokens[ $i ]->is( array( T_ISSET, T_EMPTY, T_FUNCTION, T_FN, T_FOREACH ) ) ) {
				// isset() and empty() read with a default; a function's parameters and a foreach's targets are set.
				$level = 0;
				$as    = ! $tokens[ $i ]->is( T_FOREACH );
				for ( $j = $i + 1; $j < $count; $j++ ) {
					if ( $tokens[ $j ]->is( '(' ) ) {
						++$level;
					} elseif ( $tokens[ $j ]->is( ')' ) && 0 === --$level ) {
						break;
					} elseif ( $tokens[ $j ]->is( T_AS ) ) {
						$as = true;
					} elseif ( $as && $tokens[ $j ]->is( T_VARIABLE ) ) {
						$guarded[ $j ] = true;
					}
				}
				continue;
			}
			if ( ! $tokens[ $i ]->is( T_VARIABLE ) ) {
				continue;
			}
			// Past the variable's own keys and properties: `$a['k']->b`.
			$j = $i + 1;
			while ( $j < $count ) {
				if ( $tokens[ $j ]->is( '[' ) ) {
					$level = 0;
					for ( ; $j < $count; $j++ ) {
						if ( $tokens[ $j ]->is( '[' ) ) {
							++$level;
						} elseif ( $tokens[ $j ]->is( ']' ) && 0 === --$level ) {
							break;
						}
					}
					++$j;
				} elseif ( $tokens[ $j ]->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR ) ) && isset( $tokens[ $j + 1 ] ) && $tokens[ $j + 1 ]->is( T_STRING ) && ! ( $tokens[ $j + 2 ] ?? null )?->is( '(' ) ) {
					$j += 2;
				} else {
					break;
				}
			}
			$after = $tokens[ $j ] ?? null;
			if ( null !== $after && ( $after->is( array( T_COALESCE, T_COALESCE_EQUAL ) ) || ( $after->is( '=' ) && $j === $i + 1 ) ) ) {
				$guarded[ $i ] = true;
			}
		}
		return $guarded;
	}

	/**
	 * A file's tokens, without whitespace, comments and the HTML between its PHP.
	 *
	 * @param string $code The file's code.
	 * @return list<PhpToken>
	 */
	private static function tokens( string $code ): array {
		return array_values( array_filter( PhpToken::tokenize( $code ), static fn( PhpToken $t ): bool => ! $t->isIgnorable() && ! $t->is( array( T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_CLOSE_TAG, T_INLINE_HTML ) ) ) );
	}
}
