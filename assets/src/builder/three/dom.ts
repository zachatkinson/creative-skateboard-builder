/**
 * The 3D view's one reach into the page's DOM beside its canvas (F1-12 of the 1.13.0 audit): needs.ts holds the stage's
 * types and their defaults, and this the helper the index, the stage and the lighting share.
 */

/**
 * The window a canvas is drawn in: its page's own, or the script's where the page has none.
 *
 * @param canvas The canvas.
 */
export function windowOf(
	canvas: HTMLCanvasElement
): Window & typeof globalThis {
	return canvas.ownerDocument.defaultView ?? window;
}
