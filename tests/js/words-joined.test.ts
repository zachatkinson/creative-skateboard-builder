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
 * A space joined between words: `.join( ' ' )`, `' '` put on either side of a string by `+`, or, from the after-fixes
 * audit's I-2 (D-3646), a template literal's space between two of its placeholders, `${ a } ${ b }`.
 */
const JOINED =
	/\.join\(\s*(['"`])\s\1\s*\)|(['"`]) \2\s*\+|\+\s*(['"`]) \3|\}[ \t]+\$\{/;

/**
 * A module's code without the lines whose space joins no words, an ID list, a selector or a cache's key: each says so
 * in a `// Not words:` comment on its line or the line above, with what it joins (D-3646).
 *
 * @param code The module's code.
 */
function said( code: string ): string {
	const lines = code.split( '\n' );
	return lines
		.filter(
			( line, at ) =>
				! line.includes( '// Not words:' ) &&
				! ( lines[ at - 1 ] ?? '' ).includes( '// Not words:' )
		)
		.join( '\n' );
}

describe( 'the plugin’s scripts', () => {
	// The after-fixes audit's I-2 (D-3646): a template literal that puts a space between two of its placeholders is a
	// join too, which the pattern above could not see.
	it( 'see a space a template literal puts between its placeholders', () => {
		expect( JOINED.test( 'const said = `${ first } ${ second }`;' ) ).toBe(
			true
		);
		expect(
			said( '// Not words: two IDs.\nconst ids = `${ a } ${ b }`;' )
		).toBe( '// Not words: two IDs.'.replace( /.*/, '' ) );
	} );

	it( 'never join words with a space they write', () => {
		const joined = modules( ROOT ).filter( ( file ) =>
			JOINED.test( said( readFileSync( file, 'utf8' ) ) )
		);
		expect( joined ).toEqual( [] );
	} );
} );
