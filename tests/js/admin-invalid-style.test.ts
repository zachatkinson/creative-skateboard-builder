/**
 * COH-D-23 (the 1.9.0 release audit; D-2365): a field the server refused is marked by its border, in WordPress's
 * error red and twice as thick (WCAG 1.4.1, 3.3.1; D-386), on every screen field.php marks one on, not the Build tab
 * alone: the rule is the kit's stylesheet's, which each of those screens loads.
 */
import { readdirSync, readFileSync } from 'node:fs';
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

	// ALL-L4-8: the templates that print field.php are read from the templates, so a new one fails here until its
	// screen is named; each screen's call is read outside its comments.
	it( "is on a screen that loads the kit's stylesheet", () => {
		const loads: Record< string, string > = {
			'build-tab.php': 'src/Admin/BuildTab.php',
			'checkbox-row.php': 'src/Admin/PartSpecs/Assets.php',
			'import.php': 'src/Admin/ImportScreen.php',
			'part-layer.php': 'src/Admin/PartSpecs/Assets.php',
			'part-pack.php': 'src/Admin/PartSpecs/Assets.php',
			'part-specs.php': 'src/Admin/PartSpecs/Assets.php',
			'settings-mapping.php': 'src/Admin/SettingsHooks.php',
			'settings-order.php': 'src/Admin/SettingsHooks.php',
			'settings-terms.php': 'src/Admin/SettingsHooks.php',
			'spec-table.php': 'src/Admin/SpecTablesScreen.php',
			'spec-tables.php': 'src/Admin/SpecTablesScreen.php',
		};
		const folder = 'templates/admin';
		const templates = readdirSync( join( ROOT, folder ) ).filter(
			( file ) => file.endsWith( '.php' )
		);
		const prints = new Set( [ 'field.php' ] );
		for ( let grew = true; grew; ) {
			grew = false;
			for ( const file of templates ) {
				const source = read( `${ folder }/${ file }` );
				if (
					! prints.has( file ) &&
					[ ...prints ].some( ( printed ) =>
						source.includes( `require __DIR__ . '/${ printed }'` )
					)
				) {
					prints.add( file );
					grew = true;
				}
			}
		}
		prints.delete( 'field.php' );
		expect( [ ...prints ].sort() ).toEqual( Object.keys( loads ) );
		for ( const screen of new Set( Object.values( loads ) ) ) {
			const code = read( screen )
				.replace( /\/\*[\s\S]*?\*\//g, '' )
				.replace( /^\s*(?:\/\/|#).*$/gm, '' );
			expect( [ screen, code ] ).toEqual( [
				screen,
				expect.stringMatching( /KitAssets::(?:enqueue|later)\(/ ),
			] );
		}
	} );
} );
