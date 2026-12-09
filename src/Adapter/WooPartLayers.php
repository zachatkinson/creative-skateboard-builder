<?php
/**
 * The parts' own layer images through WooCommerce's products, and the Media Library's images by file name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\NamedLayers;
use CreativeBranding\SkateboardBuilder\Port\PartLayers;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's own layer image is its `_cbuild_layer` meta, read and written through the product's CRUD, as the Part specs
 * panel's field writes it; the save queues the part's index job (IndexHooks). An image is found by its file's name
 * among the attachments whose stored file holds that name, then held to it exactly: the file uploaded, or the copy
 * WordPress scaled from a large one (`-scaled`, whose original's name `wp_get_original_image_path()` gives).
 *
 * @since 1.0.0
 */
final class WooPartLayers implements PartLayers, NamedLayers {

	/**
	 * The most images with one name read: two are already ambiguous, and are refused so.
	 */
	private const LOOKED = 20;

	/**
	 * The names one query looks up, and the most images it reads: a page that fills is asked again a name at a time.
	 */
	private const NAMES = 40;
	private const PAGE  = 100;

	/**
	 * Each part's own layer image, and whether it is a variation. The images' posts and meta are read with them, so
	 * their file names cost nothing more.
	 *
	 * @since 1.0.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return array<int, array{own: int, variation: bool}>
	 */
	public function owned( int ...$parts ): array {
		// Read together, and the layer image by the one rule every reader keeps (the 1.6.0 audit's S4-10, D-1828).
		$loaded = ( new Products() )->load( ...$parts );
		$owned  = array();
		foreach ( $parts as $part ) {
			$product = $loaded[ $part ] ?? null;
			if ( null !== $product ) {
				$owned[ $part ] = array(
					'own'       => PartMeta::layer( $product ),
					'variation' => $product->is_type( 'variation' ),
				);
			}
		}
		// The images' posts and meta, read together, so each image's file name that follows (`fileName()`, for the
		// export's column and the import's own-image check) asks no query of its own (the 1.9.0 audit's ALL-A2-2).
		$images = array_values( array_unique( array_filter( array_column( $owned, 'own' ), static fn( int $image ): bool => $image > 0 ) ) );
		if ( array() !== $images ) {
			_prime_post_caches( $images, false, true );
		}
		return $owned;
	}

	/**
	 * The images whose file has this name.
	 *
	 * @since 1.0.0
	 *
	 * @param string $file A file's name.
	 * @return list<int>
	 */
	public function named( string $file ): array {
		return $this->allNamed( $file )[ $file ] ?? array();
	}

	/**
	 * The images with each of these names, looked up a few dozen names a query. A query that fills its page may have
	 * left an image out, so its names are then asked one at a time, as many as `LOOKED` each.
	 *
	 * @since 1.7.0
	 *
	 * @param string ...$files Files' names.
	 * @return array<string, list<int>>
	 */
	public function allNamed( string ...$files ): array {
		$asked = array();
		$named = array();
		foreach ( $files as $file ) {
			$named[ $file ] = array();
			$base           = wp_basename( $file );
			if ( '' !== pathinfo( $base, PATHINFO_FILENAME ) ) {
				$asked[ $base ][] = $file;
			}
		}
		foreach ( array_chunk( array_map( 'strval', array_keys( $asked ) ), self::NAMES ) as $names ) {
			$found = $this->found( $names, self::PAGE );
			if ( count( $found ) >= self::PAGE ) {
				$found = array_merge( ...array_map( fn( string $name ): array => $this->found( array( $name ), self::LOOKED ), $names ) );
			}
			$named = $this->matched( $found, $asked, $named );
		}
		foreach ( $named as $file => $ids ) {
			$ids = array_values( array_unique( $ids ) );
			sort( $ids );
			$named[ $file ] = array_slice( $ids, 0, self::LOOKED );
		}
		return $named;
	}

	/**
	 * The files asked for that these images are, held to the name exactly: the file uploaded, or the one WordPress
	 * scaled from it.
	 *
	 * @param array<int>                  $found The images found.
	 * @param array<string, list<string>> $asked The files asked for, by name.
	 * @param array<string, list<int>>    $named The images found for each file so far.
	 * @return array<string, list<int>>
	 */
	private function matched( array $found, array $asked, array $named ): array {
		foreach ( $found as $id ) {
			foreach ( array_unique( array( $this->fileName( $id ), wp_basename( (string) get_attached_file( $id ) ) ) ) as $name ) {
				foreach ( $asked[ $name ] ?? array() as $file ) {
					$named[ $file ][] = $id;
				}
			}
		}
		return $named;
	}

	/**
	 * The images whose stored file holds one of these names, lowest ID first, with their posts and meta read into
	 * WordPress's cache for the exact match that follows.
	 *
	 * @param list<string> $names Files' names.
	 * @param int          $most  The most read.
	 * @return list<int>
	 */
	private function found( array $names, int $most ): array {
		$clauses = array();
		foreach ( $names as $file ) {
			$stem = pathinfo( $file, PATHINFO_FILENAME );
			$type = pathinfo( $file, PATHINFO_EXTENSION );
			foreach ( array( $file, $stem . '-scaled' . ( '' === $type ? '' : '.' . $type ) ) as $name ) {
				// The file's whole name in any folder, or the copy WordPress scales a large upload to, so a library of
				// files whose names merely hold it fills no page before it (the auditor's 1.0.0 minor 3). LIKE wraps
				// its value in wildcards, so the folder's slash marks the name's start; the match is made exact after.
				$clauses[] = array(
					'key'     => '_wp_attached_file',
					'value'   => '/' . $name,
					'compare' => 'LIKE',
				);
				$clauses[] = array(
					'key'   => '_wp_attached_file',
					'value' => $name,
				);
			}
		}
		$query = new WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'image',
				'posts_per_page'         => $most,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Once for an import's names an admin sent, as the Media Library's own search does.
				'meta_query'             => array(
					'relation' => 'OR',
					...$clauses,
				),
			)
		);
		$ids   = array();
		foreach ( (array) $query->posts as $post ) {
			$ids[] = Cast::int( $post instanceof \WP_Post ? $post->ID : $post );
		}
		return $ids;
	}

	/**
	 * An image's file name as it was uploaded.
	 *
	 * @since 1.0.0
	 *
	 * @param int $attachment The attachment's ID.
	 */
	public function fileName( int $attachment ): string {
		if ( $attachment <= 0 || ! wp_attachment_is_image( $attachment ) ) {
			return '';
		}
		$original = wp_get_original_image_path( $attachment );
		return is_string( $original ) ? wp_basename( $original ) : '';
	}

	/**
	 * Set a part's own layer image, or remove it.
	 *
	 * @since 1.0.0
	 *
	 * @param int $part       A product's or variation's ID.
	 * @param int $attachment The image's attachment ID, or 0.
	 */
	public function assign( int $part, int $attachment ): void {
		$product = wc_get_product( $part );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		if ( $attachment > 0 ) {
			$product->update_meta_data( Options::META_LAYER, (string) $attachment );
		} else {
			$product->delete_meta_data( Options::META_LAYER );
		}
		$product->save();
	}
}
