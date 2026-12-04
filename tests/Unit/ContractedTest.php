<?php
/**
 * What 1.8.0 removes, kept in 1.7.0 only for 1.6.0's code.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * L3-8 (docs/reviews/M17.md, For M18): the contract half of each expand and contract 1.7.0 began. The previous release
 * is 1.7.0 (D-1950), so no request begun on 1.6.0 meets this release's files, and what 1.7.0 kept only for 1.6.0's
 * code goes. PreviousReachesTest holds that 1.7.0's own code reaches none of it.
 */
final class ContractedTest extends TestCase {

	// C-64 (D-1581): a currency's decimals are the money's, `Service\ShopDecimals::of()`.
	public function test_the_kits_port_no_longer_gives_the_shops_decimals(): void {
		self::assertFalse( method_exists( \CreativeBranding\SkateboardBuilder\Port\Kits::class, 'decimals' ) );
		self::assertFalse( method_exists( \CreativeBranding\SkateboardBuilder\Adapter\WooKits::class, 'decimals' ) );
	}
}
