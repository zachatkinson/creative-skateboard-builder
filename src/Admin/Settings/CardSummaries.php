<?php
/**
 * What the Settings tab's shut cards say they hold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A shut card says what it holds in words with their units (the walkthrough of M15, finding 10; D-1175).
 *
 * @since 1.7.0 From 1.7.0's first split, `Settings\Said`.
 */
final class CardSummaries {

	/**
	 * What New kits holds: the fee, and whether assembly is chosen at the start.
	 *
	 * @since 1.7.0
	 *
	 * @param string $fee        The fee, as shown.
	 * @param string $default_on Whether assembly is chosen at the start, as shown: "1" where it is.
	 */
	public static function kits( string $fee, string $default_on ): string {
		$plain = str_replace( wc_get_price_decimal_separator(), '.', $fee );
		$price = is_numeric( $plain ) ? html_entity_decode( wp_strip_all_tags( wc_price( (float) $plain ) ), ENT_QUOTES, 'UTF-8' ) : $fee;
		return '1' === $default_on
			/* translators: %s: the assembly fee, such as $15.00. */
			? sprintf( __( 'Chosen at the start, %s fee', 'creative-skateboard-builder' ), $price )
			/* translators: %s: the assembly fee, such as $15.00. */
			: sprintf( __( '%s fee', 'creative-skateboard-builder' ), $price );
	}

	/**
	 * What Advanced: visitor requests holds: the limit, with its unit.
	 *
	 * @since 1.7.0
	 *
	 * @param string $rate The limit, as shown.
	 */
	public static function requests( string $rate ): string {
		if ( 1 !== preg_match( '/\A\d{1,9}\z/', $rate ) ) {
			return $rate;
		}
		return sprintf(
			/* translators: %s: how many requests one address may make in a minute, such as 120. */
			_n( '%s request a minute from one address', '%s requests a minute from one address', (int) $rate, 'creative-skateboard-builder' ),
			number_format_i18n( (int) $rate )
		);
	}
}
