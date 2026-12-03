// @vitest-environment node
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { afterEach, describe, expect, it } from 'vitest';
// @ts-expect-error The map's maker is a plain module of the tools.
import * as tool from '../../tools/browser-map.mjs';

/**
 * How tools/browser-map.mjs makes the browser map from coverage records, then tells when it is older than the builder
 * (W5-cov).
 */

const { mapOf, modules, records, ROOTS, stale } = tool;
const B = 'assets/src/builder';
let dir = '';

afterEach( () => {
	if ( dir ) {
		rmSync( dir, { recursive: true, force: true } );
		dir = '';
	}
} );

describe( 'the browser map', () => {
	it( 'gives each module the specs that reached it, sorted, once each', () => {
		const map = mapOf(
			[
				{ spec: 'tests/e2e/b.spec.ts', modules: [ `${ B }/nav.ts` ] },
				{
					spec: 'tests/e2e/a.spec.ts',
					modules: [ `${ B }/nav.ts`, `${ B }/bar.ts` ],
				},
				{ spec: 'tests/e2e/b.spec.ts', modules: [ `${ B }/nav.ts` ] },
			],
			[ `${ B }/bar.ts`, `${ B }/nav.ts` ]
		);
		expect( map ).toEqual( {
			whole: [],
			modules: {
				[ `${ B }/bar.ts` ]: [ 'tests/e2e/a.spec.ts' ],
				[ `${ B }/nav.ts` ]: [
					'tests/e2e/a.spec.ts',
					'tests/e2e/b.spec.ts',
				],
			},
		} );
	} );

	it( 'runs whole a shared root a test reached, a file of types and a module no test reached', () => {
		const map = mapOf(
			[
				{
					spec: 'tests/e2e/a.spec.ts',
					modules: [ `${ B }/view.ts`, `${ B }/nav.ts` ],
				},
			],
			[
				`${ B }/nav.ts`,
				`${ B }/unreached.ts`,
				`${ B }/view.ts`,
				`${ B }/wordpress.d.ts`,
			]
		);
		expect( map.whole ).toEqual( [
			`${ B }/unreached.ts`,
			`${ B }/view.ts`,
			`${ B }/wordpress.d.ts`,
		] );
		expect( Object.keys( map.modules ) ).toEqual( [ `${ B }/nav.ts` ] );
	} );

	it( 'names the store, its shape, state, entry, name and root as the shared roots', () => {
		expect( ROOTS ).toEqual( [
			`${ B }/name.ts`,
			`${ B }/root.ts`,
			`${ B }/shape.ts`,
			`${ B }/store-state.ts`,
			`${ B }/view.ts`,
		] );
	} );

	it( 'lists every TypeScript file under the builder, the 3D view and AR folders included, and nothing else', () => {
		const all = modules();
		expect( all ).toContain( `${ B }/view.ts` );
		expect( all ).toContain( `${ B }/three/ar/webxr.ts` );
		expect( all ).toContain( `${ B }/wordpress.d.ts` );
		expect( all ).not.toContain( `${ B }/style.scss` );
		expect( all ).toEqual( [ ...all ].sort() );
	} );

	it( 'reads every record line of every .jsonl file in a folder and the folders below it', () => {
		dir = mkdtempSync( path.join( tmpdir(), 'cbuild-map-' ) );
		mkdirSync( path.join( dir, 'part' ) );
		writeFileSync(
			path.join( dir, 'chromium-desktop-1.jsonl' ),
			'{"spec":"a","modules":[]}\n\n{"spec":"b","modules":[]}\n'
		);
		writeFileSync(
			path.join( dir, 'part', 'chromium-phone-2.jsonl' ),
			'{"spec":"c","modules":[]}\n'
		);
		writeFileSync( path.join( dir, 'notes.txt' ), 'not a record' );
		expect(
			records( [ dir ] )
				.map( ( record: { spec: string } ) => record.spec )
				.sort()
		).toEqual( [ 'a', 'b', 'c' ] );
	} );
} );

describe( 'a stale map', () => {
	const all = [ ...ROOTS, `${ B }/nav.ts` ];

	it( 'is none while every module is in a list and every spec it names is there', () => {
		expect(
			stale(
				{
					whole: ROOTS,
					modules: {
						[ `${ B }/nav.ts` ]: [ 'tests/e2e/smoke.spec.ts' ],
					},
				},
				all
			)
		).toEqual( [] );
	} );

	it( 'names a module in neither list, a gone module, a gone spec and a root not run whole', () => {
		expect(
			stale(
				{
					whole: ROOTS.slice( 1 ),
					modules: {
						[ `${ B }/gone.ts` ]: [ 'tests/e2e/gone.spec.ts' ],
					},
				},
				all
			)
		).toEqual( [
			`${ B }/name.ts is not in the map.`,
			`${ B }/nav.ts is not in the map.`,
			`${ B }/gone.ts is in the map, not the builder.`,
			'tests/e2e/gone.spec.ts is in the map, not the browser tests.',
			`${ B }/name.ts is a shared root the map doesn't run whole.`,
		] );
	} );

	it( 'is none for the map the repository holds', async () => {
		const { readFileSync } = await import( 'node:fs' );
		expect(
			stale(
				JSON.parse( readFileSync( 'tools/browser-map.json', 'utf8' ) ),
				modules()
			)
		).toEqual( [] );
	} );
} );
