// @vitest-environment node
/**
 * The 1.15.0 release audit's F-8 (D-4269): the graphic editor's selector, `.cbuild-graphic`, said in one place, so a
 * change to the block's class can't land in one module and miss another. It reads the plugin's TypeScript for the
 * class written whole, not one of its elements' (`__`) or modifiers' (`--`) classes.
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';
import { describe, expect, it } from 'vitest';

/** The plugin's own scripts. */
const ASSETS = join( __dirname, '../../assets/src' );

/**
 * Every TypeScript module under a folder, by its path from assets/src.
 *
 * @param folder The folder.
 */
function modules( folder: string ): string[] {
	return readdirSync( folder ).flatMap( ( name ) => {
		const file = join( folder, name );
		if ( statSync( file ).isDirectory() ) {
			return modules( file );
		}
		return /\.tsx?$/.test( name ) ? [ relative( ASSETS, file ) ] : [];
	} );
}

describe( 'the graphic editor’s selector in one home', () => {
	it( 'writes .cbuild-graphic whole in root.ts alone', () => {
		const holding = modules( ASSETS ).filter( ( module ) =>
			/\.cbuild-graphic(?![\w-])/.test(
				readFileSync( join( ASSETS, module ), 'utf8' )
			)
		);

		expect( holding ).toEqual( [ 'builder/root.ts' ] );
	} );
} );
