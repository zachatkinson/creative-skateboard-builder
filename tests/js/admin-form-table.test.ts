/**
 * The admin kit's table of records (D-630): the server's rows read into DataViews' view and fields, searched and
 * filtered as the server described, and an action on the rows picked that posts their ids through the server's own
 * form and button. DataViews itself is drawn by a stand-in here; the browser tests draw the real one.
 */
import { filterSortAndPaginate, type View } from '@wordpress/dataviews';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { addresses } from '../../assets/src/admin/form/addresses';
import {
	isNarrow,
	keptView,
	NARROW,
	shownView,
} from '../../assets/src/admin/form/phone-view';
import { counted, send, takes } from '../../assets/src/admin/form/picked';
import {
	keepMenusNamed,
	nameButtons,
	nameMenus,
} from '../../assets/src/admin/form/row-names';
import { describeTable } from '../../assets/src/admin/form/printed';
import {
	fieldsOfTable,
	shownAs,
	titledView,
	viewOf,
	type Record_,
	type TableDescription,
} from '../../assets/src/admin/form/table';
import { written } from '../../assets/src/admin/form/number';
import { FINDINGS, FINDINGS_TABLE } from './support/findings';
import {
	mountTable,
	type TableDraw,
} from '../../assets/src/admin/form/table-mount';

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

const table: TableDescription = {
	...FINDINGS_TABLE,
	// The server asks for the findings that keep a part out, at first.
	columns: FINDINGS_TABLE.columns.map( ( column ) =>
		'kind' === column.id ? { ...column, shown: [ 'out' ] } : column
	),
	rows: FINDINGS,
	perPage: 20,
	search: 'Search by name or SKU',
	picked,
	kept: 'creative-skateboard-builder/check',
};

// The page's language a test sets goes back after it, passed or not (ALL-L4-1).
afterEach( () => {
	document.documentElement.lang = '';
} );

describe( 'the view and fields of a table', () => {
	it( 'opens on every column, its first page, filtered as the server asked', () => {
		expect( viewOf( table ) ).toEqual( {
			type: 'table',
			fields: [ 'part', 'kind', 'says' ],
			page: 1,
			perPage: 20,
			search: '',
			filters: [ { field: 'kind', operator: 'isAny', value: [ 'out' ] } ],
			layout: {},
		} );
	} );

	it( 'searches only the columns the server named, and filters a column by its own values', () => {
		const fields = fieldsOfTable( table );
		const ids = ( view: View ) =>
			filterSortAndPaginate( table.rows, view, fields ).data.map(
				( row ) => row.id
			);
		expect( ids( viewOf( table ) ) ).toEqual( [ '1', '3' ] );
		expect( ids( { ...viewOf( table ), filters: [] } ) ).toEqual( [
			'1',
			'2',
			'3',
		] );
		expect(
			ids( { ...viewOf( table ), filters: [], search: 'tr-2' } )
		).toEqual( [ '2' ] );
		// A column the server did not name is not searched.
		expect(
			ids( { ...viewOf( table ), filters: [], search: 'Kept out' } )
		).toEqual( [] );
		// The filter it opens with is on show, not a count on a button (the M15 walkthrough's #19, D-792).
		expect( fields.map( ( field ) => field.filterBy ) ).toEqual( [
			false,
			{ operators: [ 'isAny' ], isPrimary: true },
			false,
		] );
		const kind = table.columns[ 1 ]!;
		for ( const shown of [ undefined, [] ] ) {
			const column = { ...kind };
			delete column.shown;
			const [ field ] = fieldsOfTable( {
				...table,
				columns: [
					undefined === shown ? column : { ...column, shown },
				],
			} );
			expect( field?.filterBy ).toEqual( { operators: [ 'isAny' ] } );
		}
	} );

	it( 'pages the rows the server gave, and counts them all', () => {
		const many = {
			...table,
			rows: Array.from( { length: 45 }, ( _, row ) => ( {
				id: String( row ),
				part: `Part ${ row }`,
				link: '',
				kind: 'out',
				says: '',
			} ) ),
		};
		const { data, paginationInfo } = filterSortAndPaginate(
			many.rows,
			{ ...viewOf( many ), page: 3 },
			fieldsOfTable( many )
		);
		expect( data.map( ( row ) => row.id ) ).toEqual( [
			'40',
			'41',
			'42',
			'43',
			'44',
		] );
		expect( paginationInfo ).toEqual( { totalItems: 45, totalPages: 3 } );
	} );

	it( 'gives a column its drawing where one is given, and none otherwise', () => {
		const link = () => () => 'drawn';
		const fields = fieldsOfTable( table, ( column ) =>
			undefined === column.link ? undefined : link()
		);
		expect( typeof fields[ 0 ]?.render ).toBe( 'function' );
		expect( fields[ 1 ] ).not.toHaveProperty( 'render' );
	} );
} );

