/**
 * #80: a mouse press held while the builder's regions hydrate. Hydration takes the pressed control out of the page and
 * puts it back, and the browser drops the click; the store gives the control the click it lost, once.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import '../../assets/src/builder/view';
import { cross } from '../../assets/src/builder/motion';
import { putBack } from './support/put-back';

// What a test gives the document to find under the pointer is put back after it, passed or not (TJS-29).
beforeEach( () => {
	putBack( document, 'elementFromPoint' );
} );

/**
 * The element the pointer comes up over, as `document.elementFromPoint()` would find it.
 */
let over: Element | null = null;

/**
 * A press of the mouse on an element, its button coming up over `over`; the browser's click only where `clicked`.
 *
 * @param element         The element pressed.
 * @param options         How it is pressed.
 * @param options.type    The pointer's type.
 * @param options.button  The mouse button.
 * @param options.clicked Whether the browser's click reaches the element.
 * @param options.between What happens while the button is down.
 */
function press(
	element: Element,
	{
		type = 'mouse',
		button = 0,
		clicked = false,
		between = () => {},
	}: {
		type?: string;
		button?: number;
		clicked?: boolean;
		between?: () => void;
	} = {}
): void {
	element.dispatchEvent(
		new PointerEvent( 'pointerdown', {
			bubbles: true,
			pointerType: type,
			button,
		} )
	);
	between();
	element.dispatchEvent(
		new PointerEvent( 'pointerup', { bubbles: true, pointerType: type } )
	);
	if ( clicked ) {
		element.dispatchEvent( new MouseEvent( 'click', { bubbles: true } ) );
	}
	vi.runAllTimers();
}

