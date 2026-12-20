<?php
/**
 * HeldBuild.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\HeldBuild;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryCart;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A plain add names no build to replace. D-3730's one home for the line's match (BuildLine::key) read the cart's lines
 * first and then found nothing for an empty ID; on the shop's cart each read is the session's cart, two a plain add,
 * and the cart benchmark's add went from 58 queries to 60 (CI run 50465361398).
 */
#[CoversClass( HeldBuild::class )]
final class HeldBuildTest extends TestCase {

	public function test_an_empty_id_holds_no_build_and_reads_no_line_of_the_cart(): void {
		$cart = new InMemoryCart();
		$cart->add( 7, 1, 'kit', 'deck' );

		self::assertNull( HeldBuild::in( $cart, '' ) );
		self::assertSame( 0, $cart->linesRead, 'a plain add reads no line of the cart' );
	}

	public function test_an_id_no_line_holds_reads_the_lines_once_and_holds_nothing(): void {
		$cart = new InMemoryCart();
		$cart->add( 7, 1, 'kit', 'deck' );

		self::assertNull( HeldBuild::in( $cart, '6f1c2a5e-0b7d-4c3a-9e21-3d4b5c6a7f80' ) );
		self::assertSame( 1, $cart->linesRead );
	}
}
