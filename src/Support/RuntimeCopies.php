<?php
/**
 * What this request holds of products.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drops what this request holds of products, so they are read from the shop as it is now. Action Scheduler runs a
 * batch of jobs in one request and empties WordPress's runtime cache only once the batch is done, so what an earlier
 * job read of a part can be older than another request's change (#416, #449, D-4277). A product's post, its meta and
 * WooCommerce's copy of its meta are what a part's index and row read.
 *
 * @since 1.16.0
 */
final class RuntimeCopies {

	/**
	 * Drop this request's copies of these posts.
	 *
	 * @since 1.16.0
	 *
	 * @param int ...$ids Posts' IDs.
	 */
	public static function drop( int ...$ids ): void {
		foreach ( $ids as $id ) {
			wp_cache_delete( $id, 'posts' );
			wp_cache_delete( $id, 'post_meta' );
			\WC_Cache_Helper::invalidate_cache_group( 'object_' . $id );
		}
	}
}
