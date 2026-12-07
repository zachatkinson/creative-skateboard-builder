<?php
/**
 * The summaries the Settings tab's shut cards show.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\CardSummaries;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): the kits' card says the fee as the shop's price, chosen at the start or not, and the requests'
 * card the rate in words; what doesn't read is said as it was typed.
 */
final class CardSummariesTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_price_decimal'] );
	}

	public function test_the_fee_is_the_shops_price_and_said_chosen_at_the_start_when_it_is(): void {
		self::assertSame( 'Chosen at the start, $12.50 fee', CardSummaries::kits( '12.5', '1' ) );
		self::assertSame( '$12.50 fee', CardSummaries::kits( '12.5', '' ) );
		self::assertSame( 'free fee', CardSummaries::kits( 'free', '' ), 'a fee that is no number is said as typed' );
	}

	public function test_a_fee_typed_with_the_shops_decimal_comma_is_read_as_its_number(): void {
		$GLOBALS['cbuild_test_price_decimal'] = ',';
		self::assertSame( '$12,50 fee', CardSummaries::kits( '12,5', '' ) );
	}

	public function test_the_rate_is_counted_in_words_up_to_nine_digits(): void {
		self::assertSame( '1 request a minute from one address', CardSummaries::requests( '1' ) );
		self::assertSame( '1,200 requests a minute from one address', CardSummaries::requests( '1200' ) );
		self::assertSame( '123,456,789 requests a minute from one address', CardSummaries::requests( '123456789' ) );
		self::assertSame( '1234567890', CardSummaries::requests( '1234567890' ) );
		self::assertSame( '6x', CardSummaries::requests( '6x' ) );
		self::assertSame( '', CardSummaries::requests( '' ) );
	}
}
