/**
 * The admin kit's table of records (docs/ADMIN-KIT.md, D-630): what a screen lists and nobody edits in place, such as
 * an import's changes or the Catalogue check's findings. The server prints its own table, the page with no script, and
 * describes the same rows beside it (src/Admin/Form/Table.php). This reads that description into what DataViews takes:
 * a view, fields that search and filter, and an action on the rows picked that posts their ids through the server's
 * own form. Nothing here draws, so the whole of it is tested without React; table-view.ts draws it.
 */
import type { Field, View } from '@wordpress/dataviews';
import { described } from './describe';
import { filled } from './filled';
import { savedView } from './views';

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

/** What a table shows at a phone's width: its title column, the column under it, and the columns beside them. */
export type Narrow = { title: string; description?: string; columns: string[] };

/** A table's title column, as DataViews' primary column at every width, and the column under it in grey. */
export type Titled = { title: string; description?: string };

/** How wide a column of sentences is drawn, in DataViews' `layout.styles`. */
export type Sized = Record< string, { minWidth: string; maxWidth: string } >;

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
	kept?: string;
	empty?: string;
	footnote?: string;
};

/** What draws a table into a box, and takes it away. */
export type TableDraw = (
	where: HTMLElement,
	description: TableDescription,
	kept: { load: () => View; save: ( view: View ) => void } | null
) => () => void;

/**
 * The table's description, from the JSON the server printed beside it.
 *
 * @param  kit The mount: `.cbuild-table`.
 * @throws {Error} A description that can't be read: the server's table is left as it is.
 */
export function describeTable( kit: HTMLElement ): TableDescription {
	return described< TableDescription >(
		kit,
		'.cbuild-table__description',
		`The table ${ kit.dataset.cbuildTable ?? '' }`
	);
}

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
	const own = [ titled.title, titled.description ];
	return {
		...view,
		fields: ( view.fields ?? [] ).filter( ( id ) => ! own.includes( id ) ),
		titleField: titled.title,
		...( undefined === titled.description
			? {}
			: { descriptionField: titled.description } ),
		layout: { ...view.layout, ...styles },
	} as View;
}

/** The width at and under which WordPress lays its admin out for a phone, as its own stylesheets take it. */
export const NARROW = '(max-width: 782px)';

/**
 * Whether the screen is a phone's width now.
 *
 * @param view The window.
 */
export function isNarrow( view: Window = window ): boolean {
	return view.matchMedia?.( NARROW ).matches ?? false;
}

/**
 * The view a table shows: the one kept, or, at a phone's width where the table says what a phone shows, that view
 * with the phone's columns: its title column, with its description under it, and the columns beside them, so none is
 * cut or needs a sideways scroll (the M15 walkthrough's #3, D-792).
 *
 * @param phone  What the table shows at a phone's width, where it says.
 * @param view   The view kept.
 * @param narrow Whether the screen is a phone's width.
 */
export function shownView(
	phone: Narrow | undefined,
	view: View,
	narrow: boolean
): View {
	if ( ! narrow || undefined === phone ) {
		return view;
	}
	return {
		...view,
		fields: phone.columns,
		titleField: phone.title,
		...( undefined === phone.description
			? {}
			: { descriptionField: phone.description } ),
	};
}

/**
 * The view to keep after a change made at a phone's width: the change, with the columns of the view kept before it,
 * so a phone's columns are never kept for a wider screen (D-792).
 *
 * @param phone  What the table shows at a phone's width, where it says.
 * @param kept   The view kept before the change.
 * @param next   The view the change gives.
 * @param narrow Whether the screen is a phone's width.
 */
export function keptView(
	phone: Narrow | undefined,
	kept: View,
	next: View,
	narrow: boolean
): View {
	if ( ! narrow || undefined === phone ) {
		return next;
	}
	const back: View = { ...next };
	delete back.fields;
	if ( undefined !== kept.fields ) {
		back.fields = kept.fields;
	}
	delete back.titleField;
	delete back.descriptionField;
	return {
		...back,
		...( undefined === kept.titleField
			? {}
			: { titleField: kept.titleField } ),
		...( undefined === kept.descriptionField
			? {}
			: { descriptionField: kept.descriptionField } ),
	};
}

