<?php
/**
 * A chart and a size in it, as one text.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Spec\ChartSize;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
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

	/**
	 * Every file of `src/`, read by `SourceCode`, where a hand list of three was (the 1.11.0 release audit's
	 * ALL-K4-10): what else joins with a colon joins something that is no chart's size, each named.
	 */
	public function test_no_file_joins_or_splits_them_of_its_own(): void {
		self::assertSame( array( 'Domain/Spec/ChartSize.php', 'Repository/MigrationRepository.php' ), SourceCode::holding( "explode( ':'" ), 'the migration lock\'s time and token' );
		self::assertSame(
			array(
				'Adapter/ImagickPrintSheet.php', // An ImageMagick coder and its file.
				'Adapter/WpLayerFile.php', // The same.
				'Domain/Look/LookKey.php', // A look's product, photo and layer.
				'Domain/Spec/ChartSize.php',
				'Front/BuilderView/StepRoom.php', // A custom property and its value.
				'Repository/MigrationRepository.php', // The migration lock's time and token.
			),
			SourceCode::holding( ". ':' ." )
		);
	}
}
