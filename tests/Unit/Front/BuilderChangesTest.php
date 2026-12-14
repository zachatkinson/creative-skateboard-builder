<?php
/**
 * The builder's change panel and its swaps.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Front\ShippingWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Port\PartRanks;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\BuildSwaps;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeShippingZones;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;

/**
 * Spec, How it fits: a change that breaks a later pick is a panel with Use these and Undo, and each swap a link with its
 * undo (from BuilderTest, split by job, D-3466).
 */
final class BuilderChangesTest extends BuilderTestCase {

	public function test_a_change_that_breaks_a_later_pick_is_a_panel_with_use_these_and_undo(): void {
		$was  = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301 );
		$now  = array( SlotKey::DECK => 103 ) + $was;
		$view = $this->show( new BuildLink( $now, $was, SlotKey::TRUCKS ) )['view'];

		self::assertTrue( $view['isChanges'] );
		self::assertFalse( $view['isStep'] );
		self::assertFalse( $view['isReview'] );
		self::assertSame( '1 part no longer fits.', $view['status'] );
		$changes = $view['changes'];
		self::assertSame( 'This change affects parts you chose', $changes['heading'] );
		self::assertTrue( $changes['hasKept'] );
		self::assertSame( array( array( 'text' => 'Wheels: Part 301' ) ), $changes['kept'] );
		self::assertSame( 'trucks', $changes['items'][0]['key'] );
		self::assertSame( 'Trucks: Part 139 no longer fits.', $changes['items'][0]['text'] );
		self::assertSame( 'The trucks are made for decks from 7.8″ to 8.2″ wide. The deck is 8.5″.', $changes['items'][0]['reasons'][0]['text'] );
		self::assertSame( 'Closest fit: Part 149', $changes['items'][0]['closest'] );
		self::assertSame( self::fields( array( 'deck' => '103', 'trucks' => '149', 'wheels' => '301', 'step' => 'trucks' ) ), $changes['use']['fields'], 'A button in a GET form, as every change of state is (spec: SEO and sharing).' );
		self::assertSame( 'Use these', $changes['use']['text'] );
		self::assertSame( self::fields( array( 'deck' => '101', 'trucks' => '139', 'wheels' => '301', 'step' => 'deck' ) ), $changes['undo']['fields'], 'Undo goes back to the step that changed.' );
		self::assertSame( 'Undo', $changes['undo']['text'] );
		self::assertSame( self::url( array( 'deck' => '103', 'trucks' => '139', 'wheels' => '301', 'step' => 'trucks', '_was' => array( 'deck' => '101', 'trucks' => '139', 'wheels' => '301' ) ) ), $view['url'], 'The address keeps what the picks were while the change is explained.' );
	}

	public function test_a_line_of_more_than_one_says_how_many(): void {
		$slots                     = KitDocuments::slots();
		$slots['slots'][6]['units'] = 2;
		$this->kits->add( self::KIT, KitDocuments::kit( $slots ), Shop::parts() );
		$rows = $this->show( new BuildLink( self::STREET ) )['view']['summary']['rows'];

		self::assertSame( 'grip', $rows[5]['key'] );
		self::assertSame( '× 2', $rows[5]['count'] );
		self::assertSame( '', $rows[4]['count'] );
	}

	public function test_use_these_keeps_assembly_and_the_preset_and_drops_the_picks_before(): void {
		$was  = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139 );
		$now  = array( SlotKey::DECK => 103 ) + $was;
		$link = new BuildLink( $now, $was, SlotKey::TRUCKS, false, 2 );
		self::assertSame( self::fields( array( 'deck' => '103', 'trucks' => '149', 'step' => 'trucks', 'assembly' => '0', 'preset' => '2' ) ), $this->show( $link )['view']['changes']['use']['fields'] );
	}

	public function test_with_no_change_the_panel_has_nowhere_to_go(): void {
		$changes = $this->show( new BuildLink( array( SlotKey::DECK => 101 ) ) )['view']['changes'];
		self::assertFalse( $changes['hasKept'] );
		self::assertSame( array(), $changes['items'] );
		self::assertSame( array(), $changes['use']['fields'] );
		self::assertSame( array(), $changes['undo']['fields'] );
	}

	/**
	 * The builder with smart swaps, and no part ranked.
	 */
	private function swapping(): Builder {
		$ranks = new class() implements PartRanks {
			public function of( Part ...$parts ): array {
				return array();
			}
		};
		return new Builder(
			new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ),
			( new StateAnswer( new InMemoryPartCards(), new FakeMoney(), new Delivery( $this->kits, new FakeShippingZones(), new ShippingWords( new FakeMoney() ) ), new PageRenderer() ) )->withSwaps( new BuildSwaps( $ranks, new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) ),
			new BuilderView()
		);
	}

	/**
	 * A link as the page reads it from an address.
	 *
	 * @param string $url The address.
	 */
	private static function followed( string $url ): BuildLink {
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
		return BuildLink::read( $query['cbuild'] ?? null );
	}

	/**
	 * A complete of the shop's parts that fits: an 8.5 deck on 149s with 54 mm wheels.
	 */
	private const array COMPLETE = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	// Issue #135 (D-397): each swap is a link, so it works without the script, to the build with the swap in place at
	// the same step, carrying the picks before it; the swap's notice says what it swapped and holds Undo, a link back.
	public function test_each_swap_is_a_link_to_the_build_swapped_and_its_notice_undoes_it_until_the_next_move(): void {
		$view = $this->swapping()->show( self::KIT, new BuildLink( self::COMPLETE, null, State::REVIEW ), self::BASE )['view'] ?? array();
		$undo = array_map( 'strval', self::COMPLETE );
		self::assertSame(
			array(
				'shown' => true,
				'id'    => 'cbuild-swap-board',
				'url'   => self::url( array_replace( $undo, array( SlotKey::WHEELS => '301' ) ) + array( 'step' => 'review', '_undo' => $undo ) ),
				'text'  => 'Same board for $2.00 less',
			),
			$view['board']
		);
		$rows = array_column( $view['review']['items'], null, 'key' );
		self::assertSame( array( 'For less: Part 301, $2.00 less' ), array_column( $rows[ SlotKey::WHEELS ]['swaps'], 'text' ) );
		self::assertSame( array( 'cbuild-swap-wheels-less' ), array_column( $rows[ SlotKey::WHEELS ]['swaps'], 'id' ) );
		self::assertSame( array( 'Step up: Part 602, $0.50 more' ), array_column( $rows[ SlotKey::HARDWARE ]['swaps'], 'text' ) );
		self::assertSame( array( true, false ), array( $rows[ SlotKey::WHEELS ]['hasSwaps'], $rows[ SlotKey::DECK ]['hasSwaps'] ), 'the deck is never swapped' );
		self::assertFalse( $view['swapped']['shown'] );

		// The board pressed: the build with the wheels for less, said, with Undo back to the build before.
		$swapped = $this->swapping()->show( self::KIT, self::followed( $view['board']['url'] ), self::BASE )['view'] ?? array();
		self::assertSame( 'Part 301', array_column( $swapped['review']['items'], 'name', 'key' )[ SlotKey::WHEELS ] );
		self::assertTrue( $swapped['swapped']['shown'] );
		self::assertSame( 'Swapped: wheels.', $swapped['swapped']['text'] );
		// Focus goes to the notice, which a screen reader reads: the polite status says the build and its total alone, so
		// the swap is not heard twice (the auditor's 1.3.0 should-fix 3).
		self::assertStringNotContainsString( 'Swapped', $swapped['status'], 'the status does not say the swap the focused notice says' );
		self::assertStringContainsString( 'Part 301', $swapped['status'], 'the status says the build' );
		self::assertSame( self::url( array_map( 'strval', self::COMPLETE ) + array( 'step' => 'review' ) ), $swapped['swapped']['undo']['url'], 'Undo: the picks before, and nothing to undo after it' );
		self::assertSame( 'Undo swap', $swapped['swapped']['undo']['text'] );
		self::assertFalse( $swapped['board']['shown'], 'nothing left for less on the board' );

		// The next move leaves the Undo behind.
		$moved = $this->swapping()->show( self::KIT, self::followed( $swapped['url'] )->at( SlotKey::TRUCKS ), self::BASE )['view'] ?? array();
		self::assertFalse( $moved['swapped']['shown'] );

		// On a step: the picked card alone has the pick's swaps, the plain cards none.
		$step  = $this->swapping()->show( self::KIT, new BuildLink( self::COMPLETE, null, SlotKey::WHEELS ), self::BASE )['view'] ?? array();
		$cards = array_column( $step['step']['options'], null, 'id' );
		self::assertSame( array( 'For less: Part 301, $2.00 less' ), array_column( $cards[302]['swaps'], 'text' ) );
		self::assertSame( self::url( array_replace( $undo, array( SlotKey::WHEELS => '301' ) ) + array( 'step' => SlotKey::WHEELS, '_undo' => $undo ) ), $cards[302]['swaps'][0]['url'], 'at the same step' );
		self::assertSame( array( false, false ), array( $cards[301]['hasSwaps'], $cards[303]['hasSwaps'] ) );
		self::assertSame( array(), $cards[301]['swaps'] );
		self::assertSame( array(), array_column( $step['review']['items'], null, 'key' )[ SlotKey::WHEELS ]['swaps'], 'the hidden review draws none, so no control is drawn twice' );
	}

	// D-397: a smart swap's Undo stays with the build it made until the next move, and a change that breaks a later
	// pick is a move: its panel's address holds no Undo.
	public function test_a_change_that_breaks_a_later_pick_leaves_a_swaps_undo_behind(): void {
		$was  = array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 301 );
		$now  = array( SlotKey::DECK => 103 ) + $was;
		$undo = array( SlotKey::WHEELS => 302 );
		$view = $this->show( new BuildLink( $now, $was, SlotKey::TRUCKS, undo: $undo ) )['view'];
		self::assertTrue( $view['isChanges'] );
		self::assertStringNotContainsString( '_undo', urldecode( $view['url'] ) );
		self::assertStringContainsString( '_undo', urldecode( $this->show( new BuildLink( $was, null, SlotKey::TRUCKS, undo: $undo ) )['view']['url'] ), 'with no change it stays' );
	}
}
