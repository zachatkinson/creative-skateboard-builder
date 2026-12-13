<?php
/**
 * Reading and re-encoding a shopper's graphic through WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\SrgbFile;
use CreativeBranding\SkateboardBuilder\Support\ThrownCode;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicHeader;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use Throwable;
use WP_Image_Editor;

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
 *   the editors offered are `GraphicEditors`' list, the one `WpGdRoom` chooses under (D-2100, D-2291); the shop's
 *   output format for the type is set aside, so a JPEG is saved as a JPEG (as D-209 does for renditions). From 1.10.0
 *   a JPEG is saved at its own quality, never above 92 nor below 70, where Imagick saves it, and at 92 under GD, which
 *   reads none (`SourceQuality`, D-3081); a PNG loses nothing. Then a display copy, WebP where the editor writes it,
 *   1,600 px on its longest side, for the page (D-2297). Each save is `EditorSave`'s, which deletes any other file the
 *   editor wrote (D-2299).
 *
 * @since 1.9.0
 */
final class WpGraphicImages implements GraphicImages {

	/**
	 * The quality the display copy is saved at: the screen, not print (PERF-3, D-2297).
	 */
	private const int VIEW_QUALITY = 80;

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
	 * @since 1.10.0 The sRGB profile, `$srgb` (D-2735).
	 *
	 * @param Logger   $logger Where the editor's failure is said, by its code alone (audit #6, D-2224).
	 * @param SrgbFile $srgb   The sRGB profile a graphic with its own is turned into; the shipped one unless given.
	 */
	public function __construct( private Logger $logger, private SrgbFile $srgb = new SrgbFile() ) {}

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
	 * @param string                $from  The uploaded file.
	 * @param string                $to    Where the new file goes.
	 * @param GraphicType           $type  Its type.
	 * @param array<string, string> $views Where the display copy may go, by the type it would be.
	 */
	public function encode( string $from, string $to, GraphicType $type, array $views ): ?GraphicHeader {
		try {
			// The editors `WpGdRoom` worked the memory's room out under (COH-4, D-2291).
			$saved = GraphicEditors::under( fn(): GraphicHeader|string => $this->saved( $from, $to, $type, $views ) );
		} catch ( Throwable $thrown ) {
			$saved = ThrownCode::of( $thrown );
		}
		if ( is_string( $saved ) ) {
			// Why, by the editor's code or the class it threw, never the file or who sent it (audit #6, D-2224).
			$this->logger->hourly( 'graphic_editor_' . sanitize_key( $saved ), Logger::WARNING, 'The image editor could not save a shopper\'s graphic.', array( 'why' => $saved ) );
			foreach ( array( $to, ...array_values( $views ) ) as $path ) {
				wp_delete_file( $path );
			}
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
		return GraphicEditors::under(
			static fn(): bool => wp_image_editor_supports(
				array(
					'mime_type' => $type->value,
					'methods'   => array( 'save' ),
				)
			)
		);
	}

	/**
	 * The image decoded, upright and bare, and saved at full size as its type, then its display copy, or why not: the
	 * editor's error code, or the step that failed. Each save is `EditorSave`'s (COH-B5-7, D-2299).
	 *
	 * @param string                $from  The uploaded file.
	 * @param string                $to    Where the new file goes.
	 * @param GraphicType           $type  Its type.
	 * @param array<string, string> $views Where the display copy may go, by the type it would be.
	 */
	private function saved( string $from, string $to, GraphicType $type, array $views ): GraphicHeader|string {
		$editor = wp_get_image_editor( $from, array( 'mime_type' => $type->value ) );
		if ( ! $editor instanceof WP_Image_Editor ) {
			return is_wp_error( $editor ) ? Cast::str( $editor->get_error_code() ) : 'no_editor';
		}
		$editor->maybe_exif_rotate();
		if ( $editor instanceof GraphicImagickEditor && ! $editor->forget( $this->srgb ) ) {
			return 'not_stripped';
		}
		// No file but the ones asked for is kept: one the editor wrote elsewhere is deleted. A JPEG at its own quality,
		// at most 92 (D-3081).
		$failed = EditorSave::to( $editor, $to, $type->value, SourceQuality::of( $from, $type, $editor ), static fn(): bool => false );
		if ( null !== $failed ) {
			return '' === $failed[1] || 'type' === $failed[0] ? 'not_saved' : $failed[1];
		}
		$size = $editor->get_size();
		$this->view( $editor, $views );
		return new GraphicHeader( $type, Cast::int( $size['width'] ?? null ), Cast::int( $size['height'] ?? null ) );
	}

	/**
	 * The display copy (PERF-3, D-2297): the saved image made no more than `GraphicFile::VIEW_SIDE` on its longest
	 * side, then saved as the first of the types offered the editor writes, WebP where it can. Where none is saved,
	 * none is left, the print file is shown in its place, and the shop's log says so once an hour.
	 *
	 * @param WP_Image_Editor       $editor The editor, the print file's image in it.
	 * @param array<string, string> $views  Where the copy may go, by the type it would be.
	 */
	private function view( WP_Image_Editor $editor, array $views ): void {
		$size = $editor->get_size();
		$long = max( Cast::int( $size['width'] ?? null ), Cast::int( $size['height'] ?? null ) );
		if ( $long > GraphicFile::VIEW_SIDE && true !== $editor->resize( GraphicFile::VIEW_SIDE, GraphicFile::VIEW_SIDE, false ) ) {
			$this->logger->hourly( 'graphic_view_resize', Logger::WARNING, 'A shopper\'s graphic was kept without its display copy.', array( 'why' => 'resize' ) );
			return;
		}
		foreach ( $views as $mime => $path ) {
			if ( ! $editor::supports_mime_type( $mime ) ) {
				continue;
			}
			$failed = EditorSave::to( $editor, $path, $mime, self::VIEW_QUALITY, static fn(): bool => false );
			if ( null === $failed ) {
				return;
			}
			wp_delete_file( $path );
		}
		$this->logger->hourly( 'graphic_view_not_saved', Logger::WARNING, 'A shopper\'s graphic was kept without its display copy.', array( 'why' => 'save' ) );
	}
}
