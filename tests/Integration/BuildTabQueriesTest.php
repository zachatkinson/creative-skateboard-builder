<?php
/**
 * The queries the kit's Build tab asks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuildTabCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * Spec, Performance: the tab names a list of products or terms, and reads the presets' picks and the slots' defaults,
 * in queries that do not grow with how many there are.
 *
 * Through the tab, {@see BuildTab}; from BuildTabTest, split by job (D-3466).
 */
final class BuildTabQueriesTest extends BuildTabCase {

	// The M9 audit's minor 11: a slot's list of products, or of terms, is read together, so it asks as many queries
	// for twelve as for two.
	public function test_a_list_of_products_or_terms_is_named_in_queries_that_do_not_grow_with_it(): void {
		$products = array();
		$terms    = array();
		for ( $n = 0; $n < 12; $n++ ) {
			$product = new \WC_Product_Simple();
			$product->set_name( 'Deck ' . $n );
			$products[] = $product->save();
			$terms[]    = (int) wp_insert_term( 'Category ' . $n, 'product_cat' )['term_id'];
		}
		foreach ( array( 'products' => $products, 'terms' => $terms ) as $method => $ids ) {
			$named   = new \ReflectionMethod( \CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards::class, $method );
			$queries = static function ( array $some ) use ( $named ): int {
				global $wpdb;
				wp_cache_flush();
				$before = $wpdb->num_queries;
				self::assertCount( count( $some ), $named->invoke( null, $some ) );
				return $wpdb->num_queries - $before;
			};
			self::assertSame( $queries( array_slice( $ids, 0, 2 ) ), $queries( $ids ), $method );
		}
	}

	// ALL-A-2: a preset's picks and a slot's default are each one product, so Cards::products() never read them together.
	// The tab reads every one it will name in one go, before it draws: six presets ask what one asks.
	public function test_the_presets_picks_and_the_slots_defaults_are_read_together_however_many_there_are(): void {
		$this->as( 'shop_manager' );
		$parts = array();
		for ( $n = 0; $n < 24; $n++ ) {
			$product = new \WC_Product_Simple();
			$product->set_name( 'Part ' . $n );
			$parts[] = $product->save();
		}
		$slots   = array_column( KitDocuments::slots()['slots'], 'key' );
		$kit     = static function ( int $presets ) use ( $parts, $slots ): \WC_Product {
			$rows = array();
			for ( $n = 0; $n < $presets; $n++ ) {
				$picks = array();
				foreach ( array_slice( $slots, 0, 4 ) as $at => $slot ) {
					$picks[ $slot ] = $parts[ $n * 4 + $at ];
				}
				$rows[] = array(
					'name'  => 'Preset ' . $n,
					'picks' => $picks,
				);
			}
			return KitFactory::kit(
				'Complete ' . $presets,
				array(
					Options::META_KIT_PRESETS => array(
						'schema_version' => 1,
						'presets'        => $rows,
					),
				)
			);
		};
		$queries = function ( \WC_Product $product ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$panel  = $this->panel( $product );
			self::assertStringContainsString( 'Part 0', $panel );
			return $wpdb->num_queries - $before;
		};
		$one = $kit( 1 );
		$six = $kit( 6 );
		self::assertStringContainsString( 'Part 23', $this->panel( $six ), 'the sixth preset names its parts' );
		self::assertSame( $queries( $one ), $queries( $six ), 'six presets of four parts ask what one asks' );
	}
}
