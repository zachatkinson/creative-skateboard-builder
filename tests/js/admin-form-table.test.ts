/**
 * The admin kit's table of records (D-630): the server's rows read into DataViews' view and fields, searched and
 * filtered as the server described, and an action on the rows picked that posts their ids through the server's own
 * form and button. DataViews itself is drawn by a stand-in here; the browser tests draw the real one.
 */
import { filterSortAndPaginate, type View } from '@wordpress/dataviews';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	counted,
	fieldsOfTable,
	mountTable,
	send,
	takes,
	viewOf,
	type TableDescription,
	type TableDraw,
} from '../../assets/src/admin/form/table';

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
	id: 'cbuild-findings',
	label: 'What the check found',
	columns: [
		{ id: 'part', label: 'Part', search: true, link: 'link' },
		{
			id: 'kind',
			label: 'Kind',
			search: false,
			elements: [
				{ value: 'out', label: 'Keeps a part out' },
				{ value: 'kept', label: 'Kept out on purpose' },
			],
			shown: [ 'out' ],
		},
		{ id: 'says', label: 'What to fix', search: false },
	],
	rows: [
		{ id: '1', part: 'Katie (DK-1)', link: '/a', kind: 'out', says: 'A' },
		{ id: '2', part: 'Indy (TR-2)', link: '/b', kind: 'kept', says: 'B' },
		{ id: '3', part: 'Spitfire', link: '', kind: 'out', says: 'C' },
	],
	perPage: 20,
	search: 'Search by name or SKU',
	picked,
	kept: 'check',
};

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
		expect( fields.map( ( field ) => field.filterBy ) ).toEqual( [
			false,
			{ operators: [ 'isAny' ] },
			false,
		] );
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
			'cbuild-table__app'
		);
		expect( keep ).toHaveBeenCalledWith( 'check', viewOf( table ) );
		unmount();
		expect( undrawn ).toHaveBeenCalledOnce();
		expect( server.hidden ).toBe( false );
		expect( kit.querySelector( '.cbuild-table__app' ) ).toBeNull();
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
} );
