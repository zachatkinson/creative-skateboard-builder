<?php
/**
 * The kinds of part, named once for the admin and the shopper (#448, D-4293).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Admin\SlotKinds;
use CreativeBranding\SkateboardBuilder\Admin\SlotName;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Words\SlotKindWords;
use PHPUnit\Framework\TestCase;

/**
 * In French the step's name stayed English on the shopper's side, "Étape 1 sur 6 : Deck", while the admin named the
 * kind "Planche" (#448): a kit keeps the labels it was made with, and the shopper read them as stored.
 */
final class SlotKindWordsTest extends TestCase {

	/** The context each name is translated in, as the French `.po` has it. */
	private const string CONTEXT = 'a kind of skateboard part, naming a kit slot and the builder step that fills it';

	protected function setUp(): void {
		$GLOBALS['cbuild_test_translated'] = array(
			self::CONTEXT => array(
				'Deck'      => 'Planche',
				'Trucks'    => 'Trucks',
				'Wheels'    => 'Roues',
				'Bearings'  => 'Roulements',
				'Grip tape' => 'Grip',
			),
		);
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_translated'], $GLOBALS['cbuild_test_filters'] );
	}

	public function test_each_kind_is_named_in_the_sites_language_in_its_context(): void {
		$names = SlotKindWords::names();
		self::assertSame( array( 'deck', 'trucks', 'wheels', 'risers', 'bearings', 'hardware', 'grip', 'spacers' ), array_keys( $names ) );
		self::assertSame( 'Planche', $names['deck'] );
		self::assertSame( 'Roues', $names['wheels'] );
		self::assertSame( 'Risers', $names['risers'] );
		self::assertSame( $names, SlotKinds::labels(), 'the admin asks the one home' );
	}

	public function test_a_label_left_as_the_plugins_default_is_said_as_its_kind(): void {
		self::assertSame( 'Planche', SlotKindWords::said( 'Deck', 'deck' ) );
		self::assertSame( 'Roulements', SlotKindWords::said( 'Bearings', 'bearings' ) );
		self::assertSame( 'Grip', SlotKindWords::said( 'Grip tape', 'grip' ) );
	}

	public function test_the_owners_own_label_is_kept(): void {
		self::assertSame( 'Board', SlotKindWords::said( 'Board', 'deck' ) );
		self::assertSame( 'deck', SlotKindWords::said( 'deck', 'deck' ) );
		// Another kind's default is the owner's word for this slot.
		self::assertSame( 'Deck', SlotKindWords::said( 'Deck', 'trucks' ) );
		self::assertSame( 'Deck', SlotKindWords::said( 'Deck', 'top' ) );
		self::assertSame( 'Deck', SlotKindWords::said( 'Deck', '' ) );
	}

	public function test_the_shopper_and_the_admin_say_the_same_name(): void {
		self::assertSame( 'Planche', OwnerWords::label( 'Deck', 'deck', 7 ) );
		self::assertSame( 'Planche', SlotName::of( 'Deck', 'deck' ) );
		self::assertSame( 'Board', OwnerWords::label( 'Board', 'deck', 7 ) );
		self::assertSame( 'wheels', SlotName::of( '', 'wheels' ) );
		// A translation plugin still answers last, given the name the shopper would read.
		$GLOBALS['cbuild_test_filters']['cbuild_slot_label'] = static fn( string $label, string $slot, int $kit ): string => $label . '|' . $slot . '|' . $kit;
		self::assertSame( 'Planche|deck|7', OwnerWords::label( 'Deck', 'deck', 7 ) );
	}
}
