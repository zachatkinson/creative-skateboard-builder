/**
 * Folds the width question at a width's press, and Next's step begins at its press, as their answers will show them,
 * until the answer comes or the route's limit puts them back (F20, #118; D-356, D-406).
 */
import { root } from './root';
import type { Shown } from './shape';

/** Undo a fold made at a press, until the answer comes. */
let unfold: ( () => void ) | undefined;

/** Whether the next view shown answers a width folded at its press, whose widths the shopper may have opened since. */
let pressFolded = false;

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
	const known = view as Widthed;
	const width = known.step.shelf?.width;
	if (
		! button ||
		true !== width?.asking ||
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
		unfold = refolding( known, width, button );
		fold( known, width, pressed );
	};
}

/** The width question as the view gives it. */
interface Width {
	name?: string;
	asking?: boolean;
	chosen?: string;
	options: {
		value: string;
		text: string;
		pressed: string;
	}[];
}

/** What a width's press reads and changes of the view. */
interface Widthed {
	guide?: { shown?: boolean; asked?: boolean };
	swapped?: { shown?: boolean };
	step: {
		hasLead?: boolean;
		more?: { count?: string };
		shelf?: { width?: Width };
	};
}

/**
 * What asks the width question again as it was before its press, with focus on the width pressed.
 *
 * @param known  The view shown.
 * @param width  Its width question.
 * @param button The button pressed.
 */
function refolding(
	known: Widthed,
	width: Width,
	button: HTMLElement
): () => void {
	const said = width.chosen ?? '';
	const was = width.options.map( ( option ) => option.pressed );
	const { step, guide, swapped: notice } = known;
	const more = step.more;
	const counted = more?.count ?? '';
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
		if ( more ) {
			more.count = counted;
		}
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
	known: Widthed,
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
	// "Showing 0 of 0" until the answer lists the decks: a line the cards would push down.
	if ( step.more ) {
		step.more.count = '';
	}
}

/**
 * What Next's press to another step can show before its answer, as the answer will (D-406, D-408, D-512):
 * - the deck step's width line goes, as no later step asks the width, with the "Showing" line, as the answer lists the
 *   next step's own. It otherwise stayed until the answer, a second late on a real host, took it and moved the cards up
 *   under the heading;
 * - on the first step, which has no Back, the bar's Back comes, as the next step's: the view gives its words. It
 *   otherwise came in with the answer, narrowed the total and moved Next.
 *
 * Null where the press is no Next to another step, or there is nothing to show.
 *
 * @param view   The view shown.
 * @param button The button pressed.
 */
export function onward(
	view: Shown,
	button: HTMLElement | null | undefined
): ( () => void ) | null {
	const step = ( view as Onward ).step;
	const to = step.next?.value;
	if (
		! button ||
		! to ||
		to === step.slot ||
		button.getAttribute( 'name' ) !== step.stepName ||
		button.getAttribute( 'value' ) !== to
	) {
		return null;
	}
	const width = true === step.shelf?.width?.shown ? step.shelf.width : null;
	const back = view.bar?.back;
	const ahead = back && ! back.shown && '' !== back.ahead.url ? back : null;
	if ( ! width && ! ahead ) {
		return null;
	}
	return () => {
		unfold = backward( step, width, ahead );
		if ( width ) {
			width.shown = false;
			if ( step.more ) {
				step.more.count = '';
			}
		}
		if ( ahead ) {
			ahead.shown = true;
			ahead.url = ahead.ahead.url;
			ahead.label = ahead.ahead.label;
		}
	};
}

/** What Next's press reads and changes of the view's step. */
interface Onward {
	step: {
		slot?: string;
		stepName?: string;
		next?: { value?: string };
		more?: { count?: string };
		shelf?: { width?: { shown?: boolean } };
	};
}

/**
 * What leaves the step as it was before Next's press, where the rate limit or the store's limit stops it (D-364).
 *
 * @param step  The view's step.
 * @param width The width line Next's press hides, if it does.
 * @param ahead The bar's Back Next's press brings, if it does.
 */
function backward(
	step: Onward[ 'step' ],
	width: { shown?: boolean } | null,
	ahead: NonNullable< Shown[ 'bar' ] >[ 'back' ] | null
): () => void {
	const more = step.more;
	const counted = more?.count ?? '';
	const was = ahead
		? { back: ahead, url: ahead.url, label: ahead.label }
		: null;
	return () => {
		if ( width ) {
			width.shown = true;
			if ( more ) {
				more.count = counted;
			}
		}
		if ( was ) {
			was.back.shown = false;
			was.back.url = was.url;
			was.back.label = was.label;
		}
	};
}

/**
 * A view is shown: a fold made at its press is the view's from now.
 */
export function forgetFold(): void {
	unfold = undefined;
}

/**
 * The route's limit stopped a press: undo the fold made at it, if any.
 */
export function unfolded(): void {
	unfold?.();
	unfold = undefined;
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
