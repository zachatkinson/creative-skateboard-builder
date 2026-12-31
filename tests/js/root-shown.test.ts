/**
 * Whether the bar or the stage is drawn, and whether it sticks: the one home of each (the 1.15.0 audit's F-5), which
 * the bar's place, its room, the stage's room and the focus kept clear of both read.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { onScreen, sticky } from '../../assets/src/builder/root';

describe( 'onScreen and sticky', () => {
	afterEach( () => {
		vi.restoreAllMocks();
		document.body.replaceChildren();
	} );

	it( 'says an element is drawn while it has a box, and never where there is none', () => {
		const bar = document.createElement( 'div' );
		expect( onScreen( null ) ).toBe( false );
		expect( onScreen( bar ), 'no box' ).toBe( false );
		vi.spyOn( bar, 'getClientRects' ).mockReturnValue( [
			new DOMRect(),
		] as unknown as DOMRectList );
		expect( onScreen( bar ) ).toBe( true );
	} );

	it( 'says an element sticks only where its position is sticky', () => {
		const stage = document.createElement( 'div' );
		document.body.append( stage );
		expect( sticky( stage ) ).toBe( false );
		stage.style.position = 'sticky';
		expect( sticky( stage ) ).toBe( true );
	} );
} );
