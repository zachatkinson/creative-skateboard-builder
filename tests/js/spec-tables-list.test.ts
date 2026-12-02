/**
 * The list of makers' charts on the admin kit (D-641): the description the server prints beside its table, Delete
 * sending the server's own form with the chart's ID, and Add a chart moving to the maker's name.
 */
import { DataViews } from '@wordpress/dataviews';
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
	chartsOf,
	mountChartLists,
	mountCharts,
	remove,
	toName,
	type Chart,
} from '../../assets/src/admin/spec-tables-list';
import { mount, roots, type Element } from './support/editor';

const chart: Chart = {
	id: 42,
	name: 'Independent',
	sizes: 11,
	parts: 12,
	read_on: '2026-11-10',
	url: '/wp-admin/admin.php?page=cbuild&table=42',
	delete: '/wp-admin/admin.php?page=cbuild&table=42&delete=1',
	question: 'Delete the chart Independent?',
	lose: '12 parts name this chart and will lose its figures.',
};

function list( json: string ): HTMLElement {
	document.body.innerHTML = `<div class="cbuild-charts"><script type="application/json" class="cbuild-charts__description">${ json }</script><div class="cbuild-charts__server"></div><form class="cbuild-charts__delete" hidden><input type="hidden" name="_wpnonce" value="abc"><input type="hidden" name="cbuild_action" value="delete"><input type="hidden" name="cbuild_table" value=""></form></div>`;
	return document.querySelector( '.cbuild-charts' ) as HTMLElement;
}

afterEach( () => {
	document.body.innerHTML = '';
	roots.splice( 0 );
	vi.unstubAllGlobals();
	vi.restoreAllMocks();
} );

describe( 'the list of charts', () => {
	it( 'reads the description the server printed beside its table', () => {
		const words = { maker: 'Maker' };
		expect(
			chartsOf( list( JSON.stringify( { charts: [ chart ], words } ) ) )
		).toEqual( { charts: [ chart ], words } );
	} );

	it( "leaves the server's table as it is where the description can't be read", () => {
		expect( () => chartsOf( list( '{not json' ) ) ).toThrow(
			/^The list of charts has no description the script can read\.$/
		);
	} );

	it( "sends the server's own delete form for the chart, with its nonce", () => {
		const form = list( '{}' ).querySelector( 'form' ) as HTMLFormElement;
		const submit = vi.fn();
		remove( form, chart, submit );
		expect( submit ).toHaveBeenCalledWith( form );
		expect( new FormData( form ).get( 'cbuild_table' ) ).toBe( '42' );
		expect( new FormData( form ).get( '_wpnonce' ) ).toBe( 'abc' );
	} );

	it( 'sends nothing from a form with no place for the chart', () => {
		document.body.innerHTML = '<form></form>';
		const submit = vi.fn();
		remove(
			document.querySelector( 'form' ) as HTMLFormElement,
			chart,
			submit
		);
		expect( submit ).not.toHaveBeenCalled();
	} );

	it( "moves to the maker's name in DataForm where the kit is mounted", async () => {
		document.body.innerHTML = `<div class="cbuild-form"><script type="application/json" class="cbuild-form__description">${ JSON.stringify(
			{
				id: 'cbuild-chart',
				fields: [
					{
						id: 'name',
						name: 'cbuild_name',
						label: 'Maker',
						type: 'text',
						value: '',
					},
				],
				cards: [],
				errors: {},
			}
		) }</script><div class="cbuild-form__app"><label for="dataform-name">Maker</label><input id="dataform-name"></div><div class="cbuild-form__server"><input id="cbuild-name" name="cbuild_name"></div></div>`;
		const control = document.getElementById( 'dataform-name' )!;
		// jsdom draws nothing, so it has no scrollIntoView of its own.
		const scroll = vi.fn();
		control.scrollIntoView = scroll;
		await toName();
		expect( document.body.ownerDocument.activeElement?.id ).toBe(
			'dataform-name'
		);
		// reach() focuses without scrolling, so the name is brought into view where it is below the fold (S9-13).
		expect( scroll ).toHaveBeenCalledWith( { block: 'center' } );
	} );

	// D-1021: with the header's button stood in front of the form, the form is hidden, and Add a chart opens its modal.
	it( "opens the header's modal where its button stands in front of the form", async () => {
		document.body.innerHTML =
			'<div class="cbuild-header"><span class="cbuild-header__add"><button type="button">Add chart</button></span></div><input id="cbuild-name" name="cbuild_name">';
		const button = document.querySelector( 'button' )!;
		const click = vi.spyOn( button, 'click' );
		await toName();
		expect( click ).toHaveBeenCalledTimes( 1 );
		expect( button.ownerDocument.activeElement?.id ).not.toBe(
			'cbuild-name'
		);
	} );

	it( "moves to the maker's name, the server's own where the kit is not mounted", async () => {
		document.body.innerHTML =
			'<button>Add a chart</button><input id="cbuild-name" name="cbuild_name">';
		await toName();
		const name = document.getElementById( 'cbuild-name' ) as HTMLElement;
		expect( name.ownerDocument.activeElement ).toBe( name );
		document.body.innerHTML = '';
		await expect( toName() ).resolves.toBeUndefined();
	} );
} );

