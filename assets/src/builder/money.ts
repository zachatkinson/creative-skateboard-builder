/**
 * Writes an amount in minor units as the shop writes a price, in plain text (D-257).
 */

/**
 * The shop's way of writing a price, as the route sends it.
 */
export type Currency = {
	symbol: string;
	decimals: number;
	decimal_separator: string;
	thousand_separator: string;
	format: string;
};

/**
 * An amount in minor units, written as `wc_price()` writes it, in plain text: for the counting total's in-between
 * frames alone (D-257). The last frame is the server's own string.
 *
 * @param minor    The amount in minor units.
 * @param currency The shop's way of writing it.
 */
export function money( minor: number, currency: Currency ): string {
	const decimals = Math.max( 0, Math.trunc( currency.decimals ) );
	const unit = 10 ** decimals;
	const whole = Math.floor( Math.abs( minor ) / unit );
	const part = Math.abs( minor ) % unit;
	const grouped = String( whole ).replace(
		/\B(?=(\d{3})+(?!\d))/g,
		currency.thousand_separator
	);
	const amount =
		decimals > 0
			? grouped +
				currency.decimal_separator +
				String( part ).padStart( decimals, '0' )
			: grouped;
	return (
		( minor < 0 ? '-' : '' ) +
		currency.format
			.replace( '%1$s', currency.symbol )
			.replace( '%2$s', amount )
	);
}
