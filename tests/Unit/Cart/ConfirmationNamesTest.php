<?php
/**
 * The builder's script reads the graphic's confirmations by the names the server gives them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\CartHooks;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-5 (D-3543): `cart.ts`'s `SAID` pattern names the proof, the rights and the soft print's
 * confirmations, which the Store API's add reads under `cbuild` by `GraphicLineKeys` and `GraphicSoftKey`. A name
 * changed on one side would drop the shopper's tick, and the build would be refused as unconfirmed.
 */
final class ConfirmationNamesTest extends TestCase {

	public function test_the_scripts_confirmations_are_the_servers_names_under_its_field(): void {
		$found = preg_match( '/const SAID = \/\^(\w+)\\\\\[\(([\w|]+)\)\\\\\]\$\/;/', SourceCode::code( 'assets/src/builder/cart.ts' ), $said );
		self::assertSame( 1, $found, 'cart.ts holds its SAID pattern' );
		self::assertSame( CartHooks::REQUEST, $said[1] );
		self::assertSame( array( GraphicLineKeys::PROOF, GraphicLineKeys::RIGHTS, GraphicSoftKey::SOFT ), explode( '|', $said[2] ) );
	}
}
