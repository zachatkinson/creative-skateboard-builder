<?php
/**
 * The shipped French says one thing one way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 3 ) . '/tools/i18n-lib.php';

/**
 * Cowork's 1.7.0 review, F3 (#241): with the site in French, a review whose wheels sold out said so two ways on one
 * page, "n’est plus en stock. Choisissez une autre pièce." in the error summary and "est épuisée. Choisissez-en une
 * autre." in the review's row, where the English says "sold out" and "Choose another part" alike. Here every string
 * that says either says it in the one French wording (D-2006).
 */
final class FrenchWordingTest extends TestCase {

	/**
	 * Each English wording, with the one French wording it takes and the others it must not.
	 *
	 * @return iterable<string, array{string, string, list<string>}>
	 */
	public static function wordings(): iterable {
		yield 'sold out' => array( '/\bsold out\b/i', 'en rupture de stock', array( 'épuisé', 'plus en stock' ) );
		yield 'choose another part' => array( '/\bChoose another part\b/', 'Choisissez une autre pièce', array( 'Choisissez-en une autre' ) );
	}

	/**
	 * @param string       $english The English wording, as a pattern.
	 * @param string       $french  The French it takes.
	 * @param list<string> $others  The French it must not take.
	 */
	#[DataProvider( 'wordings' )]
	public function test_the_shipped_french_says_it_one_way( string $english, string $french, array $others ): void {
		$bad   = array();
		$found = 0;
		foreach ( cbuild_po_entries( dirname( __DIR__, 3 ) . '/languages/creative-skateboard-builder-fr_CA.po' ) as $entry ) {
			if ( 1 !== preg_match( $english, $entry['id'] ) ) {
				continue;
			}
			++$found;
			foreach ( $entry['strs'] as $str ) {
				$other = array_filter( $others, static fn( string $word ): bool => str_contains( $str, $word ) );
				if ( ! str_contains( $str, $french ) || array() !== $other ) {
					$bad[] = $entry['id'] . ' => ' . $str;
				}
			}
		}
		self::assertGreaterThan( 2, $found, 'the strings are read' );
		self::assertSame( array(), $bad );
	}
}
