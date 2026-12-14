<?php
/**
 * The size charts' and the import's addresses and notices, each written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Admin\ScreenNotice;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartAddress;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartWords;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * The 1.9.0 release audit's COH-B2-11 (D-2348): the notice a form's answer asks for was named by its code where it is
 * sent and again where it is said, the chart's and its deletion's addresses were built in the list and on the chart's
 * page apart, and the import's "match by" choices wrote the columns `SpecSheet` names.
 */
final class ScreenAddressesTest extends TestCase {

	protected function tearDown(): void {
		unset( $_GET[ ScreenNotice::KEY ] );
	}

	public function test_each_notice_an_answer_asks_for_is_said(): void {
		foreach ( array( ScreenNotice::CHART_ADDED, ScreenNotice::CHART_SAVED, ScreenNotice::CHART_DELETED, ScreenNotice::CHART_MISSING ) as $code ) {
			self::assertNotSame( '', ChartWords::notice( $code ), $code );
		}
		$import = new ReflectionMethod( ImportScreen::class, 'notice' );
		foreach ( array( ScreenNotice::IMPORT_STARTED, ScreenNotice::IMPORT_DISCARDED, ScreenNotice::IMPORT_STALE ) as $code ) {
			self::assertNotSame( '', $import->invoke( null, $code ), $code );
		}
	}

	public function test_a_notice_travels_under_its_key_and_reads_back(): void {
		self::assertSame( array( ScreenNotice::KEY => 'saved' ), ScreenNotice::at( 'saved' ) );
		self::assertSame( '', ScreenNotice::read() );
		$_GET[ ScreenNotice::KEY ] = 'Saved';
		self::assertSame( 'saved', ScreenNotice::read() );
		$_GET[ ScreenNotice::KEY ] = array( 'saved' );
		self::assertSame( '', ScreenNotice::read() );
	}

	public function test_a_charts_address_and_its_deletions(): void {
		self::assertSame( array( ChartAddress::TABLE => 7 ), ChartAddress::of( 7 ) );
		self::assertSame(
			array(
				ChartAddress::TABLE  => 7,
				ChartAddress::DELETE => 1,
			),
			ChartAddress::deleting( 7 )
		);
	}

	public function test_no_screen_writes_a_code_or_a_key_of_its_own(): void {
		$chart  = array( "'notice'", "_GET['table']", "_GET['delete']", "'table' ", "'delete' => 1", "'added'", "'saved'", "'deleted'", "'missing'" );
		$import = array( "'notice'", "'started'", "'discarded'", "'stale'", "'id' ", "'sku' " );
		// Every file of each screen, read by SourceCode, where a hand list of six was (the 1.11.0 release audit's
		// ALL-K3-12): the addresses' homes left out, and the import report's tables, whose rows have an `id` of their own.
		$files = array_fill_keys( array_merge( SourceCode::files( 'src/Admin/SpecTables' ), array( 'src/Admin/SpecTablesScreen.php' ) ), $chart )
			+ array_fill_keys( array_merge( SourceCode::files( 'src/Admin/Import' ), array( 'src/Admin/ImportScreen.php' ) ), $import );
		unset( $files['src/Admin/SpecTables/ChartAddress.php'], $files['src/Admin/Import/ReportTables.php'] );
		$found = array();
		foreach ( $files as $file => $copies ) {
			$code = SourceCode::code( $file );
			foreach ( $copies as $copy ) {
				if ( str_contains( $code, $copy ) ) {
					$found[] = $file . ': ' . $copy;
				}
			}
		}
		self::assertSame( array(), $found );
	}
}
