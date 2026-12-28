<?php
/**
 * The queries the kit's Build tab asks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuildTabCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab;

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
		// Each read through its public method, not by reflection (the 1.11.0 release audit's T-1, D-3588).
		$read = array(
			'products' => static fn( array $some ): array => \CreativeBranding\SkateboardBuilder\Admin\BuildTab\ChosenNames::products( $some ),
			'terms'    => static fn( array $some ): array => \CreativeBranding\SkateboardBuilder\Admin\BuildTab\ChosenNames::terms( $some ),
		);
		foreach ( array( 'products' => $products, 'terms' => $terms ) as $method => $ids ) {
			$named   = $read[ $method ];
			$queries = static function ( array $some ) use ( $named ): int {
				global $wpdb;
				wp_cache_flush();
				$before = $wpdb->num_queries;
				self::assertCount( count( $some ), $named( $some ) );
				return $wpdb->num_queries - $before;
			};
			self::assertSame( $queries( array_slice( $ids, 0, 2 ) ), $queries( $ids ), $method );
		}
	}

	// ALL-A-2: a preset's picks and a slot's default are each one product, so Cards::products() never read them together.
	// The tab reads every one it will name in one go, before it draws: six presets ask what one asks, and five slots'
	// defaults what one slot's asks. The fixture's slots had no default, so a query for each went unseen (the 1.11.0
	// audit's ALL-L2-1).
	public function test_the_presets_picks_and_the_slots_defaults_are_read_together_however_many_there_are(): void {
		$this->signedInAs( 'shop_manager' );
		$parts = array();
		for ( $n = 0; $n < 24; $n++ ) {
			$product = new \WC_Product_Simple();
			$product->set_name( 'Part ' . $n );
			$parts[] = $product->save();
		}
		$defaults = array();
		for ( $n = 0; $n < 5; $n++ ) {
			$product = new \WC_Product_Simple();
			$product->set_name( 'Default ' . $n );
			$defaults[] = $product->save();
		}
		$slots   = array_column( KitDocuments::slots()['slots'], 'key' );
		$kit     = static function ( int $presets, int $defaulted ) use ( $parts, $defaults, $slots ): \WC_Product {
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
			$document = KitDocuments::slots();
			for ( $n = 0; $n < $defaulted; $n++ ) {
				$document['slots'][ $n ]['default'] = $defaults[ $n ];
			}
			return KitFactory::kit(
				'Complete ' . $presets . ' ' . $defaulted,
				array(
					Options::META_KIT_SLOTS   => $document,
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
			self::assertStringContainsString( 'Default 0', $panel );
			return $wpdb->num_queries - $before;
		};
		$one  = $kit( 1, 1 );
		$six  = $kit( 6, 1 );
		$five = $kit( 1, 5 );
		self::assertStringContainsString( 'Part 23', $this->panel( $six ), 'the sixth preset names its parts' );
		self::assertStringContainsString( 'Default 4', $this->panel( $five ), 'the fifth slot names its default' );
		self::assertSame( $queries( $one ), $queries( $six ), 'six presets of four parts ask what one asks' );
		self::assertSame( $queries( $one ), $queries( $five ), 'five slots\' defaults ask what one asks' );
	}

	// The 1.11.0 release audit's ALL-A-6 (D-3313): a slot's category, brand or attribute value is often one term, which
	// Cards::terms() read alone, so the tab's queries grew with its slots. Every term the Slots card names is read in
	// one go before it draws: seven slots naming three terms each ask what one slot naming one asks.
	public function test_the_terms_every_slot_names_are_read_together_however_many_slots_name_one(): void {
		$this->signedInAs( 'shop_manager' );
		$this->globalAttribute( 'cbuildply' );
		$term  = static function ( string $name, string $taxonomy ): int {
			$made = wp_insert_term( $name, $taxonomy );
			self::assertIsArray( $made, $taxonomy . ': ' . ( $made instanceof \WP_Error ? $made->get_error_message() : '' ) );
			return (int) $made['term_id'];
		};
		$slots = KitDocuments::slots();
		$kit   = static function ( int $naming ) use ( $slots, $term ): \WC_Product {
			foreach ( $slots['slots'] as $at => $slot ) {
				if ( $at >= $naming ) {
					break;
				}
				$sources = array( 'categories' => array( $term( 'Category ' . $naming . '-' . $at, 'product_cat' ) ) );
				if ( $naming > 1 ) {
					$sources['brands']     = array( $term( 'Brand ' . $at, 'product_brand' ) );
					$sources['attributes'] = array(
						array(
							'taxonomy' => 'pa_cbuildply',
							'terms'    => array( $term( 'Ply ' . $at, 'pa_cbuildply' ) ),
						),
					);
				}
				$slots['slots'][ $at ]['sources'] = $sources;
			}
			return KitFactory::kit( 'Naming ' . $naming, array( Options::META_KIT_SLOTS => $slots ) );
		};
		$queries = function ( \WC_Product $product, string $named ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			self::assertStringContainsString( $named, $this->panel( $product ) );
			return $wpdb->num_queries - $before;
		};
		$one   = $kit( 1 );
		$seven = $kit( count( $slots['slots'] ) );
		// The first draw in the process reads what later draws keep in memory, whichever kit it is.
		$this->panel( KitFactory::kit( 'Warm' ) );
		self::assertSame( $queries( $one, 'Category 1-0' ), $queries( $seven, 'Ply 6' ), 'twenty-one terms ask what one asks' );
	}

	// The rotation read's ROT-A-101: each preset's rider photo asked its thumbnail alone, its attachment and its meta
	// read a preset at a time. They are read with the products the tab names, so six photos ask what one asks.
	public function test_the_presets_photos_are_read_together_however_many_there_are(): void {
		$this->signedInAs( 'shop_manager' );
		$photos = array();
		for ( $n = 0; $n < 6; $n++ ) {
			$photo = self::factory()->attachment->create_object(
				array(
					'file'           => 'rider-' . $n . '.jpg',
					'post_mime_type' => 'image/jpeg',
				)
			);
			wp_update_attachment_metadata(
				$photo,
				array(
					'width'  => 1200,
					'height' => 800,
					'file'   => 'rider-' . $n . '.jpg',
					'sizes'  => array(
						'thumbnail' => array(
							'file'      => 'rider-' . $n . '-150x150.jpg',
							'width'     => 150,
							'height'    => 150,
							'mime-type' => 'image/jpeg',
						),
					),
				)
			);
			$photos[] = $photo;
		}
		$kit     = static function ( int $presets ) use ( $photos ): \WC_Product {
			$rows = array();
			for ( $n = 0; $n < $presets; $n++ ) {
				$rows[] = array(
					'name'  => 'Rider ' . $n,
					'image' => (string) $photos[ $n ],
					'picks' => array(),
				);
			}
			return KitFactory::kit(
				'Riders ' . $presets,
				array(
					Options::META_KIT_PRESETS => array(
						'schema_version' => 1,
						'presets'        => $rows,
					),
				)
			);
		};
		$queries = function ( \WC_Product $product, string $thumbnail ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			self::assertStringContainsString( $thumbnail, $this->panel( $product ) );
			return $wpdb->num_queries - $before;
		};
		$one = $kit( 1 );
		$six = $kit( 6 );
		// The first draw in the process reads what later draws keep in memory, whichever kit it is.
		$this->panel( KitFactory::kit( 'Warm' ) );
		self::assertSame( $queries( $one, 'rider-0-150x150.jpg' ), $queries( $six, 'rider-5-150x150.jpg' ), 'six photos ask what one asks' );
	}
}
