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

const {
	declarations,
	grown,
	mapOf,
	modules,
	records,
	ROOTS,
	stale,
	titles,
	uncounted,
	unmapped,
} = tool;
const B = 'assets/src/builder';
let dir = '';

afterEach( () => {
	if ( dir ) {
		rmSync( dir, { recursive: true, force: true } );
		dir = '';
	}
} );

describe( 'the browser map', () => {
	it( 'gives each module its specs, each by the titles of the tests that reached it, sorted, once each', () => {
		const map = mapOf(
			[
				{ spec: 'tests/e2e/b.spec.ts', test: 'z', modules: [] },
				{ spec: 'tests/e2e/b.spec.ts', test: 'y', modules: [] },
				{
					spec: 'tests/e2e/b.spec.ts',
					test: 'Steps > x',
					modules: [ `${ B }/nav.ts` ],
				},
				{
					spec: 'tests/e2e/a.spec.ts',
					test: 'w',
					modules: [ `${ B }/nav.ts`, `${ B }/bar.ts` ],
				},
				{ spec: 'tests/e2e/a.spec.ts', test: 'v', modules: [] },
				{ spec: 'tests/e2e/a.spec.ts', test: 'u', modules: [] },
				{
					spec: 'tests/e2e/b.spec.ts',
					test: 'Steps > x',
					modules: [ `${ B }/nav.ts` ],
				},
			],
			[ `${ B }/bar.ts`, `${ B }/nav.ts` ]
		);
		expect( map ).toEqual( {
			whole: [],
			specs: { 'tests/e2e/a.spec.ts': 3, 'tests/e2e/b.spec.ts': 3 },
			modules: {
				[ `${ B }/bar.ts` ]: { 'tests/e2e/a.spec.ts': [ 'w' ] },
				[ `${ B }/nav.ts` ]: {
					'tests/e2e/a.spec.ts': [ 'w' ],
					'tests/e2e/b.spec.ts': [ 'Steps > x' ],
				},
			},
		} );
	} );

	it( 'names a spec whole where more than half its tests reach the module, and by title at half', () => {
		const map = mapOf(
			[
				{
					spec: 'tests/e2e/a.spec.ts',
					test: 'u',
					modules: [ `${ B }/bar.ts` ],
				},
				{
					spec: 'tests/e2e/a.spec.ts',
					test: 'v',
					modules: [ `${ B }/bar.ts` ],
				},
				{ spec: 'tests/e2e/a.spec.ts', test: 'w', modules: [] },
				{
					spec: 'tests/e2e/b.spec.ts',
					test: 'x',
					modules: [ `${ B }/bar.ts` ],
				},
				{ spec: 'tests/e2e/b.spec.ts', test: 'y', modules: [] },
			],
			[ `${ B }/bar.ts` ]
		);
		expect( map.modules ).toEqual( {
			[ `${ B }/bar.ts` ]: {
				'tests/e2e/a.spec.ts': 'whole',
				'tests/e2e/b.spec.ts': [ 'x' ],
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

describe( 'a spec that grew', () => {
	it( 'counts each test a line starts, its only, skip, fixme, fail and slow forms included, not a describe or a step', () => {
		expect(
			declarations(
				[
					"test( 'a', async () => {} );",
					"\ttest.only( 'b', async () => {} );",
					"\ttest.skip( 'c', async () => {} );",
					"test.fixme( 'd' );",
					"test.fail( 'e' );",
					"test.slow( 'f' );",
					"test.describe( 'g', () => {} );",
					"await test.step( 'h', async () => {} );",
					"// test( 'i' )",
					"const t = test( 'j' );",
				].join( '\n' )
			)
		).toBe( 6 );
	} );

	it( 'is a spec that declares more tests than when the map was made, of those given', () => {
		dir = mkdtempSync( path.join( tmpdir(), 'cbuild-grown-' ) );
		const more = path.join( dir, 'more.spec.ts' );
		const same = path.join( dir, 'same.spec.ts' );
		writeFileSync( more, "test( 'a' );\ntest( 'b' );\n" );
		writeFileSync( same, "test( 'a' );\n" );
		const map = { declared: { [ more ]: 1, [ same ]: 1 } };
		expect(
			grown( map, [ more, same, path.join( dir, 'gone.spec.ts' ) ] )
		).toEqual( [ more ] );
		expect( grown( {}, [ more ] ) ).toEqual( [] );
	} );

	it( 'names the builder specs the map counts no tests for, the visual one and those of other screens left out (ALL-J-1)', () => {
		dir = mkdtempSync( path.join( tmpdir(), 'cbuild-uncounted-' ) );
		const spec = ( name: string ) => path.join( dir, name );
		writeFileSync( spec( 'counted.spec.ts' ), "go( '.cbuild__bar' );\n" );
		writeFileSync( spec( 'newer.spec.ts' ), "go( '.cbuild__bar' );\n" );
		writeFileSync( spec( 'visual.spec.ts' ), "go( '.cbuild__bar' );\n" );
		writeFileSync( spec( 'admin.spec.ts' ), "go( '.wrap' );\n" );
		writeFileSync( spec( 'support.ts' ), "go( '.cbuild__bar' );\n" );
		const map = { specs: { [ spec( 'counted.spec.ts' ) ]: 1 } };
		expect( uncounted( map, dir ) ).toEqual( [ spec( 'newer.spec.ts' ) ] );
		expect( uncounted( {}, dir ) ).toEqual( [
			spec( 'counted.spec.ts' ),
			spec( 'newer.spec.ts' ),
		] );
		expect( uncounted( map, path.join( dir, 'none' ) ) ).toEqual( [] );
	} );

	it( 'reads the titles a spec declares as written, describes included, steps and calls with no function left out', () => {
		expect(
			titles(
				[
					"test.describe( 'Steps', () => {",
					"\ttest( 'picks a deck', async () => {} );",
					'\ttest.skip( `${ name } turns`, async () => {} );',
					'} );',
					"await test.step( 'a step', async () => {} );",
					"test.fixme( 'later' );",
				].join( '\n' )
			)
		).toEqual( [ "'Steps'", "'picks a deck'", '`${ name } turns`' ] );
	} );

	it( 'is a spec with a title the map has not seen, a renamed test among them, its count the same (U2)', () => {
		dir = mkdtempSync( path.join( tmpdir(), 'cbuild-grown-' ) );
		const renamed = path.join( dir, 'renamed.spec.ts' );
		const same = path.join( dir, 'same.spec.ts' );
		const fewer = path.join( dir, 'fewer.spec.ts' );
		writeFileSync( renamed, "test( 'b', () => {} );\n" );
		writeFileSync( same, "test( 'a', () => {} );\n" );
		writeFileSync( fewer, "test( 'a', () => {} );\n" );
		const map = {
			declared: { [ renamed ]: 1, [ same ]: 1, [ fewer ]: 2 },
			titles: {
				[ renamed ]: [ "'a'" ],
				[ same ]: [ "'a'" ],
				[ fewer ]: [ "'a'", "'c'" ],
			},
		};
		expect( grown( map, [ renamed, same, fewer ] ) ).toEqual( [ renamed ] );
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
						[ `${ B }/nav.ts` ]: {
							'tests/e2e/smoke.spec.ts': 'whole',
							'tests/e2e/builder-entry.spec.ts': [ 'a test' ],
						},
					},
				},
				all
			)
		).toEqual( [] );
	} );

	it( 'is none for a module added since, listed in the new list, and names a gone one there (U3)', () => {
		expect(
			stale(
				{
					whole: ROOTS,
					new: [ `${ B }/nav.ts`, `${ B }/gone.ts` ],
					modules: {},
				},
				all
			)
		).toEqual( [ `${ B }/gone.ts is in the map, not the builder.` ] );
	} );

	it( 'names a module in neither list, a gone module, a gone spec, an entry of the older shape and a root not run whole', () => {
		expect(
			stale(
				{
					whole: ROOTS.slice( 1 ),
					modules: {
						[ `${ B }/gone.ts` ]: {
							'tests/e2e/gone.spec.ts': 'whole',
						},
						[ `${ B }/nav.ts` ]: [ 'tests/e2e/smoke.spec.ts' ],
					},
				},
				all
			)
		).toEqual( [
			`${ B }/name.ts is not in the map.`,
			`${ B }/gone.ts is in the map, not the builder.`,
			'tests/e2e/gone.spec.ts is in the map, not the browser tests.',
			`${ B }/nav.ts is in the map's older shape, a list of specs.`,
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

describe( 'what no map picks (D-3528)', () => {
	const map = { specs: { 'tests/e2e/a.spec.ts': 3 } };
	const specs = [ 'tests/e2e/a.spec.ts', 'tests/e2e/new.spec.ts' ];
	const tests = {
		'tests/Integration/PickedTest.php':
			'use CreativeBranding\\SkateboardBuilder\\Front\\Builder;',
		'tests/Integration/AloneTest.php':
			'/**\n * @package CreativeBranding\\SkateboardBuilder\\Tests\n */\nuse CreativeBranding\\SkateboardBuilder\\Tests\\Support\\IntegrationTestCase;',
		'tests/Integration/QuotedTest.php':
			"'CreativeBranding\\\\SkateboardBuilder\\\\Order\\\\Workshop'",
	};

	it( 'names a spec the map counts no tests for, and an integration test that names none of the plugin’s classes', () => {
		expect( unmapped( map, {}, specs, tests ) ).toEqual( [
			'tests/e2e/new.spec.ts is in neither the browser map nor its list of the specs no map picks.',
			"tests/Integration/AloneTest.php names none of the plugin's classes, so focused.sh picks it for no change, and is not listed.",
		] );
	} );

	it( 'is none where each is listed with its reason', () => {
		expect(
			unmapped(
				map,
				{
					specs: { 'tests/e2e/new.spec.ts': 'why' },
					integration: { 'tests/Integration/AloneTest.php': 'why' },
				},
				specs,
				tests
			)
		).toEqual( [] );
	} );

	it( 'names a listed entry that is gone, or that the map or a class now picks', () => {
		expect(
			unmapped(
				map,
				{
					specs: {
						'tests/e2e/a.spec.ts': 'why',
						'tests/e2e/gone.spec.ts': 'why',
						'tests/e2e/new.spec.ts': 'why',
					},
					integration: {
						'tests/Integration/AloneTest.php': 'why',
						'tests/Integration/PickedTest.php': 'why',
						'tests/Integration/GoneTest.php': 'why',
					},
				},
				specs,
				tests
			)
		).toEqual( [
			'tests/e2e/a.spec.ts is listed as a spec no map picks, but it is in the map.',
			'tests/e2e/gone.spec.ts is listed as a spec no map picks, but it is gone.',
			'tests/Integration/PickedTest.php is listed as a test no class picks, but it is picked by a class it names.',
			'tests/Integration/GoneTest.php is listed as a test no class picks, but it is gone.',
		] );
	} );

	it( 'is none for the map and the list the repository holds', async () => {
		const { existsSync, readdirSync, readFileSync } =
			await import( 'node:fs' );
		const read = ( file: string ) => readFileSync( file, 'utf8' );
		const listed = ( folder: string, end: string ) =>
			readdirSync( folder )
				.filter( ( name ) => name.endsWith( end ) )
				.map( ( name ) => `${ folder }/${ name }` );
		expect(
			unmapped(
				JSON.parse( read( 'tools/browser-map.json' ) ),
				existsSync( 'tools/browser-map-unmapped.json' )
					? JSON.parse( read( 'tools/browser-map-unmapped.json' ) )
					: {},
				listed( 'tests/e2e', '.spec.ts' ),
				Object.fromEntries(
					listed( 'tests/Integration', 'Test.php' ).map( ( file ) => [
						file,
						read( file ),
					] )
				)
			)
		).toEqual( [] );
	} );
} );
