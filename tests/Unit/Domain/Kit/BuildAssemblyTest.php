<?php
/**
 * BuildAssembly.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildAssembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\TestCase;

/**
 * Walkthrough D-4 (D-2771, D-2825): a deck sold alone has nothing to assemble. A kit of the deck alone, or with the deck
 * required and the rest optional, offers and charges assembly only once a part besides the deck is in the build; a kit
 * that requires more than the deck is a complete board, assembled as before.
 */
final class BuildAssemblyTest extends TestCase {

	/**
	 * A kit of these slots, each `key => required`, its assembly on by default and left to the shopper.
	 *
	 * @param array<string, bool> $slots The slots.
	 */
	private static function kit( array $slots, string $choice = 'shopper' ): Kit {
		$listed = array();
		foreach ( $slots as $key => $required ) {
			$listed[] = array(
				'key'      => $key,
				'label'    => ucfirst( $key ),
				'required' => $required,
				'units'    => 1,
			);
		}
		return Kit::fromDocuments(
			array(
				'schema_version' => 1,
				'slots'          => $listed,
			),
			KitDocuments::rules(),
			array(
				'schema_version' => 1,
				'presets'        => array(),
			),
			array( 'default_on' => true ) + KitDocuments::assembly(),
			null,
			null,
			array(
				'schema_version' => 1,
				'assembly'       => $choice,
			)
		);
	}

	public function test_a_deck_alone_has_nothing_to_assemble(): void {
		$kit = self::kit( array( 'deck' => true ) );
		self::assertFalse( BuildAssembly::needed( $kit, array( 'deck' => 1 ) ) );
		self::assertFalse( BuildAssembly::needed( $kit, array() ) );
		self::assertFalse( BuildAssembly::of( $kit, true, array( 'deck' => 1 ) ), 'asked for, it is still not charged' );
		self::assertSame( AssemblyChoice::Never, BuildAssembly::rule( $kit, array( 'deck' => 1 ) ), 'so no line offers or says it' );
		self::assertFalse( BuildAssembly::of( self::kit( array( 'deck' => true ), 'always' ), null, array( 'deck' => 1 ) ), 'not even where the kit says always' );
	}

	public function test_a_deck_led_kit_assembles_once_a_part_besides_the_deck_is_in_the_build(): void {
		$kit = self::kit(
			array(
				'deck'   => true,
				'trucks' => false,
				'wheels' => false,
			)
		);
		self::assertFalse( BuildAssembly::needed( $kit, array( 'deck' => 1 ) ), 'the deck alone' );
		self::assertFalse( BuildAssembly::of( $kit, null, array( 'deck' => 1 ) ) );
		self::assertTrue( BuildAssembly::needed( $kit, array( 'deck' => 1, 'trucks' => 1 ) ), 'something to put on it' );
		self::assertTrue( BuildAssembly::of( $kit, null, array( 'deck' => 1, 'trucks' => 1 ) ), 'and then as the kit decides' );
		self::assertFalse( BuildAssembly::of( $kit, false, array( 'deck' => 1, 'trucks' => 1 ) ), 'which the shopper may turn off' );
		self::assertSame( AssemblyChoice::Shopper, BuildAssembly::rule( $kit, array( 'deck' => 1, 'wheels' => 1 ) ) );
	}

	public function test_a_complete_board_kit_assembles_as_before_whatever_is_picked(): void {
		$kit = Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), KitDocuments::presets(), array( 'default_on' => true ) + KitDocuments::assembly() );
		self::assertTrue( BuildAssembly::needed( $kit, array() ), 'a part besides the deck is required' );
		self::assertTrue( BuildAssembly::needed( $kit, array( 'deck' => 1 ) ) );
		self::assertTrue( BuildAssembly::of( $kit, null, array( 'deck' => 1 ) ) );
		self::assertSame( $kit->settings->assembly, BuildAssembly::rule( $kit, array() ) );
	}

	public function test_a_slot_asked_with_no_part_fills_nothing(): void {
		self::assertSame( array( 'deck' => 103, 'wheels' => 301 ), BuildAssembly::filled( array( 'deck' => 103, 'trucks' => 0, 'wheels' => 301 ) ) );
		self::assertSame( array( 'deck' => 1 ), BuildAssembly::filled( array( 'deck' => 1, 'trucks' => -1 ) ), 'nor one below it' );
		self::assertSame( array(), BuildAssembly::filled( array() ) );
		$kit = self::kit(
			array(
				'deck'   => true,
				'trucks' => false,
			)
		);
		self::assertFalse( BuildAssembly::needed( $kit, BuildAssembly::filled( array( 'deck' => 103, 'trucks' => 0 ) ) ), 'so trucks asked with none are not a part to put on' );
	}
}
