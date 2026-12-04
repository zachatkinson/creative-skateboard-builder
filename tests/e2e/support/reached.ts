import { pieces, type SourceMap } from './source-map';

/**
 * The builder's modules a page ran code of, from one built script's coverage: a module is reached when a function
 * that ran holds a piece of it. The script's own top level runs on every page that loads it, so a piece run only
 * there reaches nothing (W5-cov).
 */

/** A range of the built script and how often it ran, as V8's block coverage gives it. */
export interface Range {
	startOffset: number;
	endOffset: number;
	count: number;
}

/** One function of the built script, with its own range first and its blocks after. */
export interface Ran {
	functionName: string;
	ranges: Range[];
}

/** The folder the builder's modules are in, which a source's path holds. */
export const BUILDER = 'assets/src/builder/';

/**
 * Each offset of the built script, with whether a function ran it: ranges are painted widest first, so a block's own
 * count wins over its function's, and the script's top level and its blocks are painted as not run.
 *
 * @param functions The script's functions, from its coverage.
 * @param length    The built script's length.
 */
export function ranOffsets( functions: Ran[], length: number ): Uint8Array {
	const painted = new Uint8Array( length );
	const all = functions.flatMap( ( ran ) => {
		const [ own ] = ran.ranges;
		const top =
			undefined !== own &&
			0 === own.startOffset &&
			own.endOffset >= length;
		return ran.ranges.map( ( range ) => ( { range, top } ) );
	} );
	all.sort(
		( a, b ) =>
			b.range.endOffset -
			b.range.startOffset -
			( a.range.endOffset - a.range.startOffset )
	);
	for ( const { range, top } of all ) {
		painted.fill(
			! top && range.count > 0 ? 1 : 0,
			range.startOffset,
			Math.min( range.endOffset, length )
		);
	}
	return painted;
}

/**
 * The builder's modules, by their path from the repository's root, that a function which ran holds a piece of.
 *
 * @param functions The script's functions, from its coverage.
 * @param map       The script's source map.
 * @param code      The script's text, as the page loaded it.
 */
export function reached(
	functions: Ran[],
	map: SourceMap,
	code: string
): string[] {
	const ran = ranOffsets( functions, code.length );
	const modules = new Set< string >();
	for ( const piece of pieces( map, code ) ) {
		const at = piece.source.indexOf( BUILDER );
		if ( at >= 0 && 1 === ran[ piece.offset ] ) {
			modules.add( piece.source.slice( at ) );
		}
	}
	return [ ...modules ].sort();
}
