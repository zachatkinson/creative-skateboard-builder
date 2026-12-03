<?php
/**
 * The customer's order hooks: their name, and the indent written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks;
use PHPUnit\Framework\TestCase;

/**
 * C-98: the class serves My account and the order-received page as well as the emails, so it is named for the
 * customer's order; 1.6.0's name is the same class. A part row's indent is one rule, with its side as a parameter.
 */
final class CustomerOrderHooksTest extends TestCase {

	public function test_the_previous_releases_name_is_the_same_class(): void {
		self::assertSame( CustomerOrderHooks::class, ( new \ReflectionClass( 'CreativeBranding\\SkateboardBuilder\\Order\\EmailHooks' ) )->getName() );
	}

	public function test_a_part_rows_indent_is_written_once(): void {
		$code = (string) file_get_contents( __DIR__ . '/../../../src/Order/CustomerOrderHooks.php' );
		self::assertSame( 1, substr_count( $code, 'th:first-child' ), 'the page and the emails build the one rule' );
	}
}
