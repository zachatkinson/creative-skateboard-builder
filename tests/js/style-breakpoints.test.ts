/**
 * The builder's stylesheet asks for widths only at its named breakpoints (D-1298), so two rules meant for either side
 * of one width never leave a sliver between them, as a max-width of 63.99rem beside a min-width of 64rem did.
 */
import { describe, expect, it } from 'vitest';
import { builderCss } from './support/builder-css';

/** The breakpoints' queries, as the mixin writes them. */
const NAMED = [
	'@container cbuild (width >= 64rem)',
	'@container cbuild (width < 64rem)',
	'@container cbuild (width >= 48rem)',
	'@container cbuild (width < 48rem)',
	'@container cbuild (width <= 30rem)',
	'@container cbuild (width < 22.5rem)',
	'@container cbuild (width < 26rem)',
	'@container cbuild (width < 15rem)',
	'@container cbuild-bar (width <= 19rem)',
	'@media (orientation: landscape) and (max-height: 30rem)',
	'@media not ((orientation: landscape) and (max-height: 30rem))',
	'@media (320px <= width < 64rem) and (height >= 20rem)',
	'@media (width < 320px), (height < 20rem)',
	'@media (width < 48rem)',
	'@media (width >= 48rem)',
];

describe( "the stylesheet's breakpoints", () => {
	const stylesheet = builderCss();

	it( 'asks for a width or a height only at a named breakpoint', () => {
		expect( stylesheet.warnings ).toEqual( [] );
		const asked = [
			...stylesheet.css.matchAll(
				/@(?:container|media)[^{]*?\d(?:rem|px)[^{]*/g
			),
		].map( ( found ) =>
			// Sass joins a breakpoint nested in a feature query, as `(scripting: enabled)`, into one query.
			found[ 0 ].trim().replace( /\(scripting: \w+\) and /, '' )
		);
		expect( asked.length ).toBeGreaterThan( 0 );
		expect(
			[ ...new Set( asked ) ].filter(
				( query ) => ! NAMED.includes( query )
			)
		).toEqual( [] );
	} );
} );
