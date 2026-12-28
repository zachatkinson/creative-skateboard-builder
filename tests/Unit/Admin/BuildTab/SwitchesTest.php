<?php
/**
 * The Build tab's switches for what the builder shows.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Switches;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ThreeCard;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Tests\Support\FormFields;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S13-3: the switches under mutation testing. Every optional feature has a box, on unless the kit
 * says off (memory: feature switches per kit); the board's view is a choice of three (D-690); the trick buttons, where
 * the 3D view opens and See it at real size are the 3D view card's from 1.8.0 (ThreeCardTest, D-1904).
 */
final class SwitchesTest extends TestCase {

	/**
	 * The form's fields as the script reads them, by ID.
	 *
	 * @param array<string, mixed> $settings The kit's settings.
	 * @return array<string, array<string, mixed>>
	 */
	private static function form( array $settings ): array {
		return FormFields::byId( Switches::form( $settings ) );
	}

	public function test_the_ids_are_the_forms_in_its_order(): void {
		self::assertSame( Switches::ids(), array_keys( self::form( array() ) ) );
		self::assertSame( array( 'guide', 'picks', 'ratings', 'board_view', 'save_build', 'build_link', 'own_graphic' ), Switches::ids(), 'the 3D view\'s are ThreeCard\'s from 1.8.0 (D-1904)' );
	}

	public function test_each_switch_is_named_by_what_it_shows(): void {
		self::assertSame(
			array( 'Help me choose', 'Ready-build picks on cards', 'Ratings on cards', 'Trick buttons', 'Save build', 'Link to this build', 'Your own graphic', 'Board view', 'See it at real size' ),
			array_map( array( Switches::class, 'label' ), array( 'guide', 'picks', 'ratings', 'tricks', 'save_build', 'build_link', 'own_graphic', 'board_view', 'ar' ) )
		);
	}

	public function test_the_board_view_is_read_from_the_kit_or_from_its_old_3d_box(): void {
		self::assertSame( BoardView::Flat, Switches::board( array() ) );
		self::assertSame( BoardView::Both, Switches::board( array( 'board_view' => 'both' ) ) );
		self::assertSame( BoardView::Solid, Switches::board( array( 'board_view' => '3d' ) ) );
		self::assertSame( BoardView::read( null, true ), Switches::board( array( 'view_3d' => true ) ), 'a kit saved before 1.5.0' );
		self::assertSame( BoardView::Flat, Switches::board( array( 'view_3d' => 'yes' ) ), 'a box that is not a yes or no says nothing' );
		self::assertSame( BoardView::Flat, Switches::board( array( 'board_view' => 3 ) ) );
		self::assertSame( BoardView::read( null, true ), Switches::board( array( 'board_view' => 'none', 'view_3d' => true ) ), 'a view that is none of the three says nothing' );
	}

	public function test_each_switch_is_on_unless_the_kit_says_off(): void {
		$fields = self::form(
			array(
				'picks'      => false,
				'ratings'    => true,
				'save_build' => 0,
			)
		);
		self::assertSame( '1', $fields['guide']['value'] );
		self::assertSame( '0', $fields['picks']['value'] );
		self::assertSame( '1', $fields['ratings']['value'] );
		self::assertSame( '1', $fields['save_build']['value'], 'only false is off' );
		foreach ( array( 'guide', 'picks', 'ratings', 'save_build', 'build_link' ) as $key ) {
			self::assertSame( 'cbuild_kit[settings][' . $key . ']', $fields[ $key ]['name'], $key );
			self::assertSame( Switches::label( $key ), $fields[ $key ]['label'], $key );
			self::assertSame( 'text', $fields[ $key ]['type'], $key . ': from 1.10.0 the shop\'s default or the kit\'s own (D-2492)' );
			self::assertSame( 'select', $fields[ $key ]['control'] ?? null, $key );
			self::assertSame( array( 'shop', '1', '0' ), array_column( (array) ( $fields[ $key ]['elements'] ?? array() ), 'value' ), $key );
			self::assertSame( array( 'Shop default (On)', 'On', 'Off' ), array_column( (array) ( $fields[ $key ]['elements'] ?? array() ), 'label' ), $key );
			self::assertSame( 'cbuild-kit-settings-' . $key, $fields[ $key ]['at'], $key );
			self::assertNotSame( '', $fields[ $key ]['description'] ?? '', $key );
		}
		self::assertSame(
			array(
				'A few optional questions at the builder\'s start that lead to suggested builds.',
				'A card whose part a suggested build uses says which, such as "Picked for Street".',
				'A card whose part has reviews shows its star and score, while WooCommerce\'s star ratings are on.',
				'At the review, saves the build to the shopper\'s My builds, or offers a way to sign in. Off, builds saved before stay.',
				'At the review, the build\'s link with Copy link, to share it. Off, a link shared before still opens, and the QR code opens the builder.',
			),
			array_map( static fn( string $key ): mixed => $fields[ $key ]['description'], array( 'guide', 'picks', 'ratings', 'save_build', 'build_link' ) )
		);
	}

