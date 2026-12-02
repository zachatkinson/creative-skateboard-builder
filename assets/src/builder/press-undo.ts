/**
 * Keeps the undo of what a press showed ahead of its answer, until the answer comes or the route's limit stops the
 * press (D-364).
 */

/** Undo a fold made at a press, until the answer comes. */
let unfold: ( () => void ) | undefined;

/**
 * A press showed something ahead of its answer: keep what undoes it.
 *
 * @param undo What undoes it.
 */
export function hold( undo: () => void ): void {
	unfold = undo;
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
