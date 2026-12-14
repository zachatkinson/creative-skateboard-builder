<?php
/**
 * Every key the plugin puts on a cart line is named where PRIVACY.md lists what the cart keeps.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;

/**
 * The 1.10.0 release audit's ALL-O-2 (D-2885): PRIVACY.md's row for the cart named four keys, and 1.10.0 put a fifth
 * on the deck's line, `cbuild_graphic`, with the graphic's token in it. Each key of `Options::cartKeys()` is named in
 * backticks in the row.
 */
final class CartKeysDocsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_the_carts_row_names_every_cart_item_key(): void {
		$row = '';
		foreach ( explode( "\n", (string) file_get_contents( self::ROOT . 'docs/PRIVACY.md' ) ) as $line ) {
			if ( str_starts_with( $line, "| WooCommerce's cart session" ) ) {
				$row = $line;
				break;
			}
		}
		self::assertNotSame( '', $row, "the cart's row in docs/PRIVACY.md" );
		$missing = array();
		foreach ( Options::cartKeys() as $key ) {
			if ( ! str_contains( $row, '`' . $key . '`' ) ) {
				$missing[] = $key;
			}
		}
		self::assertSame( array(), $missing );
	}
}
