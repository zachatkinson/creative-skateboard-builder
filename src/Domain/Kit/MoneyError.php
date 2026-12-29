<?php
/**
 * Why a sum was refused.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The codes the edge reads when a discount or the shop's price decimals are outside what the domain can add up.
 */
enum MoneyError: string {

	case DiscountOutOfRange = 'discount_out_of_range';

	/**
	 * The fee's decimals past eight (`Assembly::fee()`), and from 1.14.0 an amount whose minor units are past what an
	 * integer holds (`Pricing\MinorUnits::from()`): its code still says decimals, since a new case is barred on an
	 * enum 1.13.0 shipped (D-1351, D-4201).
	 */
	case TooManyDecimals = 'price_decimals_over_eight';
}
