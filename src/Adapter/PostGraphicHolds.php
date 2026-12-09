<?php
/**
 * The order that holds a shopper's graphic, on its post.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicHolds;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes the order into the graphic's own meta, `order` in `_cbuild_graphic`, as `PostGraphics` reads it (D-2101,
 * D-2205): the post found by its token, as that class finds it.
 *
 * @since 1.10.0
 */
final class PostGraphicHolds implements GraphicHolds {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order The order's ID.
	 */
	public function hold( string $token, int $order ): void {
		if ( $order < 1 || ! GraphicToken::is( $token ) ) {
			return;
		}
		$found = new WP_Query(
			array(
				'post_type'              => GraphicKeys::POST_TYPE,
				'post_status'            => 'private',
				'name'                   => $token,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
		foreach ( Cast::ints( $found->posts ) as $id ) {
			$meta = Cast::map( get_post_meta( $id, GraphicKeys::META, true ) );
			if ( $id < 1 || Cast::int( $meta['order'] ?? null ) > 0 ) {
				continue;
			}
			$meta['order'] = $order;
			// As PostGraphics writes it: through the post's own meta input, which expects slashed data.
			wp_update_post(
				wp_slash(
					array(
						'ID'         => $id,
						'meta_input' => array( GraphicKeys::META => $meta ),
					)
				)
			);
		}
	}
}
