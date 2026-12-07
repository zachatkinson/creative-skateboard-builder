/**
 * See it at real size (1.6.0, M16): AR's half of the open 3D view, Quick Look's or WebXR's, offered where the kit and
 * the device allow it, from its opening to its close.
 */
import { offered } from './ar-offered';
import type { Renderer } from './picture';
import { fail, words } from './failure';
import { coded } from './qr-dialog';
import { root } from './root';
import { sayAgain } from './say-again';
import { scened } from './picture';
import type { State } from './shape';
import { shareable } from './share-link';
import { tell } from './tell';
import type { Offer } from './three/ar/fragment';
import type { QuickLook } from './three/ar/quicklook';
import type { WebXr } from './three/ar/webxr';

/** The 3D view's board, for AR's export, while the view is open (M16, D-904). */
let threeBoard: ( () => import( 'three' ).Object3D ) | null = null;

/** Quick Look's half of AR, while the open view offers it (M16, D-902). */
let quick: QuickLook | null = null;

/** WebXR's half of AR, while the open view offers it (M16, D-906). */
let session: WebXr | null = null;

/** The store's view the 3D view last drew: a view after it is an answer whose scene is still to be drawn (#267). */
let drawnView: State[ 'view' ] | null = null;

/**
 * What AR's anchor offers for a view: the link Share sends (D-902), and Quick Look's Add to cart banner where the
 * build can go to the cart (D-1039, D-1044), but not once it is there: a second tap would add a second, so the banner
 * goes until the build changes, whose view brings it back (F4, D-1853).
 *
 * @param state The store's state.
 */
export function offering( state: State ): Offer {
	return {
		link: shareable( state ),
		banner: state.added ? null : ( state.view.review?.banner ?? null ),
	};
}

/**
 * Quick Look's banner was tapped: the review's form is sent, as its Add to cart sends it, whatever step the builder
 * shows (D-1044).
 */
function tapped(): void {
	root?.querySelector< HTMLFormElement >(
		'#cbuild-review-form'
	)?.requestSubmit();
}

/**
 * Tell the page AR opened or failed, for a shop's analytics (D-911): the kit, the mode and which, and nothing else.
 *
 * @param state   The store's state.
 * @param outcome Which: Quick Look was handed the model or the session started, or AR failed on the device.
 * @param mode    Quick Look or WebXR.
 */
function realised(
	state: State,
	outcome: 'opened' | 'failed',
	mode: 'quick-look' | 'webxr' = 'quick-look'
): void {
	tell( 'cbuild:ar', { kit: state.view.kit, mode, outcome } );
}

/**
 * AR failed on the device (D-912): its button hides, its line shows, the status region says the line once, in the
 * server's words, and `cbuild:ar` tells the page (D-911). The reason goes to the console, as the 3D view's does. Focus
 * that was in AR's block, on the button or in WebXR's overlay, both now hidden, goes to the canvas, the view the
 * button belongs to (the milestone 16 review, A3 and A11; D-1071).
 *
 * @param state The store's state.
 * @param mode  Quick Look or WebXR.
 * @param why   What failed, for the console.
 */
function unrealised(
	state: State,
	mode: 'quick-look' | 'webxr',
	why: unknown
): void {
	fail( state, {
		inside: '.cbuild-3d__ar',
		fall: () => {
			state.ar.failed = true;
			state.ar.ready = false;
		},
		said: '.cbuild-3d__ar-failed',
		warning: `See it at real size failed (${ mode }).`,
		why,
		told: () => realised( state, 'failed', mode ),
		back: () =>
			// Stryker disable next-line OptionalChaining: equivalent, as the focus was found in AR's block under root.
			root?.querySelector< HTMLElement >( '.cbuild-3d__canvas' )?.focus(),
	} );
}

/**
 * AR's state at rest: no model made, nothing failed or refused, and no link, code or line shown.
 */
export function arAtRest(): State[ 'ar' ] {
	return {
		ready: false,
		plain: false,
		failed: false,
		busy: false,
		desk: false,
		denied: false,
		copied: '',
		qr: '',
		link: '',
		said: '',
	};
}

/**
 * Close AR, giving its address and its listener back, and hide its button.
 *
 * @param state The store's state.
 */
export function unreal( state: State ): void {
	resetAr();
	Object.assign( state.ar, arAtRest() );
}

/**
 * The way the device shows AR, with the server's anchor and overlay: null where the kit offers no AR, the device
 * shows none, the opening is no longer the 3D view's, or WebXR's overlay is gone.
 *
 * @param state   The store's state.
 * @param current Whether the opening this belongs to is still the 3D view's.
 */
