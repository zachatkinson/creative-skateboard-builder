/**
 * Keeps the control the shopper is on where it was on the screen while a view on the same step is shown (D-185).
 */
import { foldedAtPress } from './foretell';
import { held } from './press';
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
		held ??
		( focused instanceof HTMLElement &&
		focused !== builder &&
		builder.contains( focused )
			? focused
			: builder.querySelector< HTMLElement >(
					'.cbuild-step input[type="radio"]:checked'
				) );
	const before = anchor?.getBoundingClientRect().top ?? 0;
	// The view that answers a width folded at its press leaves the widths as they are: the press closed them, so they
	// are open only where the shopper pressed Change before the answer came. Read before the change, since the press's
	// own fold sets it.
	const kept = foldedAtPress();
	change();
	window.requestAnimationFrame( () => refold( builder, kept ) );
	if ( ! anchor ) {
		return;
	}
	window.requestAnimationFrame( () =>
		hold( builder, anchor, anchor === focused, before )
	);
}

/**
 * Fold the widths behind the chosen one's line again. Once a width is chosen the widths fold behind its line after
 * every answer. Change opens them natively, and the server's `asking` stays false throughout, so the bound `open`
 * never changes and would leave them open.
 *
 * @param builder The builder's element.
 * @param kept    Whether the view answers a width folded at its press, whose widths the shopper may have opened since.
 */
function refold( builder: HTMLElement, kept: boolean ): void {
	builder
		.querySelectorAll< HTMLDetailsElement >( 'details.cbuild-width__pick' )
		.forEach( ( fold ) => {
			const line =
				fold.querySelector< HTMLElement >( ':scope > summary' );
			if ( line && ! ( kept && fold.open ) ) {
				fold.open = true === line.hidden;
			}
		} );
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
	// A control the view folds away, as a width once chosen is, hands focus to its fold's summary: the line that now
	// says the width, with Change (the spec reviewer's M10 minor M1). Not where the view has put focus elsewhere
	// already, as Skip in Help me choose's questions does (F35, D-516).
	const now = builder.ownerDocument.activeElement;
	const fold =
		focused && ( now === anchor || now === builder.ownerDocument.body )
			? anchor.closest( 'details:not([open])' )
			: null;
	const summary = fold?.querySelector< HTMLElement >( ':scope > summary' );
	if ( summary && ! summary.hidden ) {
		summary.focus();
	}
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
