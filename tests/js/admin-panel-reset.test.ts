/**
 * COH-D-9 (the 1.9.0 release audit; D-2367): the kit's fields inside WooCommerce's product panels keep DataForm's
 * layout by one set of rules, the kit's (D-770), which reach Part specs too, a variation's among them, where it is in
 * no options panel (D-621). Part specs' own copy had drifted: its labels kept WooCommerce's padding, and it reached a
 * part the server drew, which its later rules then undid.
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';

const read = ( file: string ): string =>
	readFileSync( join( __dirname, '../..', file ), 'utf8' );

describe( "the kit's fields in a product panel", () => {
	it( "are laid out by the kit's rules alone, which name Part specs too", () => {
		const own = read( 'assets/src/inline/admin-part-specs.css' );
		expect(
			own.match( /\.cbuild-form__app (?:label|p|:is\(input)/g ) ?? []
		).toEqual( [] );
		const kit = read( 'assets/src/admin/form/style.css' );
		expect(
			kit.match(
				/:is\(\s*\[class~="woocommerce_options_panel"\],\s*\.cbuild-part-specs\s*\)/g
			)?.length ?? 0
		).toBeGreaterThanOrEqual( 6 );
	} );
} );
