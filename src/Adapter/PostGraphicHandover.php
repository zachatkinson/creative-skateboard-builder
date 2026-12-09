<?php
/**
 * A visitor's graphics' posts handed to their account.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Port\GraphicHandover;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes the new owner where PostGraphics keeps it: the post's title, and its author, by which an account's graphics
 * are found (audit #15, D-2233).
 *
 * @since 1.10.0
 */
final class PostGraphicHandover implements GraphicHandover {

	/**
	 * At most as many as PostGraphics reads an owner's: a visitor keeps 20 at most (`UploadLimits::COUNT_MAX`).
	 */
	private const int MOST = 100;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $from The owner's key they have now.
	 * @param string $to   The owner's key they go to.
	 */
	public function give( string $from, string $to ): int {
		if ( $from === $to ) {
			return 0;
		}
		$author = GraphicOwner::kept( $to )->userId();
		$given  = 0;
		// A visitor's are found by the title among the graphics alone, as PostGraphics::ofOwner() finds them.
		foreach ( GraphicPosts::found(
			array(
				'title'          => $from,
				'posts_per_page' => self::MOST,
			) 
		) as $post ) {
			// As PostGraphics writes it: slashed, which wp_update_post() unslashes.
			$updated = wp_update_post(
				wp_slash(
					array(
						'ID'          => $post->ID,
						'post_title'  => $to,
						'post_author' => $author,
					)
				)
			);
			$given  += is_int( $updated ) && $updated > 0 ? 1 : 0;
		}
		return $given;
	}
}
