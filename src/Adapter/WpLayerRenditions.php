<?php
/**
 * The layer images' renditions, made with WordPress's image editors.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use CreativeBranding\SkateboardBuilder\Port\LayerRenditions;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use Throwable;
use WP_Image_Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each rendition is the image in the Media Library, resized by the editor WordPress chooses for its type and the
 * rendition's, and saved to `uploads/creative-skateboard-builder/layers/`. Its name is a hash of the attachment, its
 * file's name and its size in bytes, then the rendition's pixels: an image edited or replaced in the Media Library has
 * a new file, so new names, and the page never shows a stale one (D-194). WordPress's output format is filtered only
 * while a rendition is saved, never for the shop's own uploads (D-209). A type the host's editors cannot write is not
 * made.
 *
 * @since 0.7.0
 */
final class WpLayerRenditions implements LayerRenditions {

	/**
	 * The folder in the uploads folder.
	 */
	public const FOLDER = Options::UPLOADS_FOLDER . '/layers';

	/**
	 * The quality every rendition is saved at, WordPress's own default. WordPress asks `wp_editor_set_quality` again on
	 * each resize and each save to another type, over a quality set on the editor, so the renditions answer it last
	 * while they are made: neither the shop's setting nor another plugin's reaches them (Cowork's 1.0.0 report; D-286).
	 */
	public const QUALITY = 82;

	/**
	 * How many days Site Health names the logs after a copy fails: the logs keep 30 (D-214). Site Health's sentence
	 * says the number, and `CountsInWordsTest` holds the two equal (UX-6, D-2024). Private: a constant new on a
	 * class 1.7.0 shipped is reached by no other class (D-1612).
	 */
	private const int FAILED_DAYS = 30;

	/**
	 * Constructor.
	 *
	 * @since 0.7.0
	 *
	 * @param Logger $logger Where a rendition that was not made is noted.
	 */
	public function __construct( private Logger $logger ) {}

	/**
	 * Make what is not made yet.
	 *
	 * @since 0.7.0
	 *
	 * @param int                   $attachment The image's attachment ID.
	 * @param list<array{int, int}> $sizes      Pixels across and along.
	 */
	public function make( int $attachment, array $sizes ): void {
		// The file and type WpLayerFile reads: an AVIF an output format mapping put under a PNG attachment is an AVIF.
		$layer = WpLayerFile::of( $attachment );
		$stem  = $this->stem( $attachment );
		$where = UploadsFolder::of( self::FOLDER );
		if ( null === $layer || null === $stem || null === $where || array() === $sizes || ! wp_mkdir_p( $where['dir'] ) ) {
			return;
		}
		[ 'path' => $file, 'type' => $type ] = $layer;
		$this->clear( $where['dir'], $attachment, $stem );
		// The editor decodes the whole file, and a file over the cap, or whose header gives no size, is decoded by no
		// reader of a layer image (D-1761): none is made, and it is logged once (SEC-2, D-2012).
		if ( ! PixelCap::holds( $file ) ) {
			$this->failed( $where['dir'] . '/' . self::name( $attachment, $stem, $sizes[0], array_values( Renditions::TYPES )[0] ), 'size' );
			return;
		}
		$original = wp_getimagesize( $file );
		foreach ( Renditions::TYPES as $mime => $extension ) {
			foreach ( $sizes as $size ) {
				$path = $where['dir'] . '/' . self::name( $attachment, $stem, $size, $extension );
				if ( file_exists( $path ) ) {
					continue;
				}
				$this->save(
					$file,
					$type,
					$mime,
					$path,
					is_array( $original ) && array( $original[0], $original[1] ) === $size ? null : $size
				);
			}
		}
	}

