<?php
/**
 * The shop's decimals, read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\ShopDecimals;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * D-1581: the services read the shop's decimals through `ShopDecimals::of()`, so a change to where they come from is
 * made once. The 1.9.0 release audit's COH-A10 (D-2336) found `SavedBuilds` reading `Money::settings()` itself.
 */
final class ShopDecimalsTest extends TestCase {

	public function test_the_decimals_are_the_moneys(): void {
		self::assertSame( ( new FakeMoney() )->settings()['decimals'], ShopDecimals::of( new FakeMoney() ) );
	}

	/**
	 * Read by `SourceCode`, comments left out, in any spacing or quotes (the 1.11.0 release audit's ALL-K5-16).
	 */
	public function test_no_other_class_reads_the_decimals_from_the_moneys_settings(): void {
		self::assertSame( array( 'Service/ShopDecimals.php' ), SourceCode::matching( '/settings\(\s*\)\s*\[\s*[\'"]decimals[\'"]\s*\]/' ) );
	}
}
