/**
 * Reads a list row's range, the two columns that hold its ends, as plain numbers where it can (D-640).
 */
import type { RangeDescription, Row, Value } from './describe';
import { filled } from './filled';

/** A range's escapes, for the separator inside a pattern. */
const SPECIAL = /[.*+?^${}()|[\]\\]/g;

/**
 * A plain number a column holds: a decimal in the shop's separator, a fraction such as 7/8, or a mixed number such as
 * 8 1/4 or 8-1/4. Anything else, a unit's mark among them, is null, and left to the server, which reads more (D-640).
 *
 * @param value     The column's value.
 * @param separator The decimal separator it is typed with.
 */
export function measured(
	value: Value | undefined,
	separator: string
): number | null {
	if ( 'string' !== typeof value ) {
		return null;
	}
	const text = value.trim();
	const sep = separator.replace( SPECIAL, '\\$&' );
	const decimal = new RegExp( `^(\\d+)(?:${ sep }(\\d+))?$` ).exec( text );
	if ( null !== decimal ) {
		// Stryker disable next-line StringLiteral: a number with nothing after its point, such as 8., reads as 8.0 does.
		return Number( `${ decimal[ 1 ] }.${ decimal[ 2 ] ?? '0' }` );
	}
	const fraction = /^(?:(\d+)[ -])?(\d+)\/(\d+)$/.exec( text );
	if ( null === fraction || 0 === Number( fraction[ 3 ] ) ) {
		return null;
	}
	return (
		Number( fraction[ 1 ] ?? 0 ) +
		Number( fraction[ 2 ] ) / Number( fraction[ 3 ] )
	);
}

/**
 * Whether a row's range runs backwards: its first end over its second, both read (D-640).
 *
 * @param row   The row.
 * @param range The range.
 */
export function reversed( row: Row, range: RangeDescription ): boolean {
	const from = measured( row[ range.from ], range.separator );
	const to = measured( row[ range.to ], range.separator );
	return (
		null !== to &&
		// Stryker disable next-line ConditionalExpression: measured() reads no number under 0, so an end it cannot read, taken as 0, is never over the other.
		null !== from &&
		from > to
	);
}

/**
 * What the table says of a row's range: both ends, or the one there is, in the range's words.
 *
 * @param row   The row.
 * @param range The range.
 */
export function spanned( row: Row, range: RangeDescription ): string {
	const from = String( row[ range.from ] ?? '' ).trim();
	const to = String( row[ range.to ] ?? '' ).trim();
	if ( '' !== from && '' !== to ) {
		return filled( range.words.both, from, to );
	}
	if ( '' === from && '' === to ) {
		return '';
	}
	return '' === to
		? filled( range.words.from, from )
		: filled( range.words.to, to );
}
