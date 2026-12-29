<?php
/**
 * The print file's download, as headers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The headers the print file is sent to staff with (D-2207): its type by its ending, as `PrintFile::ENDINGS` names
 * them (A4's audit, F13, D-2695), saved under the order's and the line's numbers, never sniffed, and its length. Apart
 * from `GraphicReviewActions::deliver()`, which ends the request, so each is tested.
 *
 * @since 1.10.0
 */
final class PrintDownload {

	/**
	 * Each type's media type, by the setting's value.
	 */
	private const array TYPES = array(
		'png'  => 'image/png',
		'jpeg' => 'image/jpeg',
	);

	/**
	 * The headers, besides WordPress's own against caching.
	 *
	 * @since 1.10.0
	 *
	 * @param string $name  The file's name in the private folder.
	 * @param int    $order The order's ID.
	 * @param int    $item  The line's ID.
	 * @param int    $size  Its bytes.
	 * @return list<string>
	 */
	public static function headers( string $name, int $order, int $item, int $size ): array {
		$ending = pathinfo( $name, PATHINFO_EXTENSION );
		$found  = array_search( $ending, PrintFile::ENDINGS, true );
		// An ending the file doesn't have is read as a PNG, as `PrintFile::name()` names one.
		$type = false === $found ? 'png' : $found;
		return array(
			'Content-Type: ' . self::TYPES[ $type ],
			'Content-Disposition: attachment; filename="order-' . $order . '-line-' . $item . '.' . PrintFile::ENDINGS[ $type ] . '"',
			'X-Content-Type-Options: nosniff',
			'Content-Length: ' . $size,
		);
	}
}