describe( 'the rows picked', () => {
	beforeEach( () => {
		document.body.innerHTML = `<form id="found" method="post"><div class="cbuild-table" data-cbuild-table="cbuild-findings"><script type="application/json" class="cbuild-table__description">${ JSON.stringify(
			table
		) }</script><div class="cbuild-table__server"><input type="checkbox" name="cbuild_parts[]" value="2" checked><input type="checkbox" name="cbuild_other[]" value="2" checked><button type="submit" id="cbuild-offer" name="cbuild_action" value="offer">Offer</button></div></div></form>`;
	} );

	afterEach( () => {
		document.body.innerHTML = '';
	} );

	it( 'are only the rows whose column holds a value the action takes', () => {
		expect( table.rows.map( ( row ) => takes( picked, row ) ) ).toEqual( [
			false,
			true,
			false,
		] );
	} );

	it( 'are counted in the action’s words, as the page’s language writes numbers', () => {
		expect( counted( picked, 1200, 'en-CA' ) ).toBe(
			'Parts picked: 1,200'
		);
		expect( counted( picked, 1200, 'fr-CA' ) ).toBe(
			`Parts picked: ${ ( 1200 ).toLocaleString( 'fr-CA' ) }`
		);
		expect( counted( picked, 1200, 'fr-CA' ) ).not.toContain( ',' );
		// COH-C-7 (D-2359): words that number their mark, as a translation may, are filled too.
		expect(
			counted(
				{ ...picked, words: { ...picked.words, count: '%1$s picked' } },
				3,
				'en-CA'
			)
		).toBe( '3 picked' );
		expect( counted( picked, 3, 'not a language' ) ).toBe(
			'Parts picked: 3'
		);
	} );

	it( 'are posted by the server’s own button, each id once, and the server’s boxes cleared', () => {
		const form = document.getElementById( 'found' ) as HTMLFormElement;
		const sent: FormData[] = [];
		form.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			sent.push(
				new FormData( form, ( event as SubmitEvent ).submitter )
			);
		} );
		const kit = form.querySelector< HTMLElement >( '.cbuild-table' )!;
		expect( send( kit, picked, [ '7', '9' ] ) ).toBe( true );
		expect( send( kit, picked, [ '9' ] ) ).toBe( true );
		expect( sent ).toHaveLength( 2 );
		expect( sent[ 0 ]?.getAll( 'cbuild_parts[]' ) ).toEqual( [ '7', '9' ] );
		expect( sent[ 1 ]?.getAll( 'cbuild_parts[]' ) ).toEqual( [ '9' ] );
		expect( sent[ 1 ]?.get( 'cbuild_action' ) ).toBe( 'offer' );
		expect( sent[ 1 ]?.getAll( 'cbuild_other[]' ) ).toEqual( [ '2' ] );
	} );

	it( 'are not sent where the button is missing or belongs to another form', () => {
		const kit = document.querySelector< HTMLElement >( '.cbuild-table' )!;
		expect(
			send( kit, { ...picked, submit: 'cbuild-nothing' }, [ '1' ] )
		).toBe( false );
		const other = document.createElement( 'form' );
		other.innerHTML =
			'<button type="submit" id="cbuild-elsewhere">Go</button>';
		document.body.append( other );
		expect(
			send( kit, { ...picked, submit: 'cbuild-elsewhere' }, [ '1' ] )
		).toBe( false );
	} );
} );

