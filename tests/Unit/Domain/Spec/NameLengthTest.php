<?php
/**
 * How long a name the spec charts and the attribute map keep.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Spec\NameLength;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TextLength;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Data model, Part specs (a chart's name and an attribute's are kept to 190 characters).
 */
final class NameLengthTest extends TestCase {

	public function test_a_name_is_counted_in_characters(): void {
		self::assertFalse( NameLength::over( str_repeat( 'ш', 190 ) ) );
		self::assertTrue( NameLength::over( str_repeat( 'ш', 191 ) ) );
		self::assertFalse( NameLength::over( '' ) );
	}

	public function test_a_name_that_is_not_utf8_is_over_as_any_text_is(): void {
		$broken = str_repeat( "\xff", 150 );
		self::assertTrue( TextLength::over( $broken, NameLength::MOST ) );
		self::assertTrue( NameLength::over( $broken ) );
	}
}
