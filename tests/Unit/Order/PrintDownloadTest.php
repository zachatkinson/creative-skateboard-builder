<?php
/**
 * The print file's download headers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\PrintDownload;
use PHPUnit\Framework\TestCase;

/**
 * A4's audit, F6 and F13 (D-2695): the print file goes to staff as an attachment named by the order and the line, in
 * its own type, never sniffed, with its length; the type by `PrintFile::ENDINGS`, not by a second map.
 */
final class PrintDownloadTest extends TestCase {

	public function test_a_png_and_a_jpeg_each_go_in_their_own_type(): void {
		self::assertSame(
			array(
				'Content-Type: image/png',
				'Content-Disposition: attachment; filename="order-40-line-7.png"',
				'X-Content-Type-Options: nosniff',
				'Content-Length: 1234',
			),
			PrintDownload::headers( str_repeat( 'a', 32 ) . '.print.7.png', 40, 7, 1234 )
		);
		self::assertSame(
			array(
				'Content-Type: image/jpeg',
				'Content-Disposition: attachment; filename="order-40-line-7.jpg"',
				'X-Content-Type-Options: nosniff',
				'Content-Length: 99',
			),
			PrintDownload::headers( str_repeat( 'a', 32 ) . '.print.7.jpg', 40, 7, 99 )
		);
		self::assertSame( 'Content-Type: image/png', PrintDownload::headers( 'odd.gif', 1, 2, 3 )[0], 'any other name as PNG' );
	}
}