const words = {
	maker: 'Maker',
	sizes: 'Sizes',
	parts: 'Parts using it',
	partsShort: 'Parts',
	readOn: 'Read on',
	edit: 'Edit',
	actions: 'Actions for %s',
	delete: 'Delete',
	gone: 'It cannot be brought back.',
	confirm: 'Delete the chart',
	keep: 'Keep it',
	empty: "A chart holds a maker's sizes.",
	add: 'Add a chart',
};

type Action = {
	id: string;
	label: string;
	callback?: ( charts: Chart[] ) => void;
	modalHeader?: ( charts: Chart[] ) => string;
	RenderModal?: ( props: {
		items: Chart[];
		closeModal?: () => void;
	} ) => Element;
};

type ListProps = {
	view: { fields: string[]; perPage: number; page: number; type: string };
	onChangeView: ( view: unknown ) => void;
	fields: Array< {
		id: string;
		label: string;
		type: string;
		enableSorting: boolean;
		enableHiding: boolean;
		filterBy: boolean;
		getValue?: ( args: { item: Chart } ) => unknown;
		render?: ( args: { item: Chart } ) => Element;
		header?: unknown;
	} >;
	isItemClickable: ( chart: Chart ) => boolean;
	renderItemLink: (
		props: { item: Chart } & Record< string, unknown >
	) => Element;
	data: Chart[];
	getItemId: ( chart: Chart ) => string;
	actions: Action[];
	search: boolean;
	paginationInfo: { totalItems: number; totalPages: number };
	defaultLayouts: unknown;
	empty: Element;
};

/**
 * The list mounted with charts, and its component run as React would.
 *
 * @param charts The charts.
 */
function mounted( charts: Chart[] ) {
	const kit = list( JSON.stringify( { charts, words } ) );
	const giveBack = mountCharts( kit );
	const root = roots[ roots.length - 1 ]!;
	const element = root.rendered[ 0 ] as Element;
	const run = mount( element.type as () => Element, {} );
	let tree = run.render();
	return {
		kit,
		root,
		giveBack,
		get tree() {
			return tree;
		},
		props: () => tree.props as unknown as ListProps,
		render: () => {
			tree = run.render();
		},
	};
}

