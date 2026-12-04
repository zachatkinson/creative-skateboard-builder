<?php
/**
 * What a part's shown price depends on, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use WC_Tax;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says what a shown price depends on beside the part, from WooCommerce's settings and tax rates, as the
 * `cbuild_price_context` filter lets a shop's code add to it (D-1119).
 *
 * @since 1.7.0
 */
final class WooPriceContext implements PriceContext {

	/**
	 * Whether a price the shop shows can depend on where the shopper is: it is shown with tax, or it is entered
	 * with tax and a shop's code has said the shop's own rates are not what comes off it
	 * (`woocommerce_adjust_non_base_location_prices`, includes/wc-product-functions.php:1575). A shop that enters
	 * and shows prices without tax shows every shopper the same price, whatever its rates.
	 *
	 * @since 1.7.0
	 */
	public function byAddress(): bool {
		if ( ! wc_tax_enabled() ) {
			return false;
		}
		if ( 'incl' === get_option( 'woocommerce_tax_display_shop' ) ) {
			return true;
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, asked as it asks it.
		return wc_prices_include_tax() && true !== apply_filters( 'woocommerce_adjust_non_base_location_prices', true );
	}

	/**
	 * What a price and its words depend on beside the part: the currency and its decimals, the language, whether
	 * prices are shown with tax, and the tax rates a shown price is worked out with. Those are the rates where the
	 * visitor is only where a shown price can depend on that (`byAddress()`), and the shop's own otherwise, so a
	 * shop that shows prices without tax keeps one context however many rates it has. The rates stand in for where
	 * the visitor is, so no address is kept, and visitors charged the same rates share what is kept.
	 *
	 * @since 1.7.0
	 */
	public function key(): string {
		$rates = array();
		if ( wc_tax_enabled() ) {
			$there = $this->byAddress();
			foreach ( array_merge( array( '' ), WC_Tax::get_tax_class_slugs() ) as $class ) {
				$rates[ $class ] = $there ? WC_Tax::get_rates( $class ) : WC_Tax::get_base_tax_rates( $class );
			}
		}
		$context = array(
			get_woocommerce_currency(),
			wc_get_price_decimals(),
			determine_locale(),
			get_option( 'woocommerce_tax_display_shop' ),
			wc_prices_include_tax(),
			$rates,
		);
		/**
		 * Filter what a part's price depends on beside the part itself. A card is kept for each context a part is
		 * asked in, and so is each part's row of the parts table, so a plugin that shows some shoppers another price, a
		 * dealer's for one, adds what tells them apart: a role, a price list's ID. Add only what the price depends
		 * on, since each new value is another copy to keep, and never anything that names a person. An answer that
		 * is no array leaves the context as it is.
		 *
		 * @since 0.4.0
		 *
		 * @param array<mixed> $context The currency, its decimals, the language, the tax display, whether prices are
		 *                              entered with tax, and the tax rates that apply.
		 */
		$said = apply_filters( 'cbuild_price_context', $context );
		return md5( (string) wp_json_encode( is_array( $said ) ? $said : $context ) );
	}
}
