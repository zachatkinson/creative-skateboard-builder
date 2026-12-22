/**
 * The admin kit's drawing of a table of records (table-view.ts, D-630): what it gives DataViews, its link and its two
 * actions, the region and footnote around it, and the root it draws into and gives back. It runs in the editor's double
 * (tests/js/support/editor.ts), whose elements are plain objects and whose roots keep what they drew; the browser tests
 * draw the real DataViews (admin-kit.spec.ts).
 */
import { DataViews, type View } from '@wordpress/dataviews';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type {
	Record_,
	TableDescription,
} from '../../assets/src/admin/form/table';
import { headed, linksOf } from '../../assets/src/admin/form/cells';
import { useNarrow } from '../../assets/src/admin/form/phone-view';
import {
	drawTable,
	emptied,
	mountTables,
	pressFor,
	titleLink,
} from '../../assets/src/admin/form/table-view';
import { ask as askRow } from '../../assets/src/admin/form/table-actions';
import { mount, roots, type Element } from './support/editor';
import { FINDINGS, FINDINGS_TABLE } from './support/findings';

const picked = {
	name: 'cbuild_parts[]',
	submit: 'cbuild-offer',
	column: 'kind',
	values: [ 'kept' ],
	words: {
		label: 'Offer in the builder again',
		lead: 'The parts picked go back into the builder.',
		count: 'Parts picked: %s',
		confirm: 'Offer them again',
		cancel: 'Cancel',
	},
};

const rows: Record_[] = FINDINGS;

const table: TableDescription = {
	...FINDINGS_TABLE,
	rows,
	perPage: 2,
	search: 'Search by name or SKU',
	opens: { column: 'part', label: 'Open the part' },
	picked,
};

/**
 * The table without one of its optional parts.
 *
 * @param key The part.
 */
function without( key: 'search' | 'opens' | 'picked' ): TableDescription {
	const copy = { ...table };
	delete copy[ key ];
	return copy;
}

type Action = {
	id: string;
	label: string;
	isPrimary?: boolean;
	icon?: unknown;
	modalHeader?: string;
	supportsBulk?: boolean;
	isEligible: ( item: Record_ ) => boolean;
	callback?: ( items: Record_[] ) => void;
	RenderModal?: ( props: {
		items: Record_[];
		closeModal: () => void;
	} ) => Element;
};

type TableProps = {
	table: TableDescription;
	fields: Array< {
		id: string;
		render?: ( props: { item: Record_ } ) => unknown;
	} >;
	actions: Action[];
	start: View;
	onView: ( view: View ) => void;
};

type ViewsProps = {
	view: View;
	onChangeView: ( view: View ) => void;
	fields: unknown;
	data: Record_[];
	getItemId: ( item: Record_ ) => string;
	actions: Action[];
	search: boolean;
	searchLabel?: string;
	paginationInfo: { totalItems: number; totalPages: number };
	defaultLayouts: unknown;
	empty?: Element;
	isItemClickable: ( item: Record_ ) => boolean;
	renderItemLink?: (
		props: { item: Record_ } & Record< string, unknown >
	) => Element;
};

/**
 * What a table is drawn with: its root's first drawing, the Table element.
 *
 * @param description The table.
 * @param kept        The user's kept view.
 */
function drawn(
	description: TableDescription,
	kept: Parameters< typeof drawTable >[ 2 ] = null
) {
	const where = document.createElement( 'div' );
	document.body.append( where );
	const undraw = drawTable( where, description, kept );
	const root = roots[ roots.length - 1 ]!;
	const element = root.rendered[ 0 ] as Element;
	return {
		where,
		root,
		undraw,
		props: element.props as unknown as TableProps,
		type: element.type as ( props: TableProps ) => Element,
	};
}

/**
 * The Table component run with its props, as React would.
 *
 * @param description The table.
 */
function table_( description: TableDescription ) {
	const { props, type } = drawn( description );
	const run = mount( type, props );
	let tree = run.render();
	const views = () =>
		( tree.children[ 0 ] as Element ).props as unknown as ViewsProps;
	return {
		props,
		get tree() {
			return tree;
		},
		render: () => {
			tree = run.render();
			return tree;
		},
		views,
	};
}

beforeEach( () => {
	roots.splice( 0 );
	document.body.innerHTML = '';
} );

afterEach( () => {
	vi.unstubAllGlobals();
	vi.restoreAllMocks();
	document.body.innerHTML = '';
} );

