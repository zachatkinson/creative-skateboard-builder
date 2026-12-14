<?php
/**
 * The print file's name in the private graphics folder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function preg_match;

/**
 * A graphic's print file sits beside it in the private folder, named by its token, the order line it was made for and
 * its type (D-2207): a graphic several lines hold is placed on each line's own deck, so each line has a file of its own
 * (A4's audit, F1, D-2685). Its name gives its graphic's token, so the graphic's removal, on the shop's schedule or an
 * erasure request, removes it too, and the day's sweep deletes one whose record is gone.
 *
 * @since 1.10.0
 */
final class PrintFile {

	/**
	 * Each type the print file may be made in, by the setting's value, with its file's ending.
	 *
	 * @since 1.10.0
	 */
	public const array ENDINGS = array(
		'png'  => 'png',
		'jpeg' => 'jpg',
	);

	/**
	 * What follows a graphic's token in a print file's name, as a pattern: the line's ID and an ending of `ENDINGS`.
	 * `GraphicKeys::PRINTED` is the same, for the network's must-use file (D-2685).
	 *
	 * @since 1.10.0
	 */
	public const string PRINTED = '\.print\.[1-9][0-9]{0,19}\.(?:png|jpg)';

	/**
	 * A line's print file's name, in a type: PNG for any other.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $type  The type, as the setting has it.
	 * @param int    $item  The order line's ID.
	 */
	public static function name( string $token, string $type, int $item ): string {
		return $token . '.print.' . $item . '.' . ( self::ENDINGS[ $type ] ?? self::ENDINGS['png'] );
	}

	/**
	 * The graphic's token a print file is named by, or null where the name is no print file's.
	 *
	 * @since 1.10.0
	 *
	 * @param string $name The file's name.
	 */
	public static function of( string $name ): ?string {
		return 1 === preg_match( '/\A(' . GraphicToken::ROUTE . ')' . self::PRINTED . '\z/', $name, $found ) ? $found[1] : null;
	}

	/**
	 * The bytes a pixel the largest print file may take: three for its 8-bit RGB, and one more for what a PNG that
	 * deflate cannot shrink adds, a filter byte a row and a block's few, which a JPEG at quality 95 stays well under
	 * (D-2550).
	 */
	private const int BYTES_PER_PIXEL = 4;

	/**
	 * The bytes on top for the file's headers and its embedded sRGB profile, about 3 KB (D-2503, D-2550).
	 */
	private const int HEADERS = 65536;

	/**
	 * The most bytes a print file of this layout may take, which the job asks the disk's margin for before it draws
	 * (D-2493, D-2550).
	 *
	 * @since 1.10.0
	 *
	 * @param PrintLayout $layout The file's layout.
	 */
	public static function most( PrintLayout $layout ): int {
		return $layout->width * $layout->height * self::BYTES_PER_PIXEL + self::HEADERS;
	}

	/**
	 * Each name a line's print file may have.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $item  The order line's ID.
	 * @return list<string>
	 */
	public static function names( string $token, int $item ): array {
		return array_map( static fn( string $type ): string => self::name( $token, $type, $item ), array_keys( self::ENDINGS ) );
	}
}
