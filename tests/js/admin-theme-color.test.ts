/**
 * The admin's sheets give WordPress's theme colour a fallback (the front-end whole read's F4-12, D-3939): WordPress
 * 7.0 defines --wp-admin-theme-color only for the newer colour schemes, not for Classic, where a token with no
 * fallback leaves the current tab's line the text's colour.
 */
import fs from 'node:fs';
import path from 'node:path';
import { expect, it } from 'vitest';

const INLINE = path.resolve( __dirname, '../../assets/src/inline' );

it( 'gives every use of the admin theme colour a fallback', () => {
	const bare: string[] = [];
	for ( const file of fs.readdirSync( INLINE ) ) {
		if ( file.startsWith( 'admin-' ) && file.endsWith( '.css' ) ) {
			const css = fs.readFileSync( path.join( INLINE, file ), 'utf8' );
			for ( const match of css.matchAll(
				/var\(\s*--wp-admin-theme-color\s*\)/g
			) ) {
				bare.push( `${ file }: ${ match[ 0 ] }` );
			}
		}
	}
	expect( bare ).toEqual( [] );
} );
