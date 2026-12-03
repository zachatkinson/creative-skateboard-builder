/**
 * The builder's element, which the store's init callback finds, and the board on its stage: read by each of the store's
 * modules, written by the store alone.
 */
/**
 * The builder's own element, as its init callback found it.
 */
export let root: HTMLElement | null = null;

/**
 * Note the builder's element: its init callback's, or none, for a test's new page.
 *
 * @param builder The builder's element.
 */
export function rooted( builder: HTMLElement | null ): void {
	root = builder;
}

/**
 * The board's element on the stage that shows the side now shown.
 *
 * @param turned Whether the top is shown.
 * @param within Where to look: the builder, or the page where none is found yet.
 */
export function board(
	turned: boolean,
	within: ParentNode | null = root
): Element | null {
	return (
		within?.querySelector(
			turned
				? '.cbuild-picture .cbuild-board--top'
				: '.cbuild-picture .cbuild-board:not(.cbuild-board--top)'
		) ?? null
	);
}
