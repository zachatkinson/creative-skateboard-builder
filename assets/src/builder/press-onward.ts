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
		holdUndo( backward( step, width, ahead ) );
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
