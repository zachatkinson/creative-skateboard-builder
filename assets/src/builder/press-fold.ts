/**
 * Folds the width question at a width's press, as its answer will, until the answer comes or the route's limit puts it
 * back (F20, #118; D-356).
 */
import { holdUndo, hush } from './press-undo';
import { root } from './root';
import type { Shown } from './shape';

/** Whether the next view shown answers a width folded at its press, whose widths the shopper may have opened since. */
let pressFolded = false;

/**
 * Forget a width folded at its press: for a test, which gives each its own page (TEST-3, D-2023).
 */
export function forgetFold(): void {
	pressFolded = false;
}

/**
 * Fold the width question to its chosen line at the press of a width, as its answer will: the widths behind the line
 * that says the one pressed, with Change, and the step's list, which the answer fills, under it (F20, #118; D-356).
 * The ready builds wait for the answer out of sight, in their place (`data-folded`), so the decks it brings take it
 * rather than push them down, and the page under the builder does not move twice. The step's lead, the guided
 * start and a smart swap's notice go at the press too, as the answer takes them (F30, D-405). Null where the press is
 * no width the step asks for.
 *
 * @param view   The view shown.
 * @param button The button pressed.
 */
export function folding(
	view: Shown,
	button: HTMLElement | null | undefined
): ( () => void ) | null {
	const width = view.step.shelf?.width;
	if (
		! button ||
		! width?.asking ||
		button.getAttribute( 'name' ) !== width.name
	) {
		return null;
	}
	const value = button.getAttribute( 'value' );
	const pressed = width.options.find( ( option ) => option.value === value );
	if ( ! pressed ) {
		return null;
	}
	return () => {
		// A press the rate limit or the store's limit stops asks the question again, with the width it pressed (D-364).
		// "Showing 0 of 0" until the answer lists the decks: a line the cards would push down.
		const heard = hush( view.step.more );
		holdUndo( refolding( view, width, button, heard ) );
		fold( view, width, pressed );
	};
}

/** The width question as the view gives it. */
type Width = Shown[ 'step' ][ 'shelf' ][ 'width' ];

/**
 * What asks the width question again as it was before its press, with focus on the width pressed.
 *
 * @param known  The view shown.
 * @param width  Its width question.
 * @param button The button pressed.
 * @param heard  What puts back the "Showing" line the press emptied.
 */
function refolding(
	known: Shown,
	width: Width,
	button: HTMLElement,
	heard: () => void
): () => void {
	const said = width.chosen ?? '';
	const was = width.options.map( ( option ) => option.pressed );
	const { step, guide, swapped: notice } = known;
	const led = true === step.hasLead;
	const guided = true === guide?.shown;
	const noticed = true === notice?.shown;
	return () => {
		pressFolded = false;
		width.asking = true;
		width.chosen = said;
		width.options.forEach( ( option, at ) => {
			option.pressed = was[ at ] ?? 'false';
		} );
		heard();
		step.hasLead = led;
		if ( guide ) {
			guide.shown = guided;
		}
		if ( notice ) {
			notice.shown = noticed;
		}
		window.requestAnimationFrame( () => button.focus() );
	};
}

/**
 * Fold the width question to the line that says the width pressed, as its answer will.
 *
 * @param known   The view shown.
 * @param width   Its width question.
 * @param pressed The width pressed.
 */
function fold(
	known: Shown,
	width: Width,
	pressed: Width[ 'options' ][ number ]
): void {
	const { step, guide, swapped: notice } = known;
	width.asking = false;
	width.chosen = pressed.text;
	for ( const option of width.options ) {
		option.pressed = option === pressed ? 'true' : 'false';
	}
	root?.setAttribute( 'data-folded', '' );
	pressFolded = true;
	// The step's lead and the guided start go with a width, as the answer will take them (D-360, D-404): gone at the
	// press, within the 500 ms CLS leaves out, they leave the late answer nothing to move up (F30, D-405). Builds the
	// guide was asked for stay, as the answer keeps them.
	step.hasLead = false;
	if ( guide && true !== guide.asked ) {
		guide.shown = false;
	}
	// A smart swap's notice lasts until the next move, which this is, so the answer takes it too (#135, D-397).
	if ( notice ) {
		notice.shown = false;
	}
	passBy( step );
}

/**
 * Who the board is for passed by at a width's or a deck's press, as the answer will have it: gone at the press, not once
 * the builder is busy with a slow answer, it leaves a late answer nothing to move (#380, D-3803).
 *
 * @param step The step's view.
 */
export function passBy( step: Shown[ 'step' ] ): void {
	if ( step.for ) {
		step.for.shown = false;
	}
}

/**
 * Read, before a view on the same step changes, whether it answers a width folded at its press, which the shopper may
 * have opened since; give back what folds the widths again once it is drawn.
 *
 * @param builder The builder's element.
 */
export function refolds( builder: HTMLElement ): () => void {
	const kept = pressFolded;
	pressFolded = false;
	return () => refold( builder, kept );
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
		.forEach( ( pick ) => {
			const line =
				pick.querySelector< HTMLElement >( ':scope > summary' );
			if ( line && ! ( kept && pick.open ) ) {
				pick.open = true === line.hidden;
			}
		} );
}