describe( 'a press held while the builder hydrates', () => {
	let builder: HTMLElement;
	let button: HTMLButtonElement;
	let clicks: number;

	beforeEach( () => {
		vi.useFakeTimers();
		document.body.innerHTML =
			'<div class="cbuild"><div class="cbuild-width"><button type="button"><span>8.25″</span></button></div>' +
			'<input type="radio" id="deck" name="deck" value="1"><label for="deck">Hard Hat</label></div>' +
			'<button type="button" class="outside">Elsewhere</button>';
		builder = document.querySelector< HTMLElement >( '.cbuild' )!;
		button = builder.querySelector( 'button' )!;
		clicks = 0;
		button.addEventListener( 'click', () => clicks++ );
		over = button.querySelector( 'span' );
		document.elementFromPoint = () => over;
	} );

	afterEach( () => {
		vi.useRealTimers();
		document.body.innerHTML = '';
	} );

	it( 'clicks a control the browser dropped the click of, once the press comes up over it', () => {
		const parent = button.parentElement!;
		press( button.querySelector( 'span' )!, {
			// Hydration takes it out of the page and puts it back.
			between: () => {
				button.remove();
				parent.append( button );
			},
		} );
		expect( clicks ).toBe( 1 );
	} );

	it( 'leaves a press whose click arrived alone', () => {
		press( button, { clicked: true } );
		expect( clicks ).toBe( 1 );
	} );

	it( 'clicks nothing when the press comes up over something else', () => {
		over = builder.querySelector( 'label' );
		press( button );
		expect( clicks ).toBe( 0 );
		over = null;
		press( button );
		expect( clicks ).toBe( 0 );
	} );

	it( 'clicks nothing for a finger, a pen or another mouse button', () => {
		press( button, { type: 'touch' } );
		press( button, { type: 'pen' } );
		press( button, { button: 2 } );
		expect( clicks ).toBe( 0 );
	} );

	it( 'clicks nothing outside the builder, nor a control gone from the page', () => {
		const outside = document.querySelector< HTMLElement >( '.outside' )!;
		let elsewhere = 0;
		outside.addEventListener( 'click', () => elsewhere++ );
		over = outside;
		press( outside );
		expect( elsewhere ).toBe( 0 );
		over = button;
		press( button, { between: () => button.remove() } );
		expect( clicks ).toBe( 0 );
	} );

	it( "clicks a card's radio, which the press lands on beside its label", () => {
		const radio = builder.querySelector< HTMLInputElement >( 'input' )!;
		over = radio;
		press( radio );
		expect( radio.checked ).toBe( true );
	} );

	it( 'sees the press before a control that keeps its events to itself', () => {
		const parent = button.parentElement!;
		for ( const type of [ 'pointerdown', 'pointerup', 'click' ] ) {
			button.addEventListener( type, ( event ) =>
				event.stopPropagation()
			);
		}
		press( button, {
			between: () => {
				button.remove();
				parent.append( button );
			},
		} );
		expect( clicks ).toBe( 1 );
		press( button, { clicked: true } );
		expect( clicks ).toBe( 2 );
	} );

	/**
	 * #251: a press that stays put while a pick's answer moves the control from under it. The pointer goes down on the
	 * control at (100, 200) and comes up over `over`, `drift` pixels across and `fall` down from there, with the
	 * control's box moved between the two; the browser sends the click to an ancestor, so not to the control.
	 *
	 * @param options       How it is pressed.
	 * @param options.drift How far right of where it went down the pointer comes up.
	 * @param options.fall  How far below where it went down the pointer comes up.
	 * @param options.shift How far down the page moves the control while the button is down.
	 * @param options.side  How far right the page moves the control while the button is down.
	 */
	function moved( {
		drift = 0,
		fall = 0,
		shift = 60,
		side = 0,
	}: {
		drift?: number;
		fall?: number;
		shift?: number;
		side?: number;
	} = {} ): void {
		let top = 180;
		let left = 80;
		button.getBoundingClientRect = () => new DOMRect( left, top, 120, 40 );
		button.dispatchEvent(
			new PointerEvent( 'pointerdown', {
				bubbles: true,
				pointerType: 'mouse',
				button: 0,
				clientX: 100,
				clientY: 200,
			} )
		);
		top += shift;
		left += side;
		button.dispatchEvent(
			new PointerEvent( 'pointerup', {
				bubbles: true,
				pointerType: 'mouse',
				clientX: 100 + drift,
				clientY: 200 + fall,
			} )
		);
		vi.runAllTimers();
	}

	it( 'clicks a control the page moved from under a press that stayed where it went down (#251)', () => {
		// The step grew shorter under the press: the pointer comes up over the builder's box, not over Next.
		over = builder;
		moved();
		expect( clicks ).toBe( 1 );
		moved( { shift: -1 } );
		expect( clicks, 'a move of one pixel up counts' ).toBe( 2 );
		moved( { shift: 0, side: 1 } );
		expect( clicks, 'a move of one pixel across counts' ).toBe( 3 );
		moved( { shift: 0, side: -1 } );
		expect( clicks, 'either way' ).toBe( 4 );
		moved( { drift: 4 } );
		expect( clicks, 'a hand moves a few pixels as it presses' ).toBe( 5 );
		moved( { drift: -4, fall: 4 } );
		expect( clicks, 'either way' ).toBe( 6 );
		moved( { fall: -4 } );
		expect( clicks, 'up or down' ).toBe( 7 );
	} );

	it( 'clicks nothing for a press dragged off its control, nor for a control that stayed put (#251)', () => {
		over = builder;
		moved( { drift: 5 } );
		expect( clicks, 'dragged off as the control moved' ).toBe( 0 );
		moved( { drift: -5 } );
		expect( clicks, 'either way' ).toBe( 0 );
		moved( { fall: 5 } );
		moved( { fall: -5 } );
		expect( clicks, 'up or down' ).toBe( 0 );
		moved( { shift: 0 } );
		expect( clicks, 'the control stayed put' ).toBe( 0 );
		moved( { shift: 0.5, side: 0.5 } );
		expect( clicks, 'less than a pixel is no move' ).toBe( 0 );
	} );

	it( 'gives a moved control no second click when its own click reached it (#251)', () => {
		over = builder;
		let top = 180;
		button.getBoundingClientRect = () => new DOMRect( 80, top, 120, 40 );
		const at = { bubbles: true, pointerType: 'mouse', clientX: 100 };
		button.dispatchEvent(
			new PointerEvent( 'pointerdown', { ...at, clientY: 200 } )
		);
		top = 240;
		button.dispatchEvent(
			new PointerEvent( 'pointerup', { ...at, clientY: 200 } )
		);
		button.dispatchEvent( new MouseEvent( 'click', { bubbles: true } ) );
		vi.runAllTimers();
		expect( clicks ).toBe( 1 );
	} );

	it( 'forgets a press once it has come up', () => {
		press( button, { clicked: true } );
		// A click with no press before it, as a keyboard's.
		button.dispatchEvent(
			new PointerEvent( 'pointerup', {
				bubbles: true,
				pointerType: 'mouse',
			} )
		);
		vi.runAllTimers();
		expect( clicks ).toBe( 1 );
	} );
} );

