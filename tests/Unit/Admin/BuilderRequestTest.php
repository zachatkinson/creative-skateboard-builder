<?php
/**
 * WooCommerce > Builder's tab asked for, made only when it is the one shown.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuilderRequest;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Admin\OverviewScreen;
use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140). What a screen does with the request, answer(), is its own, proven by BuilderRequestTest
 * and each screen's test in wp-env; this is which screen the tab names, each made by its closure alone.
 */
#[CoversClass( BuilderRequest::class )]
final class BuilderRequestTest extends TestCase {

	protected function tearDown(): void {
		unset( $_GET['tab'], $_GET['table'] );
	}

	public function test_the_tab_asked_for_is_the_screen_made_and_any_other_is_the_spec_tables(): void {
		$made    = array();
		$screens = array(
			'tables' => ( new \ReflectionClass( SpecTablesScreen::class ) )->newInstanceWithoutConstructor(),
			'import' => ( new \ReflectionClass( ImportScreen::class ) )->newInstanceWithoutConstructor(),
			'check'  => ( new \ReflectionClass( CheckScreen::class ) )->newInstanceWithoutConstructor(),
		);
		$maker   = static function ( string $name ) use ( &$made, $screens ): \Closure {
			return static function () use ( $name, &$made, $screens ): SpecTablesScreen|ImportScreen|CheckScreen {
				$made[] = $name;
				return $screens[ $name ];
			};
		};
		$request = new BuilderRequest( $maker( 'tables' ), $maker( 'import' ), $maker( 'check' ) );
		self::assertSame( $screens['tables'], $request->screen(), 'no tab' );
		$_GET['tab'] = 'import';
		self::assertSame( $screens['import'], $request->screen() );
		$_GET['tab'] = 'Che\\ck';
		self::assertSame( $screens['check'], $request->screen(), 'read as a key, unslashed' );
		$_GET['tab'] = 'elsewhere';
		self::assertSame( $screens['tables'], $request->screen() );
		$_GET['tab'] = array( 'check' );
		self::assertSame( $screens['tables'], $request->screen(), 'a list is no tab' );
		self::assertSame( array( 'tables', 'import', 'check', 'tables', 'tables' ), $made, 'only the screen shown is made' );
	}

	public function test_the_page_opens_on_the_overview_and_an_address_kept_for_a_chart_still_opens_the_tables(): void {
		$made     = array();
		$tables   = ( new \ReflectionClass( SpecTablesScreen::class ) )->newInstanceWithoutConstructor();
		$overview = ( new \ReflectionClass( OverviewScreen::class ) )->newInstanceWithoutConstructor();
		$never    = static function (): never {
			throw new \LogicException( 'Not this screen.' );
		};
		$request  = new BuilderRequest(
			static function () use ( &$made, $tables ): SpecTablesScreen {
				$made[] = 'tables';
				return $tables;
			},
			$never,
			$never,
			static function () use ( &$made, $overview ): OverviewScreen {
				$made[] = 'overview';
				return $overview;
			}
		);
		self::assertSame( $overview, $request->screen(), 'no tab: the Overview (D-4073)' );
		$_GET['tab'] = 'tables';
		self::assertSame( $tables, $request->screen(), 'tab=tables' );
		unset( $_GET['tab'] );
		$_GET['table'] = '7';
		self::assertSame( $tables, $request->screen(), 'a chart\'s address from 1.13.0, with table and no tab' );
		$_GET['table'] = '0';
		self::assertSame( $overview, $request->screen(), 'table=0 names no chart' );
		self::assertSame( array( 'overview', 'tables', 'tables', 'overview' ), $made, 'only the screen shown is made' );
	}
}
