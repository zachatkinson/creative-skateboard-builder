/**
 * The pixel ratio the 3D view draws at: the screen's, capped lower on a device with little memory.
 */
/** The highest pixel ratio drawn, and the highest on a device with little memory. */
export const RATIO = { most: 2, low: 1.5, lowMemory: 4 } as const;

/**
 * The pixel ratio to draw at: the screen's, capped.
 *
 * @param screen The screen's own ratio.
 * @param memory The device's memory in GB, where it says.
 */
export function ratio( screen: number, memory: number | undefined ): number {
	// A device that says nothing of its memory is taken to have plenty.
	const cap =
		( memory ?? Infinity ) <= RATIO.lowMemory ? RATIO.low : RATIO.most;
	return Math.min( screen > 0 ? screen : 1, cap );
}