describe( 'the mount of a table', () => {
	beforeEach( () => {
		document.body.innerHTML = `<div class="cbuild-table" data-cbuild-table="cbuild-findings"><script type="application/json" class="cbuild-table__description">${ JSON.stringify(
			table
		) }</script><div class="cbuild-table__server"><table><tr><td>Katie</td></tr></table></div></div>`;
	} );

	it( 'draws DataViews before the server’s table, hides it, and gives it back', () => {
		const kit = document.querySelector< HTMLElement >( '.cbuild-table' )!;
		const server = kit.querySelector< HTMLElement >(
			'.cbuild-table__server'
		)!;
		const undrawn = vi.fn();
		let given: TableDescription | null = null;
		const draw: TableDraw = ( where, description ) => {
			given = description;
			where.dataset.drawn = 'yes';
			return undrawn;
		};
		const keep = vi.fn( ( _screen: string, fallback: View ) => ( {
			load: () => fallback,
			save: () => {},
		} ) );
		const unmount = mountTable( kit, draw, keep );
		expect( given ).toEqual( table );
		expect( server.hidden ).toBe( true );
		expect( server.previousElementSibling?.className ).toBe(
			'cbuild-table__app cbuild-views'
		);
		expect( keep ).toHaveBeenCalledWith(
			'creative-skateboard-builder/check',
			viewOf( table )
		);
		unmount();
		expect( undrawn ).toHaveBeenCalledOnce();
		expect( server.hidden ).toBe( false );
		expect( kit.querySelector( '.cbuild-table__app' ) ).toBeNull();
	} );

	// #258 (D-2172): a view kept from 1.7.0 held 1.7.0's filter, the kinds out and disagree, and 1.8.0's new kind,
	// assumed, was hidden by it: the table showed none of the demo's 963 things to fix. A kept view no longer hides a
	// kind it didn't know about, where the table opens showing it; one it knew and dropped stays dropped.
	it( 'shows a kind a kept view didn’t know about, where the table opens showing it, and keeps one it dropped (#258)', () => {
		const kinds = {
			id: 'kind',
			label: 'Kind',
			search: false,
			elements: [
				{ value: 'out', label: 'Keeps a part out' },
				{ value: 'disagree', label: 'Sources disagree' },
				{
					value: 'assumed',
					label: 'Offered with a usual value assumed',
				},
				{ value: 'kept', label: 'Kept out on purpose' },
			],
			shown: [ 'out', 'disagree', 'assumed' ],
			added: [ 'assumed' ],
		};
		const kit = document.querySelector< HTMLElement >( '.cbuild-table' )!;
		kit.querySelector( 'script' )!.textContent = JSON.stringify( {
			...table,
			columns: [ table.columns[ 0 ], kinds, table.columns[ 2 ] ],
		} );
		const filter = ( value: string[] ) => ( {
			field: 'kind',
			operator: 'isAny',
			value,
		} );
		let held: Record< string, unknown > | null = null;
		const saved: unknown[] = [];
		let kept: { load: () => View; save: ( view: View ) => void } | null =
			null;
		mountTable(
			kit,
			( _where, _table, view ) => {
				kept = view;
				return () => {};
			},
			( _screen: string, fallback: View ) => ( {
				load: () =>
					null === held ? fallback : ( held as unknown as View ),
				save: ( view: View ) => void saved.push( view ),
			} )
		);
		const load = () => kept!.load();
		expect( load().filters ).toEqual( [
			filter( [ 'out', 'disagree', 'assumed' ] ),
		] );
		held = {
			type: 'table',
			perPage: 50,
			filters: [ filter( [ 'out', 'disagree' ] ) ],
		};
		expect( load().filters, '1.7.0’s default, kept' ).toEqual( [
			filter( [ 'out', 'disagree', 'assumed' ] ),
		] );
		expect( load().perPage ).toBe( 50 );
		held = { type: 'table', filters: [ filter( [ 'kept' ] ) ] };
		expect( load().filters, 'a kind of its own choosing' ).toEqual( [
			filter( [ 'kept', 'assumed' ] ),
		] );
		held = {
			type: 'table',
			filters: [ filter( [ 'out', 'disagree' ] ) ],
			known: { kind: [ 'out', 'disagree', 'assumed', 'kept' ] },
		};
		expect( load().filters, 'one it knew and dropped' ).toEqual( [
			filter( [ 'out', 'disagree' ] ),
		] );
		expect( load() ).not.toHaveProperty( 'known' );
		held = {
			type: 'table',
			filters: [
				{ field: 'kind', operator: 'isNone', value: [ 'kept' ] },
			],
		};
		expect(
			load().filters,
			'a filter that hides only what it names'
		).toEqual( [
			{ field: 'kind', operator: 'isNone', value: [ 'kept' ] },
		] );
		kept!.save( {
			type: 'table',
			filters: [ filter( [ 'out' ] ) ],
		} as View );
		expect( saved, 'what the view knew is kept with it' ).toEqual( [
			{
				type: 'table',
				filters: [ filter( [ 'out' ] ) ],
				known: { kind: [ 'out', 'disagree', 'assumed', 'kept' ] },
			},
		] );
	} );

	it( 'keeps no view where the server asked for none, and leaves a table it can’t read as it is', () => {
		const kit = document.querySelector< HTMLElement >( '.cbuild-table' )!;
		const json = kit.querySelector( 'script' )!;
		json.textContent = JSON.stringify( { ...table, kept: undefined } );
		const keep = vi.fn();
		let kept: unknown = 'unset';
		mountTable(
			kit,
			( _where, _table, view ) => {
				kept = view;
				return () => {};
			},
			keep
		)();
		expect( keep ).not.toHaveBeenCalled();
		expect( kept ).toBeNull();
		json.textContent = '{';
		expect( () => mountTable( kit, () => () => {}, keep ) ).toThrow(
			'The table cbuild-findings has no description the script can read.'
		);
		expect(
			kit.querySelector< HTMLElement >( '.cbuild-table__server' )?.hidden
		).toBe( false );
	} );

	// The 1.14.0 audit's ADM-601 (D-4155): a draw that throws gives the page back, as the form's does (D-3345).
	it( 'gives the server table back where the draw throws', () => {
		const kit = document.querySelector< HTMLElement >( '.cbuild-table' )!;
		const keep = vi.fn( ( _screen: string, fallback: View ) => ( {
			load: () => fallback,
			save: () => {},
		} ) );
		expect( () =>
			mountTable(
				kit,
				() => {
					throw new Error( 'not drawn' );
				},
				keep
			)
		).toThrow( 'not drawn' );
		expect(
			kit.querySelector< HTMLElement >( '.cbuild-table__server' )?.hidden
		).toBe( false );
		expect( kit.querySelector( '.cbuild-table__app' ) ).toBeNull();
	} );
} );

