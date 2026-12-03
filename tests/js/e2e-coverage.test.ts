// @vitest-environment node
import { describe, expect, it } from 'vitest';
import { modulesOf } from '../e2e/support/coverage';
import { ranOffsets, reached } from '../e2e/support/reached';
import { fields, pieces } from '../e2e/support/source-map';

/**
 * How the coverage fixture reads a built script (W5-cov): from its source map's segments, through the offsets a
 * function ran, to the builder's modules those came from.
 */

const A = 'webpack://creative-skateboard-builder/./assets/src/builder/a.ts';
const B = 'webpack://creative-skateboard-builder/./assets/src/builder/b.ts';

describe( 'a source map', () => {
	it( 'decodes a segment field by field, sign and continuation digits included', () => {
		expect( fields( 'AAAA' ) ).toEqual( [ 0, 0, 0, 0 ] );
		expect( fields( 'CD' ) ).toEqual( [ 1, -1 ] );
		expect( fields( 'gBhB' ) ).toEqual( [ 16, -16 ] );
		expect( fields( '2H' ) ).toEqual( [ 123 ] );
	} );

	it( 'refuses a character that is no Base64 digit', () => {
		expect( () => fields( 'A*' ) ).toThrow( '"*" is not a Base64 digit.' );
	} );

	it( 'gives each piece its offset in the built file and its source, carrying the column within a line alone', () => {
		const map = {
			sources: [ 'a.ts', 'b.ts' ],
			mappings: 'AAAA,ECAA,C;;EDAA,AEAA',
		};
		expect( pieces( map, 'xx yy\n\nzz ww' ) ).toEqual( [
			{ offset: 0, source: 'a.ts' },
			{ offset: 2, source: 'b.ts' },
			{ offset: 9, source: 'a.ts' },
		] );
	} );
} );

describe( 'the offsets a function ran', () => {
	it( 'leaves out the top level, a function never run and a block of one that ran but was skipped', () => {
		const ran = ranOffsets(
			[
				{
					functionName: '',
					ranges: [
						{ startOffset: 0, endOffset: 10, count: 1 },
						{ startOffset: 8, endOffset: 9, count: 1 },
					],
				},
				{
					functionName: 'f',
					ranges: [
						{ startOffset: 2, endOffset: 6, count: 2 },
						{ startOffset: 3, endOffset: 4, count: 0 },
					],
				},
				{
					functionName: 'g',
					ranges: [ { startOffset: 6, endOffset: 8, count: 0 } ],
				},
			],
			10
		);
		expect( [ ...ran ] ).toEqual( [ 0, 0, 1, 0, 1, 1, 0, 0, 0, 0 ] );
	} );

	it( 'counts a function that starts at the top but ends before the script does', () => {
		const ran = ranOffsets(
			[
				{
					functionName: 'f',
					ranges: [ { startOffset: 0, endOffset: 2, count: 1 } ],
				},
			],
			4
		);
		expect( [ ...ran ] ).toEqual( [ 1, 1, 0, 0 ] );
	} );
} );

describe( 'the modules reached', () => {
	it( 'are the builder modules a run function holds a piece of, by their path, sorted, once each', () => {
		const map = {
			sources: [ B, A, 'webpack://x/./node_modules/y.js' ],
			mappings: 'AAAA,ECAA,ECAA,EDAA',
		};
		const functions = [
			{
				functionName: 'f',
				ranges: [ { startOffset: 0, endOffset: 4, count: 1 } ],
			},
			{
				functionName: 'g',
				ranges: [ { startOffset: 6, endOffset: 8, count: 1 } ],
			},
		];
		expect( reached( functions, map, '01234567' ) ).toEqual( [
			'assets/src/builder/a.ts',
			'assets/src/builder/b.ts',
		] );
	} );

	it( 'are none from a script outside the build of the builder', () => {
		expect(
			modulesOf( [
				{
					url: 'http://localhost/wp-content/plugins/x/build/admin/settings.js',
					functions: [],
				},
				{
					url: 'http://localhost/wp-content/plugins/x/build/builder/sub/view.js',
					functions: [],
				},
			] )
		).toEqual( [] );
	} );

	it( 'refuses a builder script built without a source map, though an older build left one', () => {
		const url =
			'http://localhost/wp-content/plugins/x/build/builder/view.js';
		let caught: unknown = null;
		try {
			modulesOf( [
				{ url, source: 'export const a = 1;', functions: [] },
			] );
		} catch ( error ) {
			caught = error;
		}
		expect( ( caught as Error ).message ).toContain(
			'WP_DEVTOOL=source-map npm run build'
		);
		expect( ( caught as Error ).cause ).toEqual(
			new Error( `${ url } was built without a source map.` )
		);
	} );

	it( 'says how to build the source maps a builder script lacks', () => {
		expect( () =>
			modulesOf( [
				{
					url: 'http://localhost/wp-content/plugins/x/build/builder/none.js?ver=1',
					source: 'a;\n//# sourceMappingURL=none.js.map',
					functions: [],
				},
			] )
		).toThrow( 'WP_DEVTOOL=source-map npm run build' );
	} );
} );