describe( 'the table DataViews draws', () => {
	it( 'is a region named by the table, holding DataViews with the rows on the first page', () => {
		const shown = table_( table );
		expect( shown.tree.type ).toBe( 'div' );
		expect( shown.tree.props ).toEqual( {
			role: 'region',
			'aria-label': 'What the check found',
		} );
		const views = shown.tree.children[ 0 ] as Element;
		expect( views.type ).toBe( DataViews );
		const props = shown.views();
		expect( props.data.map( ( row ) => row.id ) ).toEqual( [ '1', '2' ] );
		expect( props.paginationInfo ).toEqual( {
			totalItems: 3,
			totalPages: 2,
		} );
		expect( props.getItemId( rows[ 2 ]! ) ).toBe( '3' );
		expect( props.search ).toBe( true );
		expect( props.searchLabel ).toBe( 'Search by name or SKU' );
		expect( props.defaultLayouts ).toEqual( { table: {} } );
		expect( props.empty ).toBeUndefined();
		expect( props.fields ).toBe( shown.props.fields );
		expect( props.actions ).toBe( shown.props.actions );
		// No footnote.
		expect( shown.tree.children[ 1 ] ).toBe( false );
	} );

	it( 'has no search where the server named none, and says what an empty table means where it says', () => {
		const shown = table_( {
			...without( 'search' ),
			empty: 'Nothing found.',
			footnote: 'Checked an hour ago.',
		} );
		expect( shown.views().search ).toBe( false );
		const empty = shown.views().empty!;
		expect( empty.type ).toBe( 'p' );
		expect( empty.children ).toEqual( [ 'Nothing found.' ] );
		const footnote = shown.tree.children[ 1 ] as Element;
		expect( footnote.type ).toBe( 'p' );
		expect( footnote.props.className ).toBe( 'cbuild-table__footnote' );
		expect( footnote.children ).toEqual( [ 'Checked an hour ago.' ] );
	} );

	it( 'keeps the view the user chose, and hands it on to be kept', () => {
		const shown = table_( table );
		const onView = vi.fn();
		shown.props.onView = onView;
		shown.render();
		const next = { ...shown.views().view, page: 2 } as View;
		shown.views().onChangeView( next );
		shown.render();
		expect( shown.views().view ).toBe( next );
		expect( onView ).toHaveBeenCalledWith( next );
		expect( shown.views().data.map( ( row ) => row.id ) ).toEqual( [
			'3',
		] );
	} );
} );

describe( 'drawing and giving back', () => {
	it( 'draws into a root of the box and takes it away', () => {
		const { where, root, undraw } = drawn( table );
		expect( root.where ).toBe( where );
		expect( root.rendered ).toHaveLength( 1 );
		expect( root.unmounted ).toBe( false );
		undraw();
		expect( root.unmounted ).toBe( true );
	} );

	it( 'opens on the view the server gave, with no view kept', () => {
		const { props } = drawn( table );
		expect( props.table ).toBe( table );
		expect( props.start ).toMatchObject( {
			type: 'table',
			fields: [ 'part', 'kind', 'says' ],
			page: 1,
			perPage: 2,
		} );
		// With no view kept, a view chosen is kept nowhere: the next drawing opens on the server's again (the 1.11.0
		// release audit's T-6, D-3586).
		const chosen = { ...props.start, page: 2, perPage: 1 } as View;
		expect( props.onView( chosen ) ).toBeUndefined();
		expect( drawn( table ).props.start ).toEqual( props.start );
	} );

	it( "opens on the user's kept view, and keeps each they choose", () => {
		const view = { type: 'table', fields: [ 'part' ], page: 1 } as View;
		const save = vi.fn();
		const { props } = drawn( table, { load: () => view, save } );
		expect( props.start ).toBe( view );
		props.onView( view );
		expect( save ).toHaveBeenCalledWith( view );
	} );

	it( "opens on the server's view where the kept one has nothing", () => {
		const { props } = drawn( table, {
			load: () => undefined as unknown as View,
			save: vi.fn(),
		} );
		expect( props.start ).toMatchObject( { perPage: 2 } );
	} );

	// ALL-H-7 (D-3345): one table that can't be read costs that table alone, and why is reported; the tables after it
	// mount.
	it( 'mounts the tables after one that throws, and reports why', () => {
		const reported = vi.fn();
		vi.stubGlobal( 'reportError', reported );
		const kit = ( id: string, json = JSON.stringify( { ...table, id } ) ) =>
			`<div class="cbuild-table" data-cbuild-table="${ id }"><script type="application/json" class="cbuild-table__description">${ json }</script><div class="cbuild-table__server"></div></div>`;
		document.body.innerHTML = `${ kit( 'a', '{' ) }${ kit( 'b' ) }`;
		const back = mountTables();
		expect( back ).toHaveLength( 1 );
		expect( reported ).toHaveBeenCalledOnce();
		expect(
			document
				.querySelector( '.cbuild-table__app' )
				?.closest< HTMLElement >( '.cbuild-table' )?.dataset.cbuildTable
		).toBe( 'b' );
		back.forEach( ( one ) => one() );
		vi.unstubAllGlobals();
	} );

	it( 'mounts every described table inside a part of the page, and gives each back', () => {
		const kit = ( id: string ) =>
			`<div class="cbuild-table" data-cbuild-table="${ id }"><script type="application/json" class="cbuild-table__description">${ JSON.stringify(
				{ ...table, id }
			) }</script><div class="cbuild-table__server"></div></div>`;
		document.body.innerHTML = `<section id="one">${ kit(
			'a'
		) }${ kit( 'b' ) }</section>${ kit( 'c' ) }`;
		const back = mountTables( document.getElementById( 'one' )! );
		expect( back ).toHaveLength( 2 );
		// The kit's tables share one class their rules are written under (the 1.6.0 audit's S6-14).
		expect(
			document.querySelectorAll( '.cbuild-table__app.cbuild-views' )
		).toHaveLength( 2 );
		back.forEach( ( one ) => one() );
		expect(
			document.querySelectorAll( '.cbuild-table__app' )
		).toHaveLength( 0 );
		expect( roots.every( ( root ) => root.unmounted ) ).toBe( true );
		const all = mountTables();
		expect( all ).toHaveLength( 3 );
		all.forEach( ( one ) => one() );
	} );
} );

