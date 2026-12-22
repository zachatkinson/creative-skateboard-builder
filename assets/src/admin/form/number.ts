/**
 * A number as the page's language writes it, for the admin kit's tables, rows and picked items. It sat in table.ts,
 * which rows.ts and picked.ts reached into (the 1.13.0 release audit's ADM-22, D-3899).
 */

/**
 * A number as the page's language writes it.
 *
 * @param value  The number.
 * @param locale The page's language, such as fr-CA.
 */
export function written(
	value: number,
	locale = document.documentElement.lang
): string {
	try {
		return value.toLocaleString( '' === locale ? undefined : locale );
	} catch {
		// An unknown language keeps the digits as they are.
		return String( value );
	}
}
