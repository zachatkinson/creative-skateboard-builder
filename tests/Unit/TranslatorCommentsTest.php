<?php
/**
 * A translators' comment stands where make-pot attaches it to its string.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * WP-CLI's make-pot carries a `translators:` comment to the gettext call after it, but not across a ternary's `?` or
 * `:`, and only to the first call: a comment on the line before `? sprintf( __( … ) )` reaches no string, and one
 * before `return $a ? __( … ) : sprintf( __( … ) )` reaches the string with no placeholder. The POT then has a
 * placeholder with nothing said of it. The translators gate (`tools/i18n-translators.sh`)
 * finds it only on a site, so lanes K and H each met it at the landing (1a399565, 5b8fc739; D-3524). This reads the
 * code with no site, as make-pot's parser attaches a comment (`strayed()`).
 */
final class TranslatorCommentsTest extends TestCase {

	/**
	 * WordPress's gettext functions, as make-pot knows them.
	 */
	private const array GETTEXT = array( '__', '_e', '_x', '_ex', '_n', '_nx', '_n_noop', '_nx_noop', 'esc_html__', 'esc_html_e', 'esc_html_x', 'esc_attr__', 'esc_attr_e', 'esc_attr_x' );

	/**
	 * Where each comment in the code given reaches no string with a placeholder, by its line.
	 *
	 * As make-pot's parser (gettext/php-scanner's PhpNodeVisitor) reads it: a comment belongs to the node that starts at
	 * the token after it, so one before a `?`, `:`, `,` or `=>` belongs to none. The first gettext call after it then
	 * takes it, on that node's line or the line after the comment, and leaves none for a later call in the statement.
	 *
	 * @param string $code PHP.
	 * @return list<int>
	 */
	public static function strayed( string $code ): array {
		$tokens  = \PhpToken::tokenize( $code );
		$strayed = array();
		foreach ( $tokens as $at => $token ) {
			if ( $token->is( array( T_COMMENT, T_DOC_COMMENT ) ) && 1 === preg_match( '#^/[*/]\s*translators:#i', $token->text ) && ! self::reaches( $tokens, $at ) ) {
				$strayed[] = $token->line;
			}
		}
		return $strayed;
	}

	/**
	 * Whether the comment at a token reaches its string: a gettext call takes it, and no later call in the same
	 * expression, past one with no placeholder, is left with a placeholder and nothing said of it.
	 *
	 * @param list<\PhpToken> $tokens The code.
	 * @param int             $at     The comment.
	 */
	private static function reaches( array $tokens, int $at ): bool {
		$first = self::significant( $tokens, $at + 1 );
		if ( null === $first || $tokens[ $first ]->is( array( '?', ':', ',', ')', T_DOUBLE_ARROW ) ) ) {
			return false;
		}
		$ends  = $tokens[ $at ]->line + substr_count( $tokens[ $at ]->text, "\n" );
		$taken = null;
		$depth = 0;
		$count = count( $tokens );
		for ( $next = $first; $next < $count; $next++ ) {
			$depth += $tokens[ $next ]->is( array( '(', '[' ) ) ? 1 : ( $tokens[ $next ]->is( array( ')', ']' ) ) ? -1 : 0 );
			if ( $depth < 0 || ( 0 === $depth && $tokens[ $next ]->is( array( ';', ',' ) ) ) ) {
				break;
			}
			if ( ! $tokens[ $next ]->is( T_STRING ) || ! in_array( $tokens[ $next ]->text, self::GETTEXT, true ) ) {
				continue;
			}
			if ( null === $taken ) {
				$line  = $tokens[ $next ]->line;
				$taken = ( $line === $tokens[ $first ]->line || $line === $ends + 1 ) ? self::placeholder( $tokens, $next ) : null;
				if ( null === $taken ) {
					return false;
				}
			} elseif ( ! $taken && self::placeholder( $tokens, $next ) ) {
				return false;
			}
		}
		return null !== $taken;
	}

