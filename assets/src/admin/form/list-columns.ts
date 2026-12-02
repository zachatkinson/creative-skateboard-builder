/**
 * Describes a list's columns for DataViews' table and DataForm's modal: each column a field, the range one column
 * saying both ends (D-640), a heading short where the list says, and a column of addresses drawn as links (D-1000).
 */
import type { Field } from '@wordpress/dataviews';
import { fieldsOf, type ListDescription, type Row } from './describe';
import { reversed, spanned } from './list-range';
import { headed, linksOf } from './table-view';

/** A list's column, as DataForm and DataViews take it. */
export type Column = Field< Row >;

/**
 * The list's columns: each field the list describes, none sorted, hidden or filtered, and the range's column after
 * them, where the list has a range.
 *
 * @param list The list.
 */
export function columnsOf( list: ListDescription ): Column[] {
	const columns = fieldsOf( {
		id: list.id,
		fields: list.columns,
		// Stryker disable next-line ArrayDeclaration: fieldsOf() reads a form's fields alone, never its cards.
		cards: [],
		errors: {},
	} ).map( ( field ) => ( {
		...field,
		enableSorting: false,
		enableHiding: false,
		filterBy: false as const,
	} ) );
	const { range } = list;
	if ( undefined !== range ) {
		columns.push( {
			id: range.id,
			label: range.label,
			type: 'text',
			getValue: ( { item }: { item: Row } ) => spanned( item, range ),
			enableSorting: false,
			enableHiding: false,
			filterBy: false as const,
		} as ( typeof columns )[ number ] );
	}
	return columns as unknown as Column[];
}

/**
 * The columns as the table shows them: each heading short where the list says, and a column of addresses drawn as
 * links (D-1000).
 *
 * @param list    The list.
 * @param columns Its columns.
 */
export function shapedOf( list: ListDescription, columns: Column[] ): Column[] {
	return columns.map( ( column ) => {
		const short = list.headed?.[ column.id ];
		const links = true === list.linking?.includes( column.id );
		return {
			...column,
			...( undefined === short
				? {}
				: { header: headed( short, column.label ?? column.id ) } ),
			...( links
				? {
						render: ( { item }: { item: Row } ) =>
							linksOf( String( item[ column.id ] ?? '' ) ),
					}
				: {} ),
		};
	} );
}

/**
 * The modal's validity for a row: the range's first control held invalid with its message while the range runs
 * backwards (D-640), and nothing otherwise.
 *
 * @param list The list.
 * @param row  The row the modal holds.
 */
export function backwards( list: ListDescription, row: Row ) {
	const { range } = list;
	return undefined !== range && reversed( row, range )
		? {
				[ range.id ]: {
					children: {
						[ range.from ]: {
							custom: {
								type: 'invalid' as const,
								message: range.message,
							},
						},
					},
				},
			}
		: undefined;
}
