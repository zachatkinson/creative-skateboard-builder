/**
 * Words said in a polite live region, said again when they are what it already holds: a region says nothing when its
 * words are set to the same words, so it is emptied, and they come back on the next frame unless something else has
 * spoken meanwhile (M11 audit, finding 6; S9-11).
 */

/**
 * Say words in a region's slot of the store.
 *
 * @param on    What holds the region's words.
 * @param key   The region's slot.
 * @param words What to say.
 */
export function sayAgain< K extends string >(
	on: Record< K, string >,
	key: K,
	words: string
): void {
	if ( on[ key ] !== words ) {
		on[ key ] = words;
		return;
	}
	on[ key ] = '';
	window.requestAnimationFrame( () => {
		if ( '' === on[ key ] ) {
			on[ key ] = words;
		}
	} );
}
