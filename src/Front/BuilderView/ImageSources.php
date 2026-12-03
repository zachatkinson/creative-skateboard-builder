<?php
/**
 * An image's sources, by type (C-2, D-1281).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An image's sources, each `srcset` by its type, as the answer has them: what the board's picture and a deck's
 * thumbnail both read.
 *
 * @since 1.7.0
 */
final class ImageSources {

	/**
	 * An image's sources, each srcset by its type.
	 *
	 * @param array<string, mixed> $image The image, as the answer has it.
	 * @return array<array-key, mixed>
	 */
	public static function sets( array $image ): array {
		return array_column( array_map( static fn( mixed $source ): array => Cast::map( $source ), Cast::items( $image['sources'] ?? null ) ), 'srcset', 'type' );
	}
}