/**
 * Names each row's button that opens it for a screen reader by the row's link, such as "Fix Katie (DK-1)": DataViews
 * gives an action's button its label alone, so a list of them read "Fix" over and over (the M15 walkthrough's #19,
 * D-792). The words shown stay the label.
 *
 * @param box   What holds the table.
 * @param opens The table's action that opens a row.
 */
export function nameButtons(
	box: ParentNode,
	opens: TableDescription[ 'opens' ]
): void {
	if ( undefined === opens?.named ) {
		return;
	}
	const { named, label } = opens;
	box.querySelectorAll( 'tbody tr' ).forEach( ( row ) => {
		// Stryker disable next-line OptionalChaining: an element's text is never null, only a document's.
		const words = row.querySelector( 'a[href]' )?.textContent?.trim() ?? '';
		if ( '' === words ) {
			return;
		}
		row.querySelectorAll( 'button' ).forEach( ( button ) => {
			// Stryker disable next-line OptionalChaining: an element's text is never null, only a document's.
			if ( button.textContent?.trim() === label ) {
				button.setAttribute( 'aria-label', filled( named, words ) );
			}
		} );
	} );
}

/**
 * Names each row's menu of actions for a screen reader by the row's title, or its first cell where it has none, such
 * as "Actions for Independent": DataViews names every row's menu "Actions", so a list of them read the same word over
 * and over (M15's audit, D-801). The title alone: the first cell also holds the description under it, which ran into
 * the name (the M15 walkthrough's should-fix 1, D-1000). The menu's icon and tooltip stay as DataViews draws them. A
 * row whose title or first cell is empty keeps DataViews' name.
 *
 * @param box   What holds the table.
 * @param named The words that name a menu, with `%s` for the row's title.
 */
export function nameMenus( box: ParentNode, named: string ): void {
	box.querySelectorAll( 'tbody tr' ).forEach( ( row ) => {
		const menu = row.querySelector( '.dataviews-all-actions-button' );
		// The row's title, or the first cell of the row's own: not the box that picks it, nor the one that holds its
		// actions.
		const cell =
			row.querySelector( '.dataviews-title-field' ) ??
			row.querySelector(
				'td:not(.dataviews-view-table__checkbox-column):not(.dataviews-view-table__actions-column)'
			);
		// Stryker disable next-line StringLiteral: an element's text is never null, only a document's.
		const words = null === cell ? '' : ( cell.textContent ?? '' ).trim();
		if ( null !== menu && '' !== words ) {
			menu.setAttribute( 'aria-label', filled( named, words ) );
		}
	} );
}

/**
 * Keeps each row's menu named by its row (nameMenus()) as DataViews draws its rows, and again as it draws them anew:
 * after a move, an edit or a removal, and when a phone turns.
 *
 * @param box   What holds the table.
 * @param named The words that name a menu, with `%s` for the row's first cell.
 * @return What stops it.
 */
export function keepMenusNamed( box: HTMLElement, named: string ): () => void {
	return keepNamed( box, () => nameMenus( box, named ) );
}

/**
 * Names a table's rows' buttons now, and again each time DataViews draws its rows or their words change: the one
 * watch every table's names keep to (the 1.6.0 audit's S6-20).
 *
 * @param box  What holds the table.
 * @param name What names them.
 * @return What stops it.
 */
export function keepNamed( box: HTMLElement, name: () => void ): () => void {
	name();
	const names = new MutationObserver( () => name() );
	names.observe( box, {
		childList: true,
		subtree: true,
		characterData: true,
	} );
	return () => names.disconnect();
}

/** A piece of a column's words: words as they are, or a web address with the site that names it. */
export type Piece = { words: string } | { href: string; site: string };

/**
 * A column's words in pieces, each web address in them apart, with its site to name it by, such as
 * "independenttrucks.com" for `https://www.independenttrucks.com/trucks`: a maker's chart names its source by its
 * address, which wrapped over five lines (D-1000). Only http and https addresses are taken; a stop or bracket after
 * one is the sentence's.
 *
 * @param text The words.
 */
