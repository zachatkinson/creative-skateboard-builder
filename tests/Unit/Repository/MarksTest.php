<?php
/**
 * A list of placeholders.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Repository;

use CreativeBranding\SkateboardBuilder\Repository\Marks;
use PHPUnit\Framework\TestCase;

/**
 * C-112 (D-1353): the repositories' placeholder lists, written once.
 */
final class MarksTest extends TestCase {

	public function test_a_list_of_placeholders_for_an_in_clause(): void {
		self::assertSame( '%d, %d, %d', Marks::of( '%d', 3 ) );
		self::assertSame( '%s', Marks::of( '%s', 1 ) );
	}
}
