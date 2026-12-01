<?php
/**
 * A new kit from an existing one, through WooCommerce's Duplicate.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Admin_Duplicate_Product;

/**
 * The options audit's A1 (D-606): a shop starts a kit from another with WooCommerce's "Copy to a new draft", which copies
 * every meta key a plugin does not exclude (`class-wc-admin-duplicate-product.php`, `product_duplicate()`, from line
 * 134). The plugin excludes none, so the copy is a draft kit with every document of the original. Its Builder page is the
 * original's, a page that holds the original's Builder block and not the copy's, so the copy's builder is on its own
 * page until its Build tab chooses one.
 */
final class KitDuplicateTest extends IntegrationTestCase {

	public function test_a_duplicated_kit_keeps_every_document_and_starts_on_its_own_page(): void {
		$page     = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
		$layout   = array(
			'schema_version' => 1,
			'stage_side'     => 'right',
			'board_size'     => 'balanced',
			'search'         => 'own',
		);
		$settings = array(
			'schema_version' => 1,
			'view_3d'        => true,
			'tricks'         => false,
			'builder_page'   => $page,
		);
		$original = KitFactory::kit(
			'Street complete',
			array(
				Options::META_KIT_LAYOUT   => $layout,
				Options::META_KIT_SETTINGS => $settings,
			)
		);
		wp_update_post(
			array(
				'ID'           => $page,
				'post_content' => '<!-- wp:creative-skateboard-builder/builder {"kit":' . $original->get_id() . '} /-->',
			)
		);
		$address = $this->service( BuilderAddress::class );
		self::assertSame( $page, $address->page( $original->get_id() ), 'the original is built on its Builder page' );

		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-duplicate-product.php';
		$copy = ( new WC_Admin_Duplicate_Product() )->product_duplicate( $original );
		wp_cache_flush();
		$read = wc_get_product( $copy->get_id() );

		self::assertInstanceOf( KitProduct::class, $read, 'the copy is a kit' );
		self::assertNotSame( $original->get_id(), $read->get_id() );
		self::assertSame( 'draft', $read->get_status(), 'and a draft, as every copy is' );
		$keys = array(
			Options::META_KIT_SLOTS,
			Options::META_KIT_RULES,
			Options::META_KIT_PRESETS,
			Options::META_KIT_ASSEMBLY,
			Options::META_KIT_LAYOUT,
			Options::META_KIT_SETTINGS,
		);
		$kept = wc_get_product( $original->get_id() );
		self::assertInstanceOf( KitProduct::class, $kept );
		foreach ( $keys as $key ) {
			self::assertNotNull( $kept->document( $key ), "the original has {$key}" );
			self::assertSame( $kept->document( $key ), $read->document( $key ), "the copy has the original's {$key}" );
		}

		// The copy names the original's page, which holds the original's block: its builder is on its own page.
		self::assertSame( 0, $address->page( $read->get_id() ), 'the copy\'s builder is on its own page' );
		self::assertSame( $page, $address->page( $original->get_id() ), 'and the original keeps its Builder page' );
	}
}
