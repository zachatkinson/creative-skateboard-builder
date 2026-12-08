/**
 * The admin kit's list (list.ts, D-578, D-608, D-640): what its control gives DataViews and DataForm, and what each
 * action, Done, Cancel and Undo do to the rows it hands to DataForm's `onChange`. The control runs in the editor's
 * double (tests/js/support/editor.ts), whose elements are plain objects, so what it draws is read without React; the
 * browser tests draw the real DataViews (admin-kit.spec.ts).
 */
import { DataForm, DataViews } from '@wordpress/dataviews';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	type Data,
	type KitWords,
	type ListDescription,
	type Row,
} from '../../assets/src/admin/form/describe';
import { listEdit } from '../../assets/src/admin/form/list';
import { mount, type Element } from './support/editor';

const words: KitWords = {
	actions: 'Actions for %s',
	edit: 'Edit',
	remove: 'Remove',
	moveUp: 'Move up',
	moveDown: 'Move down',
	moveUpNamed: 'Move up %s',
	moveDownNamed: 'Move down %s',
	removed: 'Row removed.',
	undo: 'Undo',
	cancel: 'Cancel',
	done: 'Done',
};

const rule: ListDescription = {
	id: 'rules',
	name: 'cbuild[rules]',
	label: 'Rules',
	type: 'rows',
	value: '',
	columns: [
		{
			id: 'name',
			name: 'name',
			label: 'Name',
			type: 'text',
			value: '',
			rules: { required: true },
		},
		{
			id: 'on',
			name: 'on',
			label: 'On',
			type: 'boolean',
			value: '',
		},
	],
	rows: [],
	max: 3,
	ordered: true,
	words: {
		add: 'Add a rule',
		edit: 'Edit the rule',
		empty: 'No rules yet.',
		full: 'Three rules at most.',
	},
};

type EditProps = {
	data: Data;
	onChange: ( edits: Partial< Data > ) => void;
	validity?: { custom?: { message?: string } };
};

type Action = {
	id: string;
	label: string | ( ( items: Row[] ) => string );
	isEligible?: ( item: Row ) => boolean;
	callback: ( items: Row[] ) => void;
	isPrimary?: boolean;
	icon?: { props: { 'data-icon'?: string } };
};

/**
 * Every element in a tree, depth first.
 *
 * @param node A node of the tree.
 */
function* walk( node: unknown ): Generator< Element > {
	if ( null === node || 'object' !== typeof node ) {
		return;
	}
	if ( Array.isArray( node ) ) {
		for ( const one of node ) {
			yield* walk( one );
		}
		return;
	}
	const element = node as Element;
	yield element;
	for ( const child of element.children ) {
		yield* walk( child );
	}
}

/**
 * The control, run as DataForm runs it, with each change it sends kept and fed back as DataForm would.
 *
 * @param list The list.
 * @param rows The rows it starts with.
 * @param more More of what DataForm gives it.
 */
