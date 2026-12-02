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
import {
	createElement,
	createRoot,
	Fragment,
	useEffect,
	useState,
} from '@wordpress/element';
import { addresses } from './addresses';
import { isNarrow, keptView, NARROW, shownView } from './phone-view';
import { counted, send, takes } from './picked';
import { keepNamed, nameButtons, nameMenus } from './row-names';
import {
	fieldsOfTable,
	shownAs,
	titledView,
	viewOf,
	type Record_,
	type TableColumn,
	type TableDescription,
} from './table';
import { mountTable, type TableDraw } from './table-mount';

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
 * A column's heading, short, as core's are, so none wraps: the short words shown, and the column's full name in their
 * place for a screen reader, such as "Parts" for "Parts using it" or "Wheel (mm)" for "Largest wheel without risers
 * (mm)" (D-1000). Where the two are the same, the words alone.
 *
 * @param short The words shown.
 * @param full  The column's full name.
 */
export function headed( short: string, full: string ) {
	if ( short === full ) {
		return short;
	}
	return createElement(
		Fragment,
		null,
		createElement( 'span', { 'aria-hidden': true, title: full }, short ),
		createElement( 'span', { className: 'screen-reader-text' }, full )
	);
}

/**
 * A column's words with each web address in them a link named by its site, its whole address its title (D-1000).
 *
 * @param text The words.
 */
export function linksOf( text: string ) {
	// One box for the words and links together: DataViews' cell is a flex box, which lays each piece out as a column.
	return createElement(
		'span',
		null,
		...addresses( text ).map( ( piece ) =>
			'href' in piece
				? createElement(
						'a',
						{ href: piece.href, title: piece.href },
						piece.site
					)
				: piece.words
		)
	);
}

/**
 * The pencil WordPress's icons draw for Edit (`@wordpress/icons`' `pencil`), drawn here so the kit imports no package of
 * icons for one: DataViews asks a primary action for an icon (D-1000).
 */
const PENCIL = createElement(
	'svg',
	{
		xmlns: 'http://www.w3.org/2000/svg',
		viewBox: '0 0 24 24',
		width: 24,
		height: 24,
		fill: 'none',
		stroke: 'currentColor',
		strokeWidth: '1.5',
		'aria-hidden': true,
		focusable: false,
	},
	createElement( 'path', { d: 'M5 19.25H12' } ),
	createElement( 'path', {
		d: 'M10 15L7.5 15.5L8 13L16 5L18 7L10 15Z',
		fill: 'currentColor',
	} )
);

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
			icon: PENCIL,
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
 * Whether the screen is a phone's width, kept as it changes, as a phone turns or a window is resized (D-792).
 */
export function useNarrow(): boolean {
	const [ narrow, setNarrow ] = useState< boolean >( () => isNarrow() );
	// Stryker disable ArrayDeclaration: a list that never changes, of whatever it holds, runs the effect once, as an empty one does.
	useEffect( () => {
		const query = window.matchMedia?.( NARROW );
		if ( undefined === query ) {
			return undefined;
		}
		const change = () => setNarrow( query.matches );
		query.addEventListener( 'change', change );
		return () => query.removeEventListener( 'change', change );
	}, [] );
	// Stryker restore ArrayDeclaration
	return narrow;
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
			...( undefined === link
				? { isItemClickable: () => false }
				: {
						isItemClickable: ( item: Record_ ) =>
							'' !== ( item[ link ] ?? '' ),
						renderItemLink: ( {
							item,
							...props
						}: {
							item: Record_;
						} & Record< string, unknown > ) =>
							createElement( 'a', {
								...props,
								href: item[ link ] ?? '',
							} ),
					} ),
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
			fields: fieldsOfTable( table, ( column ) =>
				column.id === table.titled?.title ? undefined : linkOf( column )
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