async function routed(
	state: State,
	current: () => boolean
): Promise< {
	anchor: HTMLAnchorElement;
	route: NonNullable< Awaited< ReturnType< typeof offered > > >;
	overlay: HTMLElement | null | undefined;
} | null > {
	// Stryker disable next-line OptionalChaining: equivalent, as rise() found the canvas under root in this same task.
	const anchor = root?.querySelector< HTMLAnchorElement >(
		'.cbuild-3d__ar-anchor'
	);
	if ( true !== state.view.three?.ar || ! anchor ) {
		return null;
	}
	const route = await offered( window.navigator as never, anchor );
	if ( ! current() ) {
		return null;
	}
	// A desktop, where a mouse points, offers the build's link as a QR code for a phone (Zach's N1, D-1046); a phone
	// with no AR offers nothing.
	if ( null === route ) {
		state.ar.desk = window.matchMedia( '(pointer: fine)' ).matches;
		return null;
	}
	// WebXR's overlay is the server's; a page a theme has changed without it offers no session.
	// Stryker disable next-line OptionalChaining: equivalent, as the anchor was found under root above.
	const overlay = root?.querySelector< HTMLElement >(
		'.cbuild-3d__ar-overlay'
	);
	if ( 'webxr' === route && ! overlay ) {
		return null;
	}
	return { anchor, route, overlay };
}

/**
 * Offer See it at real size once the 3D view is open (M16): where the kit offers it (D-910) and the device's own test
 * says Quick Look works (D-903), AR's chunk is loaded and the first USDZ made before the button shows, so its press
 * waits for nothing. Where it says WebXR, the chunk's WebXR half is given the server's overlay and the 3D view's
 * renderer, and the press asks for the session (D-906). A chunk that fails to load leaves no button and says so (D-908,
 * D-912).
 *
 * @param state    The store's state.
 * @param chunk    The 3D view's chunk.
 * @param current  Whether the opening this belongs to is still the 3D view's.
 * @param renderer The 3D view's renderer, as the opening drew it.
 */
export async function real(
	state: State,
	chunk: typeof import( './three/index' ),
	current: () => boolean,
	renderer: Renderer
): Promise< void > {
	const found = await routed( state, current );
	if ( ! found ) {
		return;
	}
	const { anchor, route, overlay } = found;
	const mode = 'webxr' === route ? 'webxr' : 'quick-look';
	let loaded: typeof import( './three/ar/index' );
	try {
		loaded = await chunk.ar();
	} catch ( why ) {
		unrealised( state, mode, why );
		return;
	}
	if ( ! current() ) {
		return;
	}
	const shown = renderer as Lent;
	threeBoard = shown.board ?? null;
	const made = modelled( state, chunk, mode );
	const refused = ( why: unknown ): void => unrealised( state, mode, why );
	const drawn = () => threeBoard?.() ?? null;
	if ( overlay && 'webxr' === route ) {
		session = loaded.webXr(
			immersed( state, shown, {
				overlay,
				board: drawn,
				ready: made,
				failed: refused,
			} )
		);
		return;
	}
	quick = loaded.quickLook( {
		anchor,
		board: drawn,
		offer: offering( state ),
		ready: made,
		failed: refused,
		tapped,
		// The store has an answer's view at once, and the 3D view draws it a frame later: until then the board is the
		// one before it (#267).
		behind: () => state.view !== drawnView,
		// The view changed after the model was made: the button says it is busy until the board shown is made (F2).
		stale: () => {
			state.ar.busy = true;
			toldBusy = false;
		},
	} );
}

/** The 3D view's renderer as AR borrows it: its board for the export, and three's own renderer for WebXR (D-906). */
type Lent = Renderer & {
	board?: () => import( 'three' ).Object3D;
	lend?: () => () => void;
	gl?: unknown;
};

/** What WebXR's half of AR is given. */
type Immersion = Parameters< typeof import( './three/ar/index' ).webXr >[ 0 ];

/**
 * What says a model is made (D-1038): the button shows, and whether the deck is plain in it, its graphic on another
 * site (D-905).
 *
 * @param state The store's state.
 * @param chunk The 3D view's chunk.
 * @param mode  Quick Look's or WebXR's.
 */
function modelled(
	state: State,
	chunk: typeof import( './three/index' ),
	mode: 'quick-look' | 'webxr'
): ( missing: string[] ) => void {
	return ( missing ) => {
		// A model made after one failed is shown; a session the device refused stays refused until the view closes.
		if ( 'quick-look' === mode ) {
			state.ar.failed = false;
		}
		state.ar.ready = true;
		state.ar.busy = false;
		const graphic = scened( state.view )?.deck.texture.bottom;
		state.ar.plain =
			missing.includes( 'deck' ) &&
			true === chunk.source( graphic, window.location.href )?.foreign;
	};
}

