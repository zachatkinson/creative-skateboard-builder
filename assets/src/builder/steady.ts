/**
 * Keeps the control the shopper is on where it was on the screen while a view on the same step is shown (D-185).
 */
import { refolds, summarise } from './press-fold';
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
	window.requestAnimationFrame( () =>
		hold( builder, anchor, anchor === focused, before )
	);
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
		window.scrollBy( 0, moved );
	}
}
