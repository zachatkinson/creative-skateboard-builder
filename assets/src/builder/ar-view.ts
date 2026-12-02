/**
 * See it at real size (1.6.0, M16): AR's half of the open 3D view, Quick Look's or WebXR's, offered where the kit and
 * the device allow it, with the QR code a desktop offers for a phone and the link it shares.
 */
import { offered } from './ar-offered';
import type { Renderer } from './picture';
import { root } from './root';
import { scened, type State } from './shape';
import type { Offer, QuickLook } from './three/ar/quicklook';
import type { WebXr } from './three/ar/webxr';

/** The 3D view's board, for AR's export, while the view is open (M16, D-904). */
let threeBoard: ( () => import( 'three' ).Object3D ) | null = null;

/** Quick Look's half of AR, while the open view offers it (M16, D-902). */
export let quick: QuickLook | null = null;

/** WebXR's half of AR, while the open view offers it (M16, D-906). */
export let session: WebXr | null = null;

/**
 * The link AR's Share sends (D-902): the build's where the kit offers Link to this build, and the builder page's
 * otherwise.
 *
 * @param state The store's state.
 */
function shareable( state: State ): string {
	const review = state.view.review;
	if ( ! review ) {
		return window.location.href;
	}
	// Without the build's link, the builder page's address as the server writes it: on plain permalinks its query is
	// the page (`?page_id=N`), which the link's origin and path alone lose (S5-6, D-1136).
	return false === review.shares ? review.page : review.link;
}

/**
 * What AR's anchor offers for a view: the link Share sends (D-902), and Quick Look's Add to cart banner where the
 * build can go to the cart (D-1039, D-1044).
 *
 * @param state The store's state.
 */
export function offering( state: State ): Offer {
	return {
		link: shareable( state ),
		banner: state.view.review?.banner ?? null,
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
export function realised(
	state: State,
	outcome: 'opened' | 'failed',
	mode: 'quick-look' | 'webxr' = 'quick-look'
): void {
	root?.dispatchEvent(
		new CustomEvent( 'cbuild:ar', {
			bubbles: true,
			detail: { kit: state.view.kit, mode, outcome },
		} )
	);
}

/**
 * Open the QR dialog on a desktop (D-1046): the link at once, then its code once the encoder's chunk is in. A code that
 * can't be made, or a chunk that doesn't load, leaves the link and Copy link, which carry the build as well.
 *
 * @param state The store's state.
 */
export async function coded( state: State ): Promise< void > {
	const dialog = root?.querySelector< HTMLDialogElement >( '.cbuild-3d__qr' );
	if ( ! dialog ) {
		return;
	}
	state.ar.link = shareable( state );
	state.ar.copied = '';
	// The focus goes back to the button on close: a browser gives it back to what had it, and Safari never gave it the
	// button on its press.
	dialog.addEventListener(
		'close',
		() =>
			// Stryker disable next-line OptionalChaining: equivalent, as the dialog was found under root and the button's own press opened it.
			root
				?.querySelector< HTMLElement >( '.cbuild-3d__ar-button' )
				?.focus(),
		{ once: true }
	);
	dialog.showModal();
	try {
		const { qr } = await import(
			/* webpackChunkName: "builder/qr" */ './qr'
		);
		state.ar.qr = qr( state.ar.link );
	} catch {
		state.ar.qr = '';
	}
}

/**
 * Copy a link, for the review's Copy link and the QR dialog's (the milestone 16 review, A2): where the browser refuses,
 * as one may without a secure page or the shopper's leave, the link is selected in its field for the shopper to copy.
 *
 * @param link  The link.
 * @param field The selector of the field that shows it.
 * @return Whether it was copied.
 */
export async function copied(
	link: string,
	field: string
): Promise< boolean > {
	try {
		await window.navigator.clipboard.writeText( link );
		return true;
	} catch {
		const shown = root?.querySelector< HTMLInputElement >( field );
		shown?.focus();
		shown?.select();
		return false;
	}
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
	const block = root?.querySelector( '.cbuild-3d__ar' );
	const within =
		true === block?.contains( block.ownerDocument.activeElement );
	state.ar.failed = true;
	state.ar.ready = false;
	state.status = (
		root?.querySelector( '.cbuild-3d__ar-failed' )?.textContent ?? ''
	).trim();
	// eslint-disable-next-line no-console
	console.warn( `See it at real size failed (${ mode }).`, why );
	realised( state, 'failed', mode );
	if ( within ) {
		// Stryker disable next-line OptionalChaining: equivalent, as the focus was found in AR's block under root.
		root?.querySelector< HTMLElement >( '.cbuild-3d__canvas' )?.focus();
	}
}

/**
 * Close AR, giving its address and its listener back, and hide its button.
 *
 * @param state The store's state.
 */
export function unreal( state: State ): void {
	quick?.close();
	quick = null;
	session?.close();
	session = null;
	threeBoard = null;
	state.ar.ready = false;
	state.ar.plain = false;
	state.ar.failed = false;
	state.ar.desk = false;
	state.ar.denied = false;
	state.ar.copied = '';
	state.ar.qr = '';
	state.ar.link = '';
	state.ar.said = '';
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
	const failed = ( why: unknown ): void => unrealised( state, mode, why );
	const drawn = () => threeBoard?.() ?? null;
	if ( overlay && 'webxr' === route ) {
		session = loaded.webXr(
			immersed( state, shown, {
				overlay,
				board: drawn,
				ready: made,
				failed,
			} )
		);
		return;
	}
	quick = loaded.quickLook( {
		anchor,
		board: drawn,
		offer: offering( state ),
		ready: made,
		failed,
		tapped,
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
		xr: ( window.navigator as unknown as { xr: XRSystem } ).xr,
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
			state.status = (
				root?.querySelector( '.cbuild-3d__ar-denied' )?.textContent ??
				''
			).trim();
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
 * Give AR's models, its session and its listener back: for tests, which give each its own page.
 */
export function resetAr(): void {
	quick?.close();
	quick = null;
	session?.close();
	session = null;
	threeBoard = null;
}
