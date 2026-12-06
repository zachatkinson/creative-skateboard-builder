<?php
/**
 * ViewControls.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewOpens;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D-1951 (m18-notes, "3D view controls, each switchable per kit"): each trick under the Trick buttons switch, zoom,
 * pan and each view button, every one on unless the kit turns it off, so a kit saved before 1.8.0 shows every control
 * it did. "Opens on" falls back to the build where its view's button is off.
 */
final class ViewControlsTest extends TestCase {

	private const ALL_TRICKS = array( 'ollie', 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' );

	private const ALL_VIEWS = array( 'top', 'under', 'side', 'graphic' );

	/**
	 * The kit's settings from a document with these keys beside the version.
	 *
	 * @param array<string, mixed> $keys The keys.
	 */
	private static function settings( array $keys ): KitSettings {
		return KitSettings::fromDocument( array( 'schema_version' => 1 ) + $keys );
	}

	public function test_a_kit_saved_before_1_8_0_offers_every_control(): void {
		foreach ( array(
			'no settings'                 => KitSettings::fromDocument( null ),
			'settings saved before 1.8.0' => self::settings( array( 'view_3d' => true, 'board_view' => 'both', 'tricks' => true, 'view_3d_opens' => 'graphic' ) ),
			'each said on'                => self::settings( array_fill_keys( array_merge( array_values( ViewControls::TRICKS ), array_values( ViewControls::VIEWS ), array( 'view_zoom', 'view_pan' ) ), true ) ),
		) as $case => $settings ) {
			$controls = $settings->controls;
			self::assertSame( self::ALL_TRICKS, $controls->tricks(), $case . ': every trick, in the buttons\' order' );
			self::assertSame( self::ALL_VIEWS, $controls->views(), $case . ': every view button, in their order' );
			self::assertSame( array( true, true ), array( $controls->zoom, $controls->pan ), $case . ': zoom and pan' );
			self::assertEquals( KitSettings::fromDocument( null )->controls, $controls, $case );
		}
		self::assertSame( 'graphic', self::settings( array( 'view_3d_opens' => 'graphic' ) )->view3dOpens, 'and the view opens where it was set to' );
	}

	public function test_the_keys_are_the_settings_names_the_plan_gives(): void {
		self::assertSame(
			array(
				'ollie'        => 'trick_ollie',
				'kickflip'     => 'trick_kickflip',
				'heelflip'     => 'trick_heelflip',
				'pop-shove-it' => 'trick_shove_it',
				'360-flip'     => 'trick_360_flip',
			),
			ViewControls::TRICKS
		);
		self::assertSame( array( 'top' => 'view_top', 'under' => 'view_under', 'side' => 'view_side', 'graphic' => 'view_graphic' ), ViewControls::VIEWS );
		self::assertSame( array( 'view_zoom', 'view_pan' ), array( ViewControls::ZOOM, ViewControls::PAN ) );
	}

	public function test_each_trick_turns_off_on_its_own(): void {
		foreach ( ViewControls::TRICKS as $value => $key ) {
			$controls = self::settings( array( $key => false ) )->controls;
			self::assertSame( array_values( array_diff( self::ALL_TRICKS, array( $value ) ) ), $controls->tricks(), $key . ' off leaves the others, in order' );
			self::assertSame( self::ALL_VIEWS, $controls->views(), $key . ' off changes no view button' );
			self::assertSame( array( true, true ), array( $controls->zoom, $controls->pan ), $key . ' off changes neither zoom nor pan' );
		}
	}

	public function test_the_trick_buttons_switch_is_the_master(): void {
		$off = self::settings( array( 'tricks' => false, 'trick_ollie' => true ) );
		self::assertSame( array(), $off->controls->tricks(), 'with the master off no trick shows, whatever its own switch says' );
		self::assertFalse( $off->tricks );
		self::assertSame( self::ALL_VIEWS, $off->controls->views(), 'and the view buttons stay' );
		self::assertSame( array( true, true ), array( $off->controls->zoom, $off->controls->pan ) );
		$none = self::settings( array_fill_keys( array_values( ViewControls::TRICKS ), false ) );
		self::assertSame( array(), $none->controls->tricks(), 'every trick off leaves none' );
		self::assertTrue( $none->tricks, 'and the master as it was' );
	}

	public function test_zoom_and_pan_turn_off_apart(): void {
		$zoom = self::settings( array( 'view_zoom' => false ) )->controls;
		self::assertSame( array( false, true ), array( $zoom->zoom, $zoom->pan ), 'zoom off' );
		self::assertSame( self::ALL_TRICKS, $zoom->tricks() );
		self::assertSame( self::ALL_VIEWS, $zoom->views() );
		$pan = self::settings( array( 'view_pan' => false ) )->controls;
		self::assertSame( array( true, false ), array( $pan->zoom, $pan->pan ), 'pan off' );
		self::assertSame( self::ALL_TRICKS, $pan->tricks() );
		self::assertSame( self::ALL_VIEWS, $pan->views() );
	}

	public function test_each_view_button_turns_off_on_its_own(): void {
		foreach ( ViewControls::VIEWS as $value => $key ) {
			$controls = self::settings( array( $key => false ) )->controls;
			self::assertSame( array_values( array_diff( self::ALL_VIEWS, array( $value ) ) ), $controls->views(), $key . ' off leaves the others, in order' );
			self::assertSame( self::ALL_TRICKS, $controls->tricks(), $key . ' off changes no trick' );
		}
	}

	/**
	 * @return iterable<string, array{array<string, mixed>, string}>
	 */
	public static function opening(): iterable {
		yield 'graphic, its button on' => array( array( 'view_3d_opens' => 'graphic' ), 'graphic' );
		yield 'graphic, its button off' => array( array( 'view_3d_opens' => 'graphic', 'view_graphic' => false ), 'build' );
		yield 'top, its button on' => array( array( 'view_3d_opens' => 'top', 'view_graphic' => false ), 'top' );
		yield 'top, its button off' => array( array( 'view_3d_opens' => 'top', 'view_top' => false ), 'build' );
		yield 'the build, every button off' => array( array( 'view_3d_opens' => 'build' ) + array_fill_keys( array_values( ViewControls::VIEWS ), false ), 'build' );
		yield 'graphic, another button off' => array( array( 'view_3d_opens' => 'graphic', 'view_side' => false ), 'graphic' );
	}

	/**
	 * "Opens on" offers only the views left on, and a saved choice whose view is off falls back to the build.
	 *
	 * @param array<string, mixed> $keys  The settings.
	 * @param string               $opens Where the view opens.
	 */
	#[DataProvider( 'opening' )]
	public function test_the_view_opens_on_the_build_where_its_button_is_off( array $keys, string $opens ): void {
		self::assertSame( $opens, self::settings( $keys )->view3dOpens );
	}

	public function test_opens_keeps_the_build_and_each_view_left_on(): void {
		$all = KitSettings::fromDocument( null )->controls;
		foreach ( ViewOpens::cases() as $place ) {
			self::assertSame( $place, $all->opens( $place ), $place->value . ' with every button on' );
		}
		$none = self::settings( array_fill_keys( array_values( ViewControls::VIEWS ), false ) )->controls;
		self::assertSame( array(), $none->views() );
		foreach ( ViewOpens::cases() as $place ) {
			self::assertSame( ViewOpens::Build, $none->opens( $place ), $place->value . ' with every button off' );
		}
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function keys(): iterable {
		foreach ( array_merge( array_values( ViewControls::TRICKS ), array_values( ViewControls::VIEWS ), array( ViewControls::ZOOM, ViewControls::PAN ) ) as $key ) {
			yield $key => array( $key );
		}
	}

	#[DataProvider( 'keys' )]
	public function test_a_control_said_as_anything_but_true_or_false_is_refused( string $key ): void {
		try {
			self::settings( array( $key => 1 ) );
			self::fail( 'refused' );
		} catch ( InvalidDocument $refused ) {
			self::assertSame( array( 'document_wrong_type', $key ), array( $refused->reason->value, $refused->path ) );
		}
	}
}
