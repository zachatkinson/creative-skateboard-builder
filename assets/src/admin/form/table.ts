/**
 * Reads a table's description into what DataViews takes: a view, and fields that search and filter (docs/ADMIN-KIT.md,
 * D-630). A table is what a screen lists and nobody edits in place, such as an import's changes or the Catalogue
 * check's findings; the server prints its own table, the page with no script, and describes the same rows beside it
 * (src/Admin/Form/Table.php). Nothing here touches the page but its language, which a number is written in, so the
 * whole of it is tested without one: printed.ts reads the description, table-mount.ts mounts it, table-view.ts draws
 * it, row-names.ts names its rows' buttons, phone-view.ts fits it to a phone, and picked.ts acts on the rows picked.
 */
import type { Field, View } from '@wordpress/dataviews';
import { titleFields, type Narrow, type Titled } from './title-column';

/** A row: its id, a value by column id, and the addresses its linked columns go to. */
export type Record_ = Record< string, string > & { id: string };

/** A column, as Table::of() and its methods describe it. */
export type TableColumn = {
	id: string;
	label: string;
	search: boolean;
	/** A column of whole numbers, sorted as numbers (`Table::numbered()`). */
	type?: 'integer';
	link?: string;
	elements?: Array< { value: string; label: string } >;
	shown?: string[];
	/** From 1.9.0: the values added since a kept view began to say what it knew (`Table::filtered()`, D-2172). */
	added?: string[];
	/** From 1.7.0: the heading's short words, as TableExtras::headed() gives them (D-1826). */
	short?: string;
	/** From 1.7.0: the row's key whose value the column sorts by, as TableExtras::sortedBy() gives it (D-1826). */
	sortBy?: string;
};

/** The action on the rows picked, as Table::picked() describes it. */
export type Picked = {
	name: string;
	submit: string;
	column: string;
	values: string[];
	words: {
		label: string;
		lead: string;
		count: string;
		confirm: string;
		cancel: string;
	};
};

/**
 * A row action that asks first, with the row's own question and sentence, then posts the row's id through the
 * screen's own form, as Table::asks() describes it (S6-1, D-1826).
 */
export type Asks = {
	/** The id of the server's form it posts. */
	form: string;
	/** The name of the form's input the row's id is written into. */
	field: string;
	/** The name each row's question is under. */
	question: string;
	/** The name each row's sentence is under. */
	said: string;
	words: { label: string; gone: string; confirm: string; keep: string };
};

/** What an empty table offers, as Table::offers() describes it (S6-1, D-1826). */
export type Offer = { label: string; link: string };

/** How wide a column of sentences is drawn, in DataViews' `layout.styles`. */
type Sized = Record< string, { minWidth: string; maxWidth: string } >;

/** A table, as src/Admin/Form/Table.php describes it. */
export type TableDescription = {
	id: string;
	label: string;
	columns: TableColumn[];
	rows: Record_[];
	perPage: number;
	search?: string;
	opens?: { column: string; label: string; named?: string };
	/** From D-801: the words that name each row's menu, with `%s` for the row's first cell. */
	menu?: string;
	/** From D-792: what a phone's width shows, as Table::narrow() describes it. */
	narrow?: Narrow;
	/** From D-1000: the title column at every width, as Table::titled() describes it. */
	titled?: Titled;
	/** From D-1000: the columns of sentences, each held between two widths, as Table::sized() describes them. */
	sized?: Sized;
	picked?: Picked;
	/** From 1.7.0: a row action that asks first (D-1826). */
	asks?: Asks;
	/** The view's scope in core's preferences, in full (`Table::kept()`): from 1.11.0 the plugin's and the screen's. */
	kept?: string;
	empty?: string;
	/** From 1.7.0: what the table offers where it is empty (D-1826). */
	offer?: Offer;
	footnote?: string;
};

/**
 * The view a table opens with: every column, its first page, filtered as the server asked, with its title column.
 *
 * @param table The table.
 */
