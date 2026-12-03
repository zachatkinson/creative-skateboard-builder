<?php
/**
 * LayerPlace.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\LayerPlace;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-5: the builder's board and the order's board place a layer with the same four custom
 * properties, the same decimals and the same ratio, written once.
 */
final class LayerPlaceTest extends TestCase {

	public function test_a_layer_is_placed_as_shares_of_its_board_with_at_most_four_decimals(): void {
		self::assertSame(
			'--cbuild-layer-x:12.5%;--cbuild-layer-y:33.3333%;--cbuild-layer-width:75%;--cbuild-layer-height:0%',
			LayerPlace::of( 25, 100, 150, 0, 200, 300 )
		);
	}

	public function test_a_decimal_is_written_with_a_point_and_no_trailing_zeros(): void {
		self::assertSame( array( '100', '0.5', '0.3333', '0' ), array_map( LayerPlace::decimal( ... ), array( 100.0, 0.5, 1 / 3, 0.00001 ) ) );
	}

	public function test_the_boards_ratio_is_its_width_over_its_height(): void {
		self::assertSame( '--cbuild-board-ratio:200 / 800', LayerPlace::ratio( 200, 800 ) );
	}

	public function test_the_front_writes_no_layer_place_of_its_own(): void {
		$source = (string) file_get_contents( __DIR__ . '/../../../src/Front/BuilderView/BoardPicture.php' );
		self::assertDoesNotMatchRegularExpression( '/--cbuild-layer-x|%\.4F|--cbuild-board-ratio/', $source, 'C-5: through LayerPlace' );
	}
}
