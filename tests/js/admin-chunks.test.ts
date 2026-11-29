/**
 * How the build splits the admin kit (tools/admin-chunks.cjs, D-680): DataViews' parts no screen draws as it loads
 * are each stood in for where DataViews imports them, by a component that loads them once drawn. Read against the
 * pinned DataViews, so an update that moves one of them fails here rather than putting it back in every screen.
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join, resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

const chunks = createRequire( import.meta.url )(
	'../../tools/admin-chunks.cjs'
) as {
	LATER: Record< string, string >;
	DATAVIEWS: string;
	standIn: ( request: string, context: string ) => string | null;
};
const { LATER, DATAVIEWS, standIn } = chunks;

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

	it( 'are stood in for by a component that loads the part’s chunk once drawn, and draws nothing until then', () => {
		const controls = join( DATAVIEWS, 'components/dataform-controls' );
		const drawn = source( standIn( './date.mjs', controls )! );
		expect( drawn ).toContain(
			"import { createElement, lazy, Suspense } from '@wordpress/element';"
		);
		expect( drawn ).toContain(
			`lazy( () => import( /* webpackChunkName: "admin/kit-dates" */ ${ JSON.stringify(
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
		).toContain( 'webpackChunkName: "admin/kit-search"' );
		expect(
			source(
				standIn(
					'./grid/index.mjs',
					join( DATAVIEWS, 'components/dataviews-layouts' )
				)!
			)
		).toContain( 'webpackChunkName: "admin/kit-layouts"' );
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
