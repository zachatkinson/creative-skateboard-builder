<?php
/**
 * Which kit "Build a complete with this deck" opens, and with what.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\StartChoice;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSlotKits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the kit and part the button opens, the button a filter answered with, and each variation's own
 * address, from the kits and the product's IDs alone.
 */
#[CoversClass( StartChoice::class )]
final class StartChoiceTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_menu_order'] );
	}

	/**
	 * The decks a kit offers: 101 sold out, 102 and 103 in stock.
	 *
	 * @return array<string, list<Part>>
	 */
	private static function decks(): array {
		return array(
			SlotKey::DECK => array(
				Shop::priced( Builds::deck( '8.0', 101 ), 6000, false ),
				Shop::priced( Builds::deck( '8.25', 102 ), 6500 ),
				Shop::priced( Builds::deck( '8.5', 103 ), 7000 ),
			),
		);
	}

	private static function off(): Kit {
		return Kit::fromDocuments(
			KitDocuments::slots(),
			KitDocuments::rules(),
			KitDocuments::presets(),
			KitDocuments::assembly(),
			null,
			null,
			array(
				'schema_version' => Fields::VERSION,
				'start_button'   => false,
			)
		);
	}

	public function test_the_first_kit_in_order_that_takes_the_product_first_opens_its_first_part_in_stock_among_it_and_its_variations(): void {
		$kits = new InMemoryKits();
		$kits->add( 5, self::off(), self::decks() );
		$kits->add( 7, Shop::kit(), self::decks() );
		$kits->add( 8, Shop::kit(), self::decks() );
		$kits->add( 11, Shop::kit(), self::decks() );
		$kits->add( 12, Shop::kit(), array( SlotKey::DECK => array( Shop::priced( Builds::deck( '8.5', 103 ), 7000 ), Shop::priced( Builds::deck( '8.25', 102 ), 6500 ) ) ) );
		$kits->hidden                    = array( 7 );
		$kits->slotsOf[100]              = array( SlotKey::DECK );
		$kits->slotsOf[103]              = array( SlotKey::DECK );
		$GLOBALS['cbuild_test_menu_order'] = array(
			5  => 0,
			7  => 0,
			8  => 9,
			11 => 2,
			12 => 1,
		);
		self::assertSame(
			array(
				'kit'  => 12,
				'part' => 102,
				'slot' => SlotKey::DECK,
			),
			StartChoice::first( $kits, 100, array( 101, 102 ) ),
			'kit 5 starts nothing, 7 is hidden, 12 comes before 11 and 8, and 103 is neither the product nor a variation'
		);
		self::assertSame( 103, StartChoice::first( $kits, 103, array() )['part'] ?? null, 'the product itself' );
		self::assertNull( StartChoice::first( $kits, 100, array( 101 ) ), 'sold out' );
		self::assertNull( StartChoice::first( $kits, 200, array( 102 ) ), 'no kit takes the product in its first slot' );
	}

	public function test_a_kit_that_starts_only_in_another_slot_starts_nothing(): void {
		$kits = new InMemoryKits();
		$kits->add( 9, Shop::kit(), array( SlotKey::TRUCKS => array( Shop::priced( Builds::truck( '139' ), 5000 ) ) ) + self::decks() );
		$kits->slotsOf[100] = array( SlotKey::TRUCKS );
		self::assertNull( StartChoice::first( $kits, 100, array( 102 ) ) );
	}

	public function test_kits_that_answer_for_many_parts_are_asked_once_which_take_the_product(): void {
		$inner = new InMemoryKits();
		$inner->add( 9, Shop::kit(), self::decks() );
		$kits        = new InMemoryPartSlotKits( $inner );
		$kits->takes = array( '' );
		self::assertSame( 102, StartChoice::first( $kits, 100, array( 102 ) )['part'] ?? null, 'taken by its sources, with no slotsOf()' );
		$kits->takes = array();
		self::assertNull( StartChoice::first( $kits, 100, array( 102 ) ) );
	}

	public function test_the_button_a_filter_answered_with_is_read_back_with_its_kit_and_slot(): void {
		$kits = new InMemoryKits();
		$kits->add( 9, Shop::kit(), array() );
		$read   = $kits->kits[9]['kit'];
		$button = array(
			'kit'      => '9',
			'part'     => '1',
			'slot'     => SlotKey::TRUCKS,
			'text'     => ' <b>Build it</b> ',
			'hook'     => 'after',
			'priority' => '5',
		);
		$chosen = StartChoice::chosen( $button, $kits );
		self::assertSame( array( 9, $read, 'trucks', 1, 'Build it', 'after', 5 ), array( $chosen['kit'] ?? null, $chosen['read'] ?? null, $chosen['slot']->key ?? null, $chosen['part'] ?? null, $chosen['text'] ?? null, $chosen['hook'] ?? null, $chosen['priority'] ?? null ) );
		unset( $button['priority'], $button['slot'] );
		$chosen = StartChoice::chosen( $button, $kits );
		self::assertSame( array( SlotKey::DECK, 10 ), array( $chosen['slot']->key ?? null, $chosen['priority'] ?? null ), 'its first slot, at 10' );
		self::assertSame( SlotKey::DECK, StartChoice::chosen( array( 'slot' => 'tail' ) + $button, $kits )['slot']->key ?? null, 'a slot the kit lacks' );
		self::assertFalse( $chosen['alone'] ?? null, 'no deck-alone mode unless asked' );
		self::assertTrue( StartChoice::chosen( array( 'alone' => true ) + $button, $kits )['alone'] ?? null, 'deck-alone mode, as Add artwork to this board asks (#374)' );
		self::assertFalse( StartChoice::chosen( array( 'alone' => '1' ) + $button, $kits )['alone'] ?? null, 'only a true' );
		// From 1.13.0 the step it opens on, a slot of the kit's, or none (#373, D-3808).
		self::assertSame( '', StartChoice::chosen( $button, $kits )['step'] ?? null, 'no step said' );
		self::assertSame( SlotKey::DECK, StartChoice::chosen( array( 'step' => SlotKey::DECK ) + $button, $kits )['step'] ?? null );
		self::assertSame( '', StartChoice::chosen( array( 'step' => 'tail' ) + $button, $kits )['step'] ?? null, 'a step the kit lacks' );
	}

	public function test_a_button_with_no_kit_a_visitor_sees_no_part_no_words_or_no_hook_is_none(): void {
		$kits = new InMemoryKits();
		$kits->add( 9, Shop::kit(), array() );
		$kits->add( 0, Shop::kit(), array() );
		$kits->add( 4, Shop::kit(), array() );
		$kits->hidden = array( 4 );
		$button       = array(
			'kit'  => 9,
			'part' => 102,
			'text' => 'Build',
			'hook' => 'after',
		);
		self::assertNotNull( StartChoice::chosen( $button, $kits ) );
		self::assertNull( StartChoice::chosen( false, $kits ) );
		self::assertNull( StartChoice::chosen( array( 'kit' => 0 ) + $button, $kits ), 'no kit is asked for 0' );
		self::assertNull( StartChoice::chosen( array( 'kit' => 4 ) + $button, $kits ), 'hidden' );
		self::assertNull( StartChoice::chosen( array( 'kit' => 6 ) + $button, $kits ), 'gone' );
		self::assertNull( StartChoice::chosen( array( 'part' => 0 ) + $button, $kits ) );
		self::assertNull( StartChoice::chosen( array( 'text' => ' <i></i> ' ) + $button, $kits ) );
		self::assertNull( StartChoice::chosen( array( 'hook' => '' ) + $button, $kits ) );
	}

	public function test_each_variation_the_slot_offers_in_stock_has_its_own_address(): void {
		$kits = new InMemoryKits();
		$kits->add( 9, Shop::kit(), self::decks() );
		$read = $kits->kits[9]['kit'];
		$slot = $read->slots->all()[0];
		$base = 'https://shop.test/build/';
		self::assertSame(
			array( 102 => ( new BuildLink() )->pick( SlotKey::DECK, 102 )->address( $base, $read->slots ) ),
			StartChoice::variations( $kits, array( 101, 102 ), 9, $slot, $read, $base )
		);
		self::assertStringContainsString( '102', StartChoice::variations( $kits, array( 102 ), 9, $slot, $read, $base )[102] ?? '' );
		self::assertSame( array( 102, 103 ), array_keys( StartChoice::variations( $kits, array( 103, 102 ), 9, $slot, $read, $base ) ), 'each, in the slot\'s order' );
		// The step the filter names, as the simple deck's button gives it, byte for byte (the 1.13.0 whole read's F6-5).
		self::assertSame(
			array( 102 => ( new BuildLink() )->pick( SlotKey::DECK, 102 )->at( SlotKey::DECK )->address( $base, $read->slots ) ),
			StartChoice::variations( $kits, array( 102 ), 9, $slot, $read, $base, SlotKey::DECK )
		);
	}
}
