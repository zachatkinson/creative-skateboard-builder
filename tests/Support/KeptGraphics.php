<?php
/**
 * A graphic as kept and its line on an order, for the unit tests that read both.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use DateTimeImmutable;

/**
 * One home for what the tests of an order's graphics build the same way (the duplication gate on the tests, D-2882).
 */
final class KeptGraphics {

	/**
	 * A PNG as kept, uploaded at one fixed moment, held by the orders given.
	 *
	 * @param string    $token  Its token.
	 * @param string    $owner  Its owner's key.
	 * @param int       $width  Its width in pixels.
	 * @param int       $height Its height in pixels.
	 * @param int       $bytes  Its file's size.
	 * @param list<int> $held   The orders that hold it.
	 */
	public static function png( string $token, string $owner, int $width, int $height, int $bytes, array $held = array() ): Graphic {
		return new Graphic( $token, $owner, GraphicType::Png, $width, $height, $bytes, new DateTimeImmutable( '@1800000000' ), $held[0] ?? 0, $held );
	}

	/**
	 * A deck's line as an order keeps it, the graphic placed at the deck's centre and unturned, at 300 pixels an inch.
	 *
	 * @param string $token  The graphic's token.
	 * @param int    $kit    The kit.
	 * @param int    $deck   The deck.
	 * @param int    $width  The deck's width in micrometres, the graphic's too.
	 * @param int    $height The deck's length in micrometres.
	 * @param Review $review The line's review.
	 * @param string $print  The print file's name, or empty.
	 * @return array{line: GraphicLine, review: Review, print: string}
	 */
	public static function line( string $token, int $kit, int $deck, int $width, int $height, Review $review, string $print = '' ): array {
		return array(
			'line'   => new GraphicLine( $token, $kit, $deck, new Placement( 0, 0, $width, 0 ), 300, $width, $height ),
			'review' => $review,
			'print'  => $print,
		);
	}

	/**
	 * The first four rows of a graphic's export item, as name and value.
	 *
	 * @param array<string, mixed> $item The export's item.
	 * @return list<array{string, string}>
	 */
	public static function facts( array $item ): array {
		return array_map( static fn( array $row ): array => array( $row['name'], $row['value'] ), array_slice( $item['data'], 0, 4 ) );
	}

	/**
	 * Those rows for the fixture's PNG, 2,700 by 9,900 pixels and 2 KB, under the file name given.
	 *
	 * @param string $file The file's name in the export.
	 * @return list<array{string, string}>
	 */
	public static function pngFacts( string $file ): array {
		return array(
			array( 'File in this export', 'uploaded-graphics/' . $file ),
			array( 'Type', 'image/png' ),
			array( 'Size in pixels', '2,700 by 9,900' ),
			array( 'File size', '2 KB' ),
		);
	}
}
