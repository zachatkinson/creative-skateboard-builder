<?php
/**
 * The kit line of a build sold assembled, read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\AssembledKitLine;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-70: `RefusedDeckBuild` and `RefusedDeckRest` each wrote the reading.
 */
final class AssembledKitLineTest extends TestCase {

	public function test_a_kit_line_said_assembled_and_no_other(): void {
		self::assertTrue( AssembledKitLine::is( array( 'kit' => true, 'assembled' => true ) ) );
		self::assertFalse( AssembledKitLine::is( array( 'kit' => true, 'assembled' => false ) ) );
		self::assertFalse( AssembledKitLine::is( array( 'kit' => false, 'assembled' => true ) ), 'a part line, whatever it holds' );
	}

	public function test_no_refusal_reads_it_out(): void {
		self::assertSame( array( 'Order/AssembledKitLine.php' ), SourceCode::matching( "/\\\$line\\['kit'\\]\\s*&&\\s*\\\$line\\['assembled'\\]/" ) );
	}
}