describe( 'a linked column', () => {
	it( 'is a link where the row holds an address, and its words where it does not', () => {
		const { props } = drawn( table );
		const render = props.fields[ 0 ]!.render!;
		const link = render( { item: rows[ 0 ]! } ) as Element;
		expect( link.type ).toBe( 'a' );
		expect( link.props ).toEqual( { href: '/a' } );
		expect( link.children ).toEqual( [ 'Katie (DK-1)' ] );
		expect( render( { item: rows[ 2 ]! } ) ).toBe( 'Spitfire' );
		expect(
			render( { item: { id: '4', part: 'Bones' } as Record_ } )
		).toBe( 'Bones' );
		expect( render( { item: { id: '5' } as Record_ } ) ).toBe( '' );
	} );

	it( "shows a choice's label in a linked column with choices", () => {
		const { props } = drawn( {
			...table,
			columns: [
				{
					id: 'kind',
					label: 'Kind',
					search: false,
					link: 'link',
					elements: [ { value: 'out', label: 'Keeps a part out' } ],
				},
			],
		} );
		const link = props.fields[ 0 ]!.render!( {
			item: rows[ 0 ]!,
		} ) as Element;
		expect( link.children ).toEqual( [ 'Keeps a part out' ] );
	} );

	it( 'draws a column with no link as its words', () => {
		const { props } = drawn( table );
		expect( props.fields[ 2 ] ).not.toHaveProperty( 'render' );
	} );
} );

