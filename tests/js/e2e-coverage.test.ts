// @vitest-environment node
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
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

	describe( 'from a build on disk', () => {
		const url =
			'http://localhost/wp-content/plugins/x/build/builder/view.js?ver=1';
		const code = '0123;\n//# sourceMappingURL=view.js.map';
		const ran = [
			{
				functionName: 'f',
				ranges: [ { startOffset: 0, endOffset: 4, count: 1 } ],
			},
		];
		let root = '';

		beforeEach( () => {
			root = mkdtempSync( path.join( tmpdir(), 'cbuild-coverage-' ) );
			mkdirSync( path.join( root, 'build', 'builder' ), {
				recursive: true,
			} );
			writeFileSync( path.join( root, 'build/builder/view.js' ), code );
			writeFileSync(
				path.join( root, 'build/builder/view.js.map' ),
				JSON.stringify( { sources: [ A ], mappings: 'AAAA' } )
			);
		} );

		afterEach( () => {
			rmSync( root, { recursive: true, force: true } );
		} );

		it( "maps the build's own script, with its text or with none given", () => {
			expect(
				modulesOf( [ { url, source: code, functions: ran } ], root )
			).toEqual( [ 'assets/src/builder/a.ts' ] );
			expect( modulesOf( [ { url, functions: ran } ], root ) ).toEqual( [
				'assets/src/builder/a.ts',
			] );
		} );

		it( "leaves out a test's stand-in for the script", () => {
			expect(
				modulesOf(
					[
						{
							url,
							source: 'throw new Error( "A test’s error." );',
							functions: ran,
						},
					],
					root
				)
			).toEqual( [] );
		} );

		it( 'refuses a build made without source maps, though an older build left one', () => {
			writeFileSync(
				path.join( root, 'build/builder/view.js' ),
				'0123;'
			);
			let caught: unknown = null;
			try {
				modulesOf( [ { url, functions: ran } ], root );
			} catch ( error ) {
				caught = error;
			}
			expect( ( caught as Error ).message ).toContain(
				'WP_DEVTOOL=source-map npm run build'
			);
			expect( ( caught as Error ).cause ).toEqual(
				new Error(
					`${ path.join(
						root,
						'build/builder/view.js'
					) } was built without a source map.`
				)
			);
		} );

		it( 'says how to build the source map a script lacks', () => {
			rmSync( path.join( root, 'build/builder/view.js.map' ) );
			expect( () =>
				modulesOf( [ { url, functions: ran } ], root )
			).toThrow( 'WP_DEVTOOL=source-map npm run build' );
		} );
	} );
} );
