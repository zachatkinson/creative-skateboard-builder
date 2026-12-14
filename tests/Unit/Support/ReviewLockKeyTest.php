<?php
/**
 * The name of the option that holds a line while its decision is taken.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\ReviewLockKey;
use PHPUnit\Framework\TestCase;

/**
 * D-2830: the hold is one option a line, under a prefix uninstall deletes by.
 */
final class ReviewLockKeyTest extends TestCase {

	public function test_a_lines_hold_is_named_by_its_order_and_its_line_under_the_prefix(): void {
		self::assertSame( 'cbuild_refusing_31_7', ReviewLockKey::of( 31, 7 ) );
		self::assertStringStartsWith( ReviewLockKey::PREFIX, ReviewLockKey::of( 31, 7 ) );
	}
}
