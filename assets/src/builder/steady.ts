/**
 * Keeps the control the shopper is on where it was on the screen (D-185):
 *
 * - **A view on the same step** is shown with the control where it was, and a control the view folds away hands focus
 *   to its fold's summary.
 * - **A press in WebKit** on a button inside an element the page can focus keeps that element from taking focus, which
 *   would scroll the button from under the pointer (C-26, C-27).
 */
import { refolds } from './press-fold';
import { heldControl } from './held-control';
import { root } from './root';

/**
 * How many times the page is scrolled to bring a control back where it was after a view on the same step: the bar's
 * stuck and unstuck places take two; the third is spare.
 */
const SETTLE_PASSES = 3;

/**
 * Show a view on the same step with the control the shopper is on where it was on the screen: the one with focus in
 * the builder, or else the part picked on the step, as WebKit gives a pressed radio no focus. The first deck's answer
 * starts every later slot on its recommendation, so the picture comes in and the presets go above the step, and Next
 * moved by 166 pixels; WebKit drops a press that starts on a button and ends off it, so a Next pressed as the answer
 * came was lost (CI run 43520699158). The page is scrolled by what the view moved the control, once the Interactivity
 * API has drawn it and before the browser paints, as a browser's own scroll anchoring does where it has one (D-185).
 *
 * @param change What changes the view.
 */
export function steady( change: () => void ): void {
	// With no builder found, there is nothing on it to keep in place.
	const builder = root;
	if ( ! builder ) {
		change();
		return;
	}
	const focused = builder.ownerDocument.activeElement;
	const anchor =
		heldControl() ??
		( focused instanceof HTMLElement &&
		focused !== builder &&
		builder.contains( focused )
			? focused
			: builder.querySelector< HTMLElement >(
					'.cbuild-step input[type="radio"]:checked'
				) );
	const before = anchor?.getBoundingClientRect().top ?? 0;
	// Read before the change, since the press's own fold sets it.
	const refold = refolds( builder );
	change();
	window.requestAnimationFrame( refold );
	if ( ! anchor ) {
		return;
	}
	window.requestAnimationFrame( () => {
		// Focus the view moved to something new was brought into view as it came, and stays where that put it: the
		// deck-alone panel's heading, given focus as the upload's view shows it, was scrolled back under the phone bar
		// (WCAG 2.4.11, 2.4.3; D-4056).
		if ( focusMoved( builder.ownerDocument, focused, anchor ) ) {
			return;
		}
		hold( builder, anchor, anchor === focused, before );
	} );
}

/**
 * Whether the view moved focus to a control of its own: not the one that had it, nor the control held, nor the page.
 *
 * @param page    The builder's document.
 * @param focused What had focus before the view changed.
 * @param anchor  The control held.
 */
function focusMoved(
	page: Document,
	focused: Element | null,
	anchor: HTMLElement
): boolean {
	const now = page.activeElement;
	return now !== focused && now !== anchor && now !== page.body;
}

/**
 * Bring the control the shopper is on back where it was, once the view is drawn.
 *
 * @param builder The builder's element.
 * @param anchor  The control.
 * @param focused Whether it had focus before the view changed.
 * @param before  Where its top was, in pixels from the top of the screen.
 */
function hold(
	builder: HTMLElement,
	anchor: HTMLElement,
	focused: boolean,
	before: number
): void {
	summarise( builder, anchor, focused );
	// A control in the phone bar moves as the bar does: stuck at the foot of the screen, then, once the scroll brings
	// the builder's end into view, at that end. So the scroll is measured again, a few times at most, until the control
	// is back; each pass lays the page out, and none paints (D-267).
	for ( let pass = 0; pass < SETTLE_PASSES; pass++ ) {
		const moved = anchor.isConnected
			? anchor.getBoundingClientRect().top - before
			: 0;
		if ( Math.abs( moved ) < 1 ) {
			return;
		}
		// At once, whatever scroll-behavior the theme gives the page: a smooth one would still be at its start when the
		// pass measures again, and the scroll would not keep the control in place (ROT-F-504, D-185).
		window.scrollBy( { top: moved, behavior: 'instant' } );
	}
}

/**
 * A control the view folds away, as a width once chosen is, hands focus to its fold's summary: the line that now says
 * the width, with Change (the spec reviewer's M10 minor M1). Not where the view has put focus elsewhere already, as
 * Skip in Help me choose's questions does (F35, D-516).
 *
 * @param builder The builder's element.
 * @param anchor  The control.
 * @param focused Whether it had focus before the view changed.
 */
export function summarise(
	builder: HTMLElement,
	anchor: HTMLElement,
	focused: boolean
): void {
	const now = builder.ownerDocument.activeElement;
	const shut =
		focused && ( now === anchor || now === builder.ownerDocument.body )
			? anchor.closest( 'details:not([open])' )
			: null;
	const summary = shut?.querySelector< HTMLElement >( ':scope > summary' );
	if ( summary && ! summary.hidden ) {
		summary.focus();
	}
}

/**
 * Keeps a press on a button inside an element the page can focus, the picture's figure among them, from focusing
 * that element: WebKit focuses no button a pointer presses but hands focus to the nearest such ancestor, and scrolls it
 * into view, which moved the button from under the pointer before the click landed. The click still fires.
 *
 * @param event The mouse going down, on the builder it is listened for on.
 */
export function steadyPress( event: Event ): void {
	const builder = event.currentTarget as Element;
	const control = ( event.target as Element ).closest( 'button' );
	// A button cannot hold another, so the nearest such element that is no button is the button's own ancestor; it
	// counts only inside the builder, and a button the page focuses itself is left alone.
	const focusable = ':not(button)[tabindex="-1"]';
	const inside = builder.querySelectorAll< Element >(
		`${ focusable } button`
	);
	const within = [ ...inside ].some(
		( button ) =>
			button === control &&
			builder.contains( button.closest( focusable ) )
	);
	if ( within ) {
		event.preventDefault();
	}
}
