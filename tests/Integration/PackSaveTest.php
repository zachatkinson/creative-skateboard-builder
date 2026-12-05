<?php
/**
 * The Mixed pack card's save, on the product WooCommerce is about to save.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackSave;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Product_Simple;

/**
 * The card puts `_cbuild_pack` on the product it is handed in `woocommerce_admin_process_product_object`, through
 * `PackMeta::put()`, the one shape writer, and WooCommerce's own save writes it. The release audit's COH-15 sent it
 * through `WheelPacks::write()`, which loads a fresh copy and saves it, so one admin save saved the product twice and
 * `save_post` and `woocommerce_update_product` fired twice; COH-15 stays rejected (D-2010).
 */
final class PackSaveTest extends IntegrationTestCase {

	public function tear_down(): void {
		unset( $_POST['cbuild_pack'], $_POST['cbuild_pack_wheels'], $_POST['cbuild_pack_mixed'] );
		parent::tear_down();
	}

	// WooCommerce 11.3.1 fires `woocommerce_update_product` once a save (class-wc-product-data-store-cpt.php:401).
	public function test_one_admin_save_of_the_card_saves_the_product_once(): void {
		$pack = new WC_Product_Simple();
		$pack->set_name( 'Mixed pack' );
		$pack->save();
		$_POST['cbuild_pack']       = '1';
		$_POST['cbuild_pack_mixed'] = '1';
		$saves                      = 0;
		$count                      = static function ( int $id ) use ( $pack, &$saves ): void {
			$saves += $id === $pack->get_id() ? 1 : 0;
		};
		add_action( 'woocommerce_update_product', $count );

		$loaded = wc_get_product( $pack->get_id() );
		( new PackSave( $this->service( WheelPacks::class ) ) )->store( $loaded, Inputs::product() );
		$loaded->save();
		remove_action( 'woocommerce_update_product', $count );

		self::assertSame( 1, $saves, 'the product is saved once, by WooCommerce' );
		clean_post_cache( $pack->get_id() );
		self::assertSame( array( 'wheels' => array(), 'mixed' => true ), PackMeta::read( wc_get_product( $pack->get_id() )->get_meta( PackMeta::KEY, true ) ), 'the tick saved with it' );
	}
}