describe( 'a column and its values', () => {
	const kind = table.columns[ 1 ]!;

	it( "shows a value by its choice's label, or as it is where it has no choice for it", () => {
		expect( shownAs( kind, 'kept' ) ).toBe( 'Kept out on purpose' );
		expect( shownAs( kind, 'out' ) ).toBe( 'Keeps a part out' );
		expect( shownAs( kind, 'other' ) ).toBe( 'other' );
		expect( shownAs( table.columns[ 0 ]!, 'kept' ) ).toBe( 'kept' );
	} );

	it( 'sorts and shows every column, none hidden, and reads a value a row lacks as nothing', () => {
		const fields = fieldsOfTable( table );
		expect(
			fields.map( ( field ) => [
				field.enableHiding,
				field.enableSorting,
			] )
		).toEqual( [
			[ false, true ],
			[ false, true ],
			[ false, true ],
		] );
		const bare = { id: '9' } as Record_;
		const getValue = ( at: number ) =>
			(
				fields[ at ]!.getValue as ( args: { item: Record_ } ) => unknown
			 )( {
				item: bare,
			} );
		expect( getValue( 0 ) ).toBe( '' );
		expect( getValue( 1 ) ).toBe( '' );
		expect(
			( fields[ 1 ]!.getValue as ( args: { item: Record_ } ) => unknown )(
				{
					item: table.rows[ 1 ]!,
				}
			)
		).toBe( 'kept' );
		expect(
			( fields[ 0 ]!.getValue as ( args: { item: Record_ } ) => unknown )(
				{
					item: table.rows[ 0 ]!,
				}
			)
		).toBe( 'Katie (DK-1)' );
	} );

	it( "sorts a column of whole numbers as numbers, and shows each as the page's language writes it", () => {
		document.documentElement.lang = 'en-CA';
		const numbers: TableDescription = {
			...table,
			columns: [
				{ id: 'parts', label: 'Parts', search: false, type: 'integer' },
			],
		};
		const [ field ] = fieldsOfTable( numbers );
		expect( field ).toMatchObject( {
			id: 'parts',
			label: 'Parts',
			type: 'integer',
			enableHiding: false,
			enableSorting: true,
			enableGlobalSearch: false,
			filterBy: false,
		} );
		const value = field!.getValue as ( args: { item: Record_ } ) => unknown;
		expect( value( { item: { id: '1', parts: '1200' } } ) ).toBe( 1200 );
		expect( value( { item: { id: '1' } as Record_ } ) ).toBe( 0 );
		const render = field!.render as ( args: { item: Record_ } ) => unknown;
		expect( render( { item: { id: '1', parts: '1200' } } ) ).toBe(
			'1,200'
		);
		expect( render( { item: { id: '1' } as Record_ } ) ).toBe( '0' );
		const drawn = () => 'drawn';
		expect( fieldsOfTable( numbers, () => drawn )[ 0 ]!.render ).toBe(
			drawn
		);
	} );

	// D-1826: the Spec tables' Read on shows the day as the site writes it, and sorts by the day as kept.
	it( 'sorts a column by the value the row keeps for it, and shows its words', () => {
		const days: TableDescription = {
			...table,
			columns: [
				{
					id: 'read',
					label: 'Read on',
					search: false,
					sortBy: 'sort-read',
				},
			],
			rows: [
				{
					id: '1',
					read: 'November 12, 2026',
					'sort-read': '2026-11-12',
				},
				{
					id: '2',
					read: 'December 2, 2026',
					'sort-read': '2026-12-02',
				},
				{ id: '3', read: 'April 30, 2026', 'sort-read': '2026-04-30' },
			],
		};
		const [ field ] = fieldsOfTable( days );
		const value = field!.getValue as ( args: { item: Record_ } ) => unknown;
		expect( value( { item: days.rows[ 0 ]! } ) ).toBe( '2026-11-12' );
		expect( value( { item: { id: '4' } as Record_ } ) ).toBe( '' );
		const render = field!.render as ( args: { item: Record_ } ) => unknown;
		expect( render( { item: days.rows[ 0 ]! } ) ).toBe(
			'November 12, 2026'
		);
		expect( render( { item: { id: '4' } as Record_ } ) ).toBe( '' );
		const sorted = filterSortAndPaginate(
			days.rows,
			{
				type: 'table',
				fields: [ 'read' ],
				page: 1,
				perPage: 10,
				sort: { field: 'read', direction: 'asc' },
			},
			fieldsOfTable( days )
		).data.map( ( row ) => row.id );
		expect( sorted ).toEqual( [ '3', '1', '2' ] );
		const drawn = () => 'drawn';
		expect( fieldsOfTable( days, () => drawn )[ 0 ]!.render ).toBe( drawn );
	} );

	it( "writes a number in the browser's own way where the page names no language", () => {
		expect( written( 1200, '' ) ).toBe( ( 1200 ).toLocaleString() );
		expect( written( 1200, 'en-CA' ) ).toBe( '1,200' );
	} );

	it( 'takes a row lacking the column where the action takes an empty value', () => {
		expect(
			takes( { ...picked, values: [ '' ] }, { id: '9' } as Record_ )
		).toBe( true );
	} );
} );

