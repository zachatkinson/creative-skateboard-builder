// @vitest-environment node
/**
 * The 1.11.0 release audit (D-3340): a rule of the stylesheets said in one place, so the next change can't land in
 * one copy and miss another. Stylelint's duplicate checks read one block at a time and jscpd reads no CSS against
 * SCSS, so each rule's home is held here by what only it writes.
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';
import { describe, expect, it } from 'vitest';

/** The plugin's own styles: the builder's, the admin's and what is printed inline. */
const ASSETS = join( __dirname, '../../assets/src' );

/**
 * Every stylesheet under a folder, by its path from assets/src.
 *
 * @param folder The folder.
 */
function sheets( folder: string ): string[] {
	return readdirSync( folder ).flatMap( ( name ) => {
		const file = join( folder, name );
		if ( statSync( file ).isDirectory() ) {
			return sheets( file );
		}
		return /\.s?css$/.test( name ) ? [ relative( ASSETS, file ) ] : [];
	} );
}

/**
 * The stylesheets that hold a pattern, with how many times each holds it.
 *
 * @param pattern What to count.
 */
function homes( pattern: RegExp ): Record< string, number > {
	const counted: Record< string, number > = {};
	for ( const sheet of sheets( ASSETS ) ) {
		const text = readFileSync( join( ASSETS, sheet ), 'utf8' );
		const hits = text.match( new RegExp( pattern.source, 'g' ) ) ?? [];
		if ( hits.length > 0 ) {
			counted[ sheet ] = hits.length;
		}
	}
	return counted;
}

describe( 'a rule of the stylesheets in one home', () => {
	// ALL-H-1: a layer placed from its inline start by its custom properties, the board's layers, the board's and the
	// picture's graphic, and the editor's deck, in one rule. 1.10.0's ALL-H-1 was one of three copies given a `left`.
	it( 'places a layer from --cbuild-layer-x in one rule', () => {
		expect(
			homes( /inset-inline-start:\s*var\(--cbuild-layer-x\)/ )
		).toEqual( { 'inline/board-layer.css': 1 } );
	} );

	// ALL-H-1: the geometry a theme's `img{height:auto}` would undo, held for every placed image in one rule.
	it( 'holds a placed image’s geometry in one rule', () => {
		expect( homes( /max-block-size:\s*none;/ ) ).toMatchObject( {
			'inline/board-layer.css': 1,
		} );
		expect(
			Object.keys( homes( /block-size:\s*var\(--cbuild-layer-height/ ) )
		).toEqual( [ 'inline/board-layer.css' ] );
	} );

	// ALL-H-4 (D-3342): which wording of a hint shows, by the pointer, decided once for the 3D view's and the editor's.
	it( 'picks a hint’s wording by the pointer in one rule', () => {
		expect( homes( /\(pointer:\s*coarse\)/ ) ).toEqual( {
			'builder/style/_tokens.scss': 1,
		} );
	} );

	// ALL-H-9 (D-3343): a refusal in the admin in one red, WordPress's, by one property; the sheets printed inline carry
	// the same value as its fallback.
	it( 'colours every refusal in the admin in one red', () => {
		expect( homes( /#cc1818/i ) ).toEqual( {} );
		expect( homes( /#d63638/i ) ).toEqual( {
			'admin/form/style.css': 1,
			'inline/admin-build-tab.css': 1,
			'inline/admin-part-specs.css': 1,
		} );
		expect( homes( /var\(--cbuild-admin-error(?:, #d63638)?\)/ ) ).toEqual(
			{
				'admin/form/style.css': 3,
				'inline/admin-build-tab.css': 1,
				'inline/admin-part-specs.css': 1,
			}
		);
	} );

	// F-7 (D-4267): the admin's muted words in one grey, core's own token, its value (#707070, 4.95:1 on white) the
	// fallback where WordPress 7.0 has no wp-theme stylesheet. They were #757575 on the Build tab and the kit's
	// read-only fields, and #707070 written out on the kit's own summary.
	it( 'greys the admin’s muted words by core’s token alone', () => {
		expect( homes( /color:\s*#7[05]7[05]7[05]/i ) ).toEqual( {} );
		expect(
			homes(
				/color:\s*var\(\s*--wpds-color-foreground-content-neutral-weak,\s*#707070\s*\)/
			)
		).toEqual( {
			'admin/form/style.css': 3,
			'inline/admin-build-tab.css': 2,
			'inline/admin-header.css': 1,
			'inline/admin-overview.css': 2,
		} );
	} );
} );
