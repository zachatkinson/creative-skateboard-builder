<?php
/**
 * The deck step's artwork state (#375).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtworkState;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use PHPUnit\Framework\TestCase;

/**
 * #375: once a deck that takes a graphic is picked, the step shows it as a summary with Choose a different deck, and
 * the cards and the shelf's tools give way. Choose a different deck is a link back to the cards, which keeps the pick.
 */
final class ArtworkStateTest extends TestCase {

	/**
	 * A deck step's view with two cards, the first picked.
	 *
	 * @param string $graphic The picked card's graphic flag: empty for a deck that takes none.
	 * @return array<string, mixed>
	 */
	private static function step( string $graphic = 'takes' ): array {
		return ArtworkState::none() + array(
			'slot'    => SlotKey::DECK,
			'options' => array(
				array(
					'name'    => 'Hard Hat',
					'price'   => '$64.00',
					'checked' => true,
					'graphic' => $graphic,
					'input'   => 'cbuild-deck-101',
				),
				array(
					'name'    => 'Ponies',
					'price'   => '$58.00',
					'checked' => false,
					'graphic' => 'takes',
					'input'   => 'cbuild-deck-102',
				),
			),
			'shelf'   => array(
				'width'  => array(
					'shown'  => true,
					'chosen' => '8.25″',
				),
				'search' => array( 'shown' => true ),
				'chips'  => array( 'shown' => true ),
				'sort'   => array( 'shown' => true ),
			),
		);
	}

	/**
	 * A link's address, as the test reads it.
	 *
	 * @param BuildLink $link The link.
	 */
	private static function url( BuildLink $link ): string {
		return 'https://shop.test/kit/?' . http_build_query( array( BuildLink::PARAM => $link->query( \CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop::kit()->slots ) ) );
	}

	public function test_a_picked_deck_that_takes_a_graphic_is_a_summary_and_the_cards_give_way(): void {
		$link = new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK, shelf: new ShelfQuery( '8.25in' ) );
		$step = ArtworkState::onto( self::step(), false, $link, self::url( ... ) );
		self::assertTrue( $step['artwork'] );
		self::assertTrue( $step['away'], 'the cards are not drawn' );
		self::assertSame( 'Hard Hat', $step['deck']['name'] );
		self::assertSame( '8.25″, $64.00', $step['deck']['text'] );
		self::assertSame( 'Choose a different deck', $step['deck']['choose'] );
		self::assertStringContainsString( 'cbuild%5B_choose%5D=1', $step['deck']['url'] );
		self::assertStringContainsString( 'cbuild%5Bdeck%5D=101', $step['deck']['url'], 'the pick kept' );
		self::assertStringEndsWith( '#cbuild-deck-101', $step['deck']['url'], 'at the picked card' );
		foreach ( array( 'width', 'search', 'chips', 'sort' ) as $tool ) {
			self::assertFalse( $step['shelf'][ $tool ]['shown'], $tool . ' gives way' );
		}
	}

	public function test_choose_a_different_deck_shows_the_cards_with_the_pick(): void {
		parse_str( (string) parse_url( ArtworkState::onto( self::step(), false, new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK ), self::url( ... ) )['deck']['url'], PHP_URL_QUERY ), $followed );
		self::assertIsArray( $followed['cbuild'] );
		$link = BuildLink::read( $followed['cbuild'] );
		self::assertTrue( $link->choose );
		self::assertSame( SlotKey::DECK, $link->step );
		$step = ArtworkState::onto( self::step(), $link->choose, $link, self::url( ... ) );
		self::assertFalse( $step['artwork'] );
		self::assertFalse( $step['away'] );
		self::assertTrue( $step['shelf']['width']['shown'] );
		self::assertFalse( $link->at( SlotKey::TRUCKS )->choose, 'a link made from it leaves it behind' );
	}

	public function test_no_state_without_the_editor_or_for_a_deck_that_takes_none(): void {
		$link = new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK );
		self::assertFalse( ArtworkState::onto( self::step( '' ), false, $link, self::url( ... ) )['artwork'], 'a deck that takes none' );
		self::assertFalse( ArtworkState::none()['away'] );
		self::assertTrue( ArtworkState::away( array( 'shelf' => array( 'width' => array( 'asking' => true ) ) ) )['away'], 'the width asked keeps the cards away, as before' );
		$unsized                             = self::step();
		$unsized['shelf']['width']['chosen'] = '';
		self::assertSame( '$64.00', ArtworkState::onto( $unsized, false, $link, self::url( ... ) )['deck']['text'], 'no width, the price alone' );
	}
}
