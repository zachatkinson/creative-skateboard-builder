<?php
/**
 * DeckThumbnail.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\DeckThumbnail;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's F2-14: a deck's height on its compact card is the stylesheet's, so the deck the store fetches
 * as the shopper points at a card is the size the card draws, as BoardSizesTest holds the board's sizes.
 */
#[CoversClass( DeckThumbnail::class )]
final class DeckThumbnailTest extends TestCase {

	private const STYLE = __DIR__ . '/../../../../assets/src/builder/style/';

	/**
	 * A rem in CSS pixels, at the browser's default size.
	 */
	private const REM = 16;

	public function test_a_decks_height_on_its_card_is_the_stylesheets(): void {
		$cards = (string) file_get_contents( self::STYLE . '_cards.scss' );
		self::assertSame( 1, preg_match( '/^\$-deck-block: (\d+(?:\.\d+)?)rem;$/m', $cards, $deck ), '_cards.scss no longer sets the deck\'s picture box so' );
		self::assertSame( DeckThumbnail::CARD_DECK, (int) round( self::REM * (float) $deck[1] ) );
	}
}
