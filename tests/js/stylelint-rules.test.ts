/**
 * The stylesheet's own Stylelint rules (D-1297): each refuses its case through the project's configuration.
 */
import { describe, expect, it } from 'vitest';
import { spawnSync } from 'node:child_process';

/**
 * The rules a stylesheet breaks, linted with the project's configuration, as `npm run lint:css` lints it
 * through Stylelint.
 *
 * @param code The stylesheet.
 */
function broken( code: string ): string[] {
	const run = spawnSync(
		'npx',
		[
			'--no-install',
			'stylelint',
			'--stdin-filename',
			'assets/src/builder/style/_probe.scss',
			'--formatter',
			'json',
		],
		{ input: code, encoding: 'utf8' }
	);
	const [ result ] = JSON.parse(
		( run.stdout + run.stderr ).slice(
			( run.stdout + run.stderr ).indexOf( '[' )
		)
	) as { warnings: { rule: string }[] }[];
	if ( ! result ) {
		throw new Error( `Stylelint gave no result: ${ run.stderr }` );
	}
	return [
		...new Set( result.warnings.map( ( found ) => found.rule ) ),
	].sort();
}

describe( "the stylesheet's Stylelint rules", () => {
	it( 'passes a plain rule', () => {
		expect( broken( '.cbuild-a {\n\tcolor: #000;\n}\n' ) ).toEqual( [] );
	} );

	it( 'refuses a property set twice in one block', () => {
		expect(
			broken( '.cbuild-a {\n\tcolor: #000;\n\tcolor: #fff;\n}\n' )
		).toEqual( [ 'declaration-block-no-duplicate-properties' ] );
	} );

	it( 'refuses a weaker selector after a stronger one for the same element', () => {
		expect(
			broken(
				'.cbuild-a .cbuild-b {\n\tcolor: #000;\n}\n\n.cbuild-b {\n\tcolor: #fff;\n}\n'
			)
		).toEqual( [ 'no-descending-specificity' ] );
	} );

	it( 'passes nesting three deep, and refuses four', () => {
		const nest = ( depth: number ): string =>
			0 === depth
				? 'color: #000;'
				: `.cbuild-n${ depth } {\n${ nest( depth - 1 ) }\n}`;
		expect( broken( `${ nest( 4 ) }\n` ) ).toEqual( [] );
		expect( broken( `${ nest( 5 ) }\n` ) ).toEqual( [
			'max-nesting-depth',
		] );
	} );

	it( 'passes six classes of weight, and refuses seven', () => {
		const weight = ( count: number ): string =>
			Array.from(
				{ length: count },
				( _, at ) => `.cbuild-w${ at }`
			).join( ' ' );
		expect( broken( `${ weight( 6 ) } {\n\tcolor: #000;\n}\n` ) ).toEqual(
			[]
		);
		expect( broken( `${ weight( 7 ) } {\n\tcolor: #000;\n}\n` ) ).toEqual( [
			'selector-max-specificity',
		] );
	} );
} );
