<?php
/**
 * The part an add to the cart names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\AddedPart;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's SRV-6 (D-3872): "the part an add names", the variation where one is chosen, else the
 * product, was written five times in the cart's hooks and answers, and once more in `WooCart`. One rule, one home.
 */
#[CoversClass( AddedPart::class )]
final class AddedPartTest extends TestCase {

	public function test_the_variation_where_one_is_chosen_else_the_product(): void {
		self::assertSame( 12, AddedPart::of( 9, 12 ) );
		self::assertSame( 12, AddedPart::of( '9', '12' ), 'as WooCommerce\'s hooks hand them, strings too' );
		self::assertSame( 1, AddedPart::of( 9, 1 ), 'the lowest ID a variation has' );
		self::assertSame( 9, AddedPart::of( 9, 0 ) );
		self::assertSame( 9, AddedPart::of( 9, null ), 'no variation sent' );
		self::assertSame( 9, AddedPart::of( 9, -3 ), 'no variation has a negative ID' );
		self::assertSame( 0, AddedPart::of( null, null ) );
	}

	public function test_the_carts_readers_of_an_add_ask_it_and_write_the_rule_nowhere_else(): void {
		$rule = '/(\$variation|Cast::int\( \$variation \)|Cast::int\( \$item\[\'variation_id\'\] \?\? 0 \)) > 0 \?/';
		foreach ( array( 'Cart/ArtRequiredAnswer.php', 'Cart/DeckAloneHooks.php', 'Cart/GraphicCartHooks.php', 'Adapter/WooCart.php' ) as $file ) {
			$code = SourceCode::code( 'src/' . $file );
			self::assertSame( 0, preg_match( $rule, $code ), $file . ' writes the rule itself' );
			self::assertStringContainsString( 'AddedPart::of(', $code, $file . ' asks AddedPart' );
		}
	}
}