	public function test_your_own_graphic_is_off_unless_the_kit_turned_it_on(): void {
		self::assertSame( '0', self::form( array() )['own_graphic']['value'], 'a kit\'s own, off where it says nothing, unlike the others (D-2076)' );
		self::assertSame( '0', self::form( array( 'own_graphic' => 1 ) )['own_graphic']['value'], 'only true is on' );
		self::assertSame( '1', self::form( array( 'own_graphic' => true ) )['own_graphic']['value'] );
		self::assertSame( 'shop', self::form( array( 'shop_switches' => array( 'own_graphic' ), 'own_graphic' => true ) )['own_graphic']['value'], 'a kit that follows the shop (D-2492)' );
		self::assertSame( 'A deck that takes one lets the shopper upload an image of their own, printed on the deck once they confirm its proof.', self::form( array() )['own_graphic']['description'], 'from 1.10.0 a build with one is ordered (the walkthrough\'s D-5, D-2820)' );
		self::assertSame( '1', self::form( array() )['guide']['value'], 'the others stay on by default' );
	}

	public function test_the_board_view_is_three_radios_and_no_switch_here_waits_for_it(): void {
		$fields = self::form( array( 'board_view' => 'both' ) );
		$board  = $fields['board_view'];
		self::assertSame( 'cbuild_kit[settings][board_view]', $board['name'] );
		self::assertSame( 'Board view', $board['label'] );
		self::assertSame( 'radio', $board['control'] ?? null );
		self::assertSame( 'both', $board['value'] );
		self::assertSame( 'cbuild-kit-settings-board_view', $board['at'] );
		self::assertSame( array( 'shop', '2d', '3d', 'both' ), array_column( (array) ( $board['elements'] ?? array() ), 'value' ) );
		self::assertSame( array( 'Shop default (Both: the 2D picture with View in 3D)', '2D picture', '3D view: the board opens in 3D', 'Both: the 2D picture with View in 3D' ), array_column( (array) ( $board['elements'] ?? array() ), 'label' ) );
		self::assertStringStartsWith( 'The 3D view is drawn from the parts\' sizes', (string) ( $board['description'] ?? '' ) );
		self::assertSame( '2d', self::form( array() )['board_view']['value'] );

		foreach ( Switches::ids() as $key ) {
			// From 1.11.0 each waits only for Use the shop's defaults to be unticked (#347, D-3270).
			self::assertSame( array( 'follow_shop' => array( 'false' ) ), $fields[ $key ]['visibleWhen'] ?? null, $key );
		}
	}

