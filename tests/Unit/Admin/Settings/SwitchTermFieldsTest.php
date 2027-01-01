<?php
/**
 * The shop's defaults for the kits' switches, as the settings screen's terms.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\SwitchTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TermField;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use PHPUnit\Framework\TestCase;

/**
 * D-2492: the Kit features card names each switch as the kit's Build tab does, On or Off, the board's view one of its
 * views, and its shut card says how many are on.
 */
final class SwitchTermFieldsTest extends TestCase {

	public function test_each_switch_is_a_choice_named_as_the_build_tab_names_it(): void {
		$described = SwitchTermFields::described();
		self::assertSame( array_map( static fn( string $key ): string => 'switch_' . $key, ShopSwitches::SWITCHES ), array_keys( $described ) );
		self::assertSame( SwitchTermFields::names(), array_keys( $described ) );
		self::assertSame(
			array( 'Show "Build a complete with this deck" on its parts\' pages', 'Offer smart swaps', 'Help me choose', 'Ready-build picks on cards', 'Ratings on cards', 'Board view', 'Trick buttons', 'Close up', 'See it at real size', 'Save build', 'Link to this build', 'Your own graphic' ),
			array_column( $described, 'label' )
		);
		self::assertSame( array_fill( 0, 12, 'select' ), array_column( $described, 'type' ) );
		self::assertSame( array( '1' => 'On', '0' => 'Off' ), $described['switch_guide']['options'] ?? null );
		self::assertSame( array( '2d', '3d', 'both' ), array_keys( $described['switch_board_view']['options'] ?? array() ) );
		self::assertSame( 'radio', TermField::of( 'switch_guide', Terms::described()[ 'switch_guide' ], '0' )->toArray()['control'] ?? null, 'a choice of the page\'s as radio buttons (D-870)' );
	}

	public function test_each_is_shown_as_its_field_holds_it(): void {
		$shown = SwitchTermFields::shown( ShopSwitches::read( array( 'switch_defaults' => array( 'guide' => false, 'board_view' => '3d' ) ) ) );
		self::assertSame( array( '1', '0', '3d', '1' ), array( $shown['switch_picks'], $shown['switch_guide'], $shown['switch_board_view'], $shown['switch_own_graphic'] ) );
		self::assertCount( 12, $shown );
	}

	public function test_the_shut_card_says_how_many_are_on(): void {
		self::assertSame( '11 of 11 features are on', SwitchTermFields::summary( SwitchTermFields::shown( ShopSwitches::read( null ) ) ) );
		self::assertSame( '9 of 11 features are on', SwitchTermFields::summary( array( 'switch_guide' => '0', 'switch_ar' => '0', 'switch_board_view' => '2d' ) ), 'the board\'s view is not counted, a switch not shown is on' );
	}

	// The 1.10.0 audit's UX-7: the plural followed how many features there are, so French said "1 fonctions" (D-2920).
	public function test_the_summary_s_plural_follows_how_many_are_on(): void {
		$off = array_fill_keys( array_diff( SwitchTermFields::names(), array( 'switch_guide', 'switch_board_view' ) ), '0' );
		self::assertSame( '1 of 11 features is on', SwitchTermFields::summary( $off ) );
		self::assertSame( '0 of 11 features are on', SwitchTermFields::summary( $off + array( 'switch_guide' => '0' ) ) );
	}
}