function control(
	list: ListDescription,
	rows: Row[],
	more: Partial< EditProps > = {}
) {
	const sent: Row[][] = [];
	const props: EditProps = {
		data: { [ list.id ]: rows },
		onChange: ( edits ) => {
			const next = edits[ list.id ] as Row[];
			sent.push( next );
			props.data = { ...props.data, [ list.id ]: next };
		},
		...more,
	};
	const Control = listEdit( list, words ) as unknown as (
		props: EditProps
	) => Element;
	const run = mount( Control, props );
	let tree = run.render();
	const all = () => Array.from( walk( tree ) );
	const one = ( pick: ( element: Element ) => boolean ) => all().find( pick );
	const views = () =>
		one( ( element ) => element.type === DataViews )!.props as {
			view: { fields: string[]; perPage: number; page: number };
			onChangeView: ( view: unknown ) => void;
			fields: Array< Record< string, unknown > >;
			data: Row[];
			getItemId: ( item: Row ) => string;
			actions: Action[];
			search: boolean;
			paginationInfo: { totalItems: number; totalPages: number };
			defaultLayouts: unknown;
			empty: Element;
		};
	const items = () => views().data;
	const action = ( id: string ) =>
		views().actions.find( ( each ) => each.id === id );
	const button = ( label: string ) =>
		one(
			( element ) =>
				element.type === 'Button' && element.children[ 0 ] === label
		);
	const modal = () => one( ( element ) => element.type === 'Modal' );
	const form = () =>
		one( ( element ) => element.type === DataForm )?.props as
			| {
					data: Row;
					fields: unknown;
					form: unknown;
					validity: unknown;
					onChange: ( edits: Partial< Row > ) => void;
			  }
			| undefined;
	const clash = () =>
		one(
			( element ) => element.props.className === 'cbuild-form__list-clash'
		);
	const submit = () => {
		const event = { preventDefault: vi.fn() };
		(
			one( ( element ) => element.type === 'form' )!.props.onSubmit as (
				event: unknown
			) => void
		 )( event );
		return event;
	};
	return {
		sent,
		get tree() {
			return tree;
		},
		render: () => {
			tree = run.render();
			return tree;
		},
		feed: ( next: Row[] ) => {
			props.data = { ...props.data, [ list.id ]: next };
			tree = run.render();
		},
		all,
		one,
		views,
		items,
		action,
		button,
		modal,
		form,
		clash,
		submit,
		act: ( id: string, at: number ) => {
			action( id )!.callback( [ items()[ at ]! ] );
			tree = run.render();
		},
		click: ( label: string ) => {
			( button( label )!.props.onClick as () => void )();
			tree = run.render();
		},
		edit: ( edits: Partial< Row > ) => {
			form()!.onChange( edits );
			tree = run.render();
		},
		done: () => {
			const event = submit();
			tree = run.render();
			return event;
		},
	};
}

let frames: FrameRequestCallback[];

beforeEach( () => {
	frames = [];
	vi.stubGlobal(
		'requestAnimationFrame',
		( callback: FrameRequestCallback ) => frames.push( callback )
	);
} );

afterEach( () => {
	vi.unstubAllGlobals();
} );

/** Runs the frames asked for, and any they ask for. */
function frame(): void {
	frames.splice( 0 ).forEach( ( callback ) => callback( 0 ) );
}