describe( "the list's table", () => {
	it( "is drawn before the server's table, which it hides until it gives the page back", () => {
		const shown = mounted( [ chart ] );
		const app = shown.kit.firstElementChild?.nextElementSibling;
		// The kit's tables share one class their rules are written under (the 1.6.0 audit's S6-14).
		expect( app?.className ).toBe( 'cbuild-charts__app cbuild-views' );
		expect( app?.nextElementSibling?.className ).toBe(
			'cbuild-charts__server'
		);
		expect( shown.root.where ).toBe( app );
		const server = shown.kit.querySelector< HTMLElement >(
			'.cbuild-charts__server'
		)!;
		expect( server.hidden ).toBe( true );
		shown.giveBack();
		expect( shown.root.unmounted ).toBe( true );
		expect( shown.kit.querySelector( '.cbuild-charts__app' ) ).toBeNull();
		expect( server.hidden ).toBe( false );
	} );

	// M15's audit (D-801): each row's menu is named by its chart, as DataViews draws the rows, until the page is given back.
	it( "names each row's menu by its chart until it gives the page back", async () => {
		const shown = mounted( [ chart ] );
		const app = shown.kit.querySelector< HTMLElement >(
			'.cbuild-charts__app'
		)!;
		const row = ( name: string ) =>
			`<table><tbody><tr><td>${ name }</td><td><button class="dataviews-all-actions-button" aria-label="Actions"></button></td></tr></tbody></table>`;
		app.innerHTML = row( 'Independent' );
		await Promise.resolve();
		expect(
			app.querySelector( 'button' )?.getAttribute( 'aria-label' )
		).toBe( 'Actions for Independent' );
		shown.giveBack();
		app.innerHTML = row( 'Thunder' );
		await Promise.resolve();
		expect(
			app.querySelector( 'button' )?.getAttribute( 'aria-label' )
		).toBe( 'Actions' );
	} );

	it( 'refuses a list with no table or delete form of its own', () => {
		document.body.innerHTML = `<div class="cbuild-charts"><script type="application/json" class="cbuild-charts__description">{"charts":[],"words":{}}</script><div class="cbuild-charts__server"></div></div>`;
		const kit = document.querySelector< HTMLElement >( '.cbuild-charts' )!;
		expect( () => mountCharts( kit ) ).toThrow(
			'The list of charts has no table or form of its own.'
		);
		kit.querySelector( '.cbuild-charts__server' )!.remove();
		kit.insertAdjacentHTML(
			'beforeend',
			'<form class="cbuild-charts__delete"></form>'
		);
		expect( () => mountCharts( kit ) ).toThrow( 'no table or form' );
		expect( kit.querySelector( '.cbuild-charts__app' ) ).toBeNull();
	} );

	it( 'shows Maker as the title, and Sizes, Parts using it and Read on, none sorted, hidden or filtered, every chart on one page', () => {
		const other = { ...chart, id: 7, name: 'Thunder' };
		const shown = mounted( [ chart, other ] );
		expect( shown.tree.type ).toBe( DataViews );
		const props = shown.props();
		expect(
			props.fields.map( ( field ) => [
				field.id,
				field.label,
				field.type,
				field.enableSorting,
				field.enableHiding,
				field.filterBy,
			] )
		).toEqual( [
			[ 'maker', 'Maker', 'text', false, false, false ],
			[ 'sizes', 'Sizes', 'integer', false, false, false ],
			[ 'parts', 'Parts using it', 'integer', false, false, false ],
			[ 'read_on', 'Read on', 'date', false, false, false ],
		] );
		expect( props.fields[ 0 ]!.getValue!( { item: chart } ) ).toBe(
			'Independent'
		);
		// The maker is drawn by DataViews' own link to its chart, bold as core's titles are (D-1000).
		expect( props.fields[ 0 ]!.render ).toBeUndefined();
		expect( props.isItemClickable( chart ) ).toBe( true );
		const link = props.renderItemLink( {
			item: chart,
			className: 'dataviews-title-field',
		} );
		expect( link.type ).toBe( 'a' );
		expect( link.props ).toEqual( {
			className: 'dataviews-title-field',
			href: chart.url,
		} );
		// Parts using it is headed Parts, its whole name kept for a screen reader.
		expect( props.fields[ 1 ]!.header ).toBeUndefined();
		const header = props.fields[ 2 ]!.header as Element;
		expect( header.children ).toEqual( [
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
		expect( props.view ).toEqual( {
			type: 'table',
			fields: [ 'sizes', 'parts', 'read_on' ],
			titleField: 'maker',
			page: 1,
			perPage: 2,
			layout: {},
		} );
		expect( props.data ).toEqual( [ chart, other ] );
		expect( props.getItemId( other ) ).toBe( '7' );
		expect( props.search ).toBe( false );
		expect( props.paginationInfo ).toEqual( {
			totalItems: 2,
			totalPages: 1,
		} );
		expect( props.defaultLayouts ).toEqual( { table: {} } );
		expect( shown.tree.children ).toHaveLength( 1 );
		expect( ( shown.tree.children[ 0 ] as Element ).type ).toBe(
			DataViews.Layout
		);
	} );

	it( 'keeps the view the user changes', () => {
		const shown = mounted( [ chart ] );
		const view = { ...shown.props().view, page: 2 };
		shown.props().onChangeView( view );
		shown.render();
		expect( shown.props().view ).toBe( view );
	} );

	// The M15 walkthrough's #3 (D-792): at 390 pixels the four columns cut the headings, "SIZ".
	it( "shows the maker with its sizes and parts at a phone's width, and keeps a change with every column", () => {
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
		const shown = mounted( [ chart ] );
		expect( shown.props().view ).toMatchObject( {
			titleField: 'maker',
			fields: [ 'sizes', 'parts' ],
		} );
		expect( shown.props().view ).not.toHaveProperty( 'descriptionField' );
		shown.props().onChangeView( { ...shown.props().view, page: 2 } );
		shown.render();
		expect( shown.props().view ).toMatchObject( {
			page: 2,
			titleField: 'maker',
			fields: [ 'sizes', 'parts' ],
		} );
		// Turned to a wider screen: every column, at the page the change kept.
		query.matches = false;
		listeners.forEach( ( listener ) => listener() );
		shown.render();
		expect( shown.props().view ).toMatchObject( {
			page: 2,
			titleField: 'maker',
			fields: [ 'sizes', 'parts', 'read_on' ],
		} );
	} );

	it( 'says what a chart is for with none, and moves to the name on Add a chart', async () => {
		const shown = mounted( [] );
		expect( shown.props().view.perPage ).toBe( 1 );
		const empty = shown.props().empty;
		expect( empty.type ).toBe( 'div' );
		expect( empty.props.className ).toBe( 'cbuild-charts__empty' );
		const [ lead, add ] = empty.children as Element[];
		expect( lead!.type ).toBe( 'p' );
		expect( lead!.children ).toEqual( [ words.empty ] );
		expect( add!.type ).toBe( 'Button' );
		expect( add!.props.variant ).toBe( 'secondary' );
		expect( add!.children ).toEqual( [ 'Add a chart' ] );
		document.body.insertAdjacentHTML(
			'beforeend',
			'<input id="cbuild-name" name="cbuild_name">'
		);
		( add!.props.onClick as () => void )();
		await vi.waitFor( () =>
			expect( document.body.ownerDocument.activeElement?.id ).toBe(
				'cbuild-name'
			)
		);
	} );

	it( 'opens a chart with Edit, and nothing with no chart', () => {
		const assign = vi.fn();
		vi.stubGlobal( 'location', { assign } );
		const [ edit ] = mounted( [ chart ] ).props().actions;
		expect( edit!.id ).toBe( 'edit' );
		expect( edit!.label ).toBe( 'Edit' );
		edit!.callback!( [ chart ] );
		expect( assign ).toHaveBeenCalledWith( chart.url );
		edit!.callback!( [] );
		expect( assign ).toHaveBeenCalledTimes( 1 );
	} );

	it( "asks before Delete, saying what the parts lose, and sends the server's form or keeps the chart", () => {
		const shown = mounted( [ chart ] );
		const del = shown.props().actions[ 1 ]!;
		expect( del.id ).toBe( 'delete' );
		expect( del.label ).toBe( 'Delete' );
		expect( del.modalHeader!( [ chart ] ) ).toBe( chart.question );
		expect( del.modalHeader!( [] ) ).toBe( '' );
		const closeModal = vi.fn();
		const ask = del.RenderModal!( { items: [ chart ], closeModal } );
		expect( ask.type ).toBe( 'div' );
		expect( ask.props.className ).toBe( 'cbuild-charts__ask' );
		const [ lose, gone, buttons ] = ask.children as Element[];
		expect( lose!.type ).toBe( 'p' );
		expect( lose!.children ).toEqual( [ chart.lose ] );
		expect( gone!.type ).toBe( 'p' );
		expect( gone!.children ).toEqual( [ words.gone ] );
		expect( buttons!.type ).toBe( 'div' );
		expect( buttons!.props.className ).toBe( 'cbuild-form__list-buttons' );
		const [ keep, confirm ] = buttons!.children as Element[];
		expect( keep!.props.variant ).toBe( 'tertiary' );
		expect( keep!.children ).toEqual( [ 'Keep it' ] );
		( keep!.props.onClick as () => void )();
		expect( closeModal ).toHaveBeenCalledTimes( 1 );
		expect( confirm!.props.variant ).toBe( 'primary' );
		expect( confirm!.props.isDestructive ).toBe( true );
		expect( confirm!.children ).toEqual( [ 'Delete the chart' ] );
		const form = shown.kit.querySelector< HTMLFormElement >(
			'.cbuild-charts__delete'
		)!;
		const submit = vi
			.spyOn( form, 'submit' )
			.mockImplementation( () => {} );
		( confirm!.props.onClick as () => void )();
		expect( submit ).toHaveBeenCalledTimes( 1 );
		expect( new FormData( form ).get( 'cbuild_table' ) ).toBe( '42' );
	} );

	it( 'sends nothing on a Delete asked of no chart, and keeps without a way to close', () => {
		const shown = mounted( [ chart ] );
		const ask = shown.props().actions[ 1 ]!.RenderModal!( { items: [] } );
		const [ lose, , buttons ] = ask.children as Element[];
		expect( lose!.children ).toEqual( [ undefined ] );
		const [ keep, confirm ] = buttons!.children as Element[];
		expect( () => ( keep!.props.onClick as () => void )() ).not.toThrow();
		const form = shown.kit.querySelector< HTMLFormElement >(
			'.cbuild-charts__delete'
		)!;
		const submit = vi
			.spyOn( form, 'submit' )
			.mockImplementation( () => {} );
		( confirm!.props.onClick as () => void )();
		expect( submit ).not.toHaveBeenCalled();
	} );

	it( 'is drawn for each list of charts inside a part of the page', () => {
		const one = `<div class="cbuild-charts"><script type="application/json" class="cbuild-charts__description">${ JSON.stringify(
			{ charts: [], words }
		) }</script><div class="cbuild-charts__server"></div><form class="cbuild-charts__delete"></form></div>`;
		document.body.innerHTML = `<section>${ one }${ one }</section>${ one }`;
		const inside = mountChartLists( document.querySelector( 'section' )! );
		expect( inside ).toHaveLength( 2 );
		expect(
			document.querySelectorAll( '.cbuild-charts__app' )
		).toHaveLength( 2 );
		inside.forEach( ( back ) => back() );
		const all = mountChartLists();
		expect( all ).toHaveLength( 3 );
	} );
} );
