<?php
/**
 * A graphic's record, written only over what was read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Port\GraphicMetaSwap;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A repository: SQL lives here (docs/STANDARDS.md). The write is a compare-and-swap, which the meta API has no call for that the plugin may use, and the post's cached meta is dropped after it.

/**
 * `_cbuild_graphic` on a graphic's own post, changed in one UPDATE whose WHERE holds the value read, as the review's
 * hold is taken over (D-2830): of two requests that read the same record, one changes the row and the other is told it
 * did not (the whole pass's ALL-E13, D-2838). The post is the plugin's own type, never a product or an order.
 *
 * @since 1.10.0
 */
final class GraphicMetaRepository implements GraphicMetaSwap {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int                  $post The graphic's post's ID.
	 * @param mixed                $from The record exactly as it was read.
	 * @param array<string, mixed> $to   The record to keep.
	 */
	public function swap( int $post, mixed $from, array $to ): bool {
		global $wpdb;
		$changed = $wpdb->query(
			$wpdb->prepare(
				'UPDATE %i SET meta_value = %s WHERE post_id = %d AND meta_key = %s AND meta_value = %s',
				$wpdb->postmeta,
				maybe_serialize( $to ),
				$post,
				GraphicKeys::META,
				maybe_serialize( $from )
			)
		);
		// Whoever wrote it, the cached copy is no longer the table's.
		wp_cache_delete( $post, 'post_meta' );
		return 1 === $changed;
	}
}