const two: Row[] = [
	{ name: 'First', on: true },
	{ name: 'Second', on: false },
];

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
				props: { 'aria-hidden': true, title: 'Axle width (in)' },
				children: [ 'Axle (in)' ],
			},
			{
				type: 'span',
				props: { className: 'screen-reader-text' },
				children: [ 'Axle width (in)' ],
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

describe( "a row's menu", () => {
	it( "holds Edit, Move up, Move down and Remove, in that order, in the kit's words", () => {
		const list = control( rule, two );
		expect(
			list
				.views()
				.actions.map( ( action ) => [ action.id, action.label ] )
		).toEqual( [
			[ 'edit', 'Edit' ],
			[ 'move-up', 'Move up' ],
			[ 'move-down', 'Move down' ],
			[ 'remove', 'Remove' ],
		] );
	} );

	it( 'holds no moves where the order does not matter', () => {
		const list = control( { ...rule, ordered: false }, two );
		expect( list.views().actions.map( ( action ) => action.id ) ).toEqual( [
			'edit',
			'remove',
		] );
	} );

	it( 'holds only the moves for a fixed set, which has no Add', () => {
		const list = control( { ...rule, fixed: true }, two );
		expect( list.views().actions.map( ( action ) => action.id ) ).toEqual( [
			'move-up',
			'move-down',
		] );
		expect( list.button( 'Add a rule' ) ).toBeUndefined();
		expect(
			list.one(
				( element ) =>
					element.props.className === 'cbuild-form__list-add'
			)
		).toBeUndefined();
	} );

	// The admin styling research's Should 2 (M16's review, S12): a fixed set's moves are its row's own buttons, each an
	// arrow, where a list that is edited too keeps them in its menu.
	it( "shows a fixed set's moves on its row as arrows, and keeps an edited list's in its menu", () => {
		const fixed = control( { ...rule, fixed: true }, two ).views().actions;
		expect(
			fixed.map( ( action ) => [
				action.id,
				action.isPrimary,
				action.icon?.props[ 'data-icon' ],
			] )
		).toEqual( [
			[ 'move-up', true, 'arrow-up' ],
			[ 'move-down', true, 'arrow-down' ],
		] );
		// The arrows WordPress's icons draw, whole, as table-view.ts's pencil is held (D-1000).
		const svg = ( d: string, which: string ) => ( {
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
				'data-icon': which,
			},
			children: [ { type: 'path', props: { d }, children: [] } ],
		} );
		expect( fixed.map( ( action ) => action.icon ) ).toEqual( [
			svg( 'M12 20L12 5M17 10L12 5L7 10', 'arrow-up' ),
			svg( 'M12 4V19M7 14L12 19L17 14', 'arrow-down' ),
		] );
		const edited = control( rule, two ).views().actions;
		expect( edited.map( ( action ) => action.isPrimary ?? false ) ).toEqual(
			[ false, false, false, false ]
		);
	} );

	// The M17 review's S9-7: a fixed set's arrows stand in a column, one pair a row, so each names its row, as the Slots'
	// do; a "$" in a row's words is put in as it is (S6-7). An edited list's sit in a menu already named by its row.
	it( "names a fixed set's arrows by their row, and leaves an edited list's menu words as they are", () => {
		const rows = [ ...two, { name: 'Cost $& more', on: false } ];
		const list = control( { ...rule, fixed: true }, rows );
		const named = ( action: Action, item: Row ) =>
			'string' === typeof action.label
				? action.label
				: action.label( [ item ] );
		expect(
			list
				.items()
				.map( ( item ) =>
					list
						.views()
						.actions.map( ( action ) => named( action, item ) )
				)
		).toEqual( [
			[ 'Move up First', 'Move down First' ],
			[ 'Move up Second', 'Move down Second' ],
			[ 'Move up Cost $& more', 'Move down Cost $& more' ],
		] );
		const edited = control( rule, rows ).views().actions;
		expect( edited.map( ( action ) => action.label ) ).toEqual( [
			'Edit',
			'Move up',
			'Move down',
			'Remove',
		] );
	} );

	it( 'moves up any row but the first, and down any but the last', () => {
		const three = [ ...two, { name: 'Third', on: false } ];
		const list = control( rule, three );
		const up = list.action( 'move-up' )!.isEligible!;
		const down = list.action( 'move-down' )!.isEligible!;
		expect( list.items().map( up ) ).toEqual( [ false, true, true ] );
		expect( list.items().map( down ) ).toEqual( [ true, true, false ] );
	} );

	it( 'moves a row up and down, and sends the whole list each time', () => {
		const list = control( rule, two );
		list.act( 'move-up', 1 );
		expect( list.sent ).toEqual( [ [ two[ 1 ], two[ 0 ] ] ] );
		list.act( 'move-down', 0 );
		expect( list.sent[ 1 ] ).toEqual( two );
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-0',
			'rules-1',
		] );
	} );

	it( "says where a moved row now is, in the list's own words from the server, as the Slots do (#203)", () => {
		const speak = vi.fn();
		vi.stubGlobal( 'wp', { a11y: { speak } } );
		const three = [ ...two, { name: 'Third', on: false } ];
		const list = control(
			{ ...rule, moved: '%1$s is now rule %2$d of %3$d.' },
			three
		);
		list.act( 'move-up', 1 );
		expect( speak ).toHaveBeenLastCalledWith(
			'Second is now rule 1 of 3.'
		);
		list.act( 'move-down', 1 );
		expect( speak ).toHaveBeenLastCalledWith( 'First is now rule 3 of 3.' );
		expect( speak ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'names a moved row by the words its first column shows, a choice by its label', () => {
		const speak = vi.fn();
		vi.stubGlobal( 'wp', { a11y: { speak } } );
		const sources: ListDescription = {
			...rule,
			fixed: true,
			moved: '%1$s is now source %2$d of %3$d.',
			columns: [
				{
					id: 'source',
					name: '[source]',
					label: 'Source',
					type: 'text',
					value: '',
					control: 'select',
					elements: [
						{ value: 'own', label: "The part's own field" },
						{ value: 'chart', label: "The maker's chart" },
					],
				},
			],
		};
		const list = control( sources, [
			{ source: 'chart' },
			{ source: 'own' },
			{ source: 'gone' },
		] );
		list.act( 'move-up', 1 );
		expect( speak ).toHaveBeenLastCalledWith(
			"The part's own field is now source 1 of 3."
		);
		// A value no choice names is said as it is.
		list.act( 'move-up', 2 );
		expect( speak ).toHaveBeenLastCalledWith(
			'gone is now source 2 of 3.'
		);
	} );

	it( 'says nothing where the list has no words for a move, or the page cannot speak', () => {
		const speak = vi.fn();
		vi.stubGlobal( 'wp', { a11y: { speak } } );
		control( rule, two ).act( 'move-up', 1 );
		expect( speak ).not.toHaveBeenCalled();
		vi.stubGlobal( 'wp', undefined );
		const list = control( { ...rule, moved: '%1$s is now %2$d.' }, two );
		list.act( 'move-up', 1 );
		expect( list.sent ).toEqual( [ [ two[ 1 ], two[ 0 ] ] ] );
		vi.stubGlobal( 'wp', { a11y: {} } );
		list.act( 'move-down', 0 );
		expect( list.sent[ 1 ] ).toEqual( two );
		vi.stubGlobal( 'wp', {} );
		list.act( 'move-up', 1 );
		expect( list.sent[ 2 ] ).toEqual( [ two[ 1 ], two[ 0 ] ] );
	} );

	/** What has focus. */
	const focused = () => document.body.ownerDocument.activeElement;

	/**
	 * A fixed set's arrows for each row, as DataViews draws them, in the list's group, the pressed one focused.
	 *
	 * @param rows    The rows' names.
	 * @param pressed The pressed arrow's name.
	 */
	function arrows( rows: string[], pressed: string ) {
		const group = document.createElement( 'div' );
		group.className = 'cbuild-form__list';
		for ( const row of rows ) {
			for ( const move of [ 'Move up', 'Move down' ] ) {
				// Named by its words, as DataViews draws a row's own action (a compact button), not by aria-label: the
				// first form of this double named it by aria-label, and the fix passed here but not in the browser.
				const arrow = document.createElement( 'button' );
				arrow.textContent = `${ move } ${ row }`;
				group.append( arrow );
			}
		}
		document.body.replaceChildren( group );
		const named = ( name: string ) =>
			[ ...group.querySelectorAll< HTMLButtonElement >( 'button' ) ].find(
				( button ) => name === button.textContent
			)!;
		named( pressed ).focus();
		return named;
	}

	// ALL-F2-2 (D-2416; WCAG 2.4.3): a row moved to either end of a fixed set loses the arrow that moved it, and focus
	// fell to the page's body.
	it( "gives focus to a fixed set's other arrow two frames after a move takes its row to either end", () => {
		const fixed = { ...rule, fixed: true, max: 4 };
		// Four rows, so the place a move takes a row to is told from the one it leaves.
		const four = [
			...two,
			{ name: 'Third', on: false },
			{ name: 'Fourth', on: false },
		];
		const up = arrows(
			[ 'First', 'Second', 'Third', 'Fourth' ],
			'Move up Second'
		);
		const list = control( fixed, four );
		list.act( 'move-up', 1 );
		// DataViews draws the row again with no Move up.
		up( 'Move up Second' ).remove();
		frame();
		expect( focused() ).toBe( document.body );
		frame();
		expect( focused() ).toBe( up( 'Move down Second' ) );

		const down = arrows(
			[ 'Second', 'First', 'Third', 'Fourth' ],
			'Move down Third'
		);
		list.act( 'move-down', 2 );
		down( 'Move down Third' ).remove();
		frame();
		frame();
		expect( focused() ).toBe( down( 'Move up Third' ) );
	} );

	it( 'leaves focus where it is after a move to a middle place, a move in a menu, or where focus stayed', () => {
		const three = [ ...two, { name: 'Third', on: false } ];
		const named = arrows( [ 'First', 'Second', 'Third' ], 'Move up Third' );
		control( { ...rule, fixed: true }, three ).act( 'move-up', 2 );
		named( 'Move up Third' ).remove();
		frame();
		frame();
		expect( focused(), 'a middle place keeps both arrows' ).toBe(
			document.body
		);

		const menu = arrows( [ 'First', 'Second' ], 'Move up Second' );
		control( rule, two ).act( 'move-up', 1 );
		menu( 'Move up Second' ).remove();
		frame();
		frame();
		expect( focused(), "an edited list's moves are in its menu" ).toBe(
			document.body
		);

		const kept = arrows( [ 'First', 'Second' ], 'Move up Second' );
		control( { ...rule, fixed: true }, two ).act( 'move-up', 1 );
		kept( 'Move down First' ).focus();
		frame();
		frame();
		expect( focused(), 'focus moved on by then' ).toBe(
			kept( 'Move down First' )
		);

		// The row gone too by then, as a list drawn again from the server's answer would be: nothing to focus.
		const gone = arrows( [ 'First', 'Second' ], 'Move up Second' );
		control( { ...rule, fixed: true }, two ).act( 'move-up', 1 );
		gone( 'Move up Second' ).remove();
		gone( 'Move down Second' ).remove();
		frame();
		frame();
		expect( focused(), 'its other arrow gone too' ).toBe( document.body );

		// Pressed where focus is in no list, as a test's own call: nothing is asked of a frame.
		document.body.replaceChildren();
		control( { ...rule, fixed: true }, two ).act( 'move-up', 1 );
		expect( frames, 'outside a list' ).toEqual( [] );
	} );

	it( 'removes a row, says so with an Undo that puts it back where it was, and its key with it', () => {
		const three = [ ...two, { name: 'Third', on: false } ];
		const list = control( rule, three );
		list.act( 'remove', 1 );
		expect( list.sent ).toEqual( [ [ three[ 0 ], three[ 2 ] ] ] );
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-0',
			'rules-2',
		] );
		const bar = list.one(
			( element ) => element.props.className === 'cbuild-form__snackbar'
		)!;
		expect( bar.type ).toBe( 'div' );
		const snackbar = bar.children[ 0 ] as Element;
		expect( snackbar.type ).toBe( 'Snackbar' );
		expect( snackbar.props.explicitDismiss ).toBe( true );
		expect( snackbar.children ).toEqual( [ 'Row removed.' ] );
		const [ undo ] = snackbar.props.actions as Array< {
			label: string;
			onClick: () => void;
		} >;
		expect( undo!.label ).toBe( 'Undo' );
		undo!.onClick();
		list.render();
		expect( list.sent[ 1 ] ).toEqual( three );
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-0',
			'rules-1',
			'rules-2',
		] );
		// The list changed again, so the Undo is gone.
		expect(
			list.one( ( element ) => element.type === 'Snackbar' )
		).toBeUndefined();
	} );

	it( 'keeps the Undo until it is closed', () => {
		const list = control( rule, two );
		list.act( 'remove', 0 );
		const snackbar = list.one(
			( element ) => element.type === 'Snackbar'
		)!;
		( snackbar.props.onRemove as () => void )();
		list.render();
		expect(
			list.one( ( element ) => element.type === 'Snackbar' )
		).toBeUndefined();
		expect( list.sent ).toHaveLength( 1 );
	} );

	it( 'takes the Undo away when the list changes again', () => {
		const list = control( rule, [ ...two, { name: 'Third', on: true } ] );
		list.act( 'remove', 0 );
		expect(
			list.one( ( element ) => element.type === 'Snackbar' )
		).toBeDefined();
		list.act( 'move-down', 0 );
		expect(
			list.one( ( element ) => element.type === 'Snackbar' )
		).toBeUndefined();
	} );

	it( 'gives focus to Add two frames after a removal and after its Undo, once the menu has closed', () => {
		const list = control( rule, two );
		const focus = vi.fn();
		const add = list.button( 'Add a rule' )!;
		( add.props.ref as { current: unknown } ).current = { focus };
		list.act( 'remove', 0 );
		expect( frames ).toHaveLength( 1 );
		frame();
		expect( focus ).not.toHaveBeenCalled();
		frame();
		expect( focus ).toHaveBeenCalledTimes( 1 );
		const snackbar = list.one(
			( element ) => element.type === 'Snackbar'
		)!;
		(
			snackbar.props.actions as Array< { onClick: () => void } >
		 )[ 0 ]!.onClick();
		frame();
		frame();
		expect( focus ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'asks nothing of Add where it has gone by the frame', () => {
		const list = control( rule, two );
		list.act( 'remove', 0 );
		expect( () => {
			frame();
			frame();
		} ).not.toThrow();
	} );
} );

