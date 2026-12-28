<?php
/**
 * The graphics' posts a handover left with their owner.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\GraphicsLeft;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds an owner's graphics by the post's title, as `PostGraphicHandover` finds those it moves, and counts them.
 *
 * @since 1.14.0
 */
final class PostGraphicsLeft implements GraphicsLeft {

	/**
	 * At most as many as `PostGraphicHandover` moves at once.
	 */
	private const int MOST = 100;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 *
	 * @param string $owner The owner's key.
	 */
	public function left( string $owner ): int {
		return count(
			GraphicPosts::found(
				array(
					'title'          => $owner,
					'posts_per_page' => self::MOST,
				)
			)
		);
	}
}
