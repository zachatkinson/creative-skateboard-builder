<?php
/**
 * A chart and a size in it, as one text.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Spec\ChartSize;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-9 (D-2348): a chart's ID and a size were joined with a colon where a reading names
 * its chart and in the panel's chart field, and split apart again where they are said and read back.
 */
final class ChartSizeTest extends TestCase {

	public function test_a_chart_and_a_size_read_back_as_they_were_written(): void {
		foreach ( array( array( 4, '149' ), array( 12, 'L: 9.5' ), array( 0, '' ), array( 7, '' ) ) as [ $table, $size ] ) {
			self::assertSame( array( 'table' => $table, 'size' => $size ), ChartSize::read( ChartSize::of( $table, $size ) ) );
		}
		self::assertSame( '4:149', ChartSize::of( 4, '149' ) );
		self::assertSame( array( 'table' => 0, 'size' => '' ), ChartSize::read( '' ) );
		self::assertSame( array( 'table' => 0, 'size' => '149' ), ChartSize::read( 'x:149' ) );
		self::assertSame( array( 'table' => 4, 'size' => '' ), ChartSize::read( '4' ) );
		self::assertSame( array( 'table' => 4, 'size' => '' ), ChartSize::read( '-4:' ), 'never a negative chart: its digits, as absint() reads them' );
		// ALL-B-7 (D-2984): abs() of the least whole number is a float, which of() then refused with a TypeError.
		self::assertSame( array( 'table' => PHP_INT_MAX, 'size' => 'x' ), ChartSize::read( '-9223372036854775808:x' ) );
		self::assertSame( PHP_INT_MAX . ':x', ChartSize::of( ...array_values( ChartSize::read( '-9223372036854775808:x' ) ) ) );
		self::assertSame( PHP_INT_MAX, ChartSize::read( '-9223372036854775807' )['table'] );
	}

	public function test_no_file_joins_or_splits_them_of_its_own(): void {
		$root = dirname( __DIR__, 4 ) . '/src/';
		foreach ( array( 'Adapter/TableSpecSource.php', 'Admin/PartSpecs/InUseWords.php', 'Admin/PartSpecs/Chart.php' ) as $file ) {
			$code = (string) file_get_contents( $root . $file );
			self::assertStringNotContainsString( "explode( ':'", $code, $file );
			self::assertStringNotContainsString( ". ':' .", $code, $file );
		}
	}
}
