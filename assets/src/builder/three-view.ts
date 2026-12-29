/**
 * The 3D view (1.4.0, #139): its script loaded at View in 3D's press, or once the page is idle where the board opens in
 * 3D (D-690), drawing the view's scene, with AR offered once it is open; any failure goes back to the board.
 */
import { calm } from './motion';
import {
	flat,
	scened,
	UNSTAGED,
	type Renderer,
	type Trick,
	type TrickName,
} from './picture';
import { root } from './root';
import type { State } from './shape';
import { arChanged, arDrawn, real, unreal } from './ar-view';
import { state as stored } from './store-state';
import { fail } from './failure';
import { tell } from './tell';

/**
 * The picture's renderer (SPEC: Ready for 3D): the 2D board's, which the template draws, until the 3D view opens.
 */
export let renderer: Renderer = flat;

/** The 3D view's tricks, from its script once it has loaded. */
export let tricks: Partial< Record< TrickName, Trick > > = {};

/** Each press of View in 3D, so a press that closes it while its script is on its way leaves it closed. */
let opening = 0;

/**
 * Close the 3D view, giving everything it holds back, and show the board.
 *
 * @param state The store's state.
 */
export function flatten( state: State ): void {
	opening++;
	unreal( state );
	renderer.close();
	renderer = flat;
	state.three.open = false;
	state.three.loading = false;
	state.three.playing = false;
}

/**
 * Why the 3D view could not be shown, or stopped, as `cbuild:3d-failed` says it (F8, D-481): its script did not load,
 * the browser draws no WebGL 2, its context was lost, or anything else was thrown while it drew.
 */
type Fall = 'load' | 'webgl' | 'lost' | 'error';

/**
 * Why the view last fell back to the board, or null while it hasn't since it last opened; `restored` once the browser
 * gives back the context it lost, a lost canvas drawing nothing till then.
 */
let fallen: Fall | 'restored' | null = null;

/**
 * Whether a view that fell back may open again where the board opens in 3D (#269, D-2178): one that stopped on an
 * error, which the next view may not meet, or on a lost context the browser has since given back. A browser with no WebGL 2 can't draw it, and one whose
 * script didn't load keeps that failure, so the board stays.
 *
 * @param state The store's state.
 */
function again( state: State ): boolean {
	return (
		state.three.failed && ( 'error' === fallen || 'restored' === fallen )
	);
}

/**
 * The 3D view could not be shown, or stopped: the board comes back, the message shows under it, and the status
 * region says it once, in the server's words. The reason goes to the console and in `cbuild:3d-failed`, for a shop's
 * analytics (F8, D-481). Focus that was in the view, which is now hidden, goes to View in 3D on the next frame, not to
 * the page (F2, D-480).
 *
 * @param state  The store's state.
 * @param reason Why, as the event says it.
 * @param why    What failed, for the console.
 */
function fell( state: State, reason: Fall, why: unknown ): void {
	fallen = reason;
	if ( 'lost' === reason ) {
		// The stage asked the browser to give the context back; once it does, the view opens again where the board
		// opens in 3D, with no pick to wait for (#269, D-2178).
		// Stryker disable next-line OptionalChaining: a view falls back only once it has opened on this canvas, under the store's root, so neither is missing here.
		root?.querySelector( '.cbuild-3d__canvas' )?.addEventListener(
			'webglcontextrestored',
			() => {
				fallen = 'restored';
				if ( solid( state ) && null !== scened( state.view ) ) {
					soon( state );
				}
			},
			{ once: true }
		);
	}
	fail( state, {
		inside: '.cbuild-3d__stage',
		fall: () => {
			flatten( state );
			state.three.failed = true;
		},
		said: '.cbuild-3d__failed',
		warning: `The 3D view stopped (${ reason }).`,
		why,
		told: () => tell( 'cbuild:3d-failed', { kit: state.view.kit, reason } ),
		back: () =>
			window.requestAnimationFrame( () => {
				// Where the board opens in 3D there is no View in 3D: the picture takes it (D-690).
				(
					root?.querySelector< HTMLElement >( '.cbuild-3d__open' ) ??
					root?.querySelector< HTMLElement >( '.cbuild-picture' )
				)?.focus();
			} ),
	} );
}

/**
 * Whether the board opens in 3D, the kit's Board view the 3D view (1.5.0, #156, D-690).
 *
 * @param state The store's state.
 */
export function solid( state: State ): boolean {
	return true === state.view.three?.first;
}

