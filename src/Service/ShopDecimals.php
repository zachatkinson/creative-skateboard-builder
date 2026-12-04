<?php
/**
 * How many decimals the shop's prices have.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Money;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How many decimals the shop's prices have, the minor units every part's price is in, as the shop's money says them
 * (C-64, D-1131). A class of its own over `Money::settings()`, which 1.6.0's `Money` has, as 1.6.0's has no
 * `decimals()`, and a request that began on 1.6.0 can hold that port's adapter (D-1352).
 *
 * @since 1.7.0
 */
final class ShopDecimals {

	/**
	 * How many decimals the shop's prices have.
	 *
	 * @since 1.7.0
	 *
	 * @param Money $money The shop's money.
	 */
	public static function of( Money $money ): int {
		return $money->settings()['decimals'];
	}
}