export function addresses( text: string ): Piece[] {
	const pieces: Piece[] = [];
	let from = 0;
	for ( const found of text.matchAll( /https?:\/\/[^\s<>"]+/gi ) ) {
		const href = found[ 0 ].replace( /[.,;:!?)\]]+$/, '' );
		let site: string;
		try {
			site = new URL( href ).hostname.replace( /^www\./, '' );
		} catch {
			continue;
		}
		if ( found.index > from ) {
			pieces.push( { words: text.slice( from, found.index ) } );
		}
		pieces.push( { href, site } );
		from = found.index + href.length;
	}
	if ( from < text.length ) {
		pieces.push( { words: text.slice( from ) } );
	}
	return pieces;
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
				shownAs( column, item[ column.id ] ?? '' ),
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

/**
 * Whether a row is one the action on the rows picked takes.
 *
 * @param picked The action.
 * @param row    The row.
 */
export function takes( picked: Picked, row: Record_ ): boolean {
	return picked.values.includes( row[ picked.column ] ?? '' );
}

/**
 * How many rows are picked, in the action's words.
 *
 * @param picked The action.
 * @param count  How many.
 * @param locale The page's language, such as fr-CA.
 */
export function counted(
	picked: Picked,
	count: number,
	locale = document.documentElement.lang
): string {
	return picked.words.count.replace( '%s', written( count, locale ) );
}

/** The class of the inputs the kit adds for the rows picked, so a second post replaces the first's. */
const PICKED = 'cbuild-table__picked';

/**
 * Posts the rows picked through the server's own form: its checkboxes for them are cleared, an input for each id is
 * added, and the form is sent by the server's own button, so the request is the one the page makes with no script.
 *
 * @param kit    The mount.
 * @param picked The action.
 * @param ids    The rows' ids.
 * @return Whether the form was sent.
 */
export function send(
	kit: HTMLElement,
	picked: Picked,
	ids: string[]
): boolean {
	const button = document.getElementById( picked.submit );
	const form = kit.closest( 'form' );
	if (
		! ( button instanceof HTMLButtonElement ) ||
		null === form ||
		button.form !== form
	) {
		return false;
	}
	const server = kit.querySelector( ':scope > .cbuild-table__server' );
	form.querySelectorAll< HTMLInputElement >( 'input' ).forEach( ( input ) => {
		if ( input.name !== picked.name ) {
			return;
		}
		if ( input.classList.contains( PICKED ) ) {
			input.remove();
		} else {
			input.checked = false;
		}
	} );
	for ( const id of ids ) {
		const input = document.createElement( 'input' );
		input.type = 'hidden';
		input.name = picked.name;
		input.value = id;
		input.className = PICKED;
		( server ?? kit ).append( input );
	}
	form.requestSubmit( button );
	return true;
}

/**
 * Mounts a described table: DataViews in a box of its own before the server's table, which is hidden until the kit
 * gives the page back.
 *
 * @param kit  The mount: `.cbuild-table`.
 * @param draw What draws DataViews.
 * @param keep What keeps a view for the user: core's preferences, or a stand-in in the tests.
 * @return What gives the page back as it was.
 */
export function mountTable(
	kit: HTMLElement,
	draw: TableDraw,
	keep: typeof savedView< View > = savedView
): () => void {
	const table = describeTable( kit );
	const server = kit.querySelector< HTMLElement >(
		':scope > .cbuild-table__server'
	);
	if ( null === server ) {
		throw new Error( `The table ${ table.id } has no server table.` );
	}
	const app = document.createElement( 'div' );
	app.className = 'cbuild-table__app cbuild-views';
	kit.insertBefore( app, server );
	server.hidden = true;
	const kept =
		undefined === table.kept ? null : keep( table.kept, viewOf( table ) );
	const undraw = draw( app, table, kept );
	return () => {
		undraw();
		app.remove();
		server.hidden = false;
	};
}