	/**
	 * The first token from a place on that is not space or a comment.
	 *
	 * @param list<\PhpToken> $tokens The code.
	 * @param int             $from   Where to start.
	 */
	private static function significant( array $tokens, int $from ): ?int {
		$count = count( $tokens );
		for ( $next = $from; $next < $count; $next++ ) {
			if ( ! $tokens[ $next ]->isIgnorable() ) {
				return $next;
			}
		}
		return null;
	}

	/**
	 * Whether a gettext call's own strings hold a placeholder.
	 *
	 * @param list<\PhpToken> $tokens The code.
	 * @param int             $call   The call's name.
	 */
	private static function placeholder( array $tokens, int $call ): bool {
		$depth = 0;
		$count = count( $tokens );
		for ( $next = $call + 1; $next < $count; $next++ ) {
			$depth += $tokens[ $next ]->is( '(' ) ? 1 : ( $tokens[ $next ]->is( ')' ) ? -1 : 0 );
			if ( 1 === $depth && $tokens[ $next ]->is( T_CONSTANT_ENCAPSED_STRING ) && 1 === preg_match( '/%(?:\d+\$)?[sdfu]/', $tokens[ $next ]->text ) ) {
				return true;
			}
			if ( 0 === $depth && $tokens[ $next ]->is( ')' ) ) {
				return false;
			}
		}
		return false;
	}

	public function test_every_translators_comment_reaches_its_string(): void {
		$strayed = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( SourceCode::files( $folder ) as $name ) {
				foreach ( self::strayed( (string) file_get_contents( SourceCode::path( $name ) ) ) as $line ) {
					$strayed[] = $name . ':' . $line;
				}
			}
		}
		self::assertSame( array(), $strayed, 'a translators: comment make-pot carries to no string' );
	}

	/**
	 * The shapes lanes K and H wrote, each refused, and the ones they were put right as, each taken.
	 *
	 * @return array<string, array{string, list<int>}>
	 */
	public static function shapes(): array {
		$domain = "'creative-skateboard-builder'";
		return array(
			'before the ? branch (lane K)'            => array( "<?php\n\$a = \$b\n\t/* translators: %s: x. */\n\t? sprintf( __( '%s', {$domain} ), \$c )\n\t: '';\n", array( 3 ) ),
			'before the : branch (lane K)'            => array( "<?php\n\$a = \$b\n\t? ''\n\t/* translators: %s: x. */\n\t: sprintf( __( '%s', {$domain} ), \$c );\n", array( 4 ) ),
			'before a ternary on one line (lane H)'   => array( "<?php\n/* translators: %s: x. */\nreturn '' === \$b ? __( 'b', {$domain} ) : sprintf( __( '%s', {$domain} ), \$b );\n", array( 2 ) ),
			'after the operator'                      => array( "<?php\n\$a = \$b\n\t? /* translators: %s: x. */ sprintf( __( '%s', {$domain} ), \$c )\n\t: /* translators: %s: y. */ sprintf( __( '%s', {$domain} ), \$c );\n", array() ),
			'the line before its statement'           => array( "<?php\n/* translators: %s: x. */\nreturn sprintf( __( '%s', {$domain} ), \$b );\n", array() ),
			'a nullsafe or coalesce on the way'       => array( "<?php\n/* translators: %s: x. */\n\$a = \$b?->c ?? sprintf( __( '%s', {$domain} ), \$b );\n", array() ),
		);
	}

	/**
	 * Each shape, read.
	 *
	 * @param string    $code    PHP.
	 * @param list<int> $strayed The lines refused.
	 */
	#[DataProvider( 'shapes' )]
	public function test_each_shape_is_read_as_make_pot_reads_it( string $code, array $strayed ): void {
		self::assertSame( $strayed, self::strayed( $code ) );
	}
}
