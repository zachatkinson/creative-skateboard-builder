/**
 * Lays an admin kit list out for DataViews: the columns its table shows, the fields its modal shows, its table's view.
 */
import type { FormField, View } from '@wordpress/dataviews';
import type { ListDescription } from './describe';
import { titleFields } from './title-column';

/**
 * What a list shows: the table's columns, and the modal's fields, a range in each where its first column was and
 * a carried column in neither (D-640).
 *
 * @param list The list.
 */
export function laidOut( list: ListDescription ): {
	table: string[];
	modal: Array< string | FormField >;
} {
	const { range } = list;
	const table: string[] = [];
	const modal: Array< string | FormField > = [];
	for ( const { id } of list.columns ) {
		if ( true === list.carried?.includes( id ) || id === range?.to ) {
			continue;
		}
		if ( id !== range?.from ) {
			table.push( id );
			modal.push( id );
			continue;
		}
		table.push( range.id );
		modal.push( {
			id: range.id,
			label: range.label,
			layout: { type: 'row', alignment: 'start' },
			children: [ range.from, range.to ],
		} );
	}
	return { table, modal };
}

/**
 * The view a list's table opens with: its columns, on one page, with its title column, its figures at their cells'
 * end, its columns of addresses wrapping between 10 and 16 rem, and compact where the list says (D-1000).
 *
 * @param list The list.
 */
export function listView( list: ListDescription ): View {
	const { table } = laidOut( list );
	const styles: Record< string, Record< string, string > > = {};
	for ( const id of list.figures ?? [] ) {
		styles[ id ] = { align: 'end' };
	}
	for ( const id of list.linking ?? [] ) {
		styles[ id ] = { minWidth: '10rem', maxWidth: '16rem' };
	}
	return {
		type: 'table',
		...( undefined === list.titled
			? { fields: table }
			: titleFields( list.titled, table ) ),
		page: 1,
		perPage: list.max,
		layout: {
			...( true === list.compact ? { density: 'compact' } : {} ),
			...( Object.keys( styles ).length > 0 ? { styles } : {} ),
		},
	} as View;
}
