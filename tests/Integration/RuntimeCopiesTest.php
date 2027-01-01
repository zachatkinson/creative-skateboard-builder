<?php
/**
 * What another process writes to a product, read past this request's copies.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\RuntimeCopies;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * #449 (D-4277): a queue's job runs in a request that may have read a part before another process changed it. Each
 * copy the request holds goes, so the next read is the tables': the post, its meta, and WooCommerce's copy of its meta.
 */
final class RuntimeCopiesTest extends IntegrationTestCase {

	public function test_the_post_its_meta_and_woocommerces_copy_are_read_again(): void {
		global $wpdb;
		$product = new \WC_Product_Simple();
		$product->set_name( 'Deck' );
		$product->update_meta_data( Options::META_SPECS, array( 'deck_width' => '8.0000' ) );
		$product->save();
		$id    = $product->get_id();
		$other = new \WC_Product_Simple();
		$other->set_name( 'Other' );
		$other->save();
		$read = static fn( int $id ): array => array(
			get_post( $id )?->post_title,
			get_post_meta( $id, Options::META_SPECS, true ),
			wc_get_product( $id )?->get_meta( Options::META_SPECS ),
		);
		$was  = array( 'Deck', array( 'deck_width' => '8.0000' ), array( 'deck_width' => '8.0000' ) );
		self::assertSame( $was, $read( $id ), 'read, and so held by this request' );
		$read( $other->get_id() );

		// Another process changes the post and its meta, around WordPress's API.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The other process.
		$wpdb->update( $wpdb->posts, array( 'post_title' => 'Wider deck' ), array( 'ID' => $id ) );
		$wpdb->update( $wpdb->postmeta, array( 'meta_value' => maybe_serialize( array( 'deck_width' => '9.0000' ) ) ), array( 'post_id' => $id, 'meta_key' => Options::META_SPECS ) );
		$wpdb->update( $wpdb->posts, array( 'post_title' => 'Other renamed' ), array( 'ID' => $other->get_id() ) );
		// phpcs:enable
		self::assertSame( $was, $read( $id ), 'the request still holds the old' );

		RuntimeCopies::drop( $id );
		self::assertSame( array( 'Wider deck', array( 'deck_width' => '9.0000' ), array( 'deck_width' => '9.0000' ) ), $read( $id ) );
		self::assertSame( 'Other', get_post( $other->get_id() )?->post_title, 'a post not named keeps its copy' );
	}
}
