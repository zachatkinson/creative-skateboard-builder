/**
 * The admin kit's table of records (docs/ADMIN-KIT.md, D-630): what a screen lists and nobody edits in place, such as
 * an import's changes or the Catalogue check's findings. The server prints its own table, the page with no script, and
 * describes the same rows beside it (src/Admin/Form/Table.php). This reads that description into what DataViews takes:
 * a view, fields that search and filter, and an action on the rows picked that posts their ids through the server's
 * own form. Nothing here draws, so the whole of it is tested without React; table-view.ts draws it.
 */
import type { Field, View } from '@wordpress/dataviews';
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

/** A table, as src/Admin/Form/Table.php describes it. */
export type TableDescription = {
	id: string;
	label: string;
	columns: TableColumn[];
	rows: Record_[];
	perPage: number;
	search?: string;
	opens?: { column: string; label: string };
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
	const json = kit.querySelector( ':scope > .cbuild-table__description' );
	try {
		return JSON.parse( json?.textContent ?? '' ) as TableDescription;
	} catch {
		throw new Error(
			`The table ${ kit.dataset.cbuildTable ?? '' } has no description the script can read.`
		);
	}
}

/**
 * The view a table opens with: every column, its first page, filtered as the server asked.
 *
 * @param table The table.
 */
export function viewOf( table: TableDescription ): View {
	return {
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
	};
}

/**
 * The label a column shows for a value: its choice's, where it has choices.
 *
 * @param column The column.
 * @param value  The value.
 */
export function shownAs( column: TableColumn, value: string ): string {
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
						filterBy: { operators: [ 'isAny' as const ] },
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
	app.className = 'cbuild-table__app';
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
