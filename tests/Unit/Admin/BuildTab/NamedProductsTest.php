<?php
/**
 * The products the Build tab names, for one read.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\NamedProducts;
use PHPUnit\Framework\TestCase;

/**
 * The 1.10.0 audit's ALL-A-2 (D-2970): every product the Slots and Presets cards name, each once, so the tab reads
 * them together. BuildTabQueriesTest counts the queries.
 */
final class NamedProductsTest extends TestCase {

	public function test_each_slots_products_and_default_and_each_presets_picks_once_each(): void {
		$slots   = array(
			'slots' => array(
				array(
					'key'     => 'deck',
					'sources' => array( 'products' => array( 11, 12 ) ),
					'default' => 12,
				),
				array(
					'key'     => 'trucks',
					'default' => 21,
				),
				'not a row',
			),
		);
		$presets = array(
			'presets' => array(
				array(
					'picks' => array(
						'deck'   => 11,
						'trucks' => 22,
					),
				),
				array( 'name' => 'No picks' ),
				array( 'picks' => array( 'wheels' => 31 ) ),
			),
		);
		self::assertSame( array( 11, 12, 21, 22, 31 ), NamedProducts::ids( $slots, $presets ) );
		// Lists and picks keyed alike in two rows: each row's own, none written over by the next row's key.
		$keyed = array( 'slots' => array( array( 'sources' => array( 'products' => array( 'a' => 14 ) ) ), array( 'sources' => array( 'products' => array( 'a' => 15 ) ) ) ) );
		$picks = array( 'presets' => array( array( 'picks' => array( 'deck' => 16 ) ), array( 'picks' => array( 'deck' => 17 ) ) ) );
		self::assertSame( array( 14, 15, 16, 17 ), NamedProducts::ids( $keyed, $picks ) );
	}

	public function test_only_whole_numbers_above_zero_as_the_cards_name_them(): void {
		$slots   = array(
			'slots' => array(
				array(
					'sources' => array( 'products' => 'typed' ),
					'default' => '7',
				),
				array(
					'sources' => 'typed',
					'default' => 0,
				),
				array(
					'sources' => array( 'products' => array( 'a' => 5, 'b' => -1, 'c' => 1 ) ),
				),
			),
		);
		$presets = array( 'presets' => array( array( 'picks' => 'typed' ), array( 'picks' => array( 'deck' => '9', 'grip' => 2 ) ) ) );
		self::assertSame( array( 5, 1, 2 ), NamedProducts::ids( $slots, $presets ) );
		self::assertSame( array(), NamedProducts::ids( null, 'typed' ) );
	}
}
