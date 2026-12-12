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
 * space can't be read, nothing is refused. Site Health is good above twice the margin, low under it and critical
 * wherever the largest file the shop takes does not fit (D-2546, D-2928).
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
		self::assertSame( SpaceState::Unknown, $margin->state( null, 0 ) );
		self::assertSame( SpaceState::Good, $margin->state( 200 * self::MIB, 0 ) );
		self::assertSame( SpaceState::Low, $margin->state( 200 * self::MIB - 1, 0 ) );
		self::assertSame( SpaceState::Low, $margin->state( 100 * self::MIB, 0 ) );
		self::assertSame( SpaceState::Critical, $margin->state( 100 * self::MIB - 1, 0 ) );
		self::assertSame( SpaceState::Critical, $margin->state( 0, 0 ) );
	}

	// DOCS-9 (D-2928): Site Health is critical wherever an upload is refused, not only once the free space itself is
	// under the margin, so the two never disagree.
	public function test_the_state_is_critical_wherever_a_file_of_the_largest_size_does_not_fit(): void {
		$margin = SpaceMargin::read( array( 'graphic_space_margin' => 100 ) );
		$most   = 10 * self::MIB;
		self::assertSame( SpaceState::Unknown, $margin->state( null, $most ) );
		self::assertSame( SpaceState::Good, $margin->state( 200 * self::MIB, $most ) );
		self::assertSame( SpaceState::Low, $margin->state( 200 * self::MIB - 1, $most ) );
		self::assertSame( SpaceState::Low, $margin->state( 110 * self::MIB, $most ) );
		self::assertSame( SpaceState::Critical, $margin->state( 110 * self::MIB - 1, $most ) );
		self::assertSame( SpaceState::Critical, $margin->state( 100 * self::MIB, $most ) );
		foreach ( array( 0, 100 * self::MIB, 110 * self::MIB - 1, 110 * self::MIB, 300 * self::MIB ) as $free ) {
			self::assertSame( $margin->fits( $free, $most ), SpaceState::Critical !== $margin->state( $free, $most ), (string) $free );
		}
		// A file larger than the margin: critical reaches past twice the margin, and nothing is low.
		self::assertSame( SpaceState::Critical, $margin->state( 250 * self::MIB - 1, 150 * self::MIB ) );
		self::assertSame( SpaceState::Good, $margin->state( 250 * self::MIB, 150 * self::MIB ) );
	}

	public function test_the_refusal_carries_its_own_code(): void {
		self::assertSame( 'cbuild_graphic_space', SpaceRefused::CODE );
		self::assertSame( SpaceRefused::CODE, SpaceRefused::now()->getMessage() );
	}
}
