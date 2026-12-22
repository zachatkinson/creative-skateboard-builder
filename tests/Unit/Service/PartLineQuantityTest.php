<?php
/**
 * How many of a part a build's cart line holds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\PartLineQuantity;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W1-8 (D-3928): one multiplication, written four times in the cart's two classes.
 */
final class PartLineQuantityTest extends TestCase {

	public function test_a_part_line_holds_what_one_build_takes_times_the_builds(): void {
		$build = new Build(
			'b1',
			9,
			array(
				'deck'     => 11,
				'hardware' => 12,
			),
			array(
				'deck'     => 1,
				'hardware' => 8,
			),
			false
		);
		self::assertSame( 3, PartLineQuantity::of( $build, 'deck', 3 ) );
		self::assertSame( 24, PartLineQuantity::of( $build, 'hardware', 3 ) );
		self::assertSame( 8, PartLineQuantity::of( $build, 'hardware', 1 ) );
	}
}
