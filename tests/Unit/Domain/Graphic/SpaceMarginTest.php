<?php
/**
 * SpaceMargin, SpaceState and SpaceRefused.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceMargin;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceState;
use PHPUnit\Framework\TestCase;

/**
 * D-2493: a graphic or a print file is written only where the disk keeps the shop's margin free after it; where the free
 * space can't be read, nothing is refused. Site Health is good above twice the margin, low under it and critical under
 * the margin itself (D-2546).
 */
final class SpaceMarginTest extends TestCase {

	private const MIB = 1048576;

	public function test_the_margin_is_a_graphic_setting_in_megabytes_500_unless_the_shop_sets_another(): void {
		self::assertSame( array( 20, 50000, 500 ), GraphicSettings::RANGES['graphic_space_margin'] ?? null );
		self::assertSame( 'graphic_space_margin', SpaceMargin::KEY );
		self::assertSame( 500 * self::MIB, SpaceMargin::read( null )->margin );
		self::assertSame( 2000 * self::MIB, SpaceMargin::read( array( 'graphic_space_margin' => 2000 ) )->margin );
		self::assertSame( 500 * self::MIB, SpaceMargin::read( array( 'graphic_space_margin' => 19 ) )->margin, 'below core\'s 20 MB critical line' );
		self::assertSame( 20 * self::MIB, SpaceMargin::of( GraphicSettings::read( array( 'graphic_space_margin' => 20 ) ) )->margin );
	}

	public function test_a_file_fits_where_the_margin_is_left_after_it_and_anywhere_the_space_is_not_known(): void {
		$margin = SpaceMargin::read( array( 'graphic_space_margin' => 100 ) );
		self::assertTrue( $margin->fits( 100 * self::MIB + 5, 5 ), 'the margin left exactly' );
		self::assertFalse( $margin->fits( 100 * self::MIB + 4, 5 ), 'a byte under it' );
		self::assertFalse( $margin->fits( 0, 0 ) );
		self::assertTrue( $margin->fits( null, PHP_INT_MAX ), 'disk_free_space() missing, disabled or false: nothing is refused' );
	}

	public function test_the_state_is_good_from_twice_the_margin_low_under_it_and_critical_under_the_margin(): void {
		$margin = SpaceMargin::read( array( 'graphic_space_margin' => 100 ) );
		self::assertSame( SpaceState::Unknown, $margin->state( null ) );
		self::assertSame( SpaceState::Good, $margin->state( 200 * self::MIB ) );
		self::assertSame( SpaceState::Low, $margin->state( 200 * self::MIB - 1 ) );
		self::assertSame( SpaceState::Low, $margin->state( 100 * self::MIB ) );
		self::assertSame( SpaceState::Critical, $margin->state( 100 * self::MIB - 1 ) );
		self::assertSame( SpaceState::Critical, $margin->state( 0 ) );
	}

	public function test_the_refusal_carries_its_own_code(): void {
		self::assertSame( 'cbuild_graphic_space', SpaceRefused::CODE );
		self::assertSame( SpaceRefused::CODE, SpaceRefused::now()->getMessage() );
	}
}
