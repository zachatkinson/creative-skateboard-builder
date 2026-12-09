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
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * D-1581: the services read the shop's decimals through `ShopDecimals::of()`, so a change to where they come from is
 * made once. The 1.9.0 release audit's COH-A10 (D-2336) found `SavedBuilds` reading `Money::settings()` itself.
 */
final class ShopDecimalsTest extends TestCase {

	public function test_the_decimals_are_the_moneys(): void {
		self::assertSame( ( new FakeMoney() )->settings()['decimals'], ShopDecimals::of( new FakeMoney() ) );
	}

	public function test_no_other_class_reads_the_decimals_from_the_moneys_settings(): void {
		$readers = array();
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/src', RecursiveDirectoryIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() && str_contains( (string) file_get_contents( $file->getPathname() ), "settings()['decimals']" ) ) {
				$readers[] = $file->getFilename();
			}
		}
		self::assertSame( array( 'ShopDecimals.php' ), $readers );
	}
}
