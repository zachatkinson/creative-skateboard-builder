<?php
/**
 * The Store API's status for each refusal of a build's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\GraphicRefusalStatus;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's ALL-F-2 (D-3024): `cbuild_graphic_not_on_deck` was answered 400 where a build is added and 409
 * where the cart is checked. One status a refusal, in one map, which `docs/HOOKS.md` says.
 */
final class GraphicRefusalStatusTest extends TestCase {

	public function test_each_refusal_has_one_status(): void {
		self::assertSame( 409, GraphicRefusalStatus::of( OrderRefusal::NotOnDeck ) );
		self::assertSame( 400, GraphicRefusalStatus::of( OrderRefusal::TooSoft ) );
		self::assertSame( 400, GraphicRefusalStatus::of( OrderRefusal::Unconfirmed ) );
		self::assertCount( 3, OrderRefusal::cases(), 'a new refusal is given its status here' );
	}

	public function test_the_cart_hooks_write_no_status_of_their_own(): void {
		$code = SourceCode::of( __DIR__ . '/../../../src/Cart/GraphicCartHooks.php' );
		self::assertSame( 0, preg_match( '/\b[45]\d\d\b/', $code ), 'a status is the map\'s' );
		self::assertSame( 2, substr_count( $code, 'GraphicRefused::error(' ), 'where a build is added, and where the cart is checked' );
		self::assertSame( 1, substr_count( SourceCode::of( __DIR__ . '/../../../src/Cart/GraphicRefused.php' ), 'GraphicRefusalStatus::of(' ), 'the error is built once (W4-10, D-3956)' );
	}

	public function test_the_documented_statuses_are_the_maps(): void {
		$hooks = (string) file_get_contents( __DIR__ . '/../../../docs/HOOKS.md' );
		foreach ( OrderRefusal::cases() as $refusal ) {
			self::assertStringContainsString( '`' . $refusal->value . '` (' . GraphicRefusalStatus::of( $refusal ), $hooks, $refusal->value );
		}
	}
}
