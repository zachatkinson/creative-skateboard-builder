<?php
/**
 * A value read back from where it was stored.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\StoredValue;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W2-10 (D-3928): the states' narrowings, written in each class, read one way.
 */
final class StoredValueTest extends TestCase {

	public function test_a_count_is_a_whole_number_of_0_or_more(): void {
		self::assertSame( array( 3, 0, 0, 0, 0, 0 ), array_map( StoredValue::count( ... ), array( 3, 0, -1, '3', 2.0, null ) ) );
	}

	public function test_text_is_text_as_kept_and_nothing_else(): void {
		self::assertSame( array( ' a ', '', '', '' ), array_map( StoredValue::text( ... ), array( ' a ', '', 7, null ) ) );
	}
}
