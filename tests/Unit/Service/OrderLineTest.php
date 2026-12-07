<?php
/**
 * An order's line as a service reads it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\OrderLine;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): what no unit test read until --with-uncovered.
 */
final class OrderLineTest extends TestCase {

	public function test_a_line_with_none_of_the_plugins_keys_is_of_no_build_and_not_a_kit(): void {
		$line = new OrderLine( 11, 103, 2, 'Deck' );
		self::assertSame( array( '', '', '', false, null ), array( $line->build, $line->role, $line->slot, $line->kit, $line->snapshot ) );
	}
}