describe( 'a table without its parts', () => {
	afterEach( () => {
		document.body.innerHTML = '';
	} );

	it( 'names no table where the mount names none, as it says it cannot read its description', () => {
		document.body.innerHTML =
			'<div class="cbuild-table"><script type="application/json" class="cbuild-table__description">{</script></div>';
		expect( () =>
			describeTable(
				document.querySelector< HTMLElement >( '.cbuild-table' )!
			)
		).toThrow( /^The table  has no description the script can read\.$/ );
	} );

	it( 'refuses a mount with no server table', () => {
		document.body.innerHTML = `<div class="cbuild-table"><script type="application/json" class="cbuild-table__description">${ JSON.stringify(
			table
		) }</script></div>`;
		const draw = vi.fn();
		expect( () =>
			mountTable(
				document.querySelector< HTMLElement >( '.cbuild-table' )!,
				draw
			)
		).toThrow( /^The table cbuild-findings has no server table\.$/ );
		expect( draw ).not.toHaveBeenCalled();
	} );

	it( 'sends nothing where neither the button nor the table is in a form', () => {
		document.body.innerHTML =
			'<div class="cbuild-table"></div><button type="submit" id="cbuild-offer">Offer</button>';
		expect(
			send(
				document.querySelector< HTMLElement >( '.cbuild-table' )!,
				picked,
				[ '1' ]
			)
		).toBe( false );
		expect( document.querySelectorAll( 'input' ) ).toHaveLength( 0 );
	} );

	it( "unticks the server's own boxes for the rows, keeps them, and puts the ids it posts as hidden inputs beside them", () => {
		document.body.innerHTML = `<form><div class="cbuild-table"><div class="cbuild-table__server"><input type="checkbox" name="cbuild_parts[]" value="2" checked></div></div><button type="submit" id="cbuild-offer">Offer</button></form>`;
		const form = document.querySelector( 'form' )!;
		vi.spyOn( form, 'requestSubmit' ).mockImplementation( () => {} );
		const kit = document.querySelector< HTMLElement >( '.cbuild-table' )!;
		send( kit, picked, [ '7' ] );
		const inputs = Array.from(
			kit.querySelectorAll< HTMLInputElement >(
				'.cbuild-table__server > input'
			)
		);
		expect(
			inputs.map( ( input ) => [
				input.type,
				input.value,
				input.checked,
			] )
		).toEqual( [
			[ 'checkbox', '2', false ],
			[ 'hidden', '7', false ],
		] );
	} );
} );