describe( 'Add and the modal', () => {
	it( 'opens on a blank row, each column empty, a box unticked', () => {
		const list = control( rule, two );
		expect( list.modal() ).toBeUndefined();
		list.click( 'Add a rule' );
		expect( list.modal()!.props.title ).toBe( 'Add a rule' );
		expect( list.form()!.data ).toEqual( { name: '', on: false } );
	} );

	it( "is the list's own small form, Enter being Done, with Cancel", () => {
		const list = control( rule, two );
		list.click( 'Add a rule' );
		const form = list.one( ( element ) => element.type === 'form' )!;
		expect( form.props.className ).toBe( 'cbuild-form__list-modal' );
		const buttons = list.one(
			( element ) =>
				element.props.className === 'cbuild-form__list-buttons'
		)!;
		expect( buttons.type ).toBe( 'div' );
		expect(
			buttons.children.map( ( one ) => [
				( one as Element ).props.variant,
				( one as Element ).props.type,
				( one as Element ).children,
			] )
		).toEqual( [
			[ 'tertiary', undefined, [ 'Cancel' ] ],
			[ 'primary', 'submit', [ 'Done' ] ],
		] );
		expect( list.form()!.form ).toEqual( {
			layout: { type: 'regular' },
			fields: [ 'name', 'on' ],
		} );
	} );

	it( 'adds the row at the end with a key of its own', () => {
		const list = control( rule, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'Third' } );
		expect( list.form()!.data ).toEqual( { name: 'Third', on: false } );
		list.edit( { on: true } );
		const event = list.done();
		expect( event.preventDefault ).toHaveBeenCalled();
		expect( list.sent ).toEqual( [
			[ ...two, { name: 'Third', on: true } ],
		] );
		expect( list.modal() ).toBeUndefined();
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-0',
			'rules-1',
			'rules-2',
		] );
	} );

	it( 'is turned off at the limit, and says why', () => {
		const list = control( rule, [ ...two, { name: 'Third', on: true } ] );
		const add = list.button( 'Add a rule' )!;
		expect( add.props.disabled ).toBe( true );
		expect( add.props.accessibleWhenDisabled ).toBe( true );
		expect( add.props.variant ).toBe( 'secondary' );
		expect( add.props[ 'aria-describedby' ] ).toBe( 'rules-full' );
		const full = list.one(
			( element ) => element.props.id === 'rules-full'
		)!;
		expect( full.type ).toBe( 'p' );
		expect( full.children ).toEqual( [ 'Three rules at most.' ] );
	} );

	it( 'is on under the limit, with nothing said', () => {
		const list = control( rule, two );
		const add = list.button( 'Add a rule' )!;
		expect( add.props.disabled ).toBe( false );
		expect( add.props[ 'aria-describedby' ] ).toBeUndefined();
		expect(
			list.one( ( element ) => element.props.id === 'rules-full' )
		).toBeUndefined();
		const box = list.one(
			( element ) => element.props.className === 'cbuild-form__list-add'
		)!;
		expect( box.type ).toBe( 'div' );
		expect( box.children[ 1 ] ).toBe( false );
	} );

	it( "edits a row in place, the modal titled for an edit, and keeps every row's key", () => {
		const list = control( rule, two );
		list.act( 'edit', 1 );
		expect( list.modal()!.props.title ).toBe( 'Edit the rule' );
		expect( list.form()!.data ).toEqual( two[ 1 ] );
		list.edit( { name: 'Changed' } );
		list.done();
		expect( list.sent ).toEqual( [
			[ two[ 0 ], { name: 'Changed', on: false } ],
		] );
		expect( list.modal() ).toBeUndefined();
		expect( list.items().map( list.views().getItemId ) ).toEqual( [
			'rules-0',
			'rules-1',
		] );
	} );

	it( 'leaves the rows as they were on Cancel, and on closing the modal', () => {
		const list = control( rule, two );
		list.act( 'edit', 0 );
		list.edit( { name: 'Changed' } );
		list.click( 'Cancel' );
		expect( list.modal() ).toBeUndefined();
		list.act( 'edit', 0 );
		( list.modal()!.props.onRequestClose as () => void )();
		list.render();
		expect( list.modal() ).toBeUndefined();
		expect( list.sent ).toEqual( [] );
	} );

	it( 'empties a column shown by another on Done once it is not shown', () => {
		const shown: ListDescription = {
			...rule,
			columns: [
				...rule.columns,
				{
					id: 'why',
					name: 'why',
					label: 'Why',
					type: 'text',
					value: '',
					visibleWhen: { on: [ 'true' ] },
				},
			],
		};
		const list = control( shown, [] );
		list.click( 'Add a rule' );
		list.edit( { name: 'One', why: 'Because' } );
		list.done();
		expect( list.sent ).toEqual( [
			[ { name: 'One', on: false, why: '' } ],
		] );
	} );
} );

