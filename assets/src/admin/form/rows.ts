/**
 * Gives each change the admin kit's table makes to a list's rows (docs/ADMIN-KIT.md) as a new list, as DataForm's data
 * holds them, with the words said of a row. Nothing here draws or posts.
 */
import type { FieldDescription, Row, Value } from './describe';
import { filled } from './filled';
import { holds } from './holds';
import { written } from './number';
import { shownAs } from './table';

/**
 * Says a sentence to a screen reader, as wp.a11y.speak does.
 */
export type Speak = ( sentence: string ) => unknown;

/**
 * Where a moved row now is, in the server's words: `%1$s` the row, `%2$d` its place from 1 and `%3$d` how many rows
 * there are, each as the page's language writes a number. The Build tab's Slots (templates/admin/build-tab.php) and each
 * ordered list (Field::ordered(), #203) say it so. The words are put in as they are: a row named "$&" stays "$&".
 *
 * @param sentence The server's words.
 * @param row      What names the row.
 * @param place    Its place, from 1.
 * @param count    How many rows there are.
 */
export function placed(
	sentence: string,
	row: string,
	place: number,
	count: number
): string {
	// The place and the count as the page's language writes them, as the tables' numbers are (ALL-F2-4, D-2424).
	return filled( sentence, row, written( place ), written( count ) );
}

/**
 * The words a row's column shows: a choice's label, or the value as it is where no choice names it.
 *
 * @param row    The row.
 * @param column The column.
 */
export function cell( row: Row, column: FieldDescription ): string {
	return shownAs( column, String( row[ column.id ] ?? '' ) );
}

/**
 * The rows with one moved a place up (-1) or down (1); as they were where it is already at that end.
 *
 * @param rows The rows.
 * @param at   The row's place.
 * @param by   -1 or 1.
 */
export function moved< T >( rows: readonly T[], at: number, by: -1 | 1 ): T[] {
	const to = at + by;
	if ( to < 0 || to >= rows.length ) {
		return [ ...rows ];
	}
	const next = [ ...rows ];
	[ next[ at ], next[ to ] ] = [ next[ to ] as T, next[ at ] as T ];
	return next;
}

/**
 * The rows without one.
 *
 * @param rows The rows.
 * @param at   The row's place.
 */
export function removed< T >( rows: readonly T[], at: number ): T[] {
	return rows.filter( ( _, place ) => place !== at );
}

/**
 * The rows with a removed one back in the place it left, or at the end where the list is shorter now.
 *
 * @param rows The rows.
 * @param row  The row.
 * @param at   The place it left.
 */
export function restored< T >( rows: readonly T[], row: T, at: number ): T[] {
	const next = [ ...rows ];
	next.splice( Math.min( at, next.length ), 0, row );
	return next;
}

/**
 * The rows with one more at the end, unless the list holds its most.
 *
 * @param rows The rows.
 * @param row  The row.
 * @param max  The most the list holds.
 */
export function added< T >( rows: readonly T[], row: T, max: number ): T[] {
	return rows.length >= max ? [ ...rows ] : [ ...rows, row ];
}

/**
 * The rows with one edited.
 *
 * @param rows The rows.
 * @param at   The row's place.
 * @param row  The row as edited.
 */
export function replaced< T >( rows: readonly T[], at: number, row: T ): T[] {
	return rows.map( ( one, place ) => ( place === at ? row : one ) );
}

/**
 * A row as it is kept: a column shown by another while that holds one of its values, and emptied once it does not, so
 * a row never posts what the modal hid (D-608).
 *
 * @param row     The row.
 * @param columns The list's columns.
 */
export function shown( row: Row, columns: readonly FieldDescription[] ): Row {
	const kept: Row = { ...row };
	for ( const column of columns ) {
		if ( ! holds( column.visibleWhen, row ) ) {
			kept[ column.id ] = emptyOf( column );
		}
	}
	return kept;
}

/**
 * Whether a row's values in the columns that keep rows apart are another row's (D-608).
 *
 * @param rows    The list's rows.
 * @param row     The row being added or edited.
 * @param at      Its place, or null for a row being added.
 * @param columns The columns that keep rows apart; none keep none apart.
 */
export function clashes(
	rows: readonly Row[],
	row: Row,
	at: number | null,
	columns: readonly string[]
): boolean {
	return (
		columns.length > 0 &&
		rows.some(
			( other, place ) =>
				place !== at &&
				columns.every( ( column ) => other[ column ] === row[ column ] )
		)
	);
}

/**
 * The value a column holds empty: unticked for a checkbox, nothing for the rest. It sat in holds.ts, whose job is
 * when a field shows (the 1.13.0 release audit's ADM-22, D-3899).
 *
 * @param column The column.
 */
export function emptyOf( column: Pick< FieldDescription, 'type' > ): Value {
	return 'boolean' === column.type ? false : '';
}
