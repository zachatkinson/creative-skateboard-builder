<?php
/**
 * The wheels a mixed pack lists.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\PackWheels;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * M18's L2-3: "Wheels in this pack" lists up to four published wheel parts, in order, never the pack itself; the stored
 * shape is `array{ wheels: list<int>, mixed: bool }` in `_cbuild_pack`, agreed with lane 3.
 */
#[CoversClass( PackWheels::class )]
#[CoversClass( PackMeta::class )]
final class PackWheelsTest extends TestCase {

	public function test_the_wheels_asked_are_kept_in_order(): void {
		self::assertSame(
			array(
				'wheels'  => array( 30, 10, 20 ),
				'refused' => array(),
			),
			PackWheels::kept( array( 30, 10, 20 ), 5, array( 10, 20, 30 ) )
		);
	}

	public function test_a_part_that_is_no_published_wheel_part_is_refused_and_the_rest_kept(): void {
		self::assertSame(
			array(
				'wheels'  => array( 10, 30 ),
				'refused' => array(
					array(
						'part' => 20,
						'code' => PackWheels::NOT_WHEEL,
					),
				),
			),
			PackWheels::kept( array( 10, 20, 30 ), 5, array( 30, 10 ) )
		);
	}

	public function test_the_pack_itself_is_refused_even_where_it_is_a_wheel_part(): void {
		self::assertSame(
			array(
				'wheels'  => array( 10 ),
				'refused' => array(
					array(
						'part' => 5,
						'code' => PackWheels::ITSELF,
					),
				),
			),
			PackWheels::kept( array( 5, 10 ), 5, array( 5, 10 ) )
		);
	}

	public function test_a_fifth_wheel_is_refused_and_a_wheel_asked_twice_is_listed_once(): void {
		self::assertSame( 4, PackWheels::MOST );
		self::assertSame( PackMeta::MOST, PackWheels::MOST, 'the rule holds to what the meta stores' );
		self::assertSame(
			array(
				'wheels'  => array( 1, 2, 3, 4 ),
				'refused' => array(
					array(
						'part' => 6,
						'code' => PackWheels::TOO_MANY,
					),
				),
			),
			PackWheels::kept( array( 1, 2, 2, 3, 4, 6 ), 9, array( 1, 2, 3, 4, 6 ) )
		);
		self::assertSame(
			array(
				'wheels'  => array( 1, 2, 3, 4 ),
				'refused' => array(),
			),
			PackWheels::kept( array( 1, 2, 3, 4 ), 9, array( 1, 2, 3, 4 ) ),
			'four is not too many'
		);
	}

	public function test_a_refused_part_takes_no_place_of_the_four(): void {
		self::assertSame( array( 1, 2, 3, 4 ), PackWheels::kept( array( 1, 7, 2, 3, 4 ), 9, array( 1, 2, 3, 4 ) )['wheels'] );
	}

	public function test_the_stored_shape_is_read_whatever_was_stored(): void {
		self::assertSame( '_cbuild_pack', PackMeta::KEY );
		self::assertSame(
			array(
				'wheels' => array(),
				'mixed'  => false,
			),
			PackMeta::read( '' ),
			'a product with none'
		);
		self::assertSame(
			array(
				'wheels' => array( 3, 1 ),
				'mixed'  => true,
			),
			PackMeta::read(
				array(
					'wheels' => array( 3, '1', 0, -2, 'x', 3.5, 3 ),
					'mixed'  => true,
				)
			),
			'positive IDs, in order, once each'
		);
		self::assertSame( array( 3, 5 ), PackMeta::read( array( 'wheels' => array( 3, 'x', '5', 2.5, '0', -2, 3 ) ) )['wheels'], 'a word or a fraction is no ID' );
		self::assertSame(
			array( 1, 2, 3, 4 ),
			PackMeta::read( array( 'wheels' => array( 1, 2, 3, 4, 5 ) ) )['wheels'],
			'four at most'
		);
		self::assertFalse( PackMeta::read( array( 'mixed' => 'yes' ) )['mixed'], 'only true ticks it' );
		self::assertSame( array(), PackMeta::read( array( 'wheels' => 'not a list' ) )['wheels'] );
	}

	public function test_a_pack_is_set_by_its_tick_or_its_list(): void {
		self::assertFalse( PackMeta::holds( PackMeta::read( null ) ) );
		self::assertTrue( PackMeta::holds( PackMeta::read( array( 'mixed' => true ) ) ) );
		self::assertTrue( PackMeta::holds( PackMeta::read( array( 'wheels' => array( 4 ) ) ) ) );
	}
}
