// @vitest-environment node
import { describe, expect, it } from 'vitest';
// @ts-expect-error The fallback is a plain module of the tools.
import * as tool from '../../tools/browser-inherit.mjs';

/**
 * How a builder module the browser map doesn't know inherits the tests of the mapped modules that import it
 * (tools/browser-inherit.mjs, W5-cov, D-1473).
 */

const { importsOf, importersOf, inherit, loadsWithEffects } = tool;
const B = 'assets/src/builder';

describe( 'a module’s imports', () => {
	it( 'are the builder modules it imports, re-exports or loads later, a folder by its index, and nothing else', () => {
		expect(
			importsOf(
				`${ B }/x.ts`,
				[
					"import { nav } from './nav';",
					"import type { State } from './store-state';",
					"export { say } from './say';",
					"const three = import( './three' );",
					"import { store } from '@wordpress/interactivity';",
					"import { gone } from './gone';",
				].join( '\n' )
			)
		).toEqual( [
			`${ B }/nav.ts`,
			`${ B }/store-state.ts`,
			`${ B }/say.ts`,
			`${ B }/three/index.ts`,
		] );
	} );
} );

describe( 'code that runs as a module loads', () => {
	it.each( [
		"document.addEventListener( 'click', () => {} );",
		"customElements.define( 'x-y', Y );",
		"store( 'cbuild', {} );",
		"export const { state } = store( 'cbuild', {} );",
		'const seen = new WeakSet();',
		"await import( './x' );",
		'if ( window.x ) {\n}',
	] )( 'is found in %s', ( code ) => {
		expect( loadsWithEffects( code ) ).toBe( true );
	} );

	it.each( [
		'export const nav = 1;',
		'export function nav(): void {\n\tdocument.addEventListener( "x", go );\n}',
		'const go = ( a: number ) => a + 1;',
		"import { x } from './x';\nexport type Y = string;",
		'export class Z {\n\tdo(): void {\n\t\tstore( "x" );\n\t}\n}',
		'// store( "x" );',
	] )( 'is not found in %s', ( code ) => {
		expect( loadsWithEffects( code ) ).toBe( false );
	} );
} );

describe( 'the tests a module inherits', () => {
	const code: Record< string, string > = {
		[ `${ B }/split.ts` ]: 'export const split = 1;',
		[ `${ B }/middle.ts` ]: 'export const middle = 1;',
		[ `${ B }/nav.ts` ]: 'export const nav = 1;',
		[ `${ B }/bar.ts` ]: 'export const bar = 1;',
		[ `${ B }/loud.ts` ]: "store( 'x', {} );",
		[ `${ B }/view.ts` ]: 'export const view = 1;',
	};
	const read = ( file: string ) => code[ file ] ?? '';
	const map = {
		modules: {
			[ `${ B }/nav.ts` ]: {
				'tests/e2e/a.spec.ts': [ 'one' ],
				'tests/e2e/b.spec.ts': 'whole',
			},
			[ `${ B }/bar.ts` ]: {
				'tests/e2e/a.spec.ts': [ 'two' ],
				'tests/e2e/b.spec.ts': [ 'three' ],
			},
		},
	};
	const importers = ( pairs: [ string, string[] ][] ) =>
		new Map(
			pairs.map( ( [ m, by ] ) => [
				`${ B }/${ m }`,
				by.map( ( f ) => `${ B }/${ f }` ),
			] )
		);

	it( 'are its mapped importers’, through an unmapped one, joined, a spec whole winning over its titles', () => {
		const found = inherit(
			map,
			`${ B }/split.ts`,
			importers( [
				[ 'split.ts', [ 'middle.ts', 'bar.ts' ] ],
				[ 'middle.ts', [ 'nav.ts' ] ],
			] ),
			read
		);
		expect( found ).toEqual( {
			tests: new Map< string, unknown >( [
				[ 'tests/e2e/a.spec.ts', new Set( [ 'two', 'one' ] ) ],
				[ 'tests/e2e/b.spec.ts', 'whole' ],
			] ),
		} );
	} );

	it( 'are none for a shared root, a module run as it loads, one a root imports, and one nothing mapped imports', () => {
		expect(
			inherit( map, `${ B }/view.ts`, importers( [] ), read )
		).toEqual( {
			why: `${ B }/view.ts is a shared root or a file of types.`,
		} );
		expect(
			inherit(
				map,
				`${ B }/loud.ts`,
				importers( [ [ 'loud.ts', [ 'nav.ts' ] ] ] ),
				read
			)
		).toEqual( { why: `${ B }/loud.ts runs code as it loads.` } );
		expect(
			inherit(
				map,
				`${ B }/split.ts`,
				importers( [
					[ 'split.ts', [ 'middle.ts' ] ],
					[ 'middle.ts', [ 'loud.ts' ] ],
				] ),
				read
			)
		).toEqual( { why: `${ B }/loud.ts runs code as it loads.` } );
		expect(
			inherit(
				map,
				`${ B }/split.ts`,
				importers( [ [ 'split.ts', [ 'nav.ts', 'view.ts' ] ] ] ),
				read
			)
		).toEqual( {
			why: `${ B }/view.ts, a shared root, imports ${ B }/split.ts.`,
		} );
		expect(
			inherit(
				map,
				`${ B }/split.ts`,
				importers( [
					[ 'split.ts', [ 'middle.ts' ] ],
					[ 'middle.ts', [ 'split.ts' ] ],
				] ),
				read
			)
		).toEqual( { why: `No module the map maps imports ${ B }/split.ts.` } );
	} );

	it( 'are none for a module the map runs whole, whoever imports it (U3)', () => {
		expect(
			inherit(
				{ ...map, whole: [ `${ B }/listed.ts` ] },
				`${ B }/listed.ts`,
				importers( [ [ 'listed.ts', [ 'nav.ts' ] ] ] ),
				read
			)
		).toEqual( { why: `${ B }/listed.ts is one the map runs whole.` } );
	} );

	it( 'reads who imports each module from the modules’ code', () => {
		const files: Record< string, string > = {
			[ `${ B }/nav.ts` ]: "import { say } from './say';",
			[ `${ B }/say.ts` ]: '',
			[ `${ B }/turn.ts` ]:
				"import { say } from './say';\nimport { nav } from './nav';",
		};
		expect(
			importersOf(
				Object.keys( files ),
				( f: string ) => files[ f ] ?? ''
			)
		).toEqual(
			new Map( [
				[ `${ B }/nav.ts`, [ `${ B }/turn.ts` ] ],
				[ `${ B }/say.ts`, [ `${ B }/nav.ts`, `${ B }/turn.ts` ] ],
				[ `${ B }/turn.ts`, [] ],
			] )
		);
	} );
} );