export function viewOf( table: TableDescription ): View {
	return titledView( table, {
		type: 'table',
		fields: table.columns.map( ( column ) => column.id ),
		page: 1,
		perPage: table.perPage,
		search: '',
		filters: table.columns
			.filter( ( column ) => ( column.shown ?? [] ).length > 0 )
			.map( ( column ) => ( {
				field: column.id,
				operator: 'isAny' as const,
				value: column.shown,
			} ) ),
		layout: {},
	} );
}

/**
 * A view with the table's title column as DataViews' primary column at every width, as core's tables have one: the
 * title bold, taking the width the other columns leave, with its description in grey under it, and each column of
 * sentences held between its widths (D-1000). A view kept before the table had a title is given it too, its own
 * columns less the two the primary column shows.
 *
 * @param table The table.
 * @param view  The view.
 */
export function titledView( table: TableDescription, view: View ): View {
	const { titled, sized } = table;
	const styles = undefined === sized ? {} : { styles: sized };
	if ( undefined === titled ) {
		return undefined === sized
			? view
			: ( { ...view, layout: { ...view.layout, ...styles } } as View );
	}
	return {
		...view,
		...titleFields( titled, view.fields ?? [] ),
		layout: { ...view.layout, ...styles },
	} as View;
}

/**
 * The label a column shows for a value: its choice's, where it has choices.
 *
 * @param column The column.
 * @param value  The value.
 */
export function shownAs(
	column: Pick< TableColumn, 'elements' >,
	value: string
): string {
	return (
		column.elements?.find( ( element ) => element.value === value )
			?.label ?? value
	);
}

/**
 * The columns as DataViews' fields: each searched where the server said, filtered by its choices where it has them, and
 * sorted by what it shows.
 *
 * @param table  The table.
 * @param render What draws a column's value, such as a link: none for its words alone.
 */
export function fieldsOfTable(
	table: TableDescription,
	render?: ( column: TableColumn ) => Field< Record_ >[ 'render' ]
): Field< Record_ >[] {
	return table.columns.map( ( column ) => {
		const drawn = render?.( column );
		if ( 'integer' === column.type ) {
			return {
				id: column.id,
				label: column.label,
				type: 'integer' as const,
				enableHiding: false,
				enableSorting: true,
				enableGlobalSearch: column.search,
				filterBy: false as const,
				getValue: ( { item }: { item: Record_ } ) =>
					Number( item[ column.id ] ?? '' ),
				render: drawn ?? numberOf( column ),
			};
		}
		return {
			id: column.id,
			label: column.label,
			type: 'text' as const,
			enableHiding: false,
			enableSorting: true,
			enableGlobalSearch: column.search,
			getValue: ( { item }: { item: Record_ } ) =>
				undefined === column.sortBy
					? shownAs( column, item[ column.id ] ?? '' )
					: ( item[ column.sortBy ] ?? '' ),
			// A column sorted by another value shows its own words (D-1826).
			...( undefined === column.sortBy
				? {}
				: {
						render: ( { item }: { item: Record_ } ) =>
							item[ column.id ] ?? '',
					} ),
			...( undefined === column.elements
				? { filterBy: false as const }
				: {
						elements: column.elements,
						// A filter the table opens with is always on show, with its values, not a count on a button
						// (the M15 walkthrough's #19, D-792): DataViews' primary filter, which Reset clears.
						filterBy: {
							operators: [ 'isAny' as const ],
							...( ( column.shown ?? [] ).length > 0
								? { isPrimary: true }
								: {} ),
						},
						// DataViews filters on the field's value, so a column with choices is filtered by its own.
						getValue: ( { item }: { item: Record_ } ) =>
							item[ column.id ] ?? '',
					} ),
			...( undefined === drawn ? {} : { render: drawn } ),
		};
	} );
}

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

/**
 * What draws a column of whole numbers: each as the page's language writes it.
 *
 * @param column The column.
 */
function numberOf( column: TableColumn ) {
	return ( { item }: { item: Record_ } ) =>
		written( Number( item[ column.id ] ?? '' ) );
}
