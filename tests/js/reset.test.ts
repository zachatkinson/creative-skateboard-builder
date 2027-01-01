/**
 * TEST-3 (the 1.8.0 release audit, D-2023): `reset()` gives each test its own page, so it forgets what every module
 * holds of one. Ten modules kept state it left behind; each is dirtied here, then `reset()`, then read back as a page
 * that never had it.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setConfig, setElement, stores } from './support/interactivity';
import { NAME } from '../../assets/src/builder/name';
import '../../assets/src/builder/view';
import { reset } from '../../assets/src/builder/reset';
import { holdUndo, undoPress } from '../../assets/src/builder/press-undo';
import { folding, refolds } from '../../assets/src/builder/press-fold';
import { cartActions } from '../../assets/src/builder/cart-actions';
import { formActions } from '../../assets/src/builder/form-actions';
import { say } from '../../assets/src/builder/say';
import {
	crossingOver,
	cross,
	play,
	stopPlaying,
} from '../../assets/src/builder/motion';
import { count, landCount } from '../../assets/src/builder/count';
import { outline } from '../../assets/src/builder/board-moments';
import { lay } from '../../assets/src/builder/chips';
import { rooted } from '../../assets/src/builder/root';
import { hold, state } from '../../assets/src/builder/store-state';
import {
	sizingActions,
	sizingCallbacks,
} from '../../assets/src/builder/sizing';
import '../../assets/src/builder/early-press';
import type { Shown, State } from '../../assets/src/builder/shape';
import { arChanged, arDrawn, real } from '../../assets/src/builder/ar-view';
import * as arOpen from '../../assets/src/builder/ar-open';
import { phoneActions } from '../../assets/src/builder/phone-actions';
import { chunk } from '../../assets/src/builder/graphic-actions';
import { putBack } from './support/put-back';

vi.mock( '../../assets/src/builder/ar-open', async ( original ) => ( {
	...( await original<
		typeof import( '../../assets/src/builder/ar-open' )
	>() ),
	real: vi.fn( async () => undefined ),
	changed: vi.fn(),
} ) );

// What a test gives the document to find under the pointer is put back after it, passed or not (TJS-29).
beforeEach( () => {
	putBack( document, 'elementFromPoint' );
	putBack( document, 'elementsFromPoint' );
} );

const CURRENCY = {
	code: 'USD',
	symbol: '$',
	decimals: 2,
	decimal_separator: '.',
	thousand_separator: ',',
	format: '%1$s%2$s',
};

beforeEach( () => {
	vi.useFakeTimers();
	reset();
} );

afterEach( () => {
	vi.useRealTimers();
	vi.unstubAllGlobals();
	vi.restoreAllMocks();
	document.body.innerHTML = '';
	setElement( null );
	// What a test gave the document goes after it, passed or not (ALL-L4-1).
	delete ( document as { startViewTransition?: unknown } )
		.startViewTransition;
	delete ( document as { elementsFromPoint?: unknown } ).elementsFromPoint;
} );

describe( 'reset()', () => {
	// RR-J-7: the sizing chart's modal was left set, so a next page's close went back to "I don't know" and asked.
	it( 'forgets the sizing chart it opened as a modal', () => {
		const page = document.createElement( 'div' );
		page.innerHTML =
			'<span class="cbuild-width__ask"><a href="/">I don’t know</a></span>';
		document.body.append( page );
		const guide = {
			open: true,
			close: { text: 'Close', url: '/deck/' },
			help: { said: { text: '' } },
		};
		const shown = {
			view: { step: { shelf: { width: { asking: true, guide } } } },
		} as unknown as State;
		const kept = state;
		const chart = document.createElement( 'dialog' );
		let modal = false;
		Object.defineProperty( chart, 'matches', {
			value: ( selector: string ): boolean =>
				':modal' === selector && modal,
		} );
		chart.showModal = () => {
			chart.open = true;
			modal = true;
		};
		chart.close = () => {
			chart.open = false;
			modal = false;
		};
		chart.open = true;
		try {
			hold( shown );
			setElement( chart );
			sizingCallbacks.sizing();
			expect( modal ).toBe( true );
			// The page's own state while every module forgets.
			hold( kept );
			reset();
			hold( shown );
			rooted( page );
			setElement( chart );
			chart.close();
			sizingActions.sizingClosed();
			expect( page.ownerDocument.activeElement ).toBe( document.body );
			expect( guide.open, 'nothing asked' ).toBe( true );
		} finally {
			hold( kept );
		}
	} );

	it( 'forgets the undo a press held', () => {
		const undo = vi.fn();
		holdUndo( undo );
		reset();
		undoPress();
		expect( undo ).not.toHaveBeenCalled();
	} );

	it( 'forgets a width folded at its press', () => {
		const view = {
			step: {
				shelf: {
					width: {
						name: 'cbuild[width]',
						asking: true,
						chosen: '',
						options: [
							{ value: '8', text: '8″', pressed: 'false' },
						],
					},
				},
			},
		} as unknown as Shown;
		const button = document.createElement( 'button' );
		button.name = 'cbuild[width]';
		button.value = '8';
		folding( view, button )!();
		reset();
		const builder = document.createElement( 'div' );
		builder.innerHTML =
			'<details class="cbuild-width__pick" open><summary>8″</summary></details>';
		refolds( builder )();
		expect( builder.querySelector( 'details' )!.open ).toBe( false );
	} );

	it( 'forgets an add on its way, so the next is sent', async () => {
		const cart = window.location.origin + '/wp-json/wc/store/v1/cart';
		setConfig( NAME, { cart } );
		const asked: string[] = [];
		vi.stubGlobal( 'fetch', ( input: string ) => {
			asked.push( input );
			return new Promise( () => {} );
		} );
		document.body.innerHTML =
			'<form><input type="hidden" name="add-to-cart" value="7"></form>';
		setElement( document.querySelector( 'form' ) );
		void cartActions.add(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await Promise.resolve();
		reset();
		setElement( document.querySelector( 'form' ) );
		void cartActions.add(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await Promise.resolve();
		expect( asked ).toEqual( [ cart, cart ] );
	} );

	it( 'forgets the search waiting to be sent', () => {
		document.body.innerHTML = '<form><input name="cbuild[search]"></form>';
		const input = document.querySelector( 'input' )!;
		const timers = vi.getTimerCount();
		formActions.search( { target: input } as unknown as Event );
		expect( vi.getTimerCount() ).toBe( timers + 1 );
		reset();
		expect( vi.getTimerCount() ).toBe( timers );
	} );

	it( 'forgets the control a smart swap was pressed on', () => {
		const view = {
			status: 'Swapped.',
			title: '',
			isChanges: false,
			errors: { shown: false },
			step: { slot: 'deck' },
			swapped: { shown: false },
		} as unknown as Shown;
		const page = document.createElement( 'div' );
		page.innerHTML =
			'<button id="cbuild-swap-1">Swap</button><h2 class="cbuild__heading" tabindex="-1">Deck</h2>';
		document.body.append( page );
		say( state, view, 'replace', {}, view, {
			swap: 'cbuild-swap-1',
		} as never );
		reset();
		rooted( page );
		say( state, view, 'push', {}, view, 'undo' );
		vi.advanceTimersToNextFrame();
		expect( page.ownerDocument.activeElement ).toBe(
			page.querySelector( '.cbuild__heading' )
		);
	} );

	it( 'finishes the moments running and forgets the crossing', () => {
		const finish = vi.fn();
		const element = document.createElement( 'div' );
		element.animate = vi.fn( () => ( {
			id: '',
			finish,
			finished: new Promise( () => {} ),
		} ) ) as never;
		play( element, 'outline', [], false );
		const skipTransition = vi.fn();
		document.startViewTransition = vi.fn( () => ( {
			finished: new Promise( () => {} ),
			skipTransition,
		} ) ) as never;
		cross( () => {}, true, false );
		expect( crossingOver() ).toBe( true );
		reset();
		expect( finish ).toHaveBeenCalledOnce();
		expect( crossingOver() ).toBe( false );
		stopPlaying();
		expect( finish ).toHaveBeenCalledOnce();
	} );

	it( 'lands a count running and forgets it', () => {
		const shown: string[] = [];
		count(
			0,
			1000,
			'$10.00',
			CURRENCY,
			( text ) => shown.push( text ),
			false
		);
		reset();
		expect( shown.at( -1 ) ).toBe( '$10.00' );
		const landed = shown.length;
		landCount();
		expect( shown ).toHaveLength( landed );
	} );

	it( 'takes the calm outlines away', () => {
		const board = document.createElement( 'div' );
		const layer = document.createElement( 'img' );
		layer.animate = vi.fn() as never;
		board.append( layer );
		const timers = vi.getTimerCount();
		outline( board, [], [ { key: 'deck' } ], true );
		expect( layer.hasAttribute( 'data-outlined' ) ).toBe( true );
		reset();
		expect( layer.hasAttribute( 'data-outlined' ) ).toBe( false );
		expect( vi.getTimerCount() ).toBe( timers );
	} );

	it( 'forgets a row of chips waiting for its frame', () => {
		const laid = { shut: [ 'kept' ], laid: '' };
		lay( laid as never, document.createElement( 'div' ) );
		reset();
		vi.advanceTimersToNextFrame();
		expect( laid.shut ).toEqual( [ 'kept' ] );
	} );

	it( 'forgets the press noted early, so its release clicks nothing', () => {
		document.body.innerHTML =
			'<div class="cbuild"><button type="button">Next</button></div>';
		const button = document.querySelector( 'button' )!;
		const clicked = vi.fn();
		button.addEventListener( 'click', clicked );
		document.elementFromPoint = () => button;
		button.dispatchEvent(
			new MouseEvent( 'pointerdown', { bubbles: true, button: 0 } )
		);
		reset();
		const up = new MouseEvent( 'pointerup', { bubbles: true } );
		Object.defineProperty( up, 'pointerType', { value: 'mouse' } );
		button.dispatchEvent( up );
		vi.runAllTimers();
		expect( clicked ).not.toHaveBeenCalled();
	} );

	/**
	 * The store holds the view the server drew, as on every page, which init reads (#445, D-4278).
	 */
	const viewDrawn = () => {
		(
			stores.get( NAME )!.definition as {
				state: { view: unknown };
			}
		 ).state.view = { step: { slot: 'deck' } };
	};

	// ALL-L5-4 (the 1.11.0 release audit): init's listeners on the builder and its document stayed after reset(), so
	// each test heard every earlier test's builder, and two tests stopped the event short to step around them.
	it( 'forgets the listeners init put on the builder and its page', () => {
		document.body.innerHTML =
			'<div class="cbuild" data-picked="12"><button type="button">Next</button></div>';
		const builder = document.querySelector< HTMLElement >( '.cbuild' )!;
		setElement( builder );
		viewDrawn();
		Object.defineProperty( document, 'elementsFromPoint', {
			value: () => [],
			configurable: true,
		} );
		(
			stores.get( NAME )!.definition as {
				callbacks: { init: () => void };
			}
		 ).callbacks.init();
		reset();
		const settle = new Event( 'animationend', { bubbles: true } );
		Object.defineProperty( settle, 'animationName', {
			value: 'cbuild-settle',
		} );
		builder.dispatchEvent( settle );
		expect( builder.getAttribute( 'data-picked' ) ).toBe( '12' );
	} );

	// ALL-L5-4: init run again, on a builder drawn afresh, forgets the listeners it put on the one before.
	it( 'forgets the listeners an earlier init put on a builder no longer the page’s', () => {
		document.body.innerHTML =
			'<div class="cbuild" data-picked="12"></div><div class="cbuild" id="again"></div>';
		const [ first, again ] =
			document.querySelectorAll< HTMLElement >( '.cbuild' );
		Object.defineProperty( document, 'elementsFromPoint', {
			value: () => [],
			configurable: true,
		} );
		const { init } = (
			stores.get( NAME )!.definition as {
				callbacks: { init: () => void };
			}
		 ).callbacks;
		viewDrawn();
		setElement( first! );
		init();
		setElement( again! );
		init();
		const settle = new Event( 'animationend', { bubbles: true } );
		Object.defineProperty( settle, 'animationName', {
			value: 'cbuild-settle',
		} );
		first!.dispatchEvent( settle );
		expect( first!.getAttribute( 'data-picked' ) ).toBe( '12' );
	} );

	// FRT-609: AR's opening and the view the 3D view last drew, which keeps behind() true on a later page, the phone
	// bar's fit waiting for its frame, and the editor's chunk as loaded.
	it( "forgets AR's opening, the view drawn, the fit waiting and the editor's chunk", async () => {
		arDrawn( { step: { slot: 'deck' } } as unknown as State[ 'view' ] );
		await real( {} as State, {} as never, () => true, {} as never );
		const drawn = vi.mocked( arOpen.real ).mock.calls[ 0 ]![ 4 ];
		expect( drawn() ).not.toBeNull();
		const frame = vi.spyOn( window, 'requestAnimationFrame' );
		phoneActions.fit();
		const fitting = frame.mock.results[ 0 ]!.value as number;
		const cancelled = vi.spyOn( window, 'cancelAnimationFrame' );
		const first = chunk();
		reset();
		expect( drawn() ).toBeNull();
		arChanged();
		expect( arOpen.changed ).not.toHaveBeenCalled();
		expect( cancelled ).toHaveBeenCalledWith( fitting );
		const again = chunk();
		expect( again ).not.toBe( first );
		await Promise.allSettled( [ first, again ] );
	} );
} );
