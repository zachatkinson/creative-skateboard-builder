<?php
/**
 * DrawnLayer.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Picture;

use CreativeBranding\SkateboardBuilder\Domain\Picture\DrawnLayer;
use PHPUnit\Framework\TestCase;

/**
 * D-282, D-1631: a part is drawn with its own layer image, else its parent's, and a number below 1 is none.
 */
final class DrawnLayerTest extends TestCase {

	public function test_a_stored_number_below_one_is_none(): void {
		self::assertSame( array( 0, 0, 1, 42 ), array_map( DrawnLayer::own( ... ), array( -5, 0, 1, 42 ) ) );
	}

	public function test_a_part_is_drawn_with_its_own_else_its_parents(): void {
		foreach ( array(
			'its own'                     => array( 7, 9, 7 ),
			'its own, no parent read'     => array( 7, null, 7 ),
			'none, so the parent\'s'      => array( 0, 9, 9 ),
			'below one, so the parent\'s' => array( -3, 9, 9 ),
			'none, and no parent read'    => array( 0, null, 0 ),
			'below one, no parent read'   => array( -3, null, 0 ),
			'none, the parent\'s below'   => array( 0, -4, 0 ),
			'neither'                     => array( 0, 0, 0 ),
		) as $case => [ $own, $parent, $drawn ] ) {
			self::assertSame( $drawn, DrawnLayer::inUse( $own, $parent ), $case );
		}
	}
}
