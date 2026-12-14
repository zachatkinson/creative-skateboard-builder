<?php
/**
 * PlacementCeiling.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Service\PlacementCeiling;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-1 (D-3330): `PlacementRate` and `GraphicReadRate` each worked out the placement route's
 * ceiling, five times the shop's rate limit and never fewer than 600. It is worked out once.
 */
#[CoversClass( PlacementCeiling::class )]
final class PlacementCeilingTest extends TestCase {

	public function test_the_ceiling_is_five_times_the_shops_limit_and_never_under_600(): void {
		$settings = new InMemoryShopSettings();
		foreach ( array( BuildTerms::RATE_MIN => 600, 120 => 600, 121 => 605, BuildTerms::RATE_MAX => 5 * BuildTerms::RATE_MAX ) as $limit => $most ) {
			$settings->terms = BuildTerms::read( array( BuildTerms::RATE => $limit ) );
			self::assertSame( $most, PlacementCeiling::of( $settings ), 'at ' . $limit );
		}
	}

	public function test_no_other_file_works_the_ceiling_out(): void {
		$copies = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'PlacementCeiling.php' !== $file->getFilename() && 1 === preg_match( '/(?:PlacementRate|self)::TIMES \*/', (string) file_get_contents( (string) $file ) ) ) {
				$copies[] = $file->getFilename();
			}
		}
		self::assertSame( array(), $copies );
	}
}
