<?php
/**
 * KitSettings' 3D switches.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use PHPUnit\Framework\TestCase;

/**
 * #139: the 3D view's two switches in `_cbuild_settings`. "3D view" is off unless the kit turns it on, so a kit saved
 * before 1.4.0 shows the builder as it did; "Trick buttons" is on unless the kit turns it off.
 */
final class KitSettingsThreeTest extends TestCase {

	public function test_the_3d_view_is_off_and_the_tricks_on_unless_the_kit_says_otherwise(): void {
		foreach ( array(
			'a kit with no settings'      => null,
			'settings saved before 1.4.0' => array( 'schema_version' => 1, 'guide' => false ),
		) as $case => $document ) {
			$settings = KitSettings::fromDocument( $document );
			self::assertFalse( $settings->view3d, $case . ': the 3D view' );
			self::assertTrue( $settings->tricks, $case . ': the tricks' );
		}
		$on = KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => true ) );
		self::assertTrue( $on->view3d );
		self::assertTrue( $on->tricks );
		self::assertTrue( $on->guided, 'and nothing else changes' );
		$off = KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => false, 'tricks' => false ) );
		self::assertFalse( $off->view3d );
		self::assertFalse( $off->tricks );
	}

	// The options audit's T2 (D-660): where the 3D view opens, the build's place unless the kit names the graphic or the
	// top. A place this release does not know, as a later one might add, or anything not a place reads as the build,
	// so the kit stays readable.
	public function test_the_3d_view_opens_on_the_build_unless_the_kit_names_a_place_it_knows(): void {
		self::assertSame( 'build', KitSettings::fromDocument( null )->view3dOpens, 'a kit with no settings' );
		self::assertSame( 'build', KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => true ) )->view3dOpens, 'settings saved before 1.5.0' );
		foreach ( KitSettings::OPENS as $place ) {
			self::assertSame( $place, KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d_opens' => $place ) )->view3dOpens );
		}
		self::assertSame( array( 'build', 'graphic', 'top' ), KitSettings::OPENS, 'the build first, the default' );
		foreach ( array( 'side', 'Top', '', 3, true, null, array( 'top' ) ) as $other ) {
			$read = KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d_opens' => $other, 'tricks' => false ) );
			self::assertSame( 'build', $read->view3dOpens, var_export( $other, true ) );
			self::assertFalse( $read->tricks, 'and the rest is read' );
		}
	}

	public function test_a_switch_that_is_not_true_or_false_is_refused(): void {
		$this->expectException( InvalidDocument::class );
		KitSettings::fromDocument( array( 'schema_version' => 1, 'view_3d' => 'on' ) );
	}
}
