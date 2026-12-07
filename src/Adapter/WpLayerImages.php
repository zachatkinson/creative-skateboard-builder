<?php
/**
 * Layer images from the Media Library.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use WC_Product;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads an attachment's file as WpLayerFile finds it: the type is the file's own, since an output format mapping can
 * put an AVIF under an attachment WordPress calls a PNG (D-210). Whether the background is transparent is read from
 * the four corners, where a cut-out shot nose up has no board: GD where it reads the type, Imagick where it has the
 * type's coder, and not known with neither. Only the corners are read, so a large image costs one decode and four
 * lookups (D-190).
 *
 * @since 0.7.0
 */
final class WpLayerImages implements LayerImages {

	/**
	 * The libraries that may read the corners: `gd` and `imagick`, in the order tried.
	 */
	public const LIBRARIES = array( 'gd', 'imagick' );

	/**
	 * Constructor.
	 *
	 * @since 0.7.0
	 *
	 * @param list<string>     $libraries The libraries to try, from LIBRARIES; tests name one, or none.
	 * @param ProductMeta|null $meta      Reads several parts' meta in one query; without it each is read alone.
	 */
	public function __construct( private array $libraries = self::LIBRARIES, private ?ProductMeta $meta = null ) {}

	/**
	 * What is known of an attachment's file.
	 *
	 * @since 0.7.0
	 *
	 * @param int $attachment The attachment's ID.
	 */
	public function facts( int $attachment ): ?ImageFacts {
		$post = get_post( $attachment );
		if ( ! $post instanceof WP_Post || 'attachment' !== $post->post_type || ! wp_attachment_is_image( $post ) ) {
			return null;
		}
		// A layer's type: the file WpLayerFile reads, its type from its first bytes. Another image keeps its own, for
		// the refusal to name.
		$layer = WpLayerFile::of( $attachment, $this->libraries );
		$file  = $layer['path'] ?? get_attached_file( $attachment );
		$size  = is_string( $file ) && is_readable( $file ) ? wp_getimagesize( $file ) : false;
		if ( ! is_string( $file ) || ! is_array( $size ) ) {
			return null;
		}
		$type = $layer['type'] ?? ( is_string( $size['mime'] ?? null ) ? $size['mime'] : (string) get_post_mime_type( $post ) );
		// Only an AVIF the host cannot read is refused for it: a PNG or WebP with no library to read it is checked for
		// its type and size alone, as before 0.7.0 allowed AVIF (PICTURE.md; the spec review of the fixes, D-210).
		$readable = 'image/avif' !== $type || WpLayerFile::reads( $type, $this->libraries );
		return new ImageFacts( $type, (int) $size[0], (int) $size[1], ClearCorners::of( $this->libraries, $file, $type ), $readable );
	}

	/**
	 * The parts among these that have a layer image, their own or their parent's, still an image in the Media Library.
	 *
	 * @since 0.7.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return list<int>
	 */
	public function layered( int ...$parts ): array {
		$found = $this->attachments( ...$parts );
		return array_values( array_filter( $parts, static fn( int $part ): bool => isset( $found[ $part ] ) ) );
	}

	/**
	 * A part's layer image.
	 *
	 * @since 0.7.0
	 *
	 * @param int $part A product's or variation's ID.
	 */
	public function attachment( int $part ): ?int {
		return $this->attachments( $part )[ $part ] ?? null;
	}

	/**
	 * The layer images of these parts, read together: the parts' meta in one query, their posts, terms and WordPress
	 * meta in three more, their parents' in another where a variation has none of its own, and the images' posts and
	 * meta in two more, however many parts there are (D-202, D-308).
	 *
	 * @since 0.7.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return array<int, int> The attachment's ID by part, for the parts that have one.
	 */
	public function attachments( int ...$parts ): array {
		$this->meta?->prime( ...$parts );
		// WooCommerce reads each product's post meta and its terms through WordPress's caches: where they are not read
		// yet, as a step's decks are for their boards, three queries for them all, not two for each (D-308).
		$cold = array_values( array_filter( array_unique( $parts ), static fn( int $part ): bool => false === wp_cache_get( $part, 'post_meta' ) ) );
		if ( count( $cold ) > 1 ) {
			_prime_post_caches( $cold, true, true );
		}
		$images = array_map(
			static fn( array $found ): int => $found[0],
			OwnOrParent::of(
				$parts,
				static function ( int $part ): ?array {
					$product = wc_get_product( $part );
					return $product instanceof WC_Product ? array( PartMeta::layer( $product ), $product->is_type( 'variation' ) ? $product->get_parent_id() : 0 ) : null;
				},
				fn( array $parents ) => $this->meta?->prime( ...$parents ),
				static function ( int $owner ): int {
					$product = wc_get_product( $owner );
					return $product instanceof WC_Product ? PartMeta::layer( $product ) : 0;
				}
			)
		);
		if ( count( array_unique( $images ) ) > 1 ) {
			_prime_post_caches( array_values( array_unique( $images ) ), false, true );
		}
		return array_filter( $images, static fn( int $image ): bool => wp_attachment_is_image( $image ) );
	}

	/**
	 * An image's own file.
	 *
	 * @since 0.7.0
	 *
	 * @param int $attachment The attachment's ID.
	 * @return array{url: string, width: int, height: int}|null
	 */
	public function image( int $attachment ): ?array {
		$source = wp_attachment_is_image( $attachment ) ? wp_get_attachment_image_src( $attachment, 'full' ) : false;
		if ( ! is_array( $source ) || $source[1] < 1 || $source[2] < 1 ) {
			return null;
		}
		return array(
			'url'    => $source[0],
			'width'  => $source[1],
			'height' => $source[2],
		);
	}
}
