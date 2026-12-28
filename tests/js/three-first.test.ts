/**
 * The board opening in 3D (1.5.0, the kit's Board view the 3D view, #156, D-690): the store opens the 3D view itself
 * once the page is idle, where the view has a scene and is neither open, on its way nor fallen back to the board; it
 * scrolls nothing as it opens; the board's turn shows only once the view has fallen back; and focus in the view goes to
 * the picture, there being no View in 3D. A kit with both views opens nothing by itself.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setElement, stores } from './support/interactivity';
import { NAME } from '../../assets/src/builder/name';
import { reset } from '../../assets/src/builder/reset';
import '../../assets/src/builder/view';
import { scene } from './support/scene';
import { putBack } from './support/put-back';
import { drawnView } from './support/drawn';

const drawn = drawnView();

const opened = vi.hoisted( () => ( {
	open: vi.fn(),
	tricks: {},
} ) );

vi.mock( '../../assets/src/builder/three/index', () => opened );

// The view the 3D view has drawn, told to See it at real size (#267, D-2210).
const told = vi.hoisted( () => ( { arDrawn: vi.fn() } ) );
vi.mock( '../../assets/src/builder/ar-view', async ( original ) => {
	const real = await original< Record< string, unknown > >();
	return {
		...real,
		arDrawn: told.arDrawn.mockImplementation(
			real.arDrawn as ( view: unknown ) => void
		),
	};
} );

interface Defined {
	state: {
		view: Record< string, unknown >;
		status: string;
		canTurn: boolean;
		readonly turns: boolean;
		three: {
			open: boolean;
			loading: boolean;
			failed: boolean;
			playing: boolean;
		};
	};
	actions: { three: () => Promise< void > };
	callbacks: { init: () => void; scene: () => void };
}

const { state, actions, callbacks } = stores.get( NAME )!.definition as Defined;

type Idle = ( go: () => void, options?: { timeout: number } ) => number;

/**
 * The builder whose board opens in 3D, as the server renders it: no View in 3D, and the store started on it.
 */
function page(): HTMLCanvasElement {
	document.body.innerHTML = `
		<div class="cbuild">
			<p class="cbuild__status"></p>
			<figure class="cbuild-picture cbuild-picture--first" tabindex="-1">
				<div class="cbuild-3d">
					<div class="cbuild-3d__stage">
						<canvas class="cbuild-3d__canvas" tabindex="0"></canvas>
					</div>
					<p class="cbuild-3d__failed">
						The 3D view can’t be shown here, so the board is drawn flat.
					</p>
				</div>
			</figure>
		</div>`;
	setElement( document.querySelector< HTMLElement >( '.cbuild__status' ) );
	callbacks.init();
	return document.querySelector( 'canvas' )!;
}

/**
 * Let the chunk's promise and the opening after it settle.
 */
const settled = async (): Promise< void > => {
	await vi.dynamicImportSettled();
	for ( let i = 0; i < 5; i++ ) {
		await Promise.resolve();
	}
};

let idle: ReturnType< typeof vi.fn< Idle > >;

/**
 * The page's 3D view opened in an idle moment, then its context lost (ALL-L-1).
 *
 * @return The view's canvas.
 */
async function lost(): Promise< HTMLCanvasElement > {
	const canvas = page();
	callbacks.scene();
	idle.mock.calls[ 0 ]![ 0 ]();
	await settled();
	const { failed } = opened.open.mock.calls[ 0 ]![ 0 ] as {
		failed: ( why: unknown ) => void;
	};
	failed( new Event( 'webglcontextlost' ) );
	return canvas;
}

