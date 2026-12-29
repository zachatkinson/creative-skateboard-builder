<?php
/**
 * What the cart charges for a build's lines.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\Pricer;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prices a build's lines in the cart: the kit's line its assembly fee, each part the shop's price less the build
 * discount, taken once however often the totals are worked out, and which coupons reach a part (the 1.6.0 audit's
 * S2-23, D-1212). `BuildCart` adds builds; this says what they cost.
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `BuildCart`.
 */
final class CartPricing {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits         $kits     The shop's kits, for the assembly fee.
	 * @param ShopSettings $settings The shop's settings, for the build discount and where fixed coupons go.
	 * @param Money        $money    The shop's currency, for its decimals (C-64).
	 */
	public function __construct( private Kits $kits, private ShopSettings $settings, private Money $money ) {}

	/**
	 * What a part of a build is charged at: the shop's price for it, less the build discount of the shop's
	 * settings, rounded half up to the minor unit as the builder's total rounds it.
	 *
	 * @since 1.7.0 From 0.5.0, `BuildCart`'s.
	 *
	 * @param int $price The shop's price, in minor units.
	 */
	public function charged( int $price ): int {
		return Pricer::discounted( $price, $this->settings->terms()->discount );
	}

	/**
	 * A part's line's price, each time the cart's totals are worked out. The price the shop asks is what the
	 * line's product says, unless that is the price this gave it the last time: then it is the price asked then, so
	 * the discount comes off once however often the totals are worked out.
	 *
	 * @since 1.7.0 From 0.5.0, `BuildCart`'s.
	 *
	 * @param string                     $now      The price the line's product says now.
	 * @param array{string, string}|null $given    The price asked and the price given the last time, or null.
	 * @param int                        $decimals The currency's decimals.
	 * @return array{string, string|null} The price asked, and the price to give the line: null where the two are
	 *                                    the same.
	 */
	public function repriced( string $now, ?array $given, int $decimals ): array {
		$asked = null !== $given && $given[1] === $now ? $given[0] : $now;
		try {
			$minor = MinorUnits::from( $asked, $decimals );
		} catch ( InvalidMoney ) {
			// Decimals, or a price, past what the plugin can add up: the line keeps the shop's price, as WooCommerce
			// has it (the 1.14.0 rotation's ROT-D-6, D-4211).
			return array( $asked, null );
		}
		$charged = $this->charged( $minor );
		return array( $asked, $charged === $minor ? null : MinorUnits::to( $charged, $decimals ) );
	}

	/**
	 * Whether a coupon takes a part of a build. The part answers with its kit: a coupon that leaves the kit out
	 * leaves its parts out; a fixed product coupon stays on the kit's line unless the shop's setting sends it to
	 * the parts; any other takes a part it would take alone, or whose kit it takes. A part the coupon itself
	 * leaves out, by its ID, its category, its being on sale or another plugin's say, stays left out: being in a
	 * build earns it nothing the shop's coupon denies it. WooCommerce answers both exclusions (D-1165).
	 *
	 * @since 1.7.0 From 0.5.0, `BuildCart`'s.
	 *
	 * @param bool $fixed  Whether it is a fixed product coupon, whose amount comes off each item.
	 * @param bool $part   Whether it takes the part as a product of its own.
	 * @param bool $kit    Whether it takes the kit.
	 * @param bool $left   Whether it leaves the kit out, its lists of what it takes aside.
	 * @param bool $barred Whether it leaves the part itself out, its lists of what it takes aside.
	 */
	public function couponTakes( bool $fixed, bool $part, bool $kit, bool $left, bool $barred ): bool {
		if ( $left || $barred || ( $fixed && BuildTerms::ON_PARTS !== $this->settings->terms()->fixedCoupons ) ) {
			return false;
		}
		return $part || $kit;
	}

	/**
	 * What the kit's line of a build costs, in minor units: the kit's assembly fee where the shop assembles the
	 * build, and nothing where it does not, or where the kit no longer reads or its fee has no minor unit.
	 *
	 * @since 1.7.0 From 0.5.0, `BuildCart`'s.
	 *
	 * @param Build $build The build.
	 */
	public function fee( Build $build ): int {
		$kit = $build->assembly ? $this->kits->kit( $build->kit ) : null;
		try {
			return $kit?->assembly->fee( ShopDecimals::of( $this->money ) ) ?? 0;
		} catch ( InvalidMoney ) {
			return 0;
		}
	}
}
