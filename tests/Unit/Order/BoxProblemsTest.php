<?php
/**
 * Tests for BoxProblems.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\BoxProblems;
use PHPUnit\Framework\TestCase;

/**
 * D-1611: the Build box's list, the order's problems first, then each build's in order.
 */
final class BoxProblemsTest extends TestCase {

	public function test_the_orders_problems_come_first_then_each_builds(): void {
		self::assertSame(
			array( 'order', 'first a', 'first b', 'second' ),
			BoxProblems::of(
				array(
					'problems' => array( 'order' ),
					'builds'   => array(
						array( 'problems' => array( 'first a', 'first b' ) ),
						array( 'problems' => array() ),
						array( 'problems' => array( 'second' ) ),
					),
				)
			)
		);
		self::assertSame( array(), BoxProblems::of( array( 'problems' => array(), 'builds' => array() ) ), 'nothing to list' );
	}
}
