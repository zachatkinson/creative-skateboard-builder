/**
 * See it at real size (1.6.0, M16): the store's side of AR, which the builder's script keeps. AR's opening, its
 * models, its session, the desktop's QR code and the link it shares are `ar-open.ts`, in the 3D view's chunk by its
 * chunk name, as nothing of them runs before that chunk is in (D-3940, amending D-1861). Until the view opens there is
 * no AR to tell or to press: its button shows only once AR's opening has said it is ready, or that the device is a
 * desktop.
 */
import type { Renderer } from './picture';
import type { State } from './shape';

/** AR's opening, once the 3D view's chunk is in and the view has opened. */
let opened: typeof import( './ar-open' ) | null = null;

/** The store's view the 3D view last drew: a view after it is an answer whose scene is still to be drawn (#267). */
let drawnView: State[ 'view' ] | null = null;

/**
 * Forget AR's opening and the view the 3D view last drew: for a test, which gives each its own page (FRT-609, D-2023).
 */
export function forgetAr(): void {
	opened = null;
	drawnView = null;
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
	opened?.closeAr();
	Object.assign( state.ar, arAtRest() );
}

/**
 * Offer See it at real size once the 3D view is open (M16), from AR's opening: in the 3D view's chunk, which the
 * opening has loaded already, so asking for it again makes no request (D-3940).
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
	opened = await import(
		/* webpackChunkName: "builder/three" */ './ar-open'
	);
	await opened.real( state, chunk, current, renderer, () => drawnView );
}

/**
 * The 3D view's board changed: AR's model is made again from it, where AR is offered.
 */
export function arChanged(): void {
	opened?.changed();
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
 * A pick was sent: until its answer is in, Quick Look opens nothing and makes nothing (#257, D-2170).
 */
export function arPicked(): void {
	opened?.picked();
}

/**
 * The answer to the moves sent is in, or failed: a model a pick held is made from the board shown.
 */
export function arAnswered(): void {
	opened?.answered();
}

/**
 * A new view may bring a new total, a build now ready for the cart, or another link (D-1044): Quick Look is offered it.
 *
 * @param state The store's state.
 */
export function offerAgain( state: State ): void {
	opened?.offerAgain( state );
}

/**
 * See it at real size pressed (D-902, D-906, D-1046): handed to AR's opening, which is in by the time its button
 * shows, in the same task, so WebXR's session is asked for and Quick Look opened inside the press, which the browser
 * then counts the shopper's own.
 *
 * @param state The store's state.
 */
export async function pressAr( state: State ): Promise< void > {
	await opened?.pressAr( state );
}

/**
 * Turn the board WebXR placed by a step (D-907).
 *
 * @param by The step: 1 to the left, -1 to the right.
 */
export function turnAr( by: 1 | -1 ): void {
	opened?.turnAr( by );
}

/**
 * End WebXR's session (D-907).
 */
export function exitAr(): void {
	opened?.exitAr();
}