describe( 'rows kept apart', () => {
	const apart: ListDescription = {
		...rule,
		distinct: { columns: [ 'name' ], message: 'Two rules share a name.' },
	};

	it( "refuses a row whose kept-apart columns are another row's, and says why", () => {
		const list = control( apart, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'First' } );
		list.done();
		expect( list.sent ).toEqual( [] );
		expect( list.modal() ).toBeDefined();
		const clash = list.clash()!;
		expect( clash.type ).toBe( 'p' );
		expect( clash.props.role ).toBe( 'alert' );
		expect( clash.children ).toEqual( [ 'Two rules share a name.' ] );
		// ALL-F2-3 (D-2423): tied to the first kept-apart column's control too, as a range's message is to its first
		// end, so a screen reader hears it on the field to change.
		expect( list.form()!.validity ).toEqual( {
			name: {
				custom: { type: 'invalid', message: 'Two rules share a name.' },
			},
		} );
		list.edit( { name: 'Third' } );
		expect( list.form()!.validity ).toBeUndefined();
	} );

	it( 'takes the message away on the next edit, and on Done once the row is its own', () => {
		const list = control( apart, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'First' } );
		list.done();
		list.edit( { name: 'Third' } );
		expect( list.clash() ).toBeUndefined();
		list.edit( { name: 'First' } );
		list.done();
		expect( list.clash() ).toBeDefined();
		// Closing the modal takes the message with it, so the next opening starts clean.
		list.click( 'Cancel' );
		list.click( 'Add a rule' );
		expect( list.clash() ).toBeUndefined();
		list.edit( { name: 'First' } );
		list.done();
		( list.modal()!.props.onRequestClose as () => void )();
		list.render();
		list.click( 'Add a rule' );
		expect( list.clash() ).toBeUndefined();
	} );

	it( 'lets a row being edited keep its own values', () => {
		const list = control( apart, two );
		list.act( 'edit', 0 );
		list.edit( { on: false } );
		list.done();
		expect( list.sent ).toEqual( [
			[ { name: 'First', on: false }, two[ 1 ] ],
		] );
	} );

	it( 'keeps no rows apart where the list names none', () => {
		const list = control( rule, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'First' } );
		list.done();
		expect( list.sent ).toHaveLength( 1 );
		expect( list.clash() ).toBeUndefined();
	} );

	it( 'keeps no rows apart where they share nothing in the columns named', () => {
		const list = control( apart, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'Third' } );
		list.done();
		expect( list.sent ).toHaveLength( 1 );
	} );

	it( 'leaves no message behind a Done that went through, for the next row added', () => {
		const list = control( apart, two );
		list.click( 'Add a rule' );
		list.edit( { name: 'First' } );
		list.done();
		expect( list.clash() ).toBeDefined();
		// The row it clashed with goes, from its menu, with the modal still open.
		list.act( 'remove', 0 );
		list.done();
		expect( list.sent[ 1 ] ).toEqual( [
			two[ 1 ],
			{ name: 'First', on: false },
		] );
		list.click( 'Add a rule' );
		expect( list.clash() ).toBeUndefined();
	} );
} );

