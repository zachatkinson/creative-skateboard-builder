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
		try {
			return [ mount( kit ) ];
		} catch ( error ) {
			reportError( error );
			return [];
		}
	} );
}
