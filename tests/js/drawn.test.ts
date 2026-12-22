/**
 * Whether the page holds what a view shows: the server leaves out the guided start and the ready builds past the
 * start (D-4002), and a view that shows either there needs the page loaded.
 */
import { afterEach, describe, expect, it } from 'vitest';
import { drawn } from '../../assets/src/builder/drawn';
import { rooted } from '../../assets/src/builder/root';
import type { Shown } from '../../assets/src/builder/shape';

function view( guide: boolean, presets: boolean ): Shown {
	return { guide: { shown: guide }, presets: { shown: presets } } as Shown;
}

function page( ...pieces: string[] ): void {
	const builder = document.createElement( 'div' );
	builder.innerHTML = pieces
		.map( ( piece ) => `<section class="${ piece }"></section>` )
		.join( '' );
	document.body.replaceChildren( builder );
	rooted( builder );
}

describe( 'drawn', () => {
	afterEach( () => {
		rooted( null );
		document.body.replaceChildren();
	} );

	it( 'holds a view that shows neither piece, whatever the page has', () => {
		page();
		expect( drawn( view( false, false ) ) ).toBe( true );
	} );

	it( 'holds a view that shows the guided start or the ready builds only where the page has them', () => {
		page( 'cbuild-guide', 'cbuild-presets' );
		expect( drawn( view( true, true ) ) ).toBe( true );
		page( 'cbuild-presets' );
		expect( drawn( view( true, false ) ), 'no guided start' ).toBe( false );
		expect( drawn( view( false, true ) ) ).toBe( true );
		page( 'cbuild-guide' );
		expect( drawn( view( false, true ) ), 'no ready builds' ).toBe( false );
		expect( drawn( view( true, false ) ) ).toBe( true );
	} );

	it( 'reads the builder, not the rest of the page', () => {
		page();
		const outside = document.createElement( 'section' );
		outside.className = 'cbuild-guide cbuild-presets';
		document.body.append( outside );
		expect( drawn( view( true, true ) ) ).toBe( false );
	} );
} );
