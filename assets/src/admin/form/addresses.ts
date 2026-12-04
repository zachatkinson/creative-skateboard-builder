/**
 * Splits a column's words around the web addresses in them, each named by its site (D-1000).
 */

/** A piece of a column's words: words as they are, or a web address with the site that names it. */
export type Piece = { words: string } | { href: string; site: string };

/**
 * A column's words in pieces, each web address in them apart, with its site to name it by, such as
 * "independenttrucks.com" for `https://www.independenttrucks.com/trucks`: a maker's chart names its source by its
 * address, which wrapped over five lines (D-1000). Only http and https addresses are taken; a stop or bracket after
 * one is the sentence's.
 *
 * @param text The words.
 */
export function addresses( text: string ): Piece[] {
	const pieces: Piece[] = [];
	let from = 0;
	for ( const found of text.matchAll( /https?:\/\/[^\s<>"]+/gi ) ) {
		const href = found[ 0 ].replace( /[.,;:!?)\]]+$/, '' );
		let site: string;
		try {
			site = new URL( href ).hostname.replace( /^www\./, '' );
		} catch {
			continue;
		}
		if ( found.index > from ) {
			pieces.push( { words: text.slice( from, found.index ) } );
		}
		pieces.push( { href, site } );
		from = found.index + href.length;
	}
	if ( from < text.length ) {
		pieces.push( { words: text.slice( from ) } );
	}
	return pieces;
}
