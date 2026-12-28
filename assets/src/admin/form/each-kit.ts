/**
 * Each of a page's kits mounted by itself (the 1.11.0 audit's ALL-H-7, D-3345): one that throws is left as the server
 * drew it, which works alone (principle 1), and why is reported, not dropped, as the variations' are (ALL-F2-5,
 * D-2425); the kits after it still mount.
 *
 * @param kits  The kits.
 * @param mount What mounts one.
 * @return What gives back each kit mounted.
 */
export function eachKit(
	kits: Iterable< HTMLElement >,
	mount: ( kit: HTMLElement ) => () => void
): Array< () => void > {
	return Array.from( kits ).flatMap( ( kit ) => {
		const giveBack = tried( kit, mount );
		return null === giveBack ? [] : [ giveBack ];
	} );
}

/**
 * One kit mounted, or left as the server drew it with why reported: the page's kits and each variation's read it (the
 * 1.14.0 audit's ADM-606).
 *
 * @param kit   The kit.
 * @param mount What mounts it.
 * @return What gives it back, or null where it threw.
 */
export function tried(
	kit: HTMLElement,
	mount: ( kit: HTMLElement ) => () => void
): ( () => void ) | null {
	try {
		return mount( kit );
	} catch ( error ) {
		reportError( error );
		return null;
	}
}
