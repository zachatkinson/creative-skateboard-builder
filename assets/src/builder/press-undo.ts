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
