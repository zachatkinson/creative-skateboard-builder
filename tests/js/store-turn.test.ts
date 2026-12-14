/**
 * The builder's store (D-148), private and locked.
 * Turning the board over (#46, F27).
 */
import { beforeEach, describe, expect, it } from 'vitest';
import { setElement } from './support/interactivity';
import {
	START,
	actions,
	answer,
	defined,
	form,
	route,
	settle,
	state,
} from './support/store';

// Issue #46, settled on 17 November 2026: "The flip is a button by the board ... with aria-pressed"; "The phone bar's
// board shows the same side". The server says which side a step opens on (`picture.turned`); from 1.2.0 the store keeps
// the shopper's own turn until the step changes (F27, #127).
describe( 'turning the board over', () => {
	interface Picture {
		turnable: boolean;
		turned: boolean;
	}

	function view(
		slot: string,
		picture: Picture | undefined
	): Record< string, unknown > {
		return {
			...START,
			url: window.location.origin + '/?' + slot,
			step: { slot },
			...( picture ? { picture } : {} ),
		};
	}

	function shown(): Picture {
		return ( state.view as { picture: Picture } ).picture;
	}

	async function go( next: Record< string, unknown > ): Promise< void > {
		const { form: sheet, next: button } = form();
		setElement( sheet );
		route.reply = () => answer( next );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: button, cancelable: true } )
		);
		await settle();
	}

	beforeEach( () => {
		state.turning = false;
	} );

	it( 'offers the button once the script runs, and not before', () => {
		document.body.innerHTML = '<div class="cbuild"></div>';
		state.canTurn = false;
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		expect( state.canTurn ).toBe( true );
	} );

	it( 'shows the top on the grip step and the underside after it, as the server says, while the shopper has not chosen', async () => {
		state.view = view( 'hardware', { turnable: true, turned: false } );
		await go( view( 'grip', { turnable: true, turned: true } ) );
		expect( shown().turned ).toBe( true );
		expect( state.turning, 'the turn is seen' ).toBe( true );
		await go( view( 'review', { turnable: true, turned: false } ) );
		expect( shown().turned ).toBe( false );
	} );

	// Cowork's review of 1.1.0, F27 (#127): "A turn the shopper makes lasts until they change step". Pressed on the
	// wheels, the trucks step showed the top.
	it( "turns the board with the button for the step, and opens the next step on the server's side", async () => {
		state.view = view( 'wheels', { turnable: true, turned: false } );
		actions.over();
		expect( shown().turned, 'pressed: the top' ).toBe( true );
		expect( state.turning ).toBe( true );
		await go( view( 'trucks', { turnable: true, turned: false } ) );
		expect(
			shown().turned,
			'the trucks step opens underneath, the turn on the wheels over'
		).toBe( false );
		expect( state.turning, 'the board turns back' ).toBe( true );
		await go( view( 'hardware', { turnable: true, turned: true } ) );
		expect( shown().turned ).toBe( true );

		actions.under();
		expect( shown().turned, 'pressed again: the underside' ).toBe( false );
		await go( view( 'grip', { turnable: true, turned: true } ) );
		expect( shown().turned, 'the grip step opens on the top' ).toBe( true );
		await go( view( 'review', { turnable: true, turned: false } ) );
		expect( shown().turned ).toBe( false );
	} );

	it( 'keeps the turn while the step stays, as a pick on it is answered, and forgets it on the change panel', async () => {
		state.view = view( 'wheels', { turnable: true, turned: false } );
		actions.over();
		await go( view( 'wheels', { turnable: true, turned: false } ) );
		expect( shown().turned, 'a pick on the same step' ).toBe( true );
		expect( state.turning ).toBe( false );
		await go( {
			...view( 'wheels', { turnable: true, turned: false } ),
			isChanges: true,
		} );
		expect( shown().turned, 'the change panel is a step of its own' ).toBe(
			false
		);
	} );

	it( 'shows the underside where a chosen top cannot be drawn, and the top again once it can, on the same step', async () => {
		state.view = view( 'deck', { turnable: true, turned: false } );
		actions.over();
		await go( view( 'deck', { turnable: false, turned: false } ) );
		expect( shown().turned, 'a deck with no layer image has no top' ).toBe(
			false
		);
		await go( view( 'deck', { turnable: true, turned: false } ) );
		expect( shown().turned ).toBe( true );
	} );

	it( 'does nothing where there is no top, and leaves a view with no picture as it came', async () => {
		state.view = view( 'deck', { turnable: false, turned: false } );
		actions.over();
		expect( shown().turned ).toBe( false );
		expect( state.turning ).toBe( false );

		state.view = view( 'deck', undefined );
		actions.over();
		const plain = view( 'trucks', undefined );
		await go( plain );
		expect( state.view ).toEqual( plain );
	} );

	it( 'turns nothing as a board comes into the picture or leaves it', async () => {
		state.view = view( 'deck', undefined );
		const drawn = view( 'trucks', { turnable: true, turned: true } );
		await go( drawn );
		expect( state.view ).toEqual( drawn );
		expect( state.turning ).toBe( false );

		const plain = view( 'wheels', undefined );
		await go( plain );
		expect( state.view ).toEqual( plain );
		expect( state.turning ).toBe( false );
	} );

	// Cowork's review of 1.1.0, F28 (#128): "a two-option control, Underside and Top"; the side shown is pressed.
	it( 'turns nothing when the side already shown is pressed', () => {
		state.view = view( 'wheels', { turnable: true, turned: false } );
		actions.under();
		expect( shown().turned ).toBe( false );
		expect( state.turning, 'the underside is shown already' ).toBe( false );
		actions.over();
		state.turning = false;
		actions.over();
		expect( shown().turned ).toBe( true );
		expect( state.turning, 'the top is shown already' ).toBe( false );
		actions.under();
		expect( shown().turned ).toBe( false );
		expect( state.turning ).toBe( true );
	} );

	it( 'moves nothing when a new view shows the side already shown, so a board shown again later is not turned', async () => {
		state.view = view( 'deck', { turnable: true, turned: false } );
		actions.over();
		expect( state.turning ).toBe( true );
		await go( view( 'deck', { turnable: true, turned: false } ) );
		expect( shown().turned ).toBe( true );
		expect( state.turning, 'the turn is over' ).toBe( false );
	} );
} );
