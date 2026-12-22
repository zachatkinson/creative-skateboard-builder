<?php
/**
 * OwnDifferences.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\OwnDifferences;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use PHPUnit\Framework\TestCase;

/**
 * #391 (D-4065): the Settings card lists only how a kit differs from the shop's defaults.
 */
final class OwnDifferencesTest extends TestCase {

	public function test_a_kit_that_sets_every_feature_at_the_shops_values_differs_in_nothing(): void {
		$shop = ShopSwitches::read( null );
		self::assertSame( array(), OwnDifferences::of( $shop, ShopSwitches::owned( $shop->fresh() ) ) );
	}

	public function test_only_the_kits_own_values_that_are_not_the_shops_are_listed_in_the_cards_order(): void {
		$shop     = ShopSwitches::read( array( 'switch_defaults' => array( 'ratings' => false ) ) );
		$document = ShopSwitches::owned( $shop->fresh() );
		$document = ShopSwitches::set( $document, 'board_view', '2d' );
		$document = ShopSwitches::set( $document, 'swaps', false );
		$document = ShopSwitches::set( $document, 'ratings', true );
		self::assertSame(
			array(
				'swaps'      => false,
				'ratings'    => true,
				'board_view' => '2d',
			),
			OwnDifferences::of( $shop, $document )
		);
	}

	public function test_a_feature_that_follows_the_shop_is_no_difference_whatever_it_holds(): void {
		$shop     = ShopSwitches::read( null );
		$document = ShopSwitches::set( $shop->fresh(), 'swaps', false );
		self::assertSame( array(), OwnDifferences::of( $shop, $document ), 'every switch follows the shop' );
		$document['shop_switches'] = array_values( array_diff( ShopSwitches::SWITCHES, array( 'swaps' ) ) );
		self::assertSame( array( 'swaps' => false ), OwnDifferences::of( $shop, $document ), 'once its own' );
	}

	public function test_a_kit_whose_settings_do_not_read_differs_in_nothing(): void {
		self::assertSame( array(), OwnDifferences::of( ShopSwitches::read( null ), array( 'schema_version' => 2 ) ) );
	}
}
