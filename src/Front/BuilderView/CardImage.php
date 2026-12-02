<?php
/**
 * An image from the state's answer as an img's fields: its file, its sources, its size and whether there is one
 * (S14-1, D-1142).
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
 * An image from the state's answer as an img's fields: its file, its sources, its size and whether there is one
 * .
 *
 * @since 1.7.0
 */
final class CardImage {

	/**
	 * A photo as the template binds it: every field there, and whether there is one.
	 *
	 * @param mixed $image The photo, as a card holds it, or null.
	 * @return array{hasImage: bool, src: string, srcset: string, sizes: string, width: int, height: int}
	 */
	public static function image( mixed $image ): array {
		$image = Cast::map( $image );
		return array(
			'hasImage' => array() !== $image,
			'src'      => Cast::str( $image['src'] ?? null ),
			'srcset'   => Cast::str( $image['srcset'] ?? null ),
			'sizes'    => Cast::str( $image['sizes'] ?? null ),
			'width'    => Cast::int( $image['width'] ?? null ),
			'height'   => Cast::int( $image['height'] ?? null ),
		);
	}
}
