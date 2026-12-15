// @vitest-environment node
/**
 * The 1.11.0 release audit's U-1 (D-3545): the graphic editor's modules say the server's sentences as sent, and join
 * none themselves with a space, which leaves a translation no way to put them together as its language does. Its
 * after-fixes I-1 (D-3628): every module of `assets/src`, the builder's and the admin's, is held to it, as
 * `JoinedSentencesTest` holds the PHP, and a space put between two strings by `+` is refused as a join is.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';

const ROOT = 'assets/src';

/**
 * Every TypeScript module under a folder, by its path from the plugin's root.
 *
 * @param folder The folder.
 */
function modules( folder: string ): string[] {
	return readdirSync( folder, { withFileTypes: true } ).flatMap(
		( entry ) => {
			const path = join( folder, entry.name );
			if ( entry.isDirectory() ) {
				return modules( path );
			}
			return /\.tsx?$/.test( entry.name ) ? [ path ] : [];
		}
	);
}

/**
 * A space joined between words: `.join( ' ' )`, or `' '` put on either side of a string by `+`.
 */
const JOINED = /\.join\(\s*(['"`])\s\1\s*\)|(['"`]) \2\s*\+|\+\s*(['"`]) \3/;

describe( 'the plugin’s scripts', () => {
	it( 'never join words with a space they write', () => {
		const joined = modules( ROOT ).filter( ( file ) =>
			JOINED.test( readFileSync( file, 'utf8' ) )
		);
		expect( joined ).toEqual( [] );
	} );
} );