describe( "the action that opens a row's address", () => {
	it( 'is first and primary, for a row with an address, and goes there', () => {
		const assign = vi.fn();
		vi.stubGlobal( 'location', { assign } );
		const { props } = drawn( table );
		const open = props.actions[ 0 ]!;
		expect( open.id ).toBe( 'open' );
		expect( open.label ).toBe( 'Open the part' );
		expect( open.isPrimary ).toBe( true );
		// The pencil DataViews asks a primary action for (D-1000).
		expect( open.icon ).toEqual( {
			type: 'svg',
			props: {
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
			children: [
				{ type: 'path', props: { d: 'M5 19.25H12' }, children: [] },
				{
					type: 'path',
					props: {
						d: 'M10 15L7.5 15.5L8 13L16 5L18 7L10 15Z',
						fill: 'currentColor',
					},
					children: [],
				},
			],
		} );
		expect( rows.map( open.isEligible ) ).toEqual( [ true, true, false ] );
		expect( open.isEligible( { id: '4' } as Record_ ) ).toBe( false );
		open.callback!( [ rows[ 1 ]! ] );
		expect( assign ).toHaveBeenCalledWith( '/b' );
		open.callback!( [] );
		expect( assign ).toHaveBeenLastCalledWith( '' );
		open.callback!( [ { id: '4' } as Record_ ] );
		expect( assign ).toHaveBeenLastCalledWith( '' );
	} );

	it( 'is not there where the table opens nothing, or opens a column with no link', () => {
		expect(
			drawn( without( 'opens' ) ).props.actions.map(
				( action ) => action.id
			)
		).toEqual( [ 'picked' ] );
		expect(
			drawn( {
				...table,
				opens: { column: 'says', label: 'Open' },
			} ).props.actions.map( ( action ) => action.id )
		).toEqual( [ 'picked' ] );
		expect(
			drawn( {
				...table,
				opens: { column: 'none', label: 'Open' },
			} ).props.actions.map( ( action ) => action.id )
		).toEqual( [ 'picked' ] );
	} );
} );

describe( 'the action on the rows picked', () => {
	it( 'takes the rows it names, many at once, and asks first', () => {
		const { props } = drawn( table );
		const action = props.actions[ 1 ]!;
		expect( action.id ).toBe( 'picked' );
		expect( action.label ).toBe( 'Offer in the builder again' );
		expect( action.modalHeader ).toBe( 'Offer in the builder again' );
		expect( action.supportsBulk ).toBe( true );
		expect( rows.map( action.isEligible ) ).toEqual( [
			false,
			true,
			false,
		] );
	} );

	it( "asks with how many, and posts their ids through the server's form, or goes back", () => {
		document.body.innerHTML = `<form id="found" method="post"><div class="cbuild-table" data-cbuild-table="cbuild-findings"><div class="cbuild-table__server"><button type="submit" id="cbuild-offer">Offer</button></div></div></form>`;
		const kit = document.querySelector< HTMLElement >( '.cbuild-table' )!;
		const where = document.createElement( 'div' );
		kit.append( where );
		drawTable( where, table, null );
		const { actions } = ( roots[ 0 ]!.rendered[ 0 ] as Element )
			.props as unknown as TableProps;
		const closeModal = vi.fn();
		const ask = actions[ 1 ]!.RenderModal!( {
			items: [ rows[ 1 ]!, rows[ 0 ]! ],
			closeModal,
		} );
		expect( ask.type ).toBe( 'div' );
		expect( ask.props.className ).toBe( 'cbuild-table__ask' );
		const [ lead, count, buttons ] = ask.children as Element[];
		expect( lead!.type ).toBe( 'p' );
		expect( lead!.children ).toEqual( [
			'The parts picked go back into the builder.',
		] );
		expect( count!.type ).toBe( 'p' );
		expect( count!.children ).toEqual( [ 'Parts picked: 2' ] );
		expect( buttons!.type ).toBe( 'div' );
		expect( buttons!.props.className ).toBe( 'cbuild-form__list-buttons' );
		const [ cancel, confirm ] = buttons!.children as Element[];
		expect( cancel!.type ).toBe( 'Button' );
		expect( cancel!.props.variant ).toBe( 'tertiary' );
		expect( cancel!.props.onClick ).toBe( closeModal );
		expect( cancel!.children ).toEqual( [ 'Cancel' ] );
		expect( confirm!.props.variant ).toBe( 'primary' );
		expect( confirm!.children ).toEqual( [ 'Offer them again' ] );
		const form = document.querySelector( 'form' )!;
		const submitted = vi
			.spyOn( form, 'requestSubmit' )
			.mockImplementation( () => {} );
		( confirm!.props.onClick as () => void )();
		expect( submitted ).toHaveBeenCalledWith(
			document.getElementById( 'cbuild-offer' )
		);
		expect(
			Array.from(
				kit.querySelectorAll< HTMLInputElement >(
					'.cbuild-table__server input'
				)
			).map( ( input ) => input.value )
		).toEqual( [ '2', '1' ] );
	} );

	it( 'posts through the box itself where it is not inside a mount', () => {
		document.body.innerHTML = `<form><div id="box"></div><button type="submit" id="cbuild-offer">Offer</button></form>`;
		const where = document.getElementById( 'box' )!;
		drawTable( where, table, null );
		const { actions } = ( roots[ 0 ]!.rendered[ 0 ] as Element )
			.props as unknown as TableProps;
		const form = document.querySelector( 'form' )!;
		vi.spyOn( form, 'requestSubmit' ).mockImplementation( () => {} );
		const ask = actions[ 1 ]!.RenderModal!( {
			items: [ rows[ 1 ]! ],
			closeModal: vi.fn(),
		} );
		const confirm = (
			( ask.children[ 2 ] as Element ).children[ 1 ] as Element
		 ).props.onClick as () => void;
		confirm();
		expect(
			Array.from( where.querySelectorAll( 'input' ) ).map(
				( input ) => input.value
			)
		).toEqual( [ '2' ] );
	} );

	it( 'is not there where the table has none', () => {
		expect(
			drawn( without( 'picked' ) ).props.actions.map(
				( action ) => action.id
			)
		).toEqual( [ 'open' ] );
	} );
} );

// The 1.6.0 audit's S6-1 (D-1826): a row's Delete, as the Spec tables list had it, asks first with the row's own
// question and what it loses, then posts the row's id through the screen's own form.
describe( 'the row action that asks first', () => {
	const asks = {
		form: 'cbuild-chart-delete',
		field: 'cbuild_table',
		question: 'question',
		said: 'lose',
		words: {
			label: 'Delete',
			gone: 'A deleted chart cannot be brought back.',
			confirm: 'Delete the chart',
			keep: 'Keep it',
		},
	};
	const chart: Record_ = {
		id: '7',
		part: 'Independent',
		link: '/7',
		kind: 'out',
		says: '',
		question: 'Delete the chart Independent?',
		lose: '2 parts name this chart and will lose its figures.',
	};
	const asking = { ...without( 'picked' ), asks };

	it( "is last, one row at a time, with the row's question as its header", () => {
		const action = drawn( asking ).props.actions.at( -1 )! as Action & {
			modalHeader: ( items: Record_[] ) => string;
		};
		expect( action.id ).toBe( 'asks' );
		expect( action.label ).toBe( 'Delete' );
		expect( action.supportsBulk ).toBeUndefined();
		expect( action.modalHeader( [ chart ] ) ).toBe(
			'Delete the chart Independent?'
		);
	} );

	it( "says what the row loses and that it cannot be undone, then posts its id through the screen's form, or keeps it", () => {
		document.body.innerHTML = `<form id="cbuild-chart-delete" hidden><input type="hidden" name="cbuild_action" value="delete"><input type="hidden" name="cbuild_table" value=""></form>`;
		const action = drawn( asking ).props.actions.at( -1 )!;
		const closeModal = vi.fn();
		const ask = action.RenderModal!( { items: [ chart ], closeModal } );
		expect( ask.type ).toBe( 'div' );
		expect( ask.props.className ).toBe( 'cbuild-table__ask' );
		const [ lose, gone, buttons ] = ask.children as Element[];
		expect( lose!.type ).toBe( 'p' );
		expect( lose!.children ).toEqual( [
			'2 parts name this chart and will lose its figures.',
		] );
		expect( gone!.type ).toBe( 'p' );
		expect( gone!.children ).toEqual( [
			'A deleted chart cannot be brought back.',
		] );
		const [ keep, confirm ] = buttons!.children as Element[];
		expect( keep!.children ).toEqual( [ 'Keep it' ] );
		expect( keep!.props.onClick ).toBe( closeModal );
		expect( confirm!.children ).toEqual( [ 'Delete the chart' ] );
		expect( confirm!.props.isDestructive ).toBe( true );
		const form = document.querySelector( 'form' )!;
		const sent = vi.spyOn( form, 'submit' ).mockImplementation( () => {} );
		( confirm!.props.onClick as () => void )();
		expect( sent ).toHaveBeenCalledOnce();
		expect(
			form.querySelector< HTMLInputElement >( '[name="cbuild_table"]' )!
				.value
		).toBe( '7' );
	} );

	it( 'says nothing of what the row loses where the server could not count it', () => {
		const action = drawn( asking ).props.actions.at( -1 )!;
		const ask = action.RenderModal!( {
			items: [ { ...chart, lose: '' } ],
			closeModal: vi.fn(),
		} );
		expect( ask.children[ 0 ] ).toBeNull();
	} );

	it( 'posts nothing where the page has no such form, or the form no such field', () => {
		const submit = vi.fn();
		askRow( asks, chart, submit );
		document.body.innerHTML = `<div id="cbuild-chart-delete"><input name="cbuild_table"></div>`;
		askRow( asks, chart, submit );
		document.body.innerHTML = `<form id="cbuild-chart-delete"><input name="cbuild_other"></form>`;
		askRow( asks, chart, submit );
		expect( submit ).not.toHaveBeenCalled();
		document.body.innerHTML = `<form id="cbuild-chart-delete"><input name="cbuild_table"></form>`;
		askRow( asks, chart, submit );
		expect( submit ).toHaveBeenCalledWith(
			document.querySelector( 'form' )
		);
	} );

	// The 1.10.0 audit's ALL-I-12: the field is found by its name, whatever it holds, not by a selector built from it.
	it( 'posts the row through a field whose name a selector would read as its own syntax', () => {
		const submit = vi.fn();
		const named = { ...asks, field: 'cbuild_rows["7"]' };
		document.body.innerHTML = `<form id="cbuild-chart-delete"><input name='cbuild_rows["7"]'></form>`;
		askRow( named, chart, submit );
		expect( submit ).toHaveBeenCalledExactlyOnceWith(
			document.querySelector( 'form' )
		);
		expect( document.querySelector( 'input' )!.value ).toBe( '7' );
		// A control of that name that is no field the row's id can be written into posts nothing.
		document.body.innerHTML = `<form id="cbuild-chart-delete"><fieldset name='cbuild_rows["7"]'></fieldset></form>`;
		askRow( named, chart, submit );
		expect( submit ).toHaveBeenCalledOnce();
	} );

	// ALL-L4-9: the same table with and without its asks, so the check can see the action where it is there.
	it( 'is not there where the table has none', () => {
		const ids = ( description: TableDescription ) =>
			drawn( description ).props.actions.map( ( action ) => action.id );
		expect( ids( asking ) ).toContain( 'asks' );
		expect( ids( without( 'picked' ) ) ).not.toContain( 'asks' );
	} );
} );

// S6-1 (D-1826): "Parts using it" headed "Parts", as the Spec tables list was (D-1000).
describe( "a column's short heading", () => {
	it( 'is shown short, its whole name kept for a screen reader, and the other columns as they were', () => {
		const short = {
			...table,
			columns: table.columns.map( ( column ) =>
				'kind' === column.id ? { ...column, short: 'Why' } : column
			),
		};
		const fields = drawn( short ).props.fields as Array< {
			id: string;
			header?: unknown;
		} >;
		expect( fields.map( ( field ) => field.id ) ).toEqual( [
			'part',
			'kind',
			'says',
		] );
		expect( fields[ 1 ]!.header ).toEqual( headed( 'Why', 'Kind' ) );
		expect( 'header' in fields[ 0 ]! ).toBe( false );
		expect( 'header' in fields[ 2 ]! ).toBe( false );
	} );
} );

// S6-1 (D-1826): an empty list says what it is for and offers the way to add its first row.
/**
 * What an empty table shows, as the editor's double draws it.
 *
 * @param description The table.
 */
function empty_( description: TableDescription ): Element | undefined {
	return emptied( description ) as unknown as Element | undefined;
}

describe( "an empty table's offer", () => {
	const offering = {
		...table,
		rows: [],
		empty: 'A chart gives trucks their axle width.',
		offer: { label: 'Add a chart', link: '#cbuild-add' },
	};

	it( 'is a button under the words, going where the offer goes', () => {
		const empty = empty_( offering )!;
		expect( empty.type ).toBe( 'div' );
		expect( empty.props.className ).toBe( 'cbuild-table__empty' );
		const [ words, offer ] = empty.children as Element[];
		expect( words!.type ).toBe( 'p' );
		expect( words!.children ).toEqual( [
			'A chart gives trucks their axle width.',
		] );
		expect( offer!.type ).toBe( 'Button' );
		expect( offer!.props.variant ).toBe( 'secondary' );
		expect( offer!.props.href ).toBe( '#cbuild-add' );
		expect( offer!.children ).toEqual( [ 'Add a chart' ] );
		expect( table_( offering ).views().empty!.props.className ).toBe(
			'cbuild-table__empty'
		);
	} );

	it( "presses the header's action that goes to the same place, where the page has one", () => {
		document.body.innerHTML = `<button data-cbuild-for="#cbuild-add">Add chart</button><button data-cbuild-for="#other">Other</button>`;
		const [ add, other ] = Array.from(
			document.querySelectorAll( 'button' )
		);
		const pressed = vi.fn();
		add!.addEventListener( 'click', pressed );
		other!.addEventListener( 'click', pressed );
		const event = { preventDefault: vi.fn() };
		const offer = empty_( offering )!.children[ 1 ] as Element;
		( offer.props.onClick as ( e: typeof event ) => void )( event );
		expect( event.preventDefault ).toHaveBeenCalledOnce();
		expect( pressed ).toHaveBeenCalledOnce();
		expect( pressed.mock.calls[ 0 ]![ 0 ].target ).toBe( add );
	} );

	it( 'follows its own link where the page has no such action', () => {
		const event = { preventDefault: vi.fn() };
		pressFor( '#cbuild-add', event );
		expect( event.preventDefault ).not.toHaveBeenCalled();
	} );

	it( 'is only words where the table offers nothing, and nothing where it says nothing', () => {
		const { offer: _offer, ...plain } = offering;
		const words = empty_( plain )!;
		expect( words.type ).toBe( 'p' );
		expect( words.children ).toEqual( [
			'A chart gives trucks their axle width.',
		] );
		const { empty: _empty, ...silent } = offering;
		expect( empty_( silent ) ).toBeUndefined();
	} );
} );

// The M15 walkthrough's #3 (D-792): at a phone's width the table shows the columns it names for one.
describe( "at a phone's width", () => {
	const phone = { title: 'part', description: 'says', columns: [ 'kind' ] };

	/**
	 * A window whose width is a phone's, or not, until it changes.
	 *
	 * @param matches Whether it is a phone's width.
	 */
	function screenOf( matches: boolean ) {
		const listeners: Array< () => void > = [];
		const query = {
			matches,
			addEventListener: vi.fn( ( _: string, listener: () => void ) =>
				listeners.push( listener )
			),
			removeEventListener: vi.fn(),
		};
		const matchMedia = vi.fn( () => query );
		vi.stubGlobal( 'matchMedia', matchMedia );
		return {
			query,
			matchMedia,
			change: ( next: boolean ) => {
				query.matches = next;
				listeners.forEach( ( listener ) => listener() );
			},
		};
	}

	it( 'shows the columns the table names for it, and keeps a change with the wider columns', () => {
		screenOf( true );
		const shown = table_( { ...table, narrow: phone } );
		const onView = vi.fn();
		shown.props.onView = onView;
		shown.render();
		expect( shown.views().view ).toMatchObject( {
			fields: [ 'kind' ],
			titleField: 'part',
			descriptionField: 'says',
		} );
		shown.views().onChangeView( { ...shown.views().view, page: 2 } );
		shown.render();
		const kept = onView.mock.calls[ 0 ]![ 0 ] as View;
		expect( kept.fields ).toEqual( [ 'part', 'kind', 'says' ] );
		expect( kept.page ).toBe( 2 );
		expect( kept ).not.toHaveProperty( 'titleField' );
		expect( shown.views().view ).toMatchObject( {
			page: 2,
			fields: [ 'kind' ],
			titleField: 'part',
		} );
	} );

	it( 'follows the width as it changes, and stops listening once gone', () => {
		const screen = screenOf( false );
		let narrow = true;
		const run = mount( () => {
			narrow = useNarrow();
			return null;
		}, {} );
		run.render();
		expect( narrow ).toBe( false );
		expect( screen.matchMedia ).toHaveBeenCalledWith(
			'(max-width: 782px)'
		);
		screen.change( true );
		run.render();
		expect( narrow ).toBe( true );
		const [ type, listener ] = screen.query.addEventListener.mock
			.calls[ 0 ] as unknown as [ string, () => void ];
		expect( type ).toBe( 'change' );
		run.unmount();
		expect( screen.query.removeEventListener ).toHaveBeenCalledWith(
			'change',
			listener
		);
	} );

	it( 'is never a phone where the window cannot say', () => {
		vi.stubGlobal( 'matchMedia', undefined );
		let narrow = true;
		const run = mount( () => {
			narrow = useNarrow();
			return null;
		}, {} );
		run.render();
		expect( narrow ).toBe( false );
		expect( () => run.unmount() ).not.toThrow();
	} );
} );

// The M15 walkthrough's #19 (D-792): each Fix is named by its row as DataViews draws the rows.
describe( "each row's button", () => {
	const row = ( words: string ) =>
		`<table><tbody><tr><td><a href="/a">${ words }</a></td><td><button>Open the part</button></td></tr></tbody></table>`;

	it( 'is named by its row as the rows are drawn, until the table is given back', async () => {
		const { where, undraw } = drawn( {
			...table,
			opens: { ...table.opens!, named: 'Open %s' },
		} );
		where.innerHTML = row( 'Katie (DK-1)' );
		await Promise.resolve();
		expect(
			where.querySelector( 'button' )?.getAttribute( 'aria-label' )
		).toBe( 'Open Katie (DK-1)' );
		// A row DataViews adds deep in the table, as a page turns, is named too.
		where
			.querySelector( 'tbody' )!
			.insertAdjacentHTML(
				'beforeend',
				'<tr><td><a href="/b">Indy</a></td><td><button>Open the part</button></td></tr>'
			);
		await Promise.resolve();
		expect(
			where
				.querySelectorAll( 'button' )[ 1 ]
				?.getAttribute( 'aria-label' )
		).toBe( 'Open Indy' );
		undraw();
		where.innerHTML = row( 'Indy' );
		await Promise.resolve();
		expect(
			where.querySelector( 'button' )?.getAttribute( 'aria-label' )
		).toBeNull();
	} );

	// M15's audit (D-801): each row's menu, named by the row's first cell where the server gives the words.
	const menu = ( words: string ) =>
		`<table><tbody><tr><td>${ words }</td><td><button class="dataviews-all-actions-button" aria-label="Actions"></button></td></tr></tbody></table>`;

	it( 'menu is named by its row where the server gives the words, until the table is given back', async () => {
		const { where, undraw } = drawn( { ...table, menu: 'Actions for %s' } );
		where.innerHTML = menu( 'Katie (DK-1)' );
		await Promise.resolve();
		expect(
			where.querySelector( 'button' )?.getAttribute( 'aria-label' )
		).toBe( 'Actions for Katie (DK-1)' );
		undraw();
		where.innerHTML = menu( 'Indy' );
		await Promise.resolve();
		expect(
			where.querySelector( 'button' )?.getAttribute( 'aria-label' )
		).toBe( 'Actions' );
	} );

	it( "menu keeps DataViews' name where the server gives no words", async () => {
		const { where, undraw } = drawn( table );
		where.innerHTML = menu( 'Katie (DK-1)' );
		await Promise.resolve();
		expect(
			where.querySelector( 'button' )?.getAttribute( 'aria-label' )
		).toBe( 'Actions' );
		undraw();
	} );
} );

describe( "a table's title (D-1000)", () => {
	const titled: TableDescription = {
		...table,
		titled: { title: 'part', description: 'says' },
	};

	it( "opens its row through DataViews' own link, its words alone in the column", () => {
		const shown = table_( titled );
		expect( shown.props.start ).toMatchObject( {
			fields: [ 'kind' ],
			titleField: 'part',
			descriptionField: 'says',
		} );
		expect( shown.props.fields[ 0 ] ).not.toHaveProperty( 'render' );
		const views = shown.views();
		expect( rows.map( views.isItemClickable ) ).toEqual( [
			true,
			true,
			false,
		] );
		expect( views.isItemClickable( { id: '4' } as Record_ ) ).toBe( false );
		const link = views.renderItemLink!( {
			item: rows[ 1 ]!,
			className: 'dataviews-title-field',
		} );
		expect( link.type ).toBe( 'a' );
		expect( link.props ).toEqual( {
			className: 'dataviews-title-field',
			href: '/b',
		} );
		expect(
			views.renderItemLink!( { item: { id: '4' } as Record_ } ).props
		).toEqual( { href: '' } );
	} );

	it( 'opens on its title from a view kept before it had one', () => {
		const { props } = drawn( titled, {
			load: () =>
				( {
					type: 'table',
					fields: [ 'part', 'kind', 'says' ],
				} ) as View,
			save: vi.fn(),
		} );
		expect( props.start ).toEqual( {
			type: 'table',
			fields: [ 'kind' ],
			titleField: 'part',
			descriptionField: 'says',
			layout: {},
		} );
	} );

	it( 'is no link where the table has no title, or its title links nowhere', () => {
		for ( const description of [
			table,
			{ ...table, titled: { title: 'says' } },
		] ) {
			const views = table_( description ).views();
			expect( rows.map( views.isItemClickable ) ).toEqual( [
				false,
				false,
				false,
			] );
			expect( views ).not.toHaveProperty( 'renderItemLink' );
		}
		expect( titleLink( table ) ).toBeUndefined();
		expect( titleLink( titled ) ).toBe( 'link' );
	} );

	it( 'leaves a linked column that is not the title a link', () => {
		const { props } = drawn( { ...titled, titled: { title: 'says' } } );
		expect( props.fields[ 0 ]!.render ).toBeDefined();
		expect( props.fields[ 2 ] ).not.toHaveProperty( 'render' );
	} );
} );

describe( "a column's heading and links (D-1000)", () => {
	it( 'is its words where they are its name, and short with its name for a screen reader where not', () => {
		expect( headed( 'Source', 'Source' ) ).toBe( 'Source' );
		const short = headed( 'Parts', 'Parts using it' ) as Element;
		expect( short.type ).toBe( 'Fragment' );
		expect( short.children ).toEqual( [
			{
				type: 'span',
				props: { 'aria-hidden': true, title: 'Parts using it' },
				children: [ 'Parts' ],
			},
			{
				type: 'span',
				props: { className: 'screen-reader-text' },
				children: [ 'Parts using it' ],
			},
		] );
	} );

	it( 'draws each address as a link named by its site, in one box with the words', () => {
		expect( linksOf( 'At https://a.example/x, or by mail' ) ).toEqual( {
			type: 'span',
			props: {},
			children: [
				'At ',
				{
					type: 'a',
					props: {
						href: 'https://a.example/x',
						title: 'https://a.example/x',
					},
					children: [ 'a.example' ],
				},
				', or by mail',
			],
		} );
	} );
} );
