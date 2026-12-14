<?php
/**
 * A mixed wheel pack, as a wheel product stores it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Spec, L2-3 (D-1901): what was stored is read into the pack's shape whatever it holds. Its wheels are IDs read as
 * `Domain\Kit\PostId` reads them, which Support can't reach (the 1.8.0 release audit's COH-5): this test holds the two
 * equal.
 */
#[CoversClass( PackMeta::class )]
final class PackMetaTest extends TestCase {

	/**
	 * What a wheel's place in the meta may hold.
	 *
	 * @return iterable<string, array{mixed}>
	 */
	public static function wheels(): iterable {
		foreach ( array( 21, 1, 0, -1, -3, PHP_INT_MAX, '1', '21', '0', '-3', '007', '021', '+21', "21\n", ' 21', '2.1', '', '999999999999999999', '1000000000000000000', '99999999999999999999', 21.0, null, true, array( 21 ) ) as $wheel ) {
			yield var_export( $wheel, true ) => array( $wheel );
		}
	}

	#[DataProvider( 'wheels' )]
	public function test_a_wheel_is_read_as_post_id_reads_an_id( mixed $wheel ): void {
		$id = PostId::of( $wheel );
		self::assertSame( $id > 0 ? array( $id ) : array(), PackMeta::read( array( 'wheels' => array( $wheel ) ) )['wheels'] );
	}

	public function test_the_wheels_are_kept_in_order_each_once_four_at_most(): void {
		self::assertSame(
			array(
				'wheels' => array( 5, 3, 9, 1 ),
				'mixed'  => false,
			),
			PackMeta::read( array( 'wheels' => array( 5, '3', 5, 'x', 9, '3', 1, 2 ) ) )
		);
	}

	public function test_only_true_ticks_it(): void {
		foreach ( array( 1, '1', 'yes', null, false ) as $mixed ) {
			self::assertFalse( PackMeta::read( array( 'mixed' => $mixed ) )['mixed'], var_export( $mixed, true ) );
		}
		self::assertTrue( PackMeta::read( array( 'mixed' => true ) )['mixed'] );
	}

	public function test_anything_else_stored_is_an_empty_pack(): void {
		self::assertSame( '_cbuild_pack', PackMeta::KEY );
		$empty = array(
			'wheels' => array(),
			'mixed'  => false,
		);
		foreach ( array( '', 'a:0:{}', 12, null, array( 'wheels' => 'x' ) ) as $stored ) {
			self::assertSame( $empty, PackMeta::read( $stored ), var_export( $stored, true ) );
		}
	}

	public function test_a_pack_holds_something_with_its_tick_or_a_wheel(): void {
		self::assertFalse(
			PackMeta::holds(
				array(
					'wheels' => array(),
					'mixed'  => false,
				)
			)
		);
		self::assertTrue(
			PackMeta::holds(
				array(
					'wheels' => array(),
					'mixed'  => true,
				)
			)
		);
		self::assertTrue(
			PackMeta::holds(
				array(
					'wheels' => array( 4 ),
					'mixed'  => false,
				)
			)
		);
	}
}
