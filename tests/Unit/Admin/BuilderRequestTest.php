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
		unset( $_GET['tab'] );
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
}
