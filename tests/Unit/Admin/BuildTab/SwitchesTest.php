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
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S13-3: the switches under mutation testing. Every optional feature has a box, on unless the kit
 * says off (memory: feature switches per kit); the board's view is a choice of three (D-690); the trick buttons, where
 * the 3D view opens and See it at real size show with the 3D view (D-474, D-660, D-909).
 */
final class SwitchesTest extends TestCase {

	/**
	 * The form's fields as the script reads them, by ID.
	 *
	 * @param array<string, mixed> $settings The kit's settings.
	 * @return array<string, array<string, mixed>>
	 */
	private static function form( array $settings ): array {
		$fields = array();
		foreach ( Switches::form( $settings ) as $field ) {
			$fields[ (string) $field->toArray()['id'] ] = $field->toArray() + array( 'at' => $field->controlId() );
		}
		return $fields;
	}

	public function test_the_ids_are_the_forms_in_its_order(): void {
		self::assertSame( Switches::ids(), array_keys( self::form( array() ) ) );
		self::assertSame( array( 'guide', 'picks', 'ratings', 'board_view', 'tricks', 'view_3d_opens', 'ar', 'save_build', 'build_link' ), Switches::ids() );
	}

	public function test_each_switch_is_named_by_what_it_shows(): void {
		self::assertSame(
			array( 'Help me choose', 'Ready-build picks on cards', 'Ratings on cards', 'Trick buttons', 'Save build', 'Link to this build', 'Board view', 'See it at real size' ),
			array_map( array( Switches::class, 'label' ), array( 'guide', 'picks', 'ratings', 'tricks', 'save_build', 'build_link', 'board_view', 'ar' ) )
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
		self::assertSame( '', $fields['picks']['value'] );
		self::assertSame( '1', $fields['ratings']['value'] );
		self::assertSame( '1', $fields['save_build']['value'], 'only false is off' );
		foreach ( array( 'guide', 'picks', 'ratings', 'tricks', 'ar', 'save_build', 'build_link' ) as $key ) {
			self::assertSame( 'cbuild_kit[settings][' . $key . ']', $fields[ $key ]['name'], $key );
			self::assertSame( Switches::label( $key ), $fields[ $key ]['label'], $key );
			self::assertSame( 'boolean', $fields[ $key ]['type'], $key );
			self::assertSame( 'toggle', $fields[ $key ]['control'] ?? null, $key );
			self::assertSame( 'cbuild-kit-settings-' . $key, $fields[ $key ]['at'], $key );
			self::assertNotSame( '', $fields[ $key ]['description'] ?? '', $key );
		}
		self::assertSame(
			array(
				'A few optional questions at the builder\'s start that lead to suggested builds.',
				'A card whose part a suggested build uses says which, such as "Picked for Street".',
				'A card whose part has reviews shows its star and score, while WooCommerce\'s star ratings are on.',
				'In the 3D view, buttons that play an ollie, a kickflip and three more tricks. None plays until it is pressed.',
				'On phones that can, a button in the 3D view shows the board at real size. On a computer it shows a code to open it on a phone.',
				'At the review, saves the build to the shopper\'s My builds, or offers a way to sign in. Off, builds saved before stay.',
				'At the review, the build\'s link with Copy link, to share it. Off, a link shared before still opens, and the QR code opens the builder.',
			),
			array_map( static fn( string $key ): mixed => $fields[ $key ]['description'], array( 'guide', 'picks', 'ratings', 'tricks', 'ar', 'save_build', 'build_link' ) )
		);
	}

	public function test_the_board_view_is_three_radios_and_the_3d_views_settings_show_with_it(): void {
		$fields = self::form( array( 'board_view' => 'both' ) );
		$board  = $fields['board_view'];
		self::assertSame( 'cbuild_kit[settings][board_view]', $board['name'] );
		self::assertSame( 'Board view', $board['label'] );
		self::assertSame( 'radio', $board['control'] ?? null );
		self::assertSame( 'both', $board['value'] );
		self::assertSame( 'cbuild-kit-settings-board_view', $board['at'] );
		self::assertSame( array( '2d', '3d', 'both' ), array_column( (array) ( $board['elements'] ?? array() ), 'value' ) );
		self::assertSame( array( '2D picture', '3D view: the board opens in 3D', 'Both: the 2D picture with View in 3D' ), array_column( (array) ( $board['elements'] ?? array() ), 'label' ) );
		self::assertStringStartsWith( 'The 3D view is drawn from the parts\' sizes', (string) ( $board['description'] ?? '' ) );
		self::assertSame( '2d', self::form( array() )['board_view']['value'] );

		foreach ( array( 'tricks', 'view_3d_opens', 'ar' ) as $key ) {
			self::assertSame( array( 'board_view' => array( '3d', 'both' ) ), $fields[ $key ]['visibleWhen'] ?? null, $key );
		}
		foreach ( array( 'guide', 'picks', 'ratings', 'save_build', 'build_link' ) as $key ) {
			self::assertArrayNotHasKey( 'visibleWhen', $fields[ $key ], $key );
		}

		$opens = $fields['view_3d_opens'];
		self::assertSame( 'cbuild_kit[settings][view_3d_opens]', $opens['name'] );
		self::assertSame( 'The 3D view opens on', $opens['label'] );
		self::assertSame( 'select', $opens['control'] ?? null );
		self::assertSame( array( 'build', 'graphic', 'top' ), array_column( (array) ( $opens['elements'] ?? array() ), 'value' ) );
		self::assertSame( array( 'The build, as Reset view shows it', 'The graphic, as Graphic close-up shows it', 'The top, as Top shows it' ), array_column( (array) ( $opens['elements'] ?? array() ), 'label' ) );
		self::assertSame( 'build', $opens['value'] );
		self::assertSame( 'cbuild-kit-settings-view_3d_opens', $opens['at'] );
		self::assertStringStartsWith( 'Where the camera starts', (string) ( $opens['description'] ?? '' ) );
		self::assertSame( 'top', self::form( array( 'view_3d_opens' => 'top' ) )['view_3d_opens']['value'] );
		self::assertSame( 'build', self::form( array( 'view_3d_opens' => 'side' ) )['view_3d_opens']['value'], 'a place it has no camera for' );
		self::assertSame( 'build', self::form( array( 'view_3d_opens' => 2 ) )['view_3d_opens']['value'] );
	}

	public function test_the_form_with_no_script_hides_the_3d_views_settings_until_it_is_saved_on(): void {
		$flat = ( new Switches( new Fields() ) )->groups( array( 'ar' => false ) );
		self::assertSame(
			array(
				'cbuild-kit-settings-guide',
				'cbuild-kit-settings-picks',
				'cbuild-kit-settings-ratings',
				'cbuild-kit-settings-board_view',
				'cbuild-kit-settings-tricks',
				'cbuild-kit-settings-view_3d_opens',
				'cbuild-kit-settings-ar',
				'cbuild-kit-settings-save_build',
				'cbuild-kit-settings-build_link',
			),
			array_column( $flat, 'id' )
		);
		self::assertSame(
			array( 'cbuild_kit[settings][guide]', 'cbuild_kit[settings][picks]', 'cbuild_kit[settings][ratings]', 'cbuild_kit[settings][board_view]', 'cbuild_kit[settings][tricks]', 'cbuild_kit[settings][view_3d_opens]', 'cbuild_kit[settings][ar]', 'cbuild_kit[settings][save_build]', 'cbuild_kit[settings][build_link]' ),
			array_column( $flat, 'name' )
		);
		self::assertSame( array( 'checkbox', 'checkbox', 'checkbox', 'select', 'checkbox', 'select', 'checkbox', 'checkbox', 'checkbox' ), array_column( $flat, 'type' ) );
		self::assertSame( array( '1', '1', '1', '2d', '1', 'build', '', '1', '1' ), array_column( $flat, 'value' ) );
		self::assertSame( array( false, false, false, true, true, true, false, false ), array_column( $flat, 'hidden' ), 'the trick buttons, the opening and real size hidden' );
		self::assertSame( array( '0', '0', '0', '0', '0', '0', '0' ), array_column( $flat, 'unticked' ), 'each box sends 0 unticked' );
		self::assertSame(
			array( 'Help me choose', 'Ready-build picks on cards', 'Ratings on cards', 'Board view', 'Trick buttons', 'The 3D view opens on', 'See it at real size', 'Save build', 'Link to this build' ),
			array_column( $flat, 'label' )
		);
		self::assertStringStartsWith( 'At the builder\'s start, offers a few optional questions', $flat[0]['note'] );
		self::assertSame( 'A card whose part a suggested build uses says which, such as "Picked for Street". Off, no card says it.', $flat[1]['note'] );
		self::assertStringEndsWith( 'They are never shown while WooCommerce\'s star ratings are off.', $flat[2]['note'] );
		self::assertSame( 'The 3D view is drawn from the parts\' sizes, true to scale with shapes simplified. Where a browser can\'t show it, the 2D picture stays. Save with the 3D view or both chosen to choose its trick buttons and where it opens.', $flat[3]['note'] );
		self::assertStringStartsWith( 'The 3D view offers buttons that play an ollie', $flat[4]['note'] );
		self::assertStringStartsWith( 'Where the camera starts', $flat[5]['note'] );
		self::assertStringStartsWith( 'On phones that can', $flat[6]['note'] );
		self::assertStringStartsWith( 'At the review, saves the build', $flat[7]['note'] );
		self::assertStringStartsWith( 'At the review, the build\'s link', $flat[8]['note'] );
		self::assertSame( array( '2d', '3d', 'both' ), array_keys( $flat[3]['options'] ) );
		self::assertSame( array( 'build', 'graphic', 'top' ), array_keys( $flat[5]['options'] ) );

		$solid = ( new Switches( new Fields() ) )->groups( array( 'board_view' => '3d', 'view_3d_opens' => 'graphic' ) );
		self::assertSame( array( false, false, false, false, false, false, false, false, false ), array_map( static fn( array $field ): bool => (bool) ( $field['hidden'] ?? false ), $solid ) );
		self::assertSame( '3d', $solid[3]['value'] );
		self::assertSame( 'graphic', $solid[5]['value'] );
	}
}
