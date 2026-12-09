/**
 * Shows at Next's press to another step what its answer will show, until the answer comes or the route's limit puts it
 * back (D-406, D-408, D-512).
 */
import { holdUndo } from './press-undo';
import type { Shown } from './shape';

/**
 * What Next's press to another step can show before its answer, as the answer will (D-406, D-408, D-512):
 * - the deck step's width line goes, as no later step asks the width, with the "Showing" line, as the answer lists the
 *   next step's own. It otherwise stayed until the answer, a second late on a real host, took it and moved the cards up
 *   under the heading;
 * - on the first step, which has no Back, the bar's Back comes, as the next step's: the view gives its words. It
 *   otherwise came in with the answer, narrowed the total and moved Next;
 * - Next says what the next step's Next will, and goes where it will (`next.ahead`, #228, D-2615, D-2780). The answer
 *   otherwise renamed it a second late, and on a phone a name that takes two lines where the last took one moved its
 *   words.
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
	const { step } = view;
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
	const width = step.shelf?.width?.shown ? step.shelf.width : null;
	const back = view.bar?.back;
	const ahead = back && ! back.shown && '' !== back.ahead.url ? back : null;
	const renamed = renaming( view );
	if ( ! width && ! ahead && ! renamed ) {
		return null;
	}
	return () => {
		holdUndo( backward( step, width, ahead, renamed?.() ) );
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

/**
 * What gives the bar's Next the words and the step the next step's Next will have, and returns what puts its own back;
 * null where the view has none to give, as on the last step, whose Next goes to the review (#228, D-2615). Words alone
 * said one step while a press went to another (D-2780).
 *
 * @param view The view shown.
 */
export function renaming( view: Shown ): ( () => () => void ) | null {
	const next = view.bar?.next;
	if ( ! next?.ahead.text ) {
		return null;
	}
	return () => {
		const { text, value } = next;
		next.text = next.ahead.text;
		next.value = next.ahead.value;
		return () => {
			next.text = text;
			next.value = value;
		};
	};
}

/**
 * What leaves the step as it was before Next's press, where the rate limit or the store's limit stops it (D-364).
 *
 * @param step    The view's step.
 * @param width   The width line Next's press hides, if it does.
 * @param ahead   The bar's Back Next's press brings, if it does.
 * @param renamed What puts back Next's own words, where the press gave it the next step's.
 */
function backward(
	step: Shown[ 'step' ],
	width: Shown[ 'step' ][ 'shelf' ][ 'width' ] | null,
	ahead: NonNullable< Shown[ 'bar' ] >[ 'back' ] | null,
	renamed?: () => void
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
		renamed?.();
	};
}
