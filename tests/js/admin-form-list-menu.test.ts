/**
 * The admin kit's list (list.ts, D-578, D-608, D-640): a row's menu, and what each action does to the rows it hands to DataForm's `onChange`.
 */

import { describe, expect, it, vi } from 'vitest';
import {
	type ListDescription,
	type Row,
} from '../../assets/src/admin/form/describe';
import { type Element } from './support/editor';
import {
	Action,
	control,
	frame,
	frames,
	rule,
	stubFrames,
	two,
} from './support/admin-form-list';

stubFrames();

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
