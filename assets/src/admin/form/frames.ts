/**
 * A look at the page now and on each frame after, for what DataForm draws a frame or more after it is asked: the
 * refused fields' controls (draw.ts) and a field reached from a link (reach.ts). Each wrote its own countdown (the
 * 1.13.0 release audit's ADM-25, D-3899).
 */

/**
 * Looks now, then once a frame, until the look says it is done or the frames run out. The last look is told it is the
 * last, so it can settle for what it finds.
 *
 * @param look   Looks once: true when done. Told whether this is the last look.
 * @param frames How many frames to look on after this one, at most.
 */
export function untilFrames(
	look: ( last: boolean ) => boolean,
	frames: number
): void {
	const again = ( left: number ) => {
		if ( look( left <= 0 ) || left <= 0 ) {
			return;
		}
		requestAnimationFrame( () => again( left - 1 ) );
	};
	again( frames );
}
