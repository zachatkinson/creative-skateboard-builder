/**
 * The admin kit's drawing of a table of records (table.ts, D-630): DataViews with the server's rows, searched,
 * filtered, sorted and paged in the browser, since every row is on the page. A linked column is a link, a row whose
 * address is known has the screen's action that opens it, and the rows an action takes can be picked, which asks once
 * with how many and then posts them through the server's form.
 */
import { Button } from '@wordpress/components';
import {
	DataViews,
	filterSortAndPaginate,
	type Action,
	type Field,
	type View,
} from '@wordpress/dataviews';
import { createElement, createRoot, useState } from '@wordpress/element';
import {
	counted,
	fieldsOfTable,
	mountTable,
	send,
	shownAs,
	takes,
	viewOf,
	type Record_,
	type TableColumn,
	type TableDescription,
	type TableDraw,
} from './table';

/**
 * What draws a column's value: a link where the row holds an address for it, its words otherwise.
 *
 * @param column The column.
 */
function linkOf( column: TableColumn ) {
	const link = column.link;
	if ( undefined === link ) {
		return undefined;
	}
	return function Linked( { item }: { item: Record_ } ) {
		const words = shownAs( column, item[ column.id ] ?? '' );
		const href = item[ link ] ?? '';
		return '' === href ? words : createElement( 'a', { href }, words );
	};
}

/**
 * The table's actions: the one that opens a row's address, and the one on the rows picked.
 *
 * @param table The table.
 * @param kit   The mount, whose form an action on the rows picked posts.
 */
function actionsOf(
	table: TableDescription,
	kit: HTMLElement
): Action< Record_ >[] {
	const actions: Action< Record_ >[] = [];
	const opens = table.opens;
	const link = table.columns.find(
		( column ) => column.id === opens?.column
	)?.link;
	if (
		undefined !== link &&
		// Stryker disable next-line ConditionalExpression: a link is found only by the column the table opens, so there is one only where it opens one.
		undefined !== opens
	) {
		actions.push( {
			id: 'open',
			label: opens.label,
			isPrimary: true,
			isEligible: ( item ) => '' !== ( item[ link ] ?? '' ),
			callback: ( [ item ] ) => {
				window.location.assign( item?.[ link ] ?? '' );
			},
		} );
	}
	const picked = table.picked;
	if ( undefined !== picked ) {
		actions.push( {
			id: 'picked',
			label: picked.words.label,
			modalHeader: picked.words.label,
			supportsBulk: true,
			isEligible: ( item ) => takes( picked, item ),
			RenderModal: ( { items, closeModal } ) =>
				createElement(
					'div',
					{ className: 'cbuild-table__ask' },
					createElement( 'p', null, picked.words.lead ),
					createElement( 'p', null, counted( picked, items.length ) ),
					createElement(
						'div',
						{ className: 'cbuild-form__list-buttons' },
						createElement(
							Button,
							{ variant: 'tertiary', onClick: closeModal },
							picked.words.cancel
						),
						createElement(
							Button,
							{
								variant: 'primary',
								onClick: () => {
									send(
										kit,
										picked,
										items.map( ( item ) => item.id )
									);
								},
							},
							picked.words.confirm
						)
					)
				),
		} );
	}
	return actions;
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
	const { data, paginationInfo } = filterSortAndPaginate(
		table.rows,
		view,
		fields
	);
	return createElement(
		'div',
		{ role: 'region', 'aria-label': table.label },
		createElement( DataViews< Record_ >, {
			view,
			onChangeView: ( next: View ) => {
				setView( next );
				onView( next );
			},
			fields,
			data,
			getItemId: ( item: Record_ ) => item.id,
			actions,
			search: undefined !== table.search,
			searchLabel: table.search,
			paginationInfo,
			defaultLayouts: { table: {} },
			empty:
				undefined === table.empty
					? undefined
					: createElement( 'p', null, table.empty ),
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
	const start = kept?.load();
	root.render(
		createElement( Table, {
			table,
			fields: fieldsOfTable( table, linkOf ),
			actions: actionsOf( table, kit ),
			start: start ?? viewOf( table ),
			onView: ( view: View ) => kept?.save( view ),
		} )
	);
	return () => root.unmount();
};

/**
 * Mounts every described table inside a part of the page.
 *
 * @param within Where to look.
 * @return What gives each back.
 */
export function mountTables(
	within: ParentNode = document
): Array< () => void > {
	return Array.from(
		within.querySelectorAll< HTMLElement >( '.cbuild-table' )
	).map( ( kit ) => mountTable( kit, drawTable ) );
}
