<?php
/**
 * A layer image as a style's one file.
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
 * A layer image as a style's `url()`, for the board's top and the deck's outline as a mask (#46, D-2162). A style takes
 * one address, not a `srcset`: the largest WebP rendition made, or else AVIF's, or else the image's own file.
 *
 * @since 1.9.0
 */
final class LayerFile {

	/**
	 * A layer image's largest file, as a style's `url()`.
	 *
	 * @since 1.9.0
	 *
	 * @param array<string, mixed> $image The layer's image, or a layer of the underside, which has its `src` and `sources`.
	 */
	public static function style( array $image ): string {
		return self::url( self::address( $image ) );
	}

	/**
	 * One file of a layer image for a style: the largest WebP rendition made, or else AVIF's, or else its own file.
	 * A `srcset` lists its files smallest first.
	 *
	 * @param array<string, mixed> $image The layer's image.
	 */
	private static function address( array $image ): string {
		$sets = ImageSources::sets( $image );
		foreach ( array( 'image/webp', 'image/avif' ) as $type ) {
			$files = explode( ', ', Cast::str( $sets[ $type ] ?? '' ) );
			$last  = explode( ' ', (string) end( $files ) )[0];
			if ( '' !== $last ) {
				return $last;
			}
		}
		return Cast::str( $image['src'] ?? null );
	}

	/**
	 * An address as a style's `url()`: quoted, with every character a URL does not need written as its escape, so
	 * no quote, backslash, space or line in it can end the string or the declaration.
	 *
	 * @param string $address The address.
	 */
	private static function url( string $address ): string {
		return 'url("' . preg_replace_callback( '/[^A-Za-z0-9\-._~:\/?#\[\]@!$&\'()*+,;=%]/', static fn( array $found ): string => rawurlencode( $found[0] ), $address ) . '")';
	}
}
