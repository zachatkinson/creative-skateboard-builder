<?php
/**
 * UnpaidWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\UnpaidWords;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.10.0 review (#349, D-3255): approving a graphic on an order not paid is warned of, and printing waits.
 */
final class UnpaidWordsTest extends TestCase {

	public function test_an_order_not_paid_is_said_on_the_button_above_it_and_in_the_email(): void {
		self::assertSame( 'Approve for print', UnpaidWords::approve( true ) );
		self::assertSame( 'Approve for print; the order isn\'t paid yet', UnpaidWords::approve( false ) );
		self::assertSame( '', UnpaidWords::warning( true ) );
		self::assertSame( 'This order isn\'t paid yet. A deck printed for an order that is never paid can\'t be sold to anyone else.', UnpaidWords::warning( false ) );
		self::assertSame( 'The shop approved your graphic. Your deck goes to print once your payment is received.', UnpaidWords::approved() );
	}
}
