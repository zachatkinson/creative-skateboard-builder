/**
 * COH-D-23 (the 1.9.0 release audit; D-2365): a field the server refused is marked by its border, in WordPress's
 * error red and twice as thick (WCAG 1.4.1, 3.3.1; D-386), on every screen field.php marks one on, not the Build tab
 * alone: the rule is the kit's stylesheet's, which each of those screens loads.
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';

const ROOT = join( __dirname, '../..' );
const read = ( file: string ): string =>
	readFileSync( join( ROOT, file ), 'utf8' );
// The red is the kit's token, said once as WordPress's error red (ALL-H-9, D-3343).
const RULE =
	/\[aria-invalid="true"\]:not\(:focus\)\s*\{[^}]*var\(--cbuild-admin-error\)/;
const TOKEN = /--cbuild-admin-error:\s*#d63638;/;

describe( 'a refused field in the admin', () => {
	it( "is marked by the kit's stylesheet, once", () => {
		expect( read( 'assets/src/admin/form/style.css' ) ).toMatch( RULE );
		expect( read( 'assets/src/admin/form/style.css' ) ).toMatch( TOKEN );
		expect( read( 'assets/src/inline/admin-build-tab.css' ) ).not.toMatch(
			/aria-invalid/
		);
	} );

	it( "is on a screen that loads the kit's stylesheet", () => {
		for ( const screen of [
			'src/Admin/BuildTab.php',
			'src/Admin/ImportScreen.php',
			'src/Admin/SettingsHooks.php',
			'src/Admin/SpecTablesScreen.php',
		] ) {
			expect( [ screen, read( screen ) ] ).toEqual( [
				screen,
				expect.stringContaining( 'KitAssets::enqueue(' ),
			] );
		}
	} );
} );
