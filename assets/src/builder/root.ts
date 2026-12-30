/**
 * The builder's element, which the store's init callback finds, and the board on its stage: read by each of the store's
 * modules, written by the store alone.
 */
/**
 * The builder's own element, as its init callback found it.
 */
export let root: HTMLElement | null = null;

/** The graphic editor on the stage, by its block's class, which only its section carries: the server writes its anchor once (FRT-301); its one home (D-4269). */
export const EDITOR = '.cbuild-graphic';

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

/**
 * The bar's estimate, where the builder has one: what its moment fades and the room a pick keeps holds (D-2783).
 */
export function estimateOf(): HTMLElement | null {
	return (
		root?.querySelector< HTMLElement >( '.cbuild-bar__estimate' ) ?? null
	);
}

/**
 * The builder's bar, where it has one (FRT-608).
 *
 * @param within The builder's element.
 */
export function barOf( within: ParentNode ): HTMLElement | null {
	return within.querySelector< HTMLElement >( '.cbuild-bar' );
}

/**
 * The builder's stage, where it has one (FRT-608).
 *
 * @param within The builder's element.
 */
export function stageOf( within: ParentNode ): HTMLElement | null {
	return within.querySelector< HTMLElement >( '.cbuild__stage' );
}

/**
 * Whether an element is there and drawn: not hidden, nor in a hidden part, as the bar is on a desktop (the 1.15.0
 * audit's F-5).
 *
 * @param element The element, the bar or the stage, where the builder has one.
 */
export function onScreen(
	element: HTMLElement | null
): element is HTMLElement {
	return !! element && 0 !== element.getClientRects().length;
}

/**
 * Whether an element sticks where the screen meets it, as the stage at the top and the bar at the foot do on a phone
 * (the 1.15.0 audit's F-5).
 *
 * @param element The element, the stage or the bar.
 */
export function sticky( element: Element ): boolean {
	return 'sticky' === getComputedStyle( element ).position;
}

/**
 * The builder's panel, where it has one (FRT-608).
 *
 * @param within The builder's element.
 */
export function panelOf( within: ParentNode ): HTMLElement | null {
	return within.querySelector< HTMLElement >( '.cbuild__body' );
}
