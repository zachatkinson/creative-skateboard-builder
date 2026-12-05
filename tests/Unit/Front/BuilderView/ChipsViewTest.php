<?php
/**
 * The shelf's chips, as a screen reader names them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChipsView;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's UX-9 (D-2058): a chip's name said a number and nothing of what it counts, "Independent,
 * 12". It says the parts it leaves, through `_n()`, as its visible count stays the number alone.
 */
final class ChipsViewTest extends TestCase {

	public function test_a_chip_is_named_by_its_label_and_how_many_parts_it_leaves(): void {
		$shelf  = array(
			'chips' => array(
				array(
					'name'  => 'brand',
					'label' => 'Brand',
					'chips' => array(
						array( 'value' => 'independent', 'label' => 'Independent', 'count' => 12, 'selected' => false ),
						array( 'value' => 'thunder', 'label' => 'Thunder', 'count' => 1, 'selected' => true ),
						array( 'value' => 'venture', 'label' => 'Venture', 'count' => 1200, 'selected' => false ),
					),
				),
			),
		);
		$inputs = ChipsView::chips( $shelf, 'trucks' )[0]['inputs'];
		self::assertSame( array( 'Independent, 12 parts', 'Thunder, 1 part', 'Venture, 1,200 parts' ), array_column( $inputs, 'said' ) );
		self::assertSame( array( '12', '1', '1,200' ), array_column( $inputs, 'count' ), 'the chip shows the number alone' );
	}
}
