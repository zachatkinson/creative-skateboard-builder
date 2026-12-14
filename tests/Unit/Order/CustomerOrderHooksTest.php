<?php
/**
 * The customer's order hooks: their name, and the indent written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * C-98: the class serves My account and the order-received page as well as the emails, so it is named for the
 * customer's order. A part row's indent is one rule, with its side as a parameter.
 */
final class CustomerOrderHooksTest extends TestCase {

	// Named for what it reads (the 1.11.0 release audit's ALL-K4-8): the writing, the loop, the order lines and the indent.
	public function test_the_hooks_write_no_markup_loop_over_no_lines_and_keep_no_indent_rule(): void {
		// Read by SourceCode, comments left out, so a docblock may name what the code may not hold (ALL-K4-10).
		$code  = SourceCode::code( 'src/Order/CustomerOrderHooks.php' );
		$found = array();
		foreach ( array( 'echo ', 'printf(', 'foreach', 'OrderLines::', 'first-child' ) as $logic ) {
			if ( str_contains( $code, $logic ) ) {
				$found[] = $logic;
			}
		}
		self::assertSame( array(), $found, 'ADMIN-1: the picture, the notes, the indent and the line\'s build are their own classes\'' );
	}

	public function test_a_part_rows_indent_is_written_once(): void {
		$code = (string) file_get_contents( __DIR__ . '/../../../src/Order/PartRowIndent.php' );
		$rule = (string) file_get_contents( __DIR__ . '/../../../assets/src/inline/part-row.css' );
		self::assertSame( 1, substr_count( $rule, 'th:first-child' ), 'the rule is written once, in its stylesheet (D-2368)' );
		self::assertSame( 1, substr_count( $code, 'Sheets::PART_ROW' ), 'the page and the emails build the one rule' );
		self::assertStringNotContainsString( 'first-child', $code );
	}
}
