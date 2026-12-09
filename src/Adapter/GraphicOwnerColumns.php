<?php
/**
 * Where a graphic's post keeps its owner.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The owner's key in the post's title, and the account's user ID, 0 for a visitor, as its author, by which an account's
 * graphics are found (audit #15, D-2233). PostGraphics writes them as a graphic is kept, and PostGraphicHandover as it
 * changes hands: one rule (the lane audit's should-fix 3, D-2741).
 *
 * @since 1.10.0
 */
final class GraphicOwnerColumns {

	/**
	 * The post's columns for an owner.
	 *
	 * @since 1.10.0
	 *
	 * @param string $owner The owner's key.
	 * @return array{post_title: string, post_author: int}
	 */
	public static function of( string $owner ): array {
		return array(
			'post_title'  => $owner,
			'post_author' => GraphicOwner::kept( $owner )->userId(),
		);
	}
}
