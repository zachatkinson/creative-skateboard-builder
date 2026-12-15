<?php
/**
 * The queries the shop's defaults ask of every kit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * The 1.11.0 release audit's D-16 (D-3567): the settings page lists the kits that set their own features on every
 * view, and saving the defaults writes them into each kit that follows them. Both read every kit's product and meta,
 * one kit at a time, about four queries each. They are read together; what is left is WooCommerce's own read of each
 * product's meta through its CRUD (`WC_Data::read_meta_data()`, abstract-wc-data.php, one query a product), so four
 * more kits ask four more queries at most.
 */
final class ShopDefaultsQueriesTest extends IntegrationTestCase {

	public function tear_down(): void {
		$settings = get_option( Options::SETTINGS, array() );
		if ( is_array( $settings ) ) {
			unset( $settings['switch_defaults'] );
			update_option( Options::SETTINGS, $settings );
		}
		parent::tear_down();
	}

	public function test_the_kits_are_read_together_however_many_there_are(): void {
		$port = $this->service( ShopDefaults::class );
		self::assertInstanceOf( ShopDefaults::class, $port );
		// Kits that set every feature themselves: the list names them, and the save reads them and writes none.
		$own     = array( Options::META_KIT_SETTINGS => array( 'shop_switches' => array() ) );
		$queries = static function ( callable $run ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$run();
			return $wpdb->num_queries - $before;
		};
		$list    = static fn(): array => $port->overriding();
		$save    = static function () use ( $port ): void {
			$port->save( ShopSwitches::read( null ) );
		};
		KitFactory::kit( 'Own 0', $own );
		KitFactory::kit( 'Own 1', $own );
		$listed = $queries( $list );
		$saved  = $queries( $save );
		for ( $n = 2; $n < 6; $n++ ) {
			KitFactory::kit( 'Own ' . $n, $own );
		}
		self::assertCount( 6, $port->overriding() );
		self::assertLessThanOrEqual( $listed + 4, $queries( $list ), 'the kits that set their own, listed' );
		self::assertLessThanOrEqual( $saved + 4, $queries( $save ), 'the kits read when the defaults are saved' );
	}
}
