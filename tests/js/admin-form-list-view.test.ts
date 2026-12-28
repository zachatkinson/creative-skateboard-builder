/**
 * The admin kit's list (list.ts, D-578, D-608, D-640): what its control gives DataViews and DataForm, drawn in the editor's double (tests/js/support/editor.ts).
 */
import { DataViews } from '@wordpress/dataviews';
import { describe, expect, it, vi } from 'vitest';
import {
	type ListDescription,
	type Row,
} from '../../assets/src/admin/form/describe';
import { type Element } from './support/editor';
import { control, rule, stubFrames, two } from './support/admin-form-list';

stubFrames();

describe( 'the list as DataViews draws it', () => {
	it( 'is a group named by its label, with its help, which the summary can focus', () => {
		const list = control( { ...rule, description: 'In order.' }, two );
		const group = list.tree;
		expect( group.type ).toBe( 'div' );
		expect( group.props ).toEqual( {
			className: 'cbuild-form__list',
			role: 'group',
			'aria-labelledby': 'rules-label',
			'aria-describedby': undefined,
			tabIndex: -1,
		} );
		const label = list.one(
			( element ) => element.props.id === 'rules-label'
		)!;
		expect( label.type ).toBe( 'div' );
		expect( label.props.className ).toBe( 'cbuild-form__list-label' );
		expect( label.children ).toEqual( [ 'Rules' ] );
		const help = list.one(
			( element ) => element.props.className === 'cbuild-form__list-help'
		)!;
		expect( help.type ).toBe( 'p' );
		expect( help.children ).toEqual( [ 'In order.' ] );
	} );

	it( 'has no help where the list has none, and no error without a message', () => {
		const list = control( rule, two );
		expect( list.tree.children[ 1 ] ).toBe( false );
		expect(
			list.one(
				( element ) =>
					element.props.className === 'cbuild-form__list-help' ||
					element.props.className === 'cbuild-form__list-error'
			)
		).toBeUndefined();
	} );

	it( 'reads a validity with no message of its own as none', () => {
		const list = control( rule, two, { validity: {} } );
		expect( list.tree.props[ 'aria-describedby' ] ).toBeUndefined();
	} );

	it( "names the server's refusal of the list under the table, and points the group to it", () => {
		const list = control( rule, two, {
			validity: { custom: { message: 'Name each rule.' } },
		} );
		expect( list.tree.props[ 'aria-describedby' ] ).toBe( 'rules-error' );
		const error = list.one(
			( element ) => element.props.id === 'rules-error'
		)!;
		expect( error.type ).toBe( 'p' );
		expect( error.props.className ).toBe( 'cbuild-form__list-error' );
		expect( error.children ).toEqual( [ 'Name each rule.' ] );
	} );

	it( 'shows each column, none sorted, hidden or filtered, the rows on one page with no search', () => {
		const list = control( rule, two );
		const views = list.views();
		expect(
			views.fields.map( ( field ) => [
				field.id,
				field.enableSorting,
				field.enableHiding,
				field.filterBy,
			] )
		).toEqual( [
			[ 'name', false, false, false ],
			[ 'on', false, false, false ],
		] );
		expect( views.view ).toEqual( {
			type: 'table',
			fields: [ 'name', 'on' ],
			page: 1,
			perPage: 3,
			layout: {},
		} );
		expect( views.search ).toBe( false );
		expect( views.paginationInfo ).toEqual( {
			totalItems: 2,
			totalPages: 1,
		} );
		expect( views.defaultLayouts ).toEqual( { table: {} } );
		expect( views.empty.type ).toBe( 'p' );
		expect( views.empty.children ).toEqual( [ 'No rules yet.' ] );
		const layout = list.one(
			( element ) => element.type === DataViews
		)!.children;
		expect( layout ).toHaveLength( 1 );
		expect( ( layout[ 0 ] as Element ).type ).toBe( DataViews.Layout );
	} );

	// Must 4 of docs/research/admin-styling-2026.md (D-1000): a chart's sizes as core's tables are.
	it( 'draws its title, short headings, figures at their end, addresses as links and compact rows where it says', () => {
		const chart: ListDescription = {
			...rule,
			columns: [
				{
					id: 'size',
					name: '[size]',
					label: 'Size',
					type: 'text',
					value: '',
				},
				{
					id: 'axle',
					name: '[axle]',
					label: 'Axle width (in)',
					type: 'text',
					value: '',
				},
				{
					id: 'source',
					name: '[source]',
					label: 'Source',
					type: 'text',
					value: '',
				},
			],
			titled: { title: 'size' },
			headed: { axle: 'Axle (in)', source: 'Source' },
			figures: [ 'axle' ],
			linking: [ 'source' ],
			compact: true,
		};
		const list = control( chart, [
			{
				size: '149',
				axle: '8.5',
				source: 'See https://www.example.com/a.',
			},
		] );
		const views = list.views();
		expect( views.view ).toEqual( {
			type: 'table',
			fields: [ 'axle', 'source' ],
			titleField: 'size',
			page: 1,
			perPage: 3,
			layout: {
				density: 'compact',
				styles: {
					axle: { align: 'end' },
					source: { minWidth: '10rem', maxWidth: '16rem' },
				},
			},
		} );
		const [ size, axle, source ] = views.fields;
		expect( size ).not.toHaveProperty( 'header' );
		expect( size ).not.toHaveProperty( 'render' );
		expect( ( axle!.header as Element ).children ).toEqual( [
			{
				type: 'span',
				props: { title: 'Axle width (in)' },
				children: [ 'Axle (in)' ],
			},
			{
				type: 'span',
				props: { className: 'screen-reader-text' },
				children: [ ' Axle width (in)' ],
			},
		] );
		expect( axle ).not.toHaveProperty( 'render' );
		// The same words as its label: the words alone.
		expect( source!.header ).toBe( 'Source' );
		const render = source!.render as ( props: { item: Row } ) => Element;
		expect(
			render( { item: { source: 'See https://www.example.com/a.' } } )
		).toEqual( {
			type: 'span',
			props: {},
			children: [
				'See ',
				{
					type: 'a',
					props: {
						href: 'https://www.example.com/a',
						title: 'https://www.example.com/a',
					},
					children: [ 'example.com' ],
				},
				'.',
			],
		} );
		expect( render( { item: {} } ) ).toEqual( {
			type: 'span',
			props: {},
			children: [],
		} );
	} );

	// The 1.14.0 rotation read's ROT-A-601: DataViews draws a table's heading as a menu button, named by what the
	// heading holds. The short words were hidden from a screen reader and the full name read in their place, so a
	// button that shows "Wheel (mm)" was named "Largest wheel without risers (mm)" (WCAG 2.5.3, label in name). Its
	// name now starts with the words shown, and the full name follows.
	it( "names a short heading by the words it shows, then the column's full name", () => {
		const named = ( node: unknown ): string => {
			if ( 'string' === typeof node ) {
				return node;
			}
			const element = node as Element;
			if ( true === element.props[ 'aria-hidden' ] ) {
				return '';
			}
			return element.children.map( named ).join( '' );
		};
		const sizes: ListDescription = {
			...rule,
			columns: [
				{
					id: 'wheel',
					name: '[wheel]',
					label: 'Largest wheel without risers (mm)',
					type: 'text',
					value: '',
				},
			],
			headed: { wheel: 'Wheel (mm)' },
		};
		const [ wheel ] = control( sizes, [ { wheel: '56' } ] ).views().fields;
		expect( named( wheel!.header ) ).toBe(
			'Wheel (mm) Largest wheel without risers (mm)'
		);
	} );

	it( 'keeps the view the user changes', () => {
		const list = control( rule, two );
		const view = { ...list.views().view, page: 2 };
		list.views().onChangeView( view );
		list.render();
		expect( list.views().view ).toBe( view );
	} );

	// The M15 walkthrough's #3 (D-792): a chart's nine columns at 390 pixels.
	it( "shows the columns the list names at a phone's width, and keeps a change with every column", () => {
		const listeners: Array< () => void > = [];
		const query = {
			matches: true,
			addEventListener: ( _: string, listener: () => void ) =>
				listeners.push( listener ),
			removeEventListener: vi.fn(),
		};
		vi.stubGlobal(
			'matchMedia',
			vi.fn( () => query )
		);
		const wide = control( rule, two ).views().view.fields;
		const list = control(
			{ ...rule, narrow: { title: wide[ 0 ]!, columns: [] } },
			two
		);
		expect( list.views().view ).toMatchObject( {
			titleField: wide[ 0 ],
			fields: [],
		} );
		list.views().onChangeView( { ...list.views().view, page: 2 } );
		query.matches = false;
		listeners.forEach( ( listener ) => listener() );
		list.render();
		expect( list.views().view ).toEqual(
			expect.objectContaining( { page: 2, fields: wide } )
		);
		expect( list.views().view ).not.toHaveProperty( 'titleField' );
	} );

	it( 'gives each row a key of its own, which follows it', () => {
		const list = control( rule, two );
		const keys = list.items().map( list.views().getItemId );
		expect( keys ).toEqual( [ 'rules-0', 'rules-1' ] );
		expect( list.items()[ 0 ] ).toEqual( {
			name: 'First',
			on: true,
			'#': 'rules-0',
		} );
		list.act( 'move-down', 0 );
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-1',
			'rules-0',
		] );
	} );

	it( 'reads no rows as none, and keys a row it was not told of by its place', () => {
		const none = control( rule, [], { data: {} } );
		expect( none.items() ).toEqual( [] );
		expect( none.views().paginationInfo.totalItems ).toBe( 0 );
		const list = control( rule, two );
		// DataForm's data grown under the control, which keyed only the rows it began with.
		list.feed( [ ...two, { name: 'Third', on: true } ] );
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-0',
			'rules-1',
			'rules-row-2',
		] );
	} );
} );
