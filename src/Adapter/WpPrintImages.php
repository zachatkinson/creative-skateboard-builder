<?php
/**
 * Makes a graphic's print file with the host's image library.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;
use CreativeBranding\SkateboardBuilder\Port\PrintImages;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;
use CreativeBranding\SkateboardBuilder\Support\SrgbFile;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print file, made with the library WordPress would save a graphic with (`_wp_image_editor_choose()` under
 * `GraphicEditors`' list, as the upload's save and `WpGdRoom` choose; D-2504): ImageMagick where it is the image
 * library (`ImagickPrintSheet`), else GD (`GdPrintSheet`), which the job has asked first for room. Either embeds the
 * sRGB profile 1.9.0 ships (D-2237, D-2503); without it no file is made, as no upload is saved without it (D-2224).
 *
 * @since 1.10.0 Until then, `GdPrintImages`, GD alone.
 */
final class WpPrintImages implements PrintImages {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param SrgbFile $srgb The sRGB profile each file embeds; the shipped one unless given (D-2735).
	 */
	public function __construct( private SrgbFile $srgb = new SrgbFile() ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function room(): ?int {
		return WpGdRoom::pixels();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $type `png` or `jpeg`.
	 */
	public function limits( string $type ): ?PrintLimits {
		return self::imagick( $type ) ? ImagickLimits::read() : null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string      $from   The original's path.
	 * @param PrintLayout $layout Where the graphic sits.
	 * @param string      $to     The file's path.
	 * @param string      $type   `png` or `jpeg`.
	 */
	public function make( string $from, PrintLayout $layout, string $to, string $type ): bool {
		$profile = $this->srgb->bytes();
		if ( null === $profile ) {
			return false;
		}
		if ( self::imagick( $type ) ) {
			// ImageMagick writes the file itself, so PHP holds none of it (PERF-1, D-3051).
			return ImagickPrintSheet::write( $from, $layout, $to, $type, $profile );
		}
		$made = GdPrintSheet::bytes( $from, $layout, $type, $profile );
		return null !== $made && LocalDisk::open()->put_contents( $to, $made, 0644 );
	}

	/**
	 * Whether ImageMagick is the library WordPress would save a file of the type with.
	 *
	 * @param string $type `png` or `jpeg`.
	 */
	private static function imagick( string $type ): bool {
		return GraphicImagickEditor::class === ChosenEditor::of( 'image/' . $type );
	}
}