// The M15 walkthrough's #3 (D-792): at a phone's width a table shows the columns it names for one, and a change made
// there is kept with the wider view's columns.
describe( "a phone's width", () => {
	const phone = {
		title: 'part',
		description: 'says',
		columns: [ 'kind' ],
	};
	const wide: View = {
		type: 'table',
		fields: [ 'part', 'kit', 'kind', 'says' ],
		page: 1,
		perPage: 20,
		layout: {},
	};

	it( "is WordPress's own, asked of the window, and never where the window cannot say", () => {
		const matchMedia = vi.fn( () => ( { matches: true } ) );
		expect( NARROW ).toBe( '(max-width: 782px)' );
		expect( isNarrow( { matchMedia } as unknown as Window ) ).toBe( true );
		expect( matchMedia ).toHaveBeenCalledWith( NARROW );
		expect(
			isNarrow( {
				matchMedia: () => ( { matches: false } ),
			} as unknown as Window )
		).toBe( false );
		expect( isNarrow( {} as Window ) ).toBe( false );
		expect( isNarrow() ).toBe( false );
	} );

	it( 'shows the title, the column under it and the columns beside it, and leaves a wider screen as it is', () => {
		expect( shownView( phone, wide, true ) ).toEqual( {
			...wide,
			fields: [ 'kind' ],
			titleField: 'part',
			descriptionField: 'says',
		} );
		expect(
			shownView( { title: 'maker', columns: [] }, wide, true )
		).toEqual( { ...wide, fields: [], titleField: 'maker' } );
		expect( shownView( phone, wide, false ) ).toBe( wide );
		expect( shownView( undefined, wide, true ) ).toBe( wide );
	} );

	it( "keeps a change made there with the wider view's columns, and a wider screen's change as it is", () => {
		const next = { ...shownView( phone, wide, true ), page: 2 };
		expect( keptView( phone, wide, next, true ) ).toStrictEqual( {
			...wide,
			page: 2,
		} );
		const titled: View = {
			...wide,
			titleField: 'kit',
			descriptionField: 'slot',
		};
		expect( keptView( phone, titled, next, true ) ).toStrictEqual( {
			...titled,
			page: 2,
		} );
		const none = { ...wide } as View;
		delete none.fields;
		// No column left undefined where none was kept: DataViews would read it as no columns.
		expect( keptView( phone, none, next, true ) ).toStrictEqual( {
			type: 'table',
			page: 2,
			perPage: 20,
			layout: {},
		} );
		expect( keptView( phone, wide, next, false ) ).toBe( next );
		expect( keptView( undefined, wide, next, true ) ).toBe( next );
	} );
} );

