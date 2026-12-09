/**
 * What a kept view knew (#258, D-2172): each filtered column's values as the table offered them when the view was
 * kept, kept with it. A view kept before a value was added has a filter that never chose about it, and a filter that
 * shows some values hides every other: 1.7.0's Catalogue check view, kept, hid 1.8.0's new kind, and the table showed
 * none of the things to fix. On load, a filter that shows some values is given each value the table opens showing
 * that the view did not know. A view kept before 1.9.0 knew nothing of this, so it knew every value but those the
 * column says it added since (`Table::filtered()`'s `$added`).
 */
import type { View } from '@wordpress/dataviews';
import { viewOf, type TableColumn, type TableDescription } from './table';

/** A kept view: DataViews' own, and what it knew of each filtered column's values. */
type Known = View & { known?: Record< string, string[] > };

/** What keeps a view for the user. */
type Keep = { load: () => View; save: ( view: View ) => void };

/**
 * The values a view knew of a column.
 *
 * @param column  The column.
 * @param offered The values it offers now.
 * @param view    The view, as it was kept.
 */
function knewOf(
	column: TableColumn,
	offered: string[],
	view: Known
): string[] {
	return (
		view.known?.[ column.id ] ??
		offered.filter( ( value ) => true !== column.added?.includes( value ) )
	);
}

/**
 * A kept view as the table now offers it: each filter that shows some values shows too each value the table opens
 * showing that the view did not know.
 *
 * @param table The table.
 * @param view  The view, as it was kept.
 */
export function caughtUp( table: TableDescription, view: Known ): View {
	const { known, ...kept } = view;
	void known;
	if ( undefined === kept.filters ) {
		return kept;
	}
	return {
		...kept,
		filters: kept.filters.map( ( filter ) => {
			const column = table.columns.find(
				( one ) => one.id === filter.field
			);
			const elements = column?.elements;
			// A filter added and given no value yet shows every value, and JSON keeps no value for it (ALL-F2-1).
			if (
				'isAny' !== filter.operator ||
				undefined === elements ||
				! Array.isArray( filter.value )
			) {
				return filter;
			}
			const knew = knewOf(
				column!,
				elements.map( ( { value } ) => value ),
				view
			);
			const shows: string[] = filter.value;
			const unknown = ( column!.shown ?? [] ).filter(
				( value ) =>
					! knew.includes( value ) && ! shows.includes( value )
			);
			return { ...filter, value: [ ...shows, ...unknown ] };
		} ),
	};
}

/**
 * A view as it is kept: with the values each column the table filters by offers now.
 *
 * @param table The table.
 * @param view  The view.
 */
export function knowing( table: TableDescription, view: View ): Known {
	const known: Record< string, string[] > = {};
	for ( const column of table.columns ) {
		if ( undefined !== column.elements ) {
			known[ column.id ] = column.elements.map( ( { value } ) => value );
		}
	}
	return { ...view, known };
}

/**
 * A kept view as the table now offers it, or the table's own where the kept one can't be read: the server's table is
 * hidden by then, so a throw here left the screen with no table at all (ALL-F2-1, D-2415). Why is reported.
 *
 * @param table The table.
 * @param keep  What keeps the view.
 */
function loaded( table: TableDescription, keep: Keep ): View {
	try {
		return caughtUp( table, keep.load() );
	} catch ( error ) {
		reportError( error );
		return viewOf( table );
	}
}

/**
 * What keeps a table's view, knowing what each view knew.
 *
 * @param table The table.
 * @param keep  What keeps the view.
 */
export function remembering( table: TableDescription, keep: Keep ): Keep {
	return {
		load: () => loaded( table, keep ),
		save: ( view ) => keep.save( knowing( table, view ) ),
	};
}