	/**
	 * What is made.
	 *
	 * @since 0.7.0
	 *
	 * @param int                   $attachment The image's attachment ID.
	 * @param list<array{int, int}> $sizes      Pixels across and along.
	 * @return array<string, list<array{url: string, width: int, height: int}>>
	 */
	public function sources( int $attachment, array $sizes ): array {
		$stem  = $this->stem( $attachment );
		$where = UploadsFolder::of( self::FOLDER );
		if ( null === $stem || null === $where ) {
			return array();
		}
		$sources = array();
		foreach ( Renditions::TYPES as $mime => $extension ) {
			foreach ( $sizes as $size ) {
				$name = self::name( $attachment, $stem, $size, $extension );
				if ( file_exists( $where['dir'] . '/' . $name ) ) {
					$sources[ $mime ][] = array(
						'url'    => $where['url'] . '/' . $name,
						'width'  => $size[0],
						'height' => $size[1],
					);
				}
			}
		}
		return $sources;
	}

	/**
	 * Remove every rendition of an image, as when it is deleted from the Media Library. Its file may be gone, so
	 * they are found by the attachment's ID that starts their names.
	 *
	 * @since 0.7.0
	 *
	 * @param int $attachment The image's attachment ID.
	 */
	public function forget( int $attachment ): void {
		$where = UploadsFolder::of( self::FOLDER );
		if ( null !== $where ) {
			$this->clear( $where['dir'], $attachment, null );
		}
	}

	/**
	 * Remove an image's renditions of any file but this one: those of the file it had before an edit or a
	 * replacement, or, with no stem, all of them (D-194).
	 *
	 * @param string      $dir        The renditions' folder.
	 * @param int         $attachment The image's attachment ID.
	 * @param string|null $stem       The hash of the file it has now, whose renditions are kept.
	 */
	private function clear( string $dir, int $attachment, ?string $stem ): void {
		foreach ( (array) glob( $dir . '/' . $attachment . '-*' ) as $path ) {
			$path = (string) $path;
			if ( null === $stem || ! str_starts_with( wp_basename( $path ), $attachment . '-' . $stem . '-' ) ) {
				wp_delete_file( $path );
			}
		}
	}

	/**
	 * One rendition: resized unless it is the image's own size, then saved in its type. While it is saved, an
	 * `image_editor_output_format` mapping of its type is set aside, so a shop that maps WebP to AVIF for its uploads
	 * still gets a WebP rendition, and the AVIF one already made is never written over (Cowork's M7 review, F2; D-209).
	 * The shop's other mappings, and every save that is not one of ours, are left as they are. A file that still comes
	 * out as another type, from an editor of the host's own, is removed unless it is a rendition's name, and the
	 * failure is logged once an hour. Each is saved at its own quality, and a save that throws, as GD's `imageavif()`
	 * does for a quality out of its range, is a rendition not made: the others are still made, and the index job is
	 * not failed (Cowork's 1.0.0 report; D-286).
	 *
	 * @param string               $file The image's file.
	 * @param string               $type Its MIME type.
	 * @param string               $mime The rendition's.
	 * @param string               $path Where it goes.
	 * @param array{int, int}|null $size The pixels to resize to, or null to keep the image's.
	 */
	private function save( string $file, string $type, string $mime, string $path, ?array $size ): void {
		$editor = wp_get_image_editor(
			$file,
			array(
				'mime_type'        => $type,
				'output_mime_type' => $mime,
			)
		);
		if ( ! $editor instanceof WP_Image_Editor || ! $editor::supports_mime_type( $mime ) ) {
			return;
		}
		$aside   = static function ( mixed $formats ) use ( $mime ): mixed {
			if ( is_array( $formats ) ) {
				unset( $formats[ $mime ] );
			}
			return $formats;
		};
		$quality = static fn(): int => self::QUALITY;
		add_filter( 'wp_editor_set_quality', $quality, PHP_INT_MAX );
		// The step a throw came from, for the log (the auditor's 1.0.0 minor 6).
		$step = 'quality';
		try {
			$editor->set_quality( self::QUALITY );
			$step = 'resize';
			if ( null !== $size && true !== $editor->resize( $size[0], $size[1], false ) ) {
				$this->failed( $path, 'resize' );
				return;
			}
			$step = 'save';
			add_filter( 'image_editor_output_format', $aside, PHP_INT_MAX );
			$saved = $editor->save( $path, $mime );
		} catch ( Throwable $failure ) {
			$this->failed( $path, $step, $failure->getMessage() );
			return;
		} finally {
			remove_filter( 'image_editor_output_format', $aside, PHP_INT_MAX );
			remove_filter( 'wp_editor_set_quality', $quality, PHP_INT_MAX );
		}
		if ( ! is_array( $saved ) ) {
			$this->failed( $path, 'save' );
			return;
		}
		$written = Cast::str( $saved['path'] ?? null );
		if ( $written === $path && Cast::str( $saved['mime-type'] ?? null ) === $mime ) {
			return;
		}
		$this->failed( $path, 'type' );
		if ( '' !== $written && $written !== $path && ! self::isRendition( $written ) ) {
			wp_delete_file( $written );
		}
	}

