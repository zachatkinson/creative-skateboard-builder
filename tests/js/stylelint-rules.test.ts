/**
 * The stylesheet's own Stylelint rules (D-1297): each refuses its case through the project's configuration.
 */
import { describe, expect, it } from 'vitest';
// eslint-disable-next-line import/no-extraneous-dependencies -- Stylelint comes with @wordpress/scripts, which runs it on this tree.
import stylelint from 'stylelint';

/**
 * The rules a stylesheet breaks, linted with the project's configuration, as `npm run lint:css` lints it
 * through Stylelint: in this process, through Stylelint's own API, as a child `npx stylelint` per case timed out at
 * 5 s under three lanes' load (D-1576).
 *
 * @param code The stylesheet.
 */
async function broken( code: string ): Promise< string[] > {
	const { results } = await stylelint.lint( {
		code,
		codeFilename: 'assets/src/builder/style/_probe.scss',
	} );
	const [ result ] = results;
	if ( ! result ) {
		throw new Error( 'Stylelint gave no result.' );
	}
	return [
		...new Set( result.warnings.map( ( found ) => found.rule ) ),
	].sort();
}

describe( "the stylesheet's Stylelint rules", () => {
	it( 'passes a plain rule', async () => {
		expect( await broken( '.cbuild-a {\n\tcolor: #000;\n}\n' ) ).toEqual(
			[]
		);
	} );

	it( 'refuses a property set twice in one block', async () => {
		expect(
			await broken( '.cbuild-a {\n\tcolor: #000;\n\tcolor: #fff;\n}\n' )
		).toEqual( [ 'declaration-block-no-duplicate-properties' ] );
	} );

	it( 'refuses a weaker selector after a stronger one for the same element', async () => {
		expect(
			await broken(
				'.cbuild-a .cbuild-b {\n\tcolor: #000;\n}\n\n.cbuild-b {\n\tcolor: #fff;\n}\n'
			)
		).toEqual( [ 'no-descending-specificity' ] );
	} );

	it( 'passes nesting three deep, and refuses four', async () => {
		const nest = ( depth: number ): string =>
			0 === depth
				? 'color: #000;'
				: `.cbuild-n${ depth } {\n${ nest( depth - 1 ) }\n}`;
		expect( await broken( `${ nest( 4 ) }\n` ) ).toEqual( [] );
		expect( await broken( `${ nest( 5 ) }\n` ) ).toEqual( [
			'max-nesting-depth',
		] );
	} );

	it( 'passes six classes of weight, and refuses seven', async () => {
		const weight = ( count: number ): string =>
			Array.from(
				{ length: count },
				( _, at ) => `.cbuild-w${ at }`
			).join( ' ' );
		expect(
			await broken( `${ weight( 6 ) } {\n\tcolor: #000;\n}\n` )
		).toEqual( [] );
		expect(
			await broken( `${ weight( 7 ) } {\n\tcolor: #000;\n}\n` )
		).toEqual( [ 'selector-max-specificity' ] );
	} );
} );
