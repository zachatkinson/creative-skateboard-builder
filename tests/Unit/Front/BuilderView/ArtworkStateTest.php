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
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use PHPUnit\Framework\TestCase;

/**
 * #375 (D-3804): once a deck that takes a graphic is picked, its card is the step's summary, with Choose a different
 * deck in its upload line, and the other cards and the shelf's tools give way. Choose a different deck is a link back
 * to the cards, which keeps the pick; the cards' form carries it, so a filter keeps them.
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
			'tail'    => array(
				array(
					'name'  => 'cbuild[_on]',
					'value' => 'deck',
				),
			),
			'options' => array(
				array(
					'id'        => 101,
					'checked'   => true,
					'graphic'   => $graphic,
					'input'     => 'cbuild-deck-101',
					'hasUpload' => false,
				),
				array(
					'id'      => 102,
					'checked' => false,
					'graphic' => 'takes',
					'input'   => 'cbuild-deck-102',
				),
			),
			'more'    => array(
				'shown' => true,
				'name'  => 'cbuild[_more]',
				'value' => '60',
				'text'  => 'Show 24 more',
				'count' => 'Showing 60 of 84',
				'added' => '',
			),
			'shelf'   => array(
				'width'   => array( 'shown' => true ),
				'search'  => array( 'shown' => true ),
				'chips'   => array( 'shown' => true ),
				'sort'    => array( 'shown' => true ),
				'soldOut' => array(
					'shown'   => true,
					'summary' => 'Show 36 sold out',
					'options' => array(),
				),
			),
		);
	}

	/**
	 * A step's cards outside the artwork state: each as it was, with no Choose and none away.
	 *
	 * @param array<string, mixed> $step The step's view.
	 * @return list<array<string, mixed>>
	 */
	private static function plain( array $step ): array {
		return array_map(
			static fn( array $card ): array => $card + array(
				'away'       => false,
				'hasChoose'  => false,
				'chooseUrl'  => '',
				'chooseText' => '',
				'uploadUrl'  => '#cbuild-graphic',
			),
			$step['options']
		);
	}

	/**
	 * A link's address, as the test reads it.
	 *
	 * @param BuildLink $link The link.
	 */
	private static function url( BuildLink $link ): string {
		return 'https://shop.test/kit/?' . http_build_query( array( BuildLink::PARAM => $link->query( Shop::kit()->slots ) ) );
	}

	public function test_a_picked_deck_that_takes_a_graphic_is_the_summary_and_the_rest_give_way(): void {
		$link = new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK, shelf: new ShelfQuery( '8.25in' ) );
		$step = ArtworkState::onto( self::step(), 0, $link, self::url( ... ) );
		self::assertTrue( $step['artwork'] );
		self::assertSame( 'cbuild-graphic-heading', $step['stage'], 'the editor holds the stage, so its title names it (F7-11, D-3970)' );
		self::assertSame( 'cbuild-picture-heading', ArtworkState::none()['stage'], 'else the picture\'s' );
		self::assertFalse( $step['away'], 'the cards\' list stays, the picked card in its place' );
		[ $picked, $other ] = $step['options'];
		self::assertTrue( $other['away'], 'another card gives way' );
		self::assertFalse( $picked['away'] );
		self::assertTrue( $picked['hasUpload'], 'the line the upload link kept' );
		self::assertTrue( $picked['hasChoose'], 'Choose in it' );
		self::assertSame( 'Choose a different deck', $picked['chooseText'] );
		self::assertStringContainsString( 'cbuild%5B_choose%5D=101', $picked['chooseUrl'] );
		self::assertStringContainsString( 'cbuild%5Bdeck%5D=101', $picked['chooseUrl'], 'the pick kept' );
		self::assertStringEndsWith( '#cbuild-deck-101', $picked['chooseUrl'], 'at the picked card' );
		foreach ( array( 'width', 'search', 'chips', 'sort' ) as $tool ) {
			self::assertFalse( $step['shelf'][ $tool ]['shown'], $tool . ' gives way' );
		}
		// #406: the count, Show more and Show sold out are the list's, so they give way with its cards.
		self::assertFalse( $step['more']['shown'], 'Show more gives way' );
		self::assertSame( '', $step['more']['count'], 'the count gives way' );
		self::assertSame( '', $step['more']['added'], 'and says nothing in the status region' );
		self::assertFalse( $step['shelf']['soldOut']['shown'], 'Show sold out gives way' );
		self::assertSame( self::step()['tail'], $step['tail'], 'the form asks no cards' );
	}

	public function test_choose_a_different_deck_shows_the_cards_and_its_form_keeps_asking_for_them(): void {
		$url = ArtworkState::onto( self::step(), 0, new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK ), self::url( ... ) )['options'][0]['chooseUrl'];
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $followed );
		self::assertIsArray( $followed['cbuild'] );
		$link = BuildLink::read( $followed['cbuild'] );
		self::assertSame( 101, $link->choose );
		self::assertSame( SlotKey::DECK, $link->step );
		$step = ArtworkState::onto( self::step(), $link->choose, $link, self::url( ... ) );
		self::assertFalse( $step['artwork'] );
		// #375's stage (D-3880): the editor is on the stage in the artwork state alone, so the picked deck's link to its
		// upload goes there, the cards no longer asked for, every pick kept, at the editor.
		$upload = array_column( $step['options'], 'uploadUrl' );
		self::assertCount( 2, $upload );
		self::assertSame( $upload[0], $upload[1], 'every card\'s, as the press keeps the line of the one picked' );
		self::assertStringStartsWith( 'https://shop.test/kit/?', $upload[0] );
		self::assertStringEndsWith( '#cbuild-graphic', $upload[0] );
		self::assertStringNotContainsString( '_choose', $upload[0], 'the cards no longer asked for' );
		self::assertStringContainsString( 'cbuild%5Bdeck%5D=101', $upload[0], 'the pick kept' );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=deck', $upload[0], 'on the deck step' );
		parse_str( (string) parse_url( $upload[0], PHP_URL_QUERY ), $artwork );
		self::assertIsArray( $artwork['cbuild'] );
		self::assertTrue( ArtworkState::onto( self::step(), BuildLink::read( $artwork['cbuild'] )->choose, BuildLink::read( $artwork['cbuild'] ), self::url( ... ) )['artwork'], 'followed, the artwork state' );
		self::assertSame(
			self::plain( self::step() ),
			array_map( static fn( array $card ): array => array_replace( $card, array( 'uploadUrl' => '#cbuild-graphic' ) ), $step['options'] ),
			'every card, as it was, saying it has no Choose'
		);
		self::assertTrue( $step['shelf']['width']['shown'] );
		self::assertSame( self::step()['more'], $step['more'], 'the count and Show more are back with the cards (#406)' );
		self::assertTrue( $step['shelf']['soldOut']['shown'], 'and Show sold out' );
		self::assertSame(
			array(
				'name'  => 'cbuild[_choose]',
				'value' => '101',
			),
			$step['tail'][1],
			'the cards\' form asks for them again, so a filter keeps them'
		);
		self::assertSame( 0, $link->at( SlotKey::TRUCKS )->choose, 'a link made from it leaves it behind' );
		self::assertSame( '101', $link->query( Shop::kit()->slots )[ ArtworkState::KEY ], 'the address says the deck\'s ID' );
	}

	public function test_choose_a_different_deck_keeps_deck_alone_mode(): void {
		$url = ArtworkState::onto( self::step(), 0, new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK, alone: true ), self::url( ... ) )['options'][0]['chooseUrl'];
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $followed );
		self::assertIsArray( $followed['cbuild'] );
		self::assertTrue( BuildLink::read( $followed['cbuild'] )->alone, 'the deck page\'s mode kept (#374)' );
	}

	public function test_no_state_for_a_deck_that_takes_none(): void {
		$link = new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK );
		$step = ArtworkState::onto( self::step( '' ), 0, $link, self::url( ... ) );
		self::assertFalse( $step['artwork'] );
		self::assertSame( self::plain( self::step( '' ) ), $step['options'], 'each card says it has no Choose, so none keeps a last view\'s' );
		self::assertFalse( ArtworkState::none()['away'] );
		self::assertTrue( ArtworkState::away( array( 'shelf' => array( 'width' => array( 'asking' => true ) ) ) )['away'], 'the width asked keeps the cards away, as before' );
	}
}
