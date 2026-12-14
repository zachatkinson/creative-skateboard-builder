<?php
/**
 * The graphic's emails' words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\GraphicEmailWords;
use PHPUnit\Framework\TestCase;

/**
 * D-2510: each email's name, description, subject and heading by its ID, and the lines they say. GraphicEmailsTest
 * reads them in wp-env as WooCommerce shows and sends them.
 */
final class GraphicEmailWordsTest extends TestCase {

	public function test_each_email_is_named_and_worded_by_its_id(): void {
		$words = static fn( string $id ): array => array(
			GraphicEmailWords::title( $id ),
			GraphicEmailWords::description( $id ),
			GraphicEmailWords::subject( $id ),
			GraphicEmailWords::heading( $id ),
		);
		self::assertSame(
			array(
				'Graphic approved',
				'Sent to the shopper when staff approve their own graphic for print, with the days printing adds.',
				'Your graphic on order #{order_number} is approved',
				'Your graphic is approved',
			),
			$words( 'cbuild_graphic_approved' )
		);
		self::assertSame(
			array(
				'Graphic refused',
				'Sent to the shopper when staff refuse their own graphic, with the reason and whether the deck is refunded.',
				'The shop can\'t print your graphic on order #{order_number}',
				'Your graphic can\'t be printed',
			),
			$words( 'cbuild_graphic_refused' )
		);
		self::assertSame(
			array(
				'Graphic waiting for approval',
				'Sent to the shop once, when an order with a shopper\'s own graphic is placed, so staff approve or refuse it.',
				'[{site_title}]: A graphic to approve on order #{order_number}',
				'A graphic to approve',
			),
			$words( 'cbuild_graphic_waiting' )
		);
	}

	public function test_the_lines_count_days_and_graphics(): void {
		self::assertSame( 'It adds 1 day to your order\'s lead time.', GraphicEmailWords::lead( 1 ) );
		self::assertSame( 'It adds 21 days to your order\'s lead time.', GraphicEmailWords::lead( 21 ) );
		// A4's audit, F7 (D-2687): a shop whose one-off decks add no days says none, as the proof does.
		self::assertSame( '', GraphicEmailWords::lead( 0 ) );
		self::assertSame( 'It adds 1,000 days to your order\'s lead time.', GraphicEmailWords::lead( 1000 ), 'a count in the language\'s own figures' );
		self::assertSame( 'Order #1042 has 1 graphic to approve or refuse before it prints.', GraphicEmailWords::waiting( '1042', 1 ) );
		self::assertSame( 'Order #1042 has 2 graphics to approve or refuse before they print.', GraphicEmailWords::waiting( '1042', 2 ) );
		self::assertSame( 'Order #1042 has 1,200 graphics to approve or refuse before they print.', GraphicEmailWords::waiting( '1042', 1200 ) );
	}

	public function test_the_recipients_field_and_the_link(): void {
		self::assertSame( 'Recipients', GraphicEmailWords::recipients() );
		self::assertSame( 'Email addresses, separated by commas. Empty, it goes to shop@example.com.', GraphicEmailWords::recipientsHelp( 'shop@example.com' ) );
		self::assertSame( 'Open the order', GraphicEmailWords::open() );
	}
}
