/**
 * The sizing chart's own history entry (#425): "I don't know" makes one, at the step's address with the chart open, a
 * size asked inside the chart makes none, and the chart closed by Escape or its Close goes Back from it, so one Back
 * after the chart is closed leaves the step, as after any other view.
 */
import { describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import type { State } from '../../assets/src/builder/shape';
import { START, actions, answer, link, route, settle } from './support/store';
import {
	forgetSizing,
	sizingActions,
	sizingCallbacks,
} from '../../assets/src/builder/sizing';

const STEP = window.location.origin + '/?page_id=25&cbuild%5Bstep%5D=deck';
const OPEN = STEP + '&cbuild%5B_fit%5D=open';

/**
 * The deck step's view as the route answers it: the width asked, the chart open or not, its address the step's.
 *
 * @param open Whether the chart is open.
 */
function deck( open: boolean ): unknown {
	return {
		...START,
		url: STEP,
		step: {
			...START.step,
			shelf: {
				width: {
					asking: true,
					guide: {
						open,
						ask: { shown: true, url: OPEN },
						close: { text: 'Close', url: open ? STEP : '' },
						help: { said: { text: '' } },
					},
				},
			},
		},
	};
}

/**
 * Press a link, as the shopper does.
 *
 * @param href Where it goes.
 */
async function follow( href: string ): Promise< void > {
	link( href );
	actions.follow(
		new MouseEvent( 'click', { cancelable: true, button: 0 } )
	);
	await settle();
}

describe( 'the sizing chart’s entry (#425)', () => {
	it( 'is made by I don’t know at the chart’s own address, and a size asked in it makes none', async () => {
		window.history.replaceState( null, '', STEP );
		const entries = window.history.length;
		route.reply = () => answer( deck( true ) );
		await follow( OPEN );
		expect( window.location.href ).toBe( OPEN );
		expect( window.history.length ).toBe( entries + 1 );
		await follow( STEP + '&cbuild%5B_fit%5D=shoe-2' );
		expect( window.location.href ).toBe( OPEN );
		expect( window.history.length, 'a size asked' ).toBe( entries + 1 );
	} );

	it( 'is left by Back when the chart is closed, asking nothing', async () => {
		window.history.replaceState( null, '', STEP );
		route.reply = () => answer( deck( true ) );
		await follow( OPEN );
		const back = vi
			.spyOn( window.history, 'back' )
			.mockImplementation( () => undefined );
		const dialog = document.createElement( 'dialog' );
		setElement( dialog );
		dialog.showModal = () => undefined;
		dialog.close = () => undefined;
		Object.defineProperty( dialog, 'matches', { value: () => false } );
		sizingCallbacks.sizing();
		sizingActions.sizingClosed();
		forgetSizing();
		expect( back ).toHaveBeenCalledOnce();
		await settle();
		expect( window.location.href, 'no entry pushed' ).toBe( OPEN );
	} );

	it( 'has its Close close the chart, as Escape does, asking nothing', async () => {
		document.body.innerHTML =
			'<dialog open><a class="cbuild-width__close" href="/?page_id=25">Close</a></dialog>';
		const dialog = document.querySelector( 'dialog' )!;
		// jsdom has no dialog's close: it shuts it and says so, as a browser does.
		dialog.close = () => {
			dialog.open = false;
			dialog.dispatchEvent( new Event( 'close' ) );
		};
		const closed = vi.fn();
		dialog.addEventListener( 'close', closed );
		setElement( dialog.querySelector( 'a' ) );
		const event = new MouseEvent( 'click', {
			cancelable: true,
			button: 0,
		} );
		actions.follow( event );
		expect( event.defaultPrevented ).toBe( true );
		expect( dialog.open ).toBe( false );
		expect( closed ).toHaveBeenCalledOnce();
		await settle();
		expect( window.location.href ).toBe(
			window.location.origin + '/?page_id=25'
		);
	} );

	// WordPress 7.2 reloads the page at a Back or Forward to an entry whose state has no session of its own.
	it( 'carries what the page’s first entry held, and is known by its own mark', async () => {
		window.history.replaceState( { wpInteractivityId: 'w1' }, '', STEP );
		vi.resetModules();
		const fresh = await import( '../../assets/src/builder/sizing-entry' );
		const held = await import( '../../assets/src/builder/store-state' );
		held.hold( { view: deck( true ) } as State );
		fresh.enter( STEP, true );
		expect( window.location.href ).toBe( OPEN );
		expect( window.history.state ).toEqual( {
			wpInteractivityId: 'w1',
			cbuildChart: true,
		} );
		expect( fresh.onChart() ).toBe( true );
		window.history.replaceState( { cbuildChart: 'another' }, '', OPEN );
		expect( fresh.onChart(), 'another mark' ).toBe( false );
		fresh.enter( STEP, true );
		expect( window.history.state, 'kept as it was' ).toEqual( {
			cbuildChart: 'another',
		} );
	} );

	it( 'takes an address that writes a field’s brackets escaped for the one shown, and makes no entry of it', async () => {
		window.history.replaceState(
			null,
			'',
			STEP.replace( 'step%5D', 'step]' ).replace( '%5Bstep', '[step' )
		);
		const entries = window.history.length;
		route.reply = () => answer( { ...START, url: STEP } );
		await follow( STEP );
		expect( window.history.length ).toBe( entries );
		expect( window.location.href ).toBe( STEP );
	} );

	// The 1.15.0 audit's A-1: a lone % is no escape, and decodeURI throws on it, so the move drew but never moved the
	// address, nor any move after it.
	it( 'moves from an address that holds a lone %, and moves again after', async () => {
		window.history.replaceState( null, '', STEP + '&utm=50%off' );
		const entries = window.history.length;
		route.reply = () => answer( { ...START, url: STEP } );
		await follow( STEP );
		expect( window.location.href ).toBe( STEP );
		expect( window.history.length ).toBe( entries + 1 );
		route.reply = () => answer( { ...START, url: OPEN } );
		await follow( OPEN );
		expect( window.location.href, 'the move after' ).toBe( OPEN );
		expect( window.history.length ).toBe( entries + 2 );
	} );

	// A-1's other side: two addresses that each hold one are compared as written, so a move between them is an entry.
	it( 'moves between two addresses that each hold a lone %', async () => {
		window.history.replaceState( null, '', STEP + '&utm=50%off' );
		const entries = window.history.length;
		route.reply = () => answer( { ...START, url: OPEN + '&utm=50%off' } );
		await follow( OPEN + '&utm=50%off' );
		expect( window.location.href ).toBe( OPEN + '&utm=50%off' );
		expect( window.history.length ).toBe( entries + 1 );
	} );
} );
