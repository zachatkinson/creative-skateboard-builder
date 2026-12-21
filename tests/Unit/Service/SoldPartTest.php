<?php
/**
 * The part a sold pick names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\SoldPart;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W2-13 (D-3928): the workshop and Order again each read a sold pick's part by hand.
 */
final class SoldPartTest extends TestCase {

	public function test_a_pick_names_a_part_by_a_whole_number_from_1_alone(): void {
		self::assertSame( 7, SoldPart::of( array( 'part' => 7 ) ) );
		self::assertSame( 1, SoldPart::of( array( 'part' => 1 ) ) );
		self::assertNull( SoldPart::of( array( 'part' => 0 ) ) );
		self::assertNull( SoldPart::of( array( 'part' => '7' ) ), 'as stored, an int' );
		self::assertNull( SoldPart::of( array() ) );
		self::assertNull( SoldPart::of( 7 ), 'no pick' );
	}
}
