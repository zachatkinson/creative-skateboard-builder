<?php
/**
 * The names a shopper's graphic's files have.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function array_values;

/**
 * The one owner of a graphic's file names (COH-A1, D-2296), which the upload writes and every other path, serving,
 * export, erasure, the retention and a replaced upload, finds: the print file, its token and its type's ending; and the
 * display copy (PERF-3, D-2297), WebP where the image editor writes it, else the print file's own type, both after the
 * token and `-view`. Nothing in a name comes from the request.
 *
 * @since 1.9.0
 */
final class GraphicFile {

	/**
	 * The display copy's longest side, in pixels: about twice the widest the builder shows it, for a sharp screen.
	 *
	 * @since 1.9.0
	 */
	public const int VIEW_SIDE = 1600;

	/**
	 * The display copy's type where the image editor writes it.
	 *
	 * @since 1.9.0
	 */
	public const string VIEW_TYPE = 'image/webp';

	/**
	 * The print file's name: the token and the type's ending.
	 *
	 * @since 1.9.0
	 *
	 * @param string      $token The graphic's token.
	 * @param GraphicType $type  The type it is saved as.
	 */
	public static function printed( string $token, GraphicType $type ): string {
		return $token . '.' . $type->extension();
	}

	/**
	 * The names the display copy may have, by the type each is, the one to write first first: WebP, then the print
	 * file's own type where the editor writes no WebP.
	 *
	 * @since 1.9.0
	 *
	 * @param string      $token The graphic's token.
	 * @param GraphicType $type  The print file's type.
	 * @return array<string, string>
	 */
	public static function views( string $token, GraphicType $type ): array {
		return array(
			self::VIEW_TYPE => $token . '-view.webp',
			$type->value    => $token . '-view.' . $type->extension(),
		);
	}

	/**
	 * Every file of a graphic: its print file, then its display copies, as a list.
	 *
	 * @since 1.9.0
	 *
	 * @param string      $token The graphic's token.
	 * @param GraphicType $type  Its print file's type.
	 * @return list<string>
	 */
	public static function all( string $token, GraphicType $type ): array {
		return array( self::printed( $token, $type ), ...array_values( self::views( $token, $type ) ) );
	}
}