// The M15 walkthrough's #19 (D-792): 43 buttons named "Fix", read one after another.
describe( "each row's button that opens it", () => {
	const opens = { column: 'part', label: 'Fix', named: 'Fix %s' };

	function rowsOf( html: string ): HTMLElement {
		const box = document.createElement( 'div' );
		box.innerHTML = `<table><thead><tr><th><button>Fix</button></th></tr></thead><tbody>${ html }</tbody></table>`;
		return box;
	}

	it( "is named by the row's link, and keeps the label as its words", () => {
		const box = rowsOf(
			'<tr><td><a href="/a"> Katie (DK-1) </a></td><td><button>Fix</button><button>More</button></td></tr>' +
				'<tr><td><a href="/b">Indy</a></td><td><button> Fix </button></td></tr>'
		);
		nameButtons( box, opens );
		const buttons = Array.from( box.querySelectorAll( 'tbody button' ) );
		expect(
			buttons.map( ( button ) => [
				button.textContent,
				button.getAttribute( 'aria-label' ),
			] )
		).toEqual( [
			[ 'Fix', 'Fix Katie (DK-1)' ],
			[ 'More', null ],
			[ ' Fix ', 'Fix Indy' ],
		] );
		expect(
			box.querySelector( 'thead button' )?.getAttribute( 'aria-label' )
		).toBeNull();
	} );

	// The 1.6.0 audit's S6-7: a string replace() read "$&" in a link's words as the match.
	it( "puts the row's link in as it is", () => {
		const box = rowsOf(
			'<tr><td><a href="/a">$& Co</a></td><td><button>Fix</button></td></tr>'
		);
		nameButtons( box, opens );
		expect(
			box.querySelector( 'tbody button' )?.getAttribute( 'aria-label' )
		).toBe( 'Fix $& Co' );
	} );

	it( 'is left as it is in a row with no link, or no words in it, or where the table names none', () => {
		const html =
			'<tr><td>Spitfire</td><td><button>Fix</button></td></tr>' +
			'<tr><td><a href="/c"> </a></td><td><button>Fix</button></td></tr>' +
			'<tr><td><a>Bones</a></td><td><button>Fix</button></td></tr>';
		const box = rowsOf( html );
		nameButtons( box, opens );
		const named = rowsOf(
			'<tr><td><a href="/a">Katie</a></td><td><button>Fix</button></td></tr>'
		);
		nameButtons( named, { column: 'part', label: 'Fix' } );
		nameButtons( named, undefined );
		expect(
			[
				...box.querySelectorAll( 'button' ),
				...named.querySelectorAll( 'button' ),
			].map( ( button ) => button.getAttribute( 'aria-label' ) )
		).toEqual( [ null, null, null, null, null, null ] );
	} );
} );

// M15's audit (D-801): DataViews names every row's menu "Actions"; each is named by its row's first cell.
describe( "each row's menu", () => {
	const menu =
		'<button class="dataviews-all-actions-button" aria-label="Actions"></button>';
	function rowsOf( html: string ): HTMLElement {
		const box = document.createElement( 'div' );
		box.innerHTML = `<table><thead><tr><th>Size</th><th>${ menu }</th></tr></thead><tbody>${ html }</tbody></table>`;
		return box;
	}
	const names = ( box: ParentNode ) =>
		Array.from(
			box.querySelectorAll( '.dataviews-all-actions-button' )
		).map( ( button ) => button.getAttribute( 'aria-label' ) );

	it( "is named by the row's first cell, past the box that picks it", () => {
		const box = rowsOf(
			`<tr><td class="dataviews-view-table__checkbox-column"><input type="checkbox"> Pick</td><td> 8 </td><td>Wide</td><td class="dataviews-view-table__actions-column">${ menu }</td></tr>` +
				`<tr><td><a href="/b">Independent</a></td><td class="dataviews-view-table__actions-column">${ menu }</td></tr>`
		);
		nameMenus( box, 'Actions for %s' );
		expect( names( box ) ).toEqual( [
			'Actions',
			'Actions for 8',
			'Actions for Independent',
		] );
	} );

	// The M15 walkthrough's should-fix 1 (D-1000): the first cell also holds the description under the title.
	it( "is named by the row's title alone, not the description under it", () => {
		const box = rowsOf(
			`<tr><td><div><a class="dataviews-title-field" href="/a"> Smoke test deck </a><span>It names a chart that is gone.</span></div></td><td>${ menu }</td></tr>` +
				`<tr><td><div><div class="dataviews-title-field"> </div><span>Wide</span></div></td><td>${ menu }</td></tr>`
		);
		nameMenus( box, 'Actions for %s' );
		expect( names( box ) ).toEqual( [
			'Actions',
			'Actions for Smoke test deck',
			'Actions',
		] );
	} );

	it( "keeps DataViews' name in a row whose first cell is empty, or whose only cell holds the menu", () => {
		const box = rowsOf(
			`<tr><td> </td><td>${ menu }</td></tr>` +
				`<tr><td class="dataviews-view-table__actions-column">${ menu }</td></tr>` +
				'<tr><td>8</td><td>No menu</td></tr>'
		);
		nameMenus( box, 'Actions for %s' );
		expect( names( box ) ).toEqual( [ 'Actions', 'Actions', 'Actions' ] );
	} );

	// The 1.6.0 audit's S6-7: a string replace() read "$&" in a title as the match.
	it( 'puts the title in as it is', () => {
		const box = rowsOf( `<tr><td>$& Co $$</td><td>${ menu }</td></tr>` );
		nameMenus( box, 'Actions for %s' );
		expect( names( box ) ).toEqual( [ 'Actions', 'Actions for $& Co $$' ] );
	} );

	it( 'stays named as rows are drawn and their words change, until it is stopped', async () => {
		const box = rowsOf( `<tr><td>8</td><td>${ menu }</td></tr>` );
		document.body.append( box );
		const stop = keepMenusNamed( box, 'Actions for %s' );
		expect( names( box ) ).toEqual( [ 'Actions', 'Actions for 8' ] );
		box.querySelector( 'tbody' )!.insertAdjacentHTML(
			'beforeend',
			`<tr><td>10</td><td>${ menu }</td></tr>`
		);
		await Promise.resolve();
		expect( names( box ) ).toEqual( [
			'Actions',
			'Actions for 8',
			'Actions for 10',
		] );
		box.querySelector( 'tbody td' )!.firstChild!.nodeValue = '9';
		await Promise.resolve();
		expect( names( box )[ 1 ] ).toBe( 'Actions for 9' );
		stop();
		box.querySelector( 'tbody td' )!.firstChild!.nodeValue = '7';
		box.querySelector( 'tbody' )!.insertAdjacentHTML(
			'beforeend',
			`<tr><td>12</td><td>${ menu }</td></tr>`
		);
		await Promise.resolve();
		expect( names( box ) ).toEqual( [
			'Actions',
			'Actions for 9',
			'Actions for 10',
			'Actions',
		] );
		box.remove();
	} );
} );

