<?php
/**
 * A decimal with no trailing zeros.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Measure;

use CreativeBranding\SkateboardBuilder\Domain\Measure\PlainDecimal;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-34: a size's name and the sent fields each trimmed a decimal.
 */
final class PlainDecimalTest extends TestCase {

	public function test_trailing_zeros_and_a_bare_point_are_taken_off(): void {
		self::assertSame( '8.25', PlainDecimal::of( '8.2500' ) );
		self::assertSame( '54', PlainDecimal::of( '54.0000' ) );
		self::assertSame( '0.0625', PlainDecimal::of( '0.0625' ) );
		self::assertSame( '100', PlainDecimal::of( '100' ), 'a whole number with no point keeps its zeros' );
		self::assertSame( '10', PlainDecimal::of( '10.' ) );
	}

	public function test_no_reader_in_the_domain_or_the_services_trims_one_itself(): void {
		self::assertSame( array( 'Domain/Measure/PlainDecimal.php', 'Support/LayerPlace.php' ), SourceCode::matching( "/rtrim\\([^;]*'\\.' \\)/" ) );
	}
}
