/**
 * The 3D view's one reach into the page's DOM beside its canvas (F1-12 of the 1.13.0 audit): needs.ts holds the stage's
 * types and their defaults, and this the helpers the index, the stage, the lighting and AR's export share.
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

/**
 * A canvas off the page, or none where the browser has no OffscreenCanvas: no element is made, so gate 14 reads the
 * chunk as it reads the rest of the builder (S5-5, FRT-706).
 *
 * @param width  Its width, in pixels.
 * @param height Its height, in pixels.
 */
export function offscreen(
	width: number,
	height: number
): OffscreenCanvas | null {
	return 'function' === typeof OffscreenCanvas
		? new OffscreenCanvas( width, height )
		: null;
}
