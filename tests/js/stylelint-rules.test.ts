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
 * @param code         The stylesheet.
 * @param codeFilename The file it stands for.
 */
async function broken(
	code: string,
	codeFilename = 'assets/src/builder/style/_tokens.scss'
): Promise< string[] > {
	const { results } = await stylelint.lint( {
		code,
		codeFilename,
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

	// ALL-G-10 (D-2421): logical properties throughout (docs/STANDARDS.md: CSS). A side named left or right, top or
	// bottom, and a shorthand that gives all four sides, are physical; two or three values give each side its pair.
	it( 'refuses a physical side, and a shorthand of four sides, and passes the logical ones', async () => {
		expect(
			await broken(
				'.cbuild-a {\n\tpadding-block: 0.25rem;\n\tpadding-inline: 0 1rem;\n\tmargin: 0 auto;\n\tpadding: 1px 2px 3px;\n\ttext-align: start;\n}\n'
			)
		).toEqual( [] );
		expect(
			await broken(
				'.cbuild-a {\n\tpadding: 0.25rem 1rem 0.25rem 0;\n}\n'
			)
		).toEqual( [ 'declaration-property-value-disallowed-list' ] );
		expect(
			await broken( '.cbuild-a {\n\ttext-align: left;\n}\n' )
		).toEqual( [ 'declaration-property-value-disallowed-list' ] );
		const sides = [
			'margin-left: 0',
			'padding-right: 0',
			'border-left: 1px solid',
			'border-top-color: #000',
			// ALL-H-5 (D-3341): an inset by its physical side, as `left: 50%` was in the rail.
			'left: 50%',
			'bottom: 0',
		];
		const refused = await Promise.all(
			sides.map( ( side ) => broken( `.cbuild-a {\n\t${ side };\n}\n` ) )
		);
		expect( refused ).toEqual(
			sides.map( () => [ 'property-disallowed-list' ] )
		);
	} );

	// ALL-H-5 (D-3341): the sheets printed inline and the admin's say "logical properties" too, and are held to it.
	it( 'refuses a physical side in a sheet printed inline or in the admin', async () => {
		const refused = await Promise.all(
			[
				'assets/src/inline/_probe.css',
				'assets/src/admin/form/_probe.css',
			].map( ( file ) =>
				broken( '.cbuild-a {\n\tborder-bottom: 1px solid;\n}\n', file )
			)
		);
		expect( refused ).toEqual( [
			[ 'property-disallowed-list' ],
			[ 'property-disallowed-list' ],
		] );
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