beforeEach( () => {
	reset();
	vi.clearAllMocks();
	opened.open.mockImplementation( () => drawn );
	state.three = {
		open: false,
		loading: false,
		failed: false,
		playing: false,
	};
	state.status = '';
	state.canTurn = true;
	state.view = {
		kit: 7,
		step: { slot: 'deck' },
		picture: { turnable: true, turned: false },
		scene: scene(),
		three: { shown: true, first: true, opens: 'reset' },
	};
	idle = vi.fn< Idle >( () => 1 );
	(
		window as unknown as { requestIdleCallback?: Idle }
	 ).requestIdleCallback = idle;
	putBack( window, 'matchMedia' );
	putBack( Element.prototype, 'scrollIntoView' );
	window.matchMedia = vi.fn( () => ( { matches: false } ) ) as never;
	Element.prototype.scrollIntoView = vi.fn();
} );

afterEach( () => {
	delete ( window as unknown as { requestIdleCallback?: Idle } )
		.requestIdleCallback;
	document.body.innerHTML = '';
	vi.restoreAllMocks();
	vi.useRealTimers();
} );

describe( 'the board opening in 3D', () => {
	it( 'opens the 3D view once the page is idle, within two seconds, and not before', async () => {
		const canvas = page();
		callbacks.scene();
		expect( opened.open ).not.toHaveBeenCalled();
		expect( state.three.loading ).toBe( false );
		expect( idle ).toHaveBeenCalledTimes( 1 );
		expect( idle.mock.calls[ 0 ]![ 1 ] ).toEqual( { timeout: 2000 } );
		idle.mock.calls[ 0 ]![ 0 ]();
		expect( state.three.loading ).toBe( true );
		await settled();
		expect( state.three ).toEqual( {
			open: true,
			loading: false,
			failed: false,
			playing: false,
		} );
		expect( opened.open.mock.calls[ 0 ]![ 0 ].canvas ).toBe( canvas );
		expect( drawn.show ).toHaveBeenCalledWith( state.view.scene, false );
		// The view the opening drew is told to See it at real size, after it is drawn (#267, D-2210).
		expect( told.arDrawn ).toHaveBeenLastCalledWith( state.view );
		expect(
			told.arDrawn.mock.invocationCallOrder.at( -1 )
		).toBeGreaterThan( drawn.show.mock.invocationCallOrder[ 0 ]! );
	} );

	it( 'waits a moment where the browser has no idle callback', async () => {
		delete ( window as unknown as { requestIdleCallback?: Idle } )
			.requestIdleCallback;
		vi.useFakeTimers( { toFake: [ 'setTimeout' ] } );
		page();
		callbacks.scene();
		expect( state.three.loading ).toBe( false );
		vi.advanceTimersByTime( 0 );
		expect( state.three.loading ).toBe( false );
		vi.advanceTimersByTime( 1 );
		expect( state.three.loading ).toBe( true );
		vi.useRealTimers();
		await settled();
		expect( state.three.open ).toBe( true );
	} );

	it( 'opens nothing where the view has no scene, or is open, on its way or fallen back by the time the page is idle', async () => {
		page();
		state.view = { ...state.view, scene: null };
		callbacks.scene();
		expect( idle ).not.toHaveBeenCalled();
		for ( const [ which, value ] of [
			[ 'scene', null ],
			[ 'open', true ],
			[ 'loading', true ],
			[ 'failed', true ],
		] as const ) {
			state.view = { ...state.view, scene: scene() };
			idle.mockClear();
			callbacks.scene();
			if ( 'scene' === which ) {
				state.view = { ...state.view, scene: value };
			} else {
				state.three[ which ] = value;
			}
			idle.mock.calls[ 0 ]![ 0 ]();
			await settled();
			expect( [ which, opened.open.mock.calls.length ] ).toEqual( [
				which,
				0,
			] );
			state.three = {
				open: false,
				loading: false,
				failed: false,
				playing: false,
			};
		}
	} );

	it( 'opens nothing by itself where the kit offers both views, or none', async () => {
		page();
		for ( const three of [
			{ shown: true, first: false, opens: 'reset' },
			{ shown: true, opens: 'reset' },
			undefined,
		] ) {
			state.view = { ...state.view, three };
			callbacks.scene();
		}
		expect( idle ).not.toHaveBeenCalled();
		await settled();
		expect( opened.open ).not.toHaveBeenCalled();
	} );

	it( 'opens again once a deck is picked after a step back closed it', async () => {
		page();
		callbacks.scene();
		idle.mock.calls[ 0 ]![ 0 ]();
		await settled();
		expect( state.three.open ).toBe( true );
		state.view = { ...state.view, scene: null };
		callbacks.scene();
		expect( state.three.open ).toBe( false );
		state.view = { ...state.view, scene: scene() };
		callbacks.scene();
		idle.mock.calls.at( -1 )![ 0 ]();
		await settled();
		expect( state.three.open ).toBe( true );
		expect( opened.open ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'scrolls nothing as it opens itself', async () => {
		vi.useFakeTimers( { toFake: [ 'requestAnimationFrame' ] } );
		const shown = vi.fn();
		Element.prototype.scrollIntoView = shown;
		page();
		callbacks.scene();
		idle.mock.calls[ 0 ]![ 0 ]();
		await settled();
		expect( state.three.open ).toBe( true );
		vi.advanceTimersToNextFrame();
		expect( shown ).not.toHaveBeenCalled();
		vi.useRealTimers();
	} );

	it( 'shows the board’s turn only once the view has fallen back to the board', () => {
		page();
		expect( state.turns ).toBe( false );
		state.three.failed = true;
		expect( state.turns ).toBe( true );
		state.canTurn = false;
		expect( state.turns ).toBe( false );
		state.canTurn = true;
		state.view = {
			...state.view,
			three: { shown: true, first: false, opens: 'reset' },
		};
		state.three.failed = false;
		expect( state.turns ).toBe( true );
	} );

	it( 'falls back to the board with its message where it can’t be shown, and opens nothing more by itself', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		page();
		opened.open.mockImplementationOnce( () => {
			throw new Error( 'no WebGL' );
		} );
		callbacks.scene();
		idle.mock.calls[ 0 ]![ 0 ]();
		await settled();
		expect( state.three.failed ).toBe( true );
		expect( state.three.open ).toBe( false );
		expect( state.status ).toBe(
			'The 3D view can’t be shown here, so the board is drawn flat.'
		);
		callbacks.scene();
		idle.mock.calls.at( -1 )![ 0 ]();
		await settled();
		expect( opened.open ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'opens again on the next view with a scene where it stopped on an error while drawing, there being no View in 3D (#269)', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		page();
		drawn.show.mockImplementationOnce( () => {
			throw new ReferenceError(
				"Cannot access 'i' before initialization"
			);
		} );
		callbacks.scene();
		idle.mock.calls[ 0 ]![ 0 ]();
		await settled();
		expect( state.three.failed ).toBe( true );
		state.view = { ...state.view, scene: scene() };
		callbacks.scene();
		idle.mock.calls.at( -1 )![ 0 ]();
		await settled();
		expect( opened.open ).toHaveBeenCalledTimes( 2 );
		expect( state.three ).toMatchObject( { open: true, failed: false } );
	} );

	it( 'opens again once the browser restores a lost context, as a lost canvas can draw nothing till then (#269)', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		const canvas = await lost();
		expect( state.three ).toMatchObject( { open: false, failed: true } );
		// Not on the next view while the canvas is still lost: that open would fail as no WebGL, and stay.
		callbacks.scene();
		for ( const [ go ] of idle.mock.calls.slice( 1 ) ) {
			go();
		}
		await settled();
		expect( opened.open ).toHaveBeenCalledTimes( 1 );
		idle.mockClear();
		canvas.dispatchEvent( new Event( 'webglcontextrestored' ) );
		idle.mock.calls[ 0 ]![ 0 ]();
		await settled();
		expect( opened.open ).toHaveBeenCalledTimes( 2 );
		expect( state.three ).toMatchObject( { open: true, failed: false } );
		// The listener went with the restore it waited for: another asks nothing.
		idle.mockClear();
		canvas.dispatchEvent( new Event( 'webglcontextrestored' ) );
		expect( idle ).not.toHaveBeenCalled();
	} );

	// The 1.13.0 whole read's F3-5: no view comes between the restore and the second failure to rewrite the status, so
	// the same words are emptied and said again on the next frame.
	it( 'says the failure again when the view restored after a lost context fails the same way', async () => {
		vi.useFakeTimers( { toFake: [ 'requestAnimationFrame' ] } );
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		const canvas = await lost();
		const words =
			'The 3D view can’t be shown here, so the board is drawn flat.';
		expect( state.status ).toBe( words );
		idle.mockClear();
		canvas.dispatchEvent( new Event( 'webglcontextrestored' ) );
		idle.mock.calls[ 0 ]![ 0 ]();
		await settled();
		expect( state.three.open ).toBe( true );
		const { failed } = opened.open.mock.calls[ 1 ]![ 0 ] as {
			failed: ( why: unknown ) => void;
		};
		failed( new Event( 'webglcontextlost' ) );
		expect( state.status ).toBe( '' );
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( words );
		vi.useRealTimers();
	} );

	it( 'keeps the board on a restored context where it fell back for want of WebGL, which a restore does not give (#269)', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		const canvas = page();
		opened.open.mockImplementationOnce( () => {
			throw new Error( 'no WebGL' );
		} );
		callbacks.scene();
		idle.mock.calls[ 0 ]![ 0 ]();
		await settled();
		expect( state.three.failed ).toBe( true );
		idle.mockClear();
		canvas.dispatchEvent( new Event( 'webglcontextrestored' ) );
		expect( idle ).not.toHaveBeenCalled();
		callbacks.scene();
		idle.mock.calls.at( -1 )![ 0 ]();
		await settled();
		expect( opened.open ).toHaveBeenCalledTimes( 1 );
	} );

	// Each from its own lost context with one restore, as the listener is the restore's once (the 1.14.0 audit's TJS-4).
	it( 'opens nothing on a restored context where the scene is gone (#269)', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		const canvas = await lost();
		state.view = { ...state.view, scene: null };
		idle.mockClear();
		canvas.dispatchEvent( new Event( 'webglcontextrestored' ) );
		expect( idle ).not.toHaveBeenCalled();
	} );

	it( 'opens nothing on a restored context where the view is shown with both views (#269)', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		const canvas = await lost();
		state.view = {
			...state.view,
			scene: scene(),
			three: { shown: true, first: false, opens: 'reset' },
		};
		idle.mockClear();
		canvas.dispatchEvent( new Event( 'webglcontextrestored' ) );
		expect( idle ).not.toHaveBeenCalled();
	} );

	it( 'gives focus in the view to the picture once it fails, there being no View in 3D', async () => {
		vi.useFakeTimers( { toFake: [ 'requestAnimationFrame' ] } );
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		const canvas = page();
		callbacks.scene();
		idle.mock.calls[ 0 ]![ 0 ]();
		await settled();
		canvas.focus();
		opened.open.mock.calls[ 0 ]![ 0 ].failed( new Error( 'lost' ) );
		vi.advanceTimersToNextFrame();
		expect( canvas.ownerDocument.activeElement ).toBe(
			document.querySelector( '.cbuild-picture' )
		);
		vi.useRealTimers();
	} );

	it( 'gives focus to View in 3D before the picture, where the page has both', async () => {
		vi.useFakeTimers( { toFake: [ 'requestAnimationFrame' ] } );
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		const canvas = page();
		document
			.querySelector( '.cbuild-3d' )!
			.insertAdjacentHTML(
				'beforebegin',
				'<button type="button" class="cbuild-3d__open">View in 3D</button>'
			);
		await actions.three();
		canvas.focus();
		opened.open.mock.calls[ 0 ]![ 0 ].failed( new Error( 'lost' ) );
		vi.advanceTimersToNextFrame();
		expect( canvas.ownerDocument.activeElement ).toBe(
			document.querySelector( '.cbuild-3d__open' )
		);
		vi.useRealTimers();
	} );
} );