	public function test_the_form_with_no_script_draws_each_switch_and_the_board_view(): void {
		$flat = ( new Switches( new Fields() ) )->groups( array( 'save_build' => false ) );
		self::assertSame(
			array(
				'cbuild-kit-settings-guide',
				'cbuild-kit-settings-picks',
				'cbuild-kit-settings-ratings',
				'cbuild-kit-settings-board_view',
				'cbuild-kit-settings-save_build',
				'cbuild-kit-settings-build_link',
				'cbuild-kit-settings-own_graphic',
			),
			array_column( $flat, 'id' )
		);
		self::assertSame(
			array( 'cbuild_kit[settings][guide]', 'cbuild_kit[settings][picks]', 'cbuild_kit[settings][ratings]', 'cbuild_kit[settings][board_view]', 'cbuild_kit[settings][save_build]', 'cbuild_kit[settings][build_link]', 'cbuild_kit[settings][own_graphic]' ),
			array_column( $flat, 'name' )
		);
		self::assertSame( array_fill( 0, 7, 'select' ), array_column( $flat, 'type' ), 'from 1.10.0 each the shop\'s default or the kit\'s own, a list that always sends one (D-2492)' );
		self::assertSame( array( '1', '1', '1', '2d', '0', '1', '0' ), array_column( $flat, 'value' ), 'Your own graphic is off where the kit says nothing (D-2076)' );
		self::assertSame( array(), array_column( $flat, 'hidden' ), 'none waits for the 3D view: those are ThreeCard\'s (D-1904)' );
		self::assertSame( array(), array_column( $flat, 'unticked' ), 'no box' );
		self::assertSame( array( 'shop' => 'Shop default (On)', '1' => 'On', '0' => 'Off' ), $flat[0]['options'] );
		self::assertSame(
			array( 'Help me choose', 'Ready-build picks on cards', 'Ratings on cards', 'Board view', 'Save build', 'Link to this build', 'Your own graphic' ),
			array_column( $flat, 'label' )
		);
		self::assertStringStartsWith( 'At the builder\'s start, offers a few optional questions', $flat[0]['note'] );
		self::assertSame( 'A card whose part a suggested build uses says which, such as "Picked for Street". Off, no card says it.', $flat[1]['note'] );
		self::assertStringEndsWith( 'They are never shown while WooCommerce\'s star ratings are off.', $flat[2]['note'] );
		self::assertSame( 'The 3D view is drawn from the parts\' sizes, true to scale with shapes simplified. Where a browser can\'t show it, the 2D picture stays. To choose its trick buttons and where it opens, choose 3D view or Both under Board view, then save.', $flat[3]['note'] );
		self::assertStringStartsWith( 'At the review, saves the build', $flat[4]['note'] );
		self::assertStringStartsWith( 'At the review, the build\'s link', $flat[5]['note'] );
		self::assertSame( 'A deck whose Part specs take your own graphic lets the shopper upload an image of their own and order it printed on that deck, once they confirm its proof.', $flat[6]['note'] );
		self::assertSame( array( 'shop', '2d', '3d', 'both' ), array_keys( $flat[3]['options'] ) );
		self::assertSame( '3d', ( new Switches( new Fields() ) )->groups( array( 'board_view' => '3d' ) )[3]['value'] );
	}

	// The 1.14.0 audit's ADM-201: the stored settings are read by their keys' constants, not spelled again.
	public function test_the_cards_read_the_stored_settings_by_their_keys(): void {
		self::assertSame( array(), \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::matching( "/\\\$settings\\[\\s*'(?:board_view|view_3d|view_3d_opens)'\\s*\\]/" ) );
	}

	// The 1.14.0 audit's ADM-213: the 3D view card's labels are ThreeWords', and a key neither card has is no label.
	public function test_the_3d_cards_labels_are_its_own_and_an_unknown_key_has_none(): void {
		self::assertSame( 'See it at real size', \CreativeBranding\SkateboardBuilder\Admin\BuildTab\ThreeWords::of( 'ar' ) );
		self::assertSame( 'Trick buttons', ThreeCard::label( 'tricks' ) );
		self::assertSame( 'Help me choose', ThreeCard::label( 'guide' ), 'a switch is the switches\'' );
		self::assertSame( '', Switches::label( 'nothing_known' ) );
		self::assertSame( 'The 3D view opens on', Switches::label( 'view_3d_opens' ), '1.13.0\'s code asks here still' );
	}
}
