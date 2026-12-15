/**
 * How the build splits the admin kit (tools/admin-chunks.cjs): the script every screen shares is one chunk of its own
 * (D-681), and DataViews' parts no screen draws as it loads are each stood in for where DataViews imports them, by a
 * component that loads them once drawn (D-680). Read against the pinned DataViews, so an update that moves one of them
 * fails here rather than putting it back in every screen.
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join, resolve } from 'node:path';
import { describe, expect, it, vi } from 'vitest';

type Group = {
	test: ( module: { type: string } ) => boolean;
	chunks: ( chunk: { name: string | null } ) => boolean;
	minChunks: number;
	enforce: boolean;
	name: string;
};

const chunks = createRequire( import.meta.url )(
	'../../tools/admin-chunks.cjs'
) as {
	SCREENS: string[];
	KIT: string;
	kitScripts: () => Group;
	LATER: Record< string, string >;
	DATAVIEWS: string;
	standIn: ( request: string, context: string ) => string | null;
	literal: ( value: string ) => string;
};
const { SCREENS, KIT, kitScripts, LATER, DATAVIEWS, standIn } = chunks;

// Every relative import in DataViews' build-module: the importer's folder and the request, as written.
function imports(): Array< { context: string; request: string } > {
	const found: Array< { context: string; request: string } > = [];
	const walk = ( dir: string ) => {
		for ( const entry of readdirSync( dir ) ) {
			const file = join( dir, entry );
			if ( statSync( file ).isDirectory() ) {
				walk( file );
			} else if ( file.endsWith( '.mjs' ) ) {
				for ( const [ , request ] of readFileSync(
					file,
					'utf8'
				).matchAll( /^import [^;]*? from "(\.[^"]+)";$/gm ) ) {
					found.push( {
						context: dirname( file ),
						request: request!,
					} );
				}
			}
		}
	};
	walk( DATAVIEWS );
	return found;
}

// What a stand-in's address holds, as webpack reads it.
function source( address: string ): string {
	expect( address.startsWith( 'data:text/javascript,' ) ).toBe( true );
	return decodeURIComponent(
		address.slice( 'data:text/javascript,'.length )
	);
}

describe( 'the parts the admin kit loads later', () => {
	it( 'are each a module of the pinned DataViews that DataViews imports, and stood in for there', () => {
		const all = imports();
		for ( const part of Object.keys( LATER ) ) {
			const file = join( DATAVIEWS, part );
			expect(
				statSync( file, { throwIfNoEntry: false } )?.isFile()
			).toBe( true );
			const importers = all.filter(
				( { context, request } ) => resolve( context, request ) === file
			);
			expect( [ part, importers.length > 0 ] ).toEqual( [ part, true ] );
			for ( const { context, request } of importers ) {
				expect( [ part, standIn( request, context ) ] ).not.toEqual( [
					part,
					null,
				] );
			}
		}
	} );

	it( 'quote what they write so no value can close the comment or the source it sits in', () => {
		const written = chunks.literal( 'a*/</script>\u2028b' );
		expect( written ).toBe(
			'"a*\\u002f\\u003c\\u002fscript\\u003e\\u2028b"'
		);
		// Read back as JavaScript, as webpack reads a magic comment, it is the value again.
		expect( JSON.parse( written ) ).toBe( 'a*/</script>\u2028b' );
	} );

	it( 'are stood in for by a component that loads the part’s chunk once drawn, and draws nothing until then', () => {
		const controls = join( DATAVIEWS, 'components/dataform-controls' );
		const drawn = source( standIn( './date.mjs', controls )! );
		expect( drawn ).toContain(
			"import { createElement, lazy, Suspense } from '@wordpress/element';"
		);
		expect( drawn ).toContain(
			`lazy( () => import( /* webpackChunkName: "admin\\u002fkit-dates" */ ${ chunks.literal(
				join( controls, 'date.mjs' )
			) } ) )`
		);
		expect( drawn ).toContain(
			'createElement( Suspense, { fallback: null }, createElement( Drawn, props ) )'
		);
		expect(
			source(
				standIn(
					'./search-widget.mjs',
					join( DATAVIEWS, 'components/dataviews-filters' )
				)!
			)
		).toContain( 'webpackChunkName: "admin\\u002fkit-search"' );
		expect(
			source(
				standIn(
					'./grid/index.mjs',
					join( DATAVIEWS, 'components/dataviews-layouts' )
				)!
			)
		).toContain( 'webpackChunkName: "admin\\u002fkit-layouts"' );
	} );

	it( 'leave the rest where it is: the table, a date field’s type, the stand-in’s own import and anything outside DataViews', () => {
		const layouts = join( DATAVIEWS, 'components/dataviews-layouts' );
		expect( standIn( './table/index.mjs', layouts ) ).toBeNull();
		// The date field's type, not its control, which every screen's fields need.
		expect(
			standIn( './date.mjs', join( DATAVIEWS, 'field-types' ) )
		).toBeNull();
		// The stand-in imports the part by its file, from no folder of DataViews'.
		const file = join( layouts, 'grid/index.mjs' );
		expect( standIn( file, layouts ) ).toBeNull();
		expect( standIn( 'react', layouts ) ).toBeNull();
		expect(
			standIn( './grid/index.mjs', resolve( 'assets/src/admin/form' ) )
		).toBeNull();
	} );
} );

