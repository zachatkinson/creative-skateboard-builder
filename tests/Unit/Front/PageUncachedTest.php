<?php
/**
 * The page caches told once, in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\PageUncached;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's FRT-206: the share card's page and the saved build's state each defined `DONOTCACHEPAGE`.
 * It covers the define and where it is written; which pages ask for it is ShareCardTest's and SaveBuildTest's, in the
 * integration suite.
 */
#[CoversClass( PageUncached::class )]
final class PageUncachedTest extends TestCase {

	// The one unit test that defines the constant: no other unit test reads it. Not in a process of its own, whose
	// coverage, sent back to Infection's run, took more memory than the run is given.
	public function test_the_constant_is_defined_true_and_a_second_call_is_harmless(): void {
		self::assertFalse( defined( 'DONOTCACHEPAGE' ) );
		PageUncached::now();
		PageUncached::now();
		self::assertTrue( defined( 'DONOTCACHEPAGE' ) && true === constant( 'DONOTCACHEPAGE' ) );
	}

	public function test_the_constant_is_defined_in_one_place(): void {
		self::assertSame( array( 'Front/PageUncached.php' ), SourceCode::holding( "define( 'DONOTCACHEPAGE'" ) );
	}
}
