/**
 * Shows at a press of No risers what its answer will show, until the answer comes or the route's limit puts it back
 * (#228, D-2617), as Next's press does (`press-onward.ts`, D-406, D-512).
 */
import { close, measured } from './boxes';
import { calm } from './motion';
import { renaming } from './press-onward';
import { holdUndo } from './press-undo';
import { root } from './root';
import type { Shown } from './shape';

/**
 * What a press that leaves the slot empty can show before its answer, as the answer will:
 * - the slot's photo goes from the stage, and the others close over it at once, as they would at the answer. Its label
 *   had gone a second late on a real host, and the labels after it moved into its place;
 * - where leaving the slot moves the builder on, as for risers the wheels don't need (`leave.onward`), the "Showing"
 *   line goes, as the next step lists its own, and Next says what the next step's will, as at Next's press. The line
 *   otherwise stayed until the answer and moved with the next step's cards.
 *
 * @param view The view shown.
 */
export function leave( view: Shown ): void {
	const slot = view.step.slot;
	const picture = view.picture;
	// The stage's photos and the count as they were, for the undo.
	const stage = picture && { picture, items: picture.items ?? [] };
	const onward = true === view.step.leave?.onward;
	const more = onward ? view.step.more : undefined;
	const counted = more && { more, count: more.count };
	const renamed = onward ? renaming( view ) : null;
	const removed = true === stage?.items.some( ( item ) => item.key === slot );
	if ( ! removed && ! more && ! renamed ) {
		return;
	}
	const named = renamed?.();
	holdUndo( () => {
		if ( stage ) {
			stage.picture.items = stage.items;
		}
		if ( counted ) {
			counted.more.count = counted.count;
		}
		named?.();
	} );
	if ( more ) {
		more.count = '';
	}
	if ( ! removed || ! stage ) {
		return;
	}
	const was = root
		? measured( [
				...root.querySelectorAll(
					'.cbuild-picture .cbuild-picture__item'
				),
			] )
		: undefined;
	stage.picture.items = stage.items.filter( ( item ) => item.key !== slot );
	// The Interactivity API draws the change on a microtask, so the next frame finds the photos in their new places.
	window.requestAnimationFrame( () => {
		if ( was ) {
			close( was, calm( root ) );
		}
	} );
}
