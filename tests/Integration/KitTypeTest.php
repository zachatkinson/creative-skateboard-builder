<?php
/**
 * "Is this a kit?", answered in one place (S4-12).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Support\KitType;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Product_Simple;

final class KitTypeTest extends IntegrationTestCase {

	// The 1.6.0 audit's S4-12: the kit type was checked seven ways; a second kit type would be missed by five.
	public function test_a_kit_is_known_by_its_product_or_its_id_and_nothing_else_is_a_kit(): void {
		$kit  = KitFactory::kit();
		$part = new WC_Product_Simple();
		$part->set_name( 'Deck' );
		$part->save();

		self::assertTrue( KitType::is( $kit ) );
		self::assertTrue( KitType::is( $kit->get_id() ) );
		self::assertTrue( KitType::is( PostId::of( (string) $kit->get_id() ) ), 'digits are read as an ID first (COH-10)' );
		self::assertFalse( KitType::is( $part ) );
		self::assertFalse( KitType::is( $part->get_id() ) );
		foreach ( array( 0, -1, (string) $kit->get_id(), $kit->get_id() . "\n", null, 'kit', $kit->get_id() + 1000 ) as $not ) {
			self::assertFalse( KitType::is( $not ), var_export( $not, true ) );
		}
	}
}
