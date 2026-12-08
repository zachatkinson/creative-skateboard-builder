/**
 * The filters' drawer opens wider than a phone by `::details-content`, and its heading, the drawer's handle, goes
 * there. A browser without the pseudo-element would have lost the handle and kept the drawer shut, so the filters
 * could not be reached: both rules sit under the one feature query (ALL-G-9, D-2420).
 */
import { spawnSync } from 'node:child_process';
import { describe, expect, it } from 'vitest';

/**
 * Each rule's selector in a stylesheet, with the at-rules it sits in, outermost first.
 *
 * @param css The stylesheet.
 */
function rules( css: string ): Array< { selector: string; within: string[] } > {
	const found: Array< { selector: string; within: string[] } > = [];
	const open: string[] = [];
	let text = '';
	for ( const character of css.replace( /\/\*[\s\S]*?\*\//g, '' ) ) {
		if ( '{' === character ) {
			const prelude = text.trim();
			if ( ! prelude.startsWith( '@' ) ) {
				found.push( {
					selector: prelude,
					within: open.filter( ( one ) => one.startsWith( '@' ) ),
				} );
			}
			open.push( prelude );
			text = '';
		} else if ( '}' === character ) {
			open.pop();
			text = '';
		} else if ( ';' === character ) {
			text = '';
		} else {
			text += character;
		}
	}
	return found;
}

describe( "the filters' drawer wider than a phone", () => {
	it( 'opens and loses its heading only where the browser has ::details-content', () => {
		const run = spawnSync(
			'npx',
			[
				'--no-install',
				'sass',
				'--no-source-map',
				'assets/src/builder/style.scss',
			],
			{ encoding: 'utf8' }
		);
		expect( run.stderr ).toBe( '' );
		const drawer = rules( run.stdout ).filter(
			( rule ) =>
				rule.selector.includes( '::details-content' ) ||
				/\.cbuild-filters__heading\s*$/.test( rule.selector )
		);
		expect( drawer.length ).toBeGreaterThanOrEqual( 2 );
		expect(
			drawer
				.filter(
					( rule ) =>
						! rule.within.includes(
							'@supports selector(::details-content)'
						)
				)
				.map( ( rule ) => rule.selector )
		).toEqual( [] );
	} );
} );