/**
 * #178: a press while a step crosses over. For the view transition's life the browser hit-tests its pictures, so the
 * press lands on the page's root, and its click on the ancestor the press and its release share. The press ends the
 * crossing; its control is the one it comes up over, a finger's as a mouse's.
 */
describe( 'a press while a step crosses over', () => {
	let back: HTMLAnchorElement;
	let clicks: number;
	let skipped: number;

	/**
	 * Starts a crossing, as the store does at a step's move.
	 */
	function crossing(): void {
		cross( () => {}, true, false );
	}

	/**
	 * A press on the page's root, as the browser sends it over a crossing, coming up over `over`.
	 *
	 * @param options        How it is pressed.
	 * @param options.type   The pointer's type.
	 * @param options.button The mouse button.
	 * @param options.reach  Where the browser's click goes: the page's root, the control, or nowhere.
	 */
	function overCrossing( {
		type = 'mouse',
		button = 0,
		reach = 'root',
	}: {
		type?: string;
		button?: number;
		reach?: 'root' | 'control' | 'none';
	} = {} ): void {
		const root = document.documentElement;
		root.dispatchEvent(
			new PointerEvent( 'pointerdown', {
				bubbles: true,
				pointerType: type,
				button,
			} )
		);
		root.dispatchEvent(
			new PointerEvent( 'pointerup', {
				bubbles: true,
				pointerType: type,
			} )
		);
		if ( 'none' !== reach ) {
			( 'root' === reach ? root : back ).dispatchEvent(
				new MouseEvent( 'click', { bubbles: true } )
			);
		}
		vi.runAllTimers();
	}

	beforeEach( () => {
		vi.useFakeTimers();
		document.body.innerHTML =
			'<div class="cbuild"><div class="cbuild-bar"><a class="cbuild-button" href="#back"><span>Back</span></a></div></div>' +
			'<button type="button" class="outside">Elsewhere</button>';
		back = document.querySelector( 'a' )!;
		clicks = 0;
		skipped = 0;
		back.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			clicks++;
		} );
		document.startViewTransition = ( ( change: () => void ) => {
			change();
			return {
				finished: new Promise( () => {} ),
				skipTransition: () => skipped++,
			};
		} ) as unknown as typeof document.startViewTransition;
		over = back.querySelector( 'span' );
		document.elementFromPoint = () => over;
	} );

	afterEach( () => {
		vi.useRealTimers();
		document.body.innerHTML = '';
		delete ( document as { startViewTransition?: unknown } )
			.startViewTransition;
	} );

	it( 'ends the crossing and clicks the control it comes up over, once', () => {
		crossing();
		overCrossing();
		expect( skipped ).toBe( 1 );
		expect( clicks ).toBe( 1 );
	} );

	it( "clicks it for a finger's tap and a pen's too", () => {
		crossing();
		overCrossing( { type: 'touch' } );
		crossing();
		overCrossing( { type: 'pen', reach: 'none' } );
		expect( clicks ).toBe( 2 );
	} );

	it( "leaves a press whose click reached the control, as a browser's that hit-tests where it ends", () => {
		crossing();
		overCrossing( { reach: 'control' } );
		expect( clicks ).toBe( 1 );
	} );

	it( 'clicks nothing over no control, outside the builder, or for another mouse button', () => {
		const outside = document.querySelector< HTMLElement >( '.outside' )!;
		let elsewhere = 0;
		outside.addEventListener( 'click', () => elsewhere++ );
		over = outside;
		crossing();
		overCrossing();
		over = document.querySelector( '.cbuild-bar' );
		crossing();
		overCrossing();
		over = null;
		crossing();
		overCrossing();
		over = back;
		crossing();
		overCrossing( { button: 2 } );
		expect( clicks + elsewhere ).toBe( 0 );
	} );

	it( 'clicks nothing for a press over no control with no crossing on, and forgets the one before', () => {
		crossing();
		overCrossing();
		expect( clicks ).toBe( 1 );
		overCrossing();
		overCrossing( { type: 'touch' } );
		expect( clicks ).toBe( 1 );
	} );
} );

