<?php
/**
 * RankText.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\RankLimit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RankText;
use PHPUnit\Framework\TestCase;

/**
 * #135, D-395, D-1631: a rank is a whole number from 0 to 999,999,999 written as one, and a variation with none takes
 * its product's.
 */
final class RankTextTest extends TestCase {

	public function test_a_whole_number_of_up_to_nine_digits_is_a_rank(): void {
		foreach ( array(
			'0'         => 0,
			'7'         => 7,
			'10'        => 10,
			'999999999' => 999999999,
		) as $stored => $rank ) {
			self::assertSame( $rank, RankText::read( (string) $stored ), (string) $stored );
		}
	}

	public function test_anything_else_is_none(): void {
		foreach ( array( '', ' 7', '7 ', "7\n", '07', '00', '-1', '1.5', '1000000000', 'x7', '7x', '1e3' ) as $stored ) {
			self::assertNull( RankText::read( $stored ), var_export( $stored, true ) );
		}
		foreach ( array( 7, 7.0, null, true, array( '7' ) ) as $stored ) {
			self::assertNull( RankText::read( $stored ), var_export( $stored, true ) );
		}
	}

	/**
	 * The 1.10.0 audit's ALL-I-4: the most a rank can be is one constant, which the Part specs panel's field and the
	 * admin kit's rule read, and the pattern takes it and nothing over it.
	 */
	public function test_the_most_a_rank_can_be_is_the_most_the_pattern_takes(): void {
		self::assertSame( 999999999, RankLimit::MOST );
		self::assertSame( RankLimit::MOST, RankText::read( (string) RankLimit::MOST ) );
		self::assertNull( RankText::read( (string) ( RankLimit::MOST + 1 ) ) );
	}

	public function test_a_part_with_no_rank_takes_its_products(): void {
		self::assertSame( 3, RankText::inUse( 3, 8 ), 'its own' );
		self::assertSame( 0, RankText::inUse( 0, 8 ), 'its own, though 0' );
		self::assertSame( 8, RankText::inUse( null, 8 ), 'its product\'s' );
		self::assertNull( RankText::inUse( null, null ), 'none' );
	}
}
