/**
 * Reads the board's maple colour a shop set in CSS, `--cbuild-maple` on the 3D view's canvas (options audit L3, D-601).
 */

/**
 * A colour a shop set in CSS, as `#rrggbb`, or none where it set none, or one no canvas can paint, or one that is not
 * opaque: the board's maple is a wood's (options audit L3, D-601). A canvas's pen says any CSS colour back as
 * `#rrggbb` when it is opaque, and keeps what it had for one it can't read, so it is asked over two grounds.
 *
 * @param said What the property holds.
 * @param pen  A canvas's 2D context, or none.
 */
export function colour(
	said: string,
	pen: Pick< OffscreenCanvasRenderingContext2D, 'fillStyle' > | null
): string | undefined {
	if ( ! pen ) {
		return undefined;
	}
	// An empty colour is one no pen reads: it keeps what it had.
	const asked = said.trim();
	const over = ( ground: string ): string => {
		pen.fillStyle = ground;
		pen.fillStyle = asked;
		return String( pen.fillStyle );
	};
	const read = over( '#000000' );
	return read === over( '#ffffff' ) && /^#[0-9a-f]{6}$/.test( read )
		? read
		: undefined;
}

/**
 * The maple colour set on the canvas, or none.
 *
 * @param canvas The 3D view's canvas.
 * @param view   Its window.
 * @param reader A new canvas, off the page, whose pen reads the colour, or none where the browser can't make one.
 */
export function maple(
	canvas: HTMLCanvasElement,
	view: Window,
	reader: OffscreenCanvas | null
): string | undefined {
	return colour(
		view.getComputedStyle( canvas ).getPropertyValue( '--cbuild-maple' ),
		reader?.getContext( '2d' ) ?? null
	);
}
