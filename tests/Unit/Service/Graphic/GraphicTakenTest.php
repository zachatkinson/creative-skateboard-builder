<?php
/**
 * An order takes the graphics its lines carry.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Service\GraphicTaken;
use CreativeBranding\SkateboardBuilder\Service\OrderedNames;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeGraphicHolds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's P-8 (D-3025): what `GraphicOrderHooks::hold()` did line by line. GraphicReleaseTest and
 * GraphicNamesTest prove it through the hook on a WooCommerce order.
 */
#[CoversClass( GraphicTaken::class )]
final class GraphicTakenTest extends TestCase {

	private const string FIRST  = '0123456789abcdef0123456789abcdef';
	private const string SECOND = 'fedcba9876543210fedcba9876543210';

	public function test_the_order_holds_each_graphic_and_each_is_named_by_its_stem(): void {
		$holds    = new FakeGraphicHolds();
		$graphics = new InMemoryGraphics();
		( new GraphicTaken( $holds, new OrderedNames( $graphics, $graphics ) ) )->by( 12, array( self::FIRST, self::SECOND ) );
		self::assertSame( array( array( 'hold', self::FIRST, 12 ), array( 'hold', self::SECOND, 12 ) ), $holds->calls );
		self::assertSame( array( self::FIRST, self::SECOND ), array_keys( $graphics->renamed ) );
	}

	public function test_an_order_with_no_graphic_holds_and_names_nothing(): void {
		$holds    = new FakeGraphicHolds();
		$graphics = new InMemoryGraphics();
		( new GraphicTaken( $holds, new OrderedNames( $graphics, $graphics ) ) )->by( 12, array() );
		self::assertSame( array(), $holds->calls );
		self::assertSame( array(), $graphics->renamed );
	}
}
