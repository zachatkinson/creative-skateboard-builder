/**
 * Draws a kit table of records (table.ts, D-630) in DataViews, with the server's rows searched, filtered, sorted and
 * paged in the browser, since every row is on the page.
 */
import {
	DataViews,
	filterSortAndPaginate,
	type Action,
	type Field,
	type View,
} from '@wordpress/dataviews';
import { Button } from '@wordpress/components';
import { createElement, createRoot, useState } from '@wordpress/element';
import { headed, linkOf } from './cells';
import { keptView, shownView, useNarrow } from './phone-view';
import { keepNamed, nameButtons, nameMenus } from './row-names';
import {
	fieldsOfTable,
	titledView,
	viewOf,
	type Record_,
	type TableDescription,
} from './table';
import { actionsOf } from './table-actions';
import { eachKit } from './each-kit';
import { mountTable, type TableDraw } from './table-mount';

/**
 * The address a row's title opens: the link of the table's title column, where it has one (D-1000).
 *
 * @param table The table.
 */
export function titleLink( table: TableDescription ): string | undefined {
	const title = table.titled?.title;
	return table.columns.find( ( column ) => column.id === title )?.link;
}

/**
 * How DataViews opens a row from its title: through its own link to the row's address, or not at all where the title
 * column has no link (D-1000).
 *
 * @param link The title column's link, where it has one.
 */
function itemLink( link: string | undefined ) {
	if ( undefined === link ) {
		return { isItemClickable: () => false };
	}
	return {
		isItemClickable: ( item: Record_ ) => '' !== ( item[ link ] ?? '' ),
		renderItemLink: ( {
			item,
			...props
		}: { item: Record_ } & Record< string, unknown > ) =>
			createElement( 'a', { ...props, href: item[ link ] ?? '' } ),
	};
}

/**
 * The fields with each short heading the table gives, its column's whole name kept for a screen reader (D-1000,
 * D-1826).
 *
 * @param table  The table.
 * @param fields Its fields.
 */
export function shortened(
	table: TableDescription,
	fields: Field< Record_ >[]
): Field< Record_ >[] {
	return fields.map( ( field, at ) => {
		const column = table.columns[ at ]!;
		return undefined === column.short
			? field
			: { ...field, header: headed( column.short, column.label ) };
	} );
}

/** A press, as far as an offer reads it. */
type Pressed = Pick< Event, 'preventDefault' >;

/**
 * Presses the page's header action that goes where an offer does, where the page has one: an Add chart that opens in
 * a modal (D-1021). Where it has none, the offer's own link is followed.
 *
 * @param link  Where the offer goes.
 * @param event The press.
 */
export function pressFor( link: string, event: Pressed ): void {
	const action = document.querySelector< HTMLElement >(
		`[data-cbuild-for="${ CSS.escape( link ) }"]`
	);
	if ( null !== action ) {
		event.preventDefault();
		action.click();
	}
}

/**
 * What an empty table shows: its words, and what it offers, the way to add its first row (S6-1, D-1826).
 *
 * @param table The table.
 */
export function emptied( table: TableDescription ) {
	if ( undefined === table.empty ) {
		return undefined;
	}
	const words = createElement( 'p', null, table.empty );
	const offer = table.offer;
	if ( undefined === offer ) {
		return words;
	}
	return createElement(
		'div',
		{ className: 'cbuild-table__empty' },
		words,
		createElement(
			Button,
			{
				variant: 'secondary',
				href: offer.link,
				onClick: ( event: Pressed ) => pressFor( offer.link, event ),
			},
			offer.label
		)
	);
}

/**
 * The table.
 *
 * @param props         What it is drawn with.
 * @param props.table   The table.
 * @param props.fields  Its columns, as DataViews' fields.
 * @param props.actions Its actions.
 * @param props.start   The view it opens with.
 * @param props.onView  What keeps a view the user chose.
 */
function Table( {
	table,
	fields,
	actions,
	start,
	onView,
}: {
	table: TableDescription;
	fields: Field< Record_ >[];
	actions: Action< Record_ >[];
	start: View;
	onView: ( view: View ) => void;
} ) {
	const [ view, setView ] = useState< View >( start );
	const narrow = useNarrow();
	const shown = shownView( table.narrow, view, narrow );
	// The title opens its row as core's do: bold, in the text's colour, through DataViews' own link (D-1000).
	const link = titleLink( table );
	const { data, paginationInfo } = filterSortAndPaginate(
		table.rows,
		shown,
		fields
	);
	return createElement(
		'div',
		{ role: 'region', 'aria-label': table.label },
		createElement( DataViews< Record_ >, {
			view: shown,
			onChangeView: ( next: View ) => {
				const kept = keptView( table.narrow, view, next, narrow );
				setView( kept );
				onView( kept );
			},
			fields,
			data,
			getItemId: ( item: Record_ ) => item.id,
			actions,
			search: undefined !== table.search,
			searchLabel: table.search,
			paginationInfo,
			defaultLayouts: { table: {} },
			...itemLink( link ),
			empty: emptied( table ),
		} ),
		undefined !== table.footnote &&
			createElement(
				'p',
				{ className: 'cbuild-table__footnote' },
				table.footnote
			)
	);
}

/**
 * Draws a table into a box.
 *
 * @param where The box.
 * @param table The table.
 * @param kept  The user's kept view, where the table keeps one.
 */
export const drawTable: TableDraw = ( where, table, kept ) => {
	const root = createRoot( where );
	const kit = where.closest< HTMLElement >( '.cbuild-table' ) ?? where;
	// Each row's button is named by its row as DataViews draws it, and again as it draws other rows (D-792).
	const unname = keepNamed( where, () => {
		nameButtons( where, table.opens );
		if ( undefined !== table.menu ) {
			nameMenus( where, table.menu );
		}
	} );
	const start = kept?.load();
	root.render(
		createElement( Table, {
			table,
			// The title column is drawn as a link by DataViews' own (renderItemLink), so its words alone here.
			fields: shortened(
				table,
				fieldsOfTable( table, ( column ) =>
					column.id === table.titled?.title
						? undefined
						: linkOf( column )
				)
			),
			actions: actionsOf( table, kit ),
			start: titledView( table, start ?? viewOf( table ) ),
			onView: ( view: View ) => kept?.save( view ),
		} )
	);
	return () => {
		unname();
		root.unmount();
	};
};

/**
 * Mounts every described table inside a part of the page, each by itself (ALL-H-7, D-3345).
 *
 * @param within Where to look.
 * @return What gives each back.
 */
export function mountTables(
	within: ParentNode = document
): Array< () => void > {
	return eachKit(
		within.querySelectorAll< HTMLElement >( '.cbuild-table' ),
		( kit ) => mountTable( kit, drawTable )
	);
}