describe( "a table's title column (D-1000)", () => {
	const view = {
		type: 'table',
		fields: [ 'part', 'sku', 'kind', 'says' ],
		page: 2,
		layout: { density: 'compact' },
	} as View;

	it( 'leaves a view as it is where the table has no title or sized column', () => {
		expect( titledView( table, view ) ).toBe( view );
	} );

	it( 'holds a column of sentences between its widths, with no title', () => {
		const sized = { says: { minWidth: '16rem', maxWidth: '24rem' } };
		expect( titledView( { ...table, sized }, view ) ).toEqual( {
			...view,
			layout: { density: 'compact', styles: sized },
		} );
	} );

	it( 'makes the title and the column under it the primary column, taken out of the others', () => {
		const sized = { says: { minWidth: '16rem', maxWidth: '24rem' } };
		expect(
			titledView(
				{
					...table,
					titled: { title: 'part', description: 'sku' },
					sized,
				},
				view
			)
		).toEqual( {
			type: 'table',
			fields: [ 'kind', 'says' ],
			titleField: 'part',
			descriptionField: 'sku',
			page: 2,
			layout: { density: 'compact', styles: sized },
		} );
		const plain = titledView( { ...table, titled: { title: 'part' } }, {
			type: 'table',
		} as View );
		expect( plain ).toStrictEqual( {
			type: 'table',
			fields: [],
			titleField: 'part',
			layout: {},
		} );
		expect( plain ).not.toHaveProperty( 'descriptionField' );
	} );

	it( 'opens a titled table on its title', () => {
		expect(
			viewOf( { ...table, titled: { title: 'part' } } )
		).toMatchObject( {
			fields: [ 'kind', 'says' ],
			titleField: 'part',
		} );
	} );
} );

describe( "a column's addresses (D-1000)", () => {
	it( 'are taken apart from the words, each named by its site', () => {
		expect(
			addresses(
				'Independent, https://www.independenttrucks.com/trucks; baseplate: http://shop.example.ca/a?b=1).'
			)
		).toEqual( [
			{ words: 'Independent, ' },
			{
				href: 'https://www.independenttrucks.com/trucks',
				site: 'independenttrucks.com',
			},
			{ words: '; baseplate: ' },
			{ href: 'http://shop.example.ca/a?b=1', site: 'shop.example.ca' },
			{ words: ').' },
		] );
	} );

	it( 'is one address alone, or words alone', () => {
		expect( addresses( 'HTTPS://example.com' ) ).toEqual( [
			{ href: 'HTTPS://example.com', site: 'example.com' },
		] );
		expect( addresses( 'https://cdn.www.example.com' ) ).toEqual( [
			{
				href: 'https://cdn.www.example.com',
				site: 'cdn.www.example.com',
			},
		] );
		expect( addresses( 'The maker, by mail' ) ).toEqual( [
			{ words: 'The maker, by mail' },
		] );
		expect( addresses( '' ) ).toEqual( [] );
	} );

	it( 'leaves an address it cannot read as words, and an ftp address too', () => {
		expect( addresses( 'See http://[bad and ftp://example.com' ) ).toEqual(
			[ { words: 'See http://[bad and ftp://example.com' } ]
		);
	} );
} );