/**
 * Open the 3D view once the page is idle, where the board opens in 3D (D-690): after the page's first paint and its
 * script's own work, and within two seconds. It opens only while the view has a scene and is neither open nor on its
 * way. A view that fell back opens again on the next view only where it stopped on an error or a lost context; where
 * the browser can't draw it, the board stays (#269, D-2178). The next view, not the fall itself, asks: a view that
 * fails each time it opens does so once a shopper's change, never in a loop.
 *
 * @param state The store's state.
 */
export function soon( state: State ): void {
	const go = (): void => {
		if (
			null !== scened( state.view ) &&
			! ( state.three.open || state.three.loading ) &&
			( ! state.three.failed || again( state ) )
		) {
			void rise( state, false );
		}
	};
	if ( 'function' === typeof window.requestIdleCallback ) {
		window.requestIdleCallback( go, { timeout: 2000 } );
	} else {
		window.setTimeout( go, 1 );
	}
}

/**
 * Open the 3D view: its script, loaded now and not before, drawing the view's scene on the canvas the server
 * rendered. No WebGL 2, a lost context or anything thrown goes back to the board.
 *
 * @param state The store's state.
 * @param asked Whether View in 3D was pressed, not the view opening itself where the board opens in 3D (D-690).
 */
export async function rise( state: State, asked = true ): Promise< void > {
	const canvas =
		root?.querySelector< HTMLCanvasElement >( '.cbuild-3d__canvas' );
	if ( ! canvas ) {
		return;
	}
	const ticket = ++opening;
	state.three.loading = true;
	state.three.failed = false;
	fallen = null;
	let chunk: typeof import( './three/index' );
	try {
		chunk = await import(
			/* webpackChunkName: "builder/three" */ './three/index'
		);
	} catch ( error ) {
		fell( state, 'load', error );
		return;
	}
	tricks = chunk.tricks;
	if ( ticket !== opening ) {
		return;
	}
	state.three.open = true;
	if ( ! drawn( state, chunk, canvas ) ) {
		return;
	}
	state.three.loading = false;
	void real( state, chunk, () => ticket === opening, renderer );
	// The stage stops sticking as the view opens and grows by the view's height, above the cards: on a phone the
	// browser's scroll anchoring then kept the cards where they were and left the canvas above the screen (M14's
	// walkthrough, D-523). Once the open view is laid out, its canvas comes on to the screen by the least scroll, its
	// top first where it is above, and nothing moves where it is already shown. A view that opens itself, in the
	// picture's own place, scrolls nothing (D-690).
	window.requestAnimationFrame( () => {
		if ( asked && ticket === opening ) {
			canvas.scrollIntoView( { block: 'nearest' } );
		}
	} );
}

/**
 * Draw the view's scene on the canvas with the 3D view's renderer, which replaces the board's.
 *
 * @param state  The store's state.
 * @param chunk  The 3D view's chunk.
 * @param canvas The canvas the server rendered.
 * @return Whether it is drawn: no WebGL 2, or anything thrown, goes back to the board.
 */
function drawn(
	state: State,
	chunk: typeof import( './three/index' ),
	canvas: HTMLCanvasElement
): boolean {
	try {
		renderer = chunk.open( {
			canvas,
			reduced: () => calm( root ),
			opens: state.view.three?.opens ?? 'reset',
			// The kit's zoom and pan (D-1951); a view a cache kept from 1.7.0 has none, and the chunk moves as 1.7.0's.
			moves: state.view.three?.controls,
			changed: arChanged,
			failed: ( why ) =>
				fell(
					state,
					why instanceof Event && 'webglcontextlost' === why.type
						? 'lost'
						: 'error',
					why
				),
		} );
	} catch ( error ) {
		// No WebGL 2, or the renderer could not be made: but a stage that failed after it is an error (ROT-F-603).
		fell(
			state,
			error instanceof Error && UNSTAGED === error.name
				? 'error'
				: 'webgl',
			error
		);
		return false;
	}
	try {
		renderer.show(
			scened( state.view ),
			true === state.view.picture?.turned
		);
		arDrawn( state.view );
	} catch ( error ) {
		fell( state, 'error', error );
		return false;
	}
	return true;
}

/**
 * Close the 3D view and AR as the view's own close does, and forget the tricks and the openings: for tests, which give
 * each its own page.
 */
export function resetThree(): void {
	flatten( stored );
	tricks = {};
	opening = 0;
	fallen = null;
}