/**
 * #120 (Cowork's 1.1.0 F22): a press that went down before the store's script ran, so before its listener. The script
 * takes the control `:active` names as pressed; jsdom keeps no `:active`, so the page's answer to that one question is
 * given here.
 */
describe( 'a press that went down before the script ran', () => {
	const added: Array<
		[
			Document | Window,
			string,
			EventListenerOrEventListenerObject,
			unknown,
		]
	> = [];
	let button: HTMLButtonElement;
	let clicks: number;

	/**
	 * Runs the store's script afresh, with `pressed` as the control the page says is `:active`.
	 *
	 * @param pressed The control under the mouse's button, or null.
	 */
	async function start( pressed: Element | null ): Promise< void > {
		const find = document.querySelector.bind( document );
		const asked = vi
			.spyOn( document, 'querySelector' )
			.mockImplementation( ( selector: string ) =>
				selector.endsWith( ':active' ) ? pressed : find( selector )
			);
		vi.resetModules();
		// What this load puts on the page and its window, taken off after the test, so each start is heard alone
		// (ALL-L4-10).
		const heard = ( on: Document | Window ) => {
			const add = on.addEventListener.bind( on );
			vi.spyOn( on, 'addEventListener' ).mockImplementation(
				( type, listener, options ) => {
					added.push( [ on, type, listener, options ] );
					add( type, listener, options );
				}
			);
		};
		heard( document );
		heard( window );
		await import( '../../assets/src/builder/view' );
		expect( asked ).toHaveBeenCalledWith(
			'.cbuild :is(button, a, summary, label, input[type="radio"], input[type="checkbox"], input[type="submit"]):active'
		);
		asked.mockRestore();
	}

	/**
	 * The pointer coming up over the control, with no click from the browser.
	 *
	 * @param type The pointer's type.
	 */
	function up( type = 'mouse' ): void {
		button.dispatchEvent(
			new PointerEvent( 'pointerup', {
				bubbles: true,
				pointerType: type,
			} )
		);
		vi.runAllTimers();
	}

	beforeEach( () => {
		vi.useFakeTimers();
		document.body.innerHTML =
			'<div class="cbuild"><div class="cbuild-width"><button type="button">8.25″</button></div></div>';
		button = document.querySelector( 'button' )!;
		clicks = 0;
		button.addEventListener( 'click', () => clicks++ );
		over = button;
		document.elementFromPoint = () => over;
	} );

	afterEach( () => {
		vi.useRealTimers();
		document.body.innerHTML = '';
		added
			.splice( 0 )
			.forEach( ( [ on, type, listener, options ] ) =>
				on.removeEventListener(
					type,
					listener,
					options as EventListenerOptions
				)
			);
	} );

	it( 'clicks the control already pressed once the press comes up over it, once', async () => {
		await start( button );
		const parent = button.parentElement!;
		// Hydration takes it out of the page and puts it back.
		button.remove();
		parent.append( button );
		up();
		expect( clicks ).toBe( 1 );
		up();
		expect( clicks, 'the press is forgotten once it has come up' ).toBe(
			1
		);
	} );

	it( 'clicks nothing where nothing was pressed', async () => {
		await start( null );
		up();
		expect( clicks ).toBe( 0 );
	} );

	it( 'clicks nothing where the press comes up over another control', async () => {
		const other = document.createElement( 'button' );
		other.type = 'button';
		button.parentElement!.append( other );
		let elsewhere = 0;
		other.addEventListener( 'click', () => elsewhere++ );
		await start( button );
		over = other;
		up();
		expect( clicks ).toBe( 0 );
		expect( elsewhere ).toBe( 0 );
	} );

	it( "clicks nothing for a finger's tap, which the browser never drops", async () => {
		await start( button );
		up( 'touch' );
		up();
		expect( clicks ).toBe( 0 );
	} );
} );