/**
 * What WebXR's session is given (D-906, D-907): the device's XR, the server's overlay, the 3D view's renderer and
 * board, and what it tells the store.
 *
 * @param state The store's state.
 * @param shown The 3D view's renderer.
 * @param given The overlay, the board, and what says a model is made or failed.
 */
function immersed(
	state: State,
	shown: Lent,
	given: Pick< Immersion, 'overlay' | 'board' | 'ready' | 'failed' >
): Immersion {
	const { overlay } = given;
	return {
		...given,
		xr: window.navigator.xr,
		renderer: shown.gl as never,
		// Stryker disable next-line OptionalChaining,ArrowFunction: the 3D view's chunk always lends; a renderer without it, a test's, draws nothing to hold.
		lend: () => shown.lend?.() ?? ( () => undefined ),
		opened: () => {
			realised( state, 'opened', 'webxr' );
			// The overlay the browser now shows takes the focus, on its first line, so nothing hidden holds it (S9-8).
			overlay
				.querySelector< HTMLElement >( '.cbuild-3d__ar-tip' )
				?.focus();
		},
		said: ( said ) => {
			state.ar.said = said ?? '';
		},
		// The shopper declined the camera: the button stays, its line says to allow it, and the status says it once
		// (D-1072). No failure is told: the device can show the board.
		denied: () => {
			state.ar.denied = true;
			sayAgain( state, 'status', words( '.cbuild-3d__ar-denied' ) );
		},
		permissions: window.navigator.permissions,
		ended: () => {
			// A session that failed has given the focus to the canvas already, its button hidden.
			if ( ! state.ar.failed ) {
				root?.querySelector< HTMLElement >(
					'.cbuild-3d__ar-button'
				)?.focus();
			}
		},
	};
}

/**
 * Give AR's models, its session and its listener back: as the view closes, and for tests, which give each its own page.
 */
function resetAr(): void {
	quick?.close();
	quick = null;
	session?.close();
	session = null;
	threeBoard = null;
}

/**
 * The 3D view's board changed: AR's model is made again from it, where AR is offered.
 */
export function arChanged(): void {
	quick?.changed();
	session?.changed();
}

/**
 * The 3D view has drawn a view of the store's: its board is that view's (#267).
 *
 * @param view The view drawn.
 */
export function arDrawn( view: State[ 'view' ] ): void {
	drawnView = view;
}

/**
 * A pick was sent: until its answer is in, the board shown is the one before it, so Quick Look opens nothing and makes
 * nothing (#257, D-2170). WebXR places the board shown live, and has nothing made ahead to hold.
 */
export function arPicked(): void {
	quick?.hold();
}

/**
 * The answer to the moves sent is in, or failed: a model a pick held is made from the board shown, which its view's
 * change, if it brings one, makes again.
 */
export function arAnswered(): void {
	quick?.answered();
}

/**
 * A new view may bring a new total, a build now ready for the cart, or another link (D-1044): Quick Look is offered it.
 *
 * @param state The store's state.
 */
export function offerAgain( state: State ): void {
	quick?.offer( offering( state ) );
}

/** Whether a press has said the board is being made since it last changed (D-2011). */
// Stryker disable next-line BooleanLiteral: equivalent, never read before a stale board sets it false, as busy turns true only then.
let toldBusy = false;

/**
 * See it at real size pressed (D-902, D-906, D-1046): WebXR's session asked for, before anything is awaited; on a
 * desktop, the QR code; or what is ready opened in Quick Look, inside the press, so the browser counts it the shopper's
 * own.
 *
 * @param state The store's state.
 */
export async function pressAr( state: State ): Promise< void > {
	if ( session ) {
		state.ar.denied = false;
		session.press();
		return;
	}
	if ( state.ar.desk ) {
		await coded( state );
		return;
	}
	if ( quick?.press() ) {
		realised( state, 'opened' );
	} else if ( state.ar.busy && ! toldBusy ) {
		// Quick Look refuses a board still being made: the status says why, once a wait (D-2011).
		toldBusy = true;
		sayAgain( state, 'status', words( '.cbuild-3d__ar-busy' ) );
	}
}

/**
 * Turn the board WebXR placed by a step (D-907).
 *
 * @param by The step: 1 to the left, -1 to the right.
 */
export function turnAr( by: 1 | -1 ): void {
	session?.turn( by );
}

/**
 * End WebXR's session (D-907).
 */
export function exitAr(): void {
	session?.exit();
}
