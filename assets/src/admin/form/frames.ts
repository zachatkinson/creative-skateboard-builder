/**
 * A look at the page now and on each frame after, for what DataForm draws a frame or more after it is asked: the
 * refused fields' controls (draw.ts), a field reached from a link (reach.ts) and a part's panel opened by its address
 * (part-link.ts); and a wait of a few frames, for what React has drawn by then (part-kit.ts, list.ts,
 * list-actions.ts). Each wrote its own (the 1.13.0 release audit's ADM-25, D-3899; the front-end whole read's F4-4,
 * D-3937).
 */

/** Asks for one frame: the page's requestAnimationFrame, or a window's own. */
export type Frame = ( run: () => void ) => unknown;

const nextFrame: Frame = ( run ) => requestAnimationFrame( run );

/**
 * Looks now, then once a frame, until the look says it is done or the frames run out. The last look is told it is the
 * last, so it can settle for what it finds.
 *
 * @param look   Looks once: true when done. Told whether this is the last look.
 * @param frames How many frames to look on after this one, at most.
 * @param frame  What asks for a frame.
 */
export function untilFrames(
	look: ( last: boolean ) => boolean,
	frames: number,
	frame: Frame = nextFrame
): void {
	const again = ( left: number ) => {
		if ( look( left <= 0 ) || left <= 0 ) {
			return;
		}
		frame( () => again( left - 1 ) );
	};
	again( frames );
}

/**
 * Runs once a number of frames have passed.
 *
 * @param frames How many frames, one at least.
 * @param run    What runs then.
 * @param frame  What asks for a frame.
 */
export function afterFrames(
	frames: number,
	run: () => void,
	frame: Frame = nextFrame
): void {
	frame( () =>
		frames > 1 ? afterFrames( frames - 1, run, frame ) : run()
	);
}