	/**
	 * Whether a file is one of the renditions' own names, any image's, in any of their types.
	 *
	 * @param string $path The file.
	 */
	private static function isRendition( string $path ): bool {
		$where = UploadsFolder::of( self::FOLDER );
		return null !== $where
			&& wp_normalize_path( dirname( $path ) ) === wp_normalize_path( $where['dir'] )
			&& 1 === preg_match( '/^\d+-[0-9a-f]{20}-\d+x\d+\.(' . implode( '|', array_map( 'preg_quote', array_values( Renditions::TYPES ) ) ) . ')$/', wp_basename( $path ) );
	}

	/**
	 * A rendition that was not made, logged at most once an hour for its type and step: the page draws the part from
	 * its full-size image until it is, and Site Health counts the parts with none.
	 *
	 * @param string $path  Where it was to go.
	 * @param string $step  size, quality, resize, save or type.
	 * @param string $error What the editor threw, if it threw.
	 */
	private function failed( string $path, string $step, string $error = '' ): void {
		// Site Health names the logs only while a failure is this recent: the logs keep 30 days (Cowork's 0.7.0
		// recheck, N1; D-214). A transient, so uninstall's sweep of the prefix takes it.
		set_transient( Options::RENDITIONS_FAILED, 1, self::FAILED_DAYS * DAY_IN_SECONDS );
		$this->logger->hourly(
			'rendition_' . $step . '_' . pathinfo( $path, PATHINFO_EXTENSION ),
			Logger::WARNING,
			'A layer image rendition was not made.',
			array_filter(
				array(
					'file'  => wp_basename( $path ),
					'step'  => $step,
					'error' => $error,
				),
				static fn( string $value ): bool => '' !== $value
			)
		);
	}

	/**
	 * The hash every rendition of this image starts with, or null when it is no image in the Media Library.
	 *
	 * @param int $attachment The attachment's ID.
	 */
	private function stem( int $attachment ): ?string {
		$file = get_attached_file( $attachment );
		if ( ! is_string( $file ) || ! wp_attachment_is_image( $attachment ) ) {
			return null;
		}
		$bytes = is_readable( $file ) ? (int) filesize( $file ) : 0;
		return substr( hash( 'sha256', $attachment . '|' . wp_basename( $file ) . '|' . $bytes ), 0, 20 );
	}

	/**
	 * A rendition's file name.
	 *
	 * @param int             $attachment The image's attachment ID, which starts the name, so its renditions are found
	 *                                    after its file is gone.
	 * @param string          $stem       The image's hash.
	 * @param array{int, int} $size       Its pixels.
	 * @param string          $extension  Its type's extension.
	 */
	private static function name( int $attachment, string $stem, array $size, string $extension ): string {
		return $attachment . '-' . $stem . '-' . $size[0] . 'x' . $size[1] . '.' . $extension;
	}
}