describe( 'the script the screens share', () => {
	it( 'is the code every screen on the kit holds, from those six and no other entry', () => {
		const group = kitScripts();
		expect( SCREENS ).toEqual( [
			'admin/settings',
			'admin/import',
			'admin/check',
			'admin/spec-tables',
			'admin/build-tab',
			'admin/part-specs-form',
		] );
		for ( const screen of SCREENS ) {
			expect( [ screen, group.chunks( { name: screen } ) ] ).toEqual( [
				screen,
				true,
			] );
		}
		// The builder's, the carts' and Part specs' own script keep the 15 kB budget, and the parts loaded later
		// their own chunks.
		for ( const other of [
			'admin/part-specs',
			'cart/lines',
			'builder/view',
			'admin/kit-dates',
			null,
		] ) {
			expect( [ other, group.chunks( { name: other } ) ] ).toEqual( [
				other,
				false,
			] );
		}
		// Only what all of them hold: a module two screens share stays in theirs.
		expect( group.minChunks ).toBe( SCREENS.length );
		expect( group.enforce ).toBe( true );
	} );

	it( 'is one chunk with the kit’s styles, build/admin/kit, and holds no stylesheet of its own', () => {
		const group = kitScripts();
		expect( KIT ).toBe( 'admin/kit' );
		expect( group.name ).toBe( KIT );
		expect( group.test( { type: 'javascript/auto' } ) ).toBe( true );
		expect( group.test( { type: 'javascript/esm' } ) ).toBe( true );
		expect( group.test( { type: 'css/mini-extract' } ) ).toBe( false );
	} );
} );

describe( 'the build', () => {
	it( 'splits the classic scripts with the shared script, one module however its screens use it, and stands the later parts in', () => {
		// Put back after the test by the config's unstubEnvs (ALL-L4-2).
		vi.stubEnv( 'WP_EXPERIMENTAL_MODULES', 'true' );
		const [ scripts ] = createRequire( import.meta.url )(
			'../../webpack.config.js'
		) as Array< {
			optimization: {
				splitChunks: {
					usedExports: boolean;
					cacheGroups: Record< string, { name?: string } >;
				};
			};
			plugins: object[];
		} >;
		const split = scripts!.optimization.splitChunks;
		// Each screen is a runtime of its own: split by the exports each uses, a module stays in every screen's script.
		expect( split.usedExports ).toBe( false );
		expect( split.cacheGroups.kitScripts?.name ).toBe( KIT );
		expect( split.cacheGroups.kit?.name ).toBe( KIT );
		expect(
			scripts!.plugins.filter(
				( plugin ) => 'Later' === plugin.constructor.name
			)
		).toHaveLength( 1 );
	} );
} );
