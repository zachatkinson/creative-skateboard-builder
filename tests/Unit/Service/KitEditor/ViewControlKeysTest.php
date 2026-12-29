<?php
/**
 * The 3D view's controls, as the kit's settings name them, and the settings' keys the problems' patterns name.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ThreeCard;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\ViewControlKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-23 and SRV-24.
 */
final class ViewControlKeysTest extends TestCase {

	// SRV-23: the list was put together in `SettingsDocument` and again in `ThreeCard`.
	public function test_the_view_controls_are_listed_once_in_the_order_the_card_shows_them(): void {
		$keys = ViewControlKeys::all();
		self::assertSame( array( ...array_values( ViewControls::TRICKS ), ViewControls::ZOOM, ViewControls::PAN, ...array_values( ViewControls::VIEWS ) ), $keys );
		self::assertSame( $keys, array_slice( ThreeCard::ids(), 1, count( $keys ) ) );
		self::assertSame( array( 'src/Service/KitEditor/ViewControlKeys.php' ), SourceCode::matching( '/ViewControls::ZOOM, ViewControls::PAN/' ) === array() ? array() : array_map( static fn( string $file ): string => 'src/' . $file, SourceCode::matching( '/ViewControls::ZOOM, ViewControls::PAN/' ) ) );
	}

	// SRV-24: the problems' patterns spelled the guides' and the common width's keys.
	public function test_the_problems_patterns_name_the_settings_keys(): void {
		$code = SourceCode::code( 'src/Service/KitEditor/DocumentProblems.php' );
		foreach ( array( 'width_guide', 'wheel_guide', 'common_width' ) as $key ) {
			self::assertStringNotContainsString( $key, $code, $key );
		}
	}
}
