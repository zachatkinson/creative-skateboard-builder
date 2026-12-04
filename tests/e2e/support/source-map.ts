/**
 * Where each mapped piece of a built script came from, decoded from its source map's Base64 VLQ mappings (Source Map
 * v3): the offset in the built file each piece starts at, with the source it was written in.
 */

/** The map fields the decoding reads. */
export interface SourceMap {
	sources: string[];
	mappings: string;
}

/** One mapped piece: where it starts in the built file, and the source it came from. */
export interface Piece {
	offset: number;
	source: string;
}

const DIGITS =
	'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';

/**
 * A segment's fields, each a Base64 VLQ: five bits of value a digit, the sixth bit saying another digit follows, and
 * the lowest bit of the whole value its sign.
 *
 * @param segment One segment of the mappings, between commas.
 */
export function fields( segment: string ): number[] {
	const values: number[] = [];
	let value = 0;
	let shift = 0;
	for ( const char of segment ) {
		const digit = DIGITS.indexOf( char );
		if ( digit < 0 ) {
			throw new Error( `"${ char }" is not a Base64 digit.` );
		}
		value += ( digit % 32 ) * 2 ** shift;
		shift += 5;
		if ( digit < 32 ) {
			values.push( value % 2 ? -( value - 1 ) / 2 : value / 2 );
			value = 0;
			shift = 0;
		}
	}
	return values;
}

/**
 * The offset each line of a file starts at, so a line and a column become an offset.
 *
 * @param code The built file's text.
 */
function lineStarts( code: string ): number[] {
	const starts = [ 0 ];
	for (
		let at = code.indexOf( '\n' );
		at >= 0;
		at = code.indexOf( '\n', at + 1 )
	) {
		starts.push( at + 1 );
	}
	return starts;
}

/**
 * Every mapped piece of a built file, in the file's order. A segment with one field maps to no source, and is left
 * out; the column and the source index carry on from the segment before, the column only within its line.
 *
 * @param map  The built file's source map.
 * @param code The built file's text, which the offsets are into.
 */
export function pieces( map: SourceMap, code: string ): Piece[] {
	const starts = lineStarts( code );
	const found: Piece[] = [];
	let source = 0;
	map.mappings.split( ';' ).forEach( ( line, index ) => {
		let column = 0;
		for ( const segment of line.split( ',' ) ) {
			if ( '' === segment ) {
				continue;
			}
			const [ columnStep = 0, sourceStep ] = fields( segment );
			column += columnStep;
			if ( undefined === sourceStep ) {
				continue;
			}
			source += sourceStep;
			const name = map.sources[ source ];
			if ( undefined !== name ) {
				found.push( {
					offset: ( starts[ index ] ?? code.length ) + column,
					source: name,
				} );
			}
		}
	} );
	return found;
}