describe( 'a range', () => {
	const range: ListDescription = {
		...rule,
		columns: [
			{
				id: 'name',
				name: 'name',
				label: 'Name',
				type: 'text',
				value: '',
			},
			{
				id: 'from',
				name: 'from',
				label: 'From',
				type: 'text',
				value: '',
			},
			{ id: 'to', name: 'to', label: 'To', type: 'text', value: '' },
		],
		range: {
			id: 'span',
			label: 'Width',
			from: 'from',
			to: 'to',
			message: 'The first end is over the second.',
			words: { both: '%1$s to %2$s', from: 'From %s', to: 'Up to %s' },
			separator: '.',
		},
	};

	it( 'is one column of the table, saying both ends, and one field of the modal', () => {
		const list = control( range, [ { name: 'A', from: '7.5', to: '8' } ] );
		const span = list
			.views()
			.fields.find( ( field ) => 'span' === field.id )!;
		expect( span ).toMatchObject( {
			id: 'span',
			label: 'Width',
			type: 'text',
			enableSorting: false,
			enableHiding: false,
			filterBy: false,
		} );
		expect(
			( span.getValue as ( args: { item: Row } ) => string )( {
				item: list.items()[ 0 ]!,
			} )
		).toBe( '7.5 to 8' );
		expect( list.views().view.fields ).toEqual( [ 'name', 'span' ] );
	} );

	it( 'holds its first control invalid with its message while it runs backwards, and Done refuses it', () => {
		const list = control( range, [] );
		list.click( 'Add a rule' );
		expect( list.form()!.validity ).toBeUndefined();
		list.edit( { name: 'A', from: '9', to: '8' } );
		expect( list.form()!.validity ).toEqual( {
			span: {
				children: {
					from: {
						custom: {
							type: 'invalid',
							message: 'The first end is over the second.',
						},
					},
				},
			},
		} );
		list.done();
		expect( list.sent ).toEqual( [] );
		expect( list.clash()!.children ).toEqual( [
			'The first end is over the second.',
		] );
		list.edit( { to: '10' } );
		expect( list.form()!.validity ).toBeUndefined();
		list.done();
		expect( list.sent ).toEqual( [
			[ { name: 'A', from: '9', to: '10' } ],
		] );
	} );

	it( 'is no column and no check where the list has none', () => {
		const list = control( rule, two );
		expect( list.views().fields.map( ( field ) => field.id ) ).toEqual( [
			'name',
			'on',
		] );
		list.click( 'Add a rule' );
		expect( list.form()!.validity ).toBeUndefined();
	} );
} );
