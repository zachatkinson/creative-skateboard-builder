<?php
/**
 * Reading and re-encoding a shopper's graphic through WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicHeader;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use Throwable;
use WP_Image_Editor;
use WP_Image_Editor_GD;
use WP_Image_Editor_Imagick;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The type from the content, the size from the header, then the re-encode (spec: Your own graphic, Uploads (A1)).
 * Checked in WordPress 7.1.5:
 *
 * - **`wp_check_filetype_and_ext()`** (wp-includes/functions.php:3124) is given a name of the plugin's own, never the
 *   upload's, and only JPEG and PNG: it reads the image's real type from its first bytes (`wp_get_image_mime()`) and
 *   answers the type that content is, or none where it is another (a GIF, an SVG, a PDF, a script).
 * - **`wp_getimagesize()`** (wp-includes/media.php:5899) reads the width and height from the header alone, so a file
 *   whose header claims too many pixels is refused before it is decoded. Its own type must agree.
 * - **`wp_get_image_editor()`** (wp-includes/media.php:4354), Imagick else GD, decodes the image and saves it again at
 *   full size: turned upright by its EXIF orientation, which is then dropped with every other profile. While it saves,
 *   the editors offered are the shop's own list with WordPress's Imagick editor swapped for `GraphicImagickEditor`,
 *   which strips the profiles WordPress keeps, and any editor neither of WordPress's left out, since nothing says it
 *   drops what it is given (D-2100); the shop's output format for the type is set aside, so a JPEG is saved as a JPEG
 *   (as D-209 does for renditions). JPEG is saved at 92: print, not the page.
 *
 * @since 1.9.0
 */
final class WpGraphicImages implements GraphicImages {

	/**
	 * The quality a JPEG is saved at.
	 */
	private const int QUALITY = 92;

	/**
	 * The types, as `wp_check_filetype_and_ext()` takes them.
	 */
	private const array MIMES = array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
	);

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Logger $logger Where the editor's failure is said, by its code alone (audit #6, D-2224).
	 */
	public function __construct( private Logger $logger ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $path The uploaded file.
	 */
	public function header( string $path ): GraphicHeader {
		// A name of the plugin's own: what the upload was called never counts.
		$checked = wp_check_filetype_and_ext( $path, 'graphic.png', self::MIMES );
		$type    = GraphicType::tryFrom( Cast::str( $checked['type'] ) );
		$size    = null === $type ? false : wp_getimagesize( $path );
		if ( null === $type || ! is_array( $size ) || Cast::str( $size['mime'] ?? null ) !== $type->value ) {
			return GraphicHeader::none();
		}
		return new GraphicHeader( $type, Cast::int( $size[0] ), Cast::int( $size[1] ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string      $from The uploaded file.
	 * @param string      $to   Where the new file goes.
	 * @param GraphicType $type Its type.
	 */
	public function encode( string $from, string $to, GraphicType $type ): ?GraphicHeader {
		$editors = static fn( mixed $editors ): array => self::editors( $editors );
		$aside   = static function ( mixed $formats ) use ( $type ): mixed {
			if ( is_array( $formats ) ) {
				unset( $formats[ $type->value ] );
			}
			return $formats;
		};
		add_filter( 'wp_image_editors', $editors, PHP_INT_MAX );
		add_filter( 'image_editor_output_format', $aside, PHP_INT_MAX );
		try {
			$saved = self::saved( $from, $to, $type );
		} catch ( Throwable $thrown ) {
			$saved = 'threw_' . basename( str_replace( '\\', '/', $thrown::class ) );
		} finally {
			remove_filter( 'image_editor_output_format', $aside, PHP_INT_MAX );
			remove_filter( 'wp_image_editors', $editors, PHP_INT_MAX );
		}
		if ( is_string( $saved ) ) {
			// Why, by the editor's code or the class it threw, never the file or who sent it (audit #6, D-2224).
			$this->logger->hourly( 'graphic_editor_' . sanitize_key( $saved ), Logger::WARNING, 'The image editor could not save a shopper\'s graphic.', array( 'why' => $saved ) );
			wp_delete_file( $to );
			return null;
		}
		return $saved;
	}

	/**
	 * Whether one of the editors `encode()` would use can save the type.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicType $type The type.
	 */
	public function editable( GraphicType $type ): bool {
		$editors = static fn( mixed $editors ): array => self::editors( $editors );
		add_filter( 'wp_image_editors', $editors, PHP_INT_MAX );
		try {
			return wp_image_editor_supports(
				array(
					'mime_type' => $type->value,
					'methods'   => array( 'save' ),
				)
			);
		} finally {
			remove_filter( 'wp_image_editors', $editors, PHP_INT_MAX );
		}
	}

	/**
	 * The image decoded, upright and bare, and saved at full size as its type, or why not: the editor's error code, or
	 * the step that failed.
	 *
	 * @param string      $from The uploaded file.
	 * @param string      $to   Where the new file goes.
	 * @param GraphicType $type Its type.
	 */
	private static function saved( string $from, string $to, GraphicType $type ): GraphicHeader|string {
		$editor = wp_get_image_editor( $from, array( 'mime_type' => $type->value ) );
		if ( ! $editor instanceof WP_Image_Editor ) {
			return is_wp_error( $editor ) ? Cast::str( $editor->get_error_code() ) : 'no_editor';
		}
		$editor->maybe_exif_rotate();
		if ( $editor instanceof GraphicImagickEditor && ! $editor->forget() ) {
			return 'not_stripped';
		}
		$editor->set_quality( self::QUALITY );
		$saved = $editor->save( $to, $type->value );
		if ( is_wp_error( $saved ) ) {
			return Cast::str( $saved->get_error_code() );
		}
		if ( ! is_array( $saved ) || Cast::str( $saved['path'] ?? null ) !== $to || Cast::str( $saved['mime-type'] ?? null ) !== $type->value ) {
			return 'not_saved';
		}
		return new GraphicHeader( $type, Cast::int( $saved['width'] ?? null ), Cast::int( $saved['height'] ?? null ) );
	}

	/**
	 * The shop's editors, WordPress's Imagick swapped for the plugin's, and only WordPress's two kept.
	 *
	 * @param mixed $editors The editors' class names, in the shop's order.
	 * @return list<string>
	 */
	private static function editors( mixed $editors ): array {
		$kept = array();
		foreach ( Cast::strings( $editors ) as $editor ) {
			if ( WP_Image_Editor_Imagick::class === $editor ) {
				$kept[] = GraphicImagickEditor::class;
			} elseif ( WP_Image_Editor_GD::class === $editor ) {
				$kept[] = $editor;
			}
		}
		return $kept;
	}
}
