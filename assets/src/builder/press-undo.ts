/**
 * Keeps the undo of what a press showed ahead of its answer, a width folded (`press-fold.ts`) or the next step shown
 * at Next's press (`press-onward.ts`), until the answer comes or the route's limit stops the press (D-364, C-28).
 */

/** What undoes what the last press showed ahead of its answer, until the answer comes. */
let undo: ( () => void ) | undefined;

/**
 * A press showed something ahead of its answer: keep what undoes it.
 *
 * @param undoes What undoes it.
 */
export function holdUndo( undoes: () => void ): void {
	undo = undoes;
}

/**
 * A view is shown: what its press showed is the view's from now.
 */
export function forgetUndo(): void {
	undo = undefined;
}

/**
 * The route's limit stopped a press: undo what it showed, if anything.
 */
export function undoPress(): void {
	undo?.();
	undo = undefined;
}

/**
 * Empty the step's "Showing" line ahead of an answer that lists another step's, or no cards yet, and give what puts it
 * back where a limit stops the press (D-356, D-406, D-2617): the width's press, Next's and No risers' share it (D-2783).
 *
 * @param more The step's "Showing" line, if it has one.
 */
export function hush( more: { count?: string } | undefined ): () => void {
	if ( ! more ) {
		return () => undefined;
	}
	// A line the route sent with no count in it is put back empty.
	const counted = more.count ?? '';
	more.count = '';
	return () => {
		more.count = counted;
	};
}
