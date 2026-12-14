/**
 * What the presses share (D-2783): the "Showing" line emptied ahead of an answer and put back at a limit, the stage's
 * photos measured before a part comes off, and the bar's estimate found.
 */
import { afterEach, describe, expect, it } from 'vitest';
import { photoBoxes } from '../../assets/src/builder/boxes';
import { hush } from '../../assets/src/builder/press-undo';
import { estimateOf, rooted } from '../../assets/src/builder/root';

afterEach( () => {
	rooted( null );
	document.body.innerHTML = '';
} );

describe( 'hush', () => {
	it( 'empties the "Showing" line and gives what puts it back', () => {
		const more = { count: 'Showing 2 of 2' };
		const heard = hush( more );
		expect( more.count ).toBe( '' );
		more.count = 'changed';
		heard();
		expect( more.count ).toBe( 'Showing 2 of 2' );
	} );

	it( 'puts back an empty line where the route sent one with no count', () => {
		const more: { count?: string } = {};
		const heard = hush( more );
		more.count = 'changed';
		heard();
		expect( more.count ).toBe( '' );
	} );

	it( 'gives back nothing to do where the step has no line', () => {
		expect( hush( undefined )() ).toBeUndefined();
	} );
} );

describe( 'photoBoxes', () => {
	it( 'measures the builder’s stage photos alone', () => {
		document.body.innerHTML =
			'<li class="cbuild-picture__item"></li><div class="cbuild"><figure class="cbuild-picture"><ul><li class="cbuild-picture__item"></li><li class="cbuild-picture__item"></li></ul></figure><li class="cbuild-picture__item"></li></div>';
		expect( photoBoxes(), 'outside a builder' ).toBeUndefined();
		rooted( document.querySelector< HTMLElement >( '.cbuild' ) );
		expect( [ ...photoBoxes()!.keys() ] ).toEqual( [
			...document.querySelectorAll(
				'.cbuild-picture .cbuild-picture__item'
			),
		] );
	} );
} );

describe( 'estimateOf', () => {
	it( 'finds the builder’s own estimate, and none outside a builder', () => {
		document.body.innerHTML =
			'<p class="cbuild-bar__estimate"></p><div class="cbuild"><p class="cbuild-bar__estimate" id="own"></p></div><div class="other"></div>';
		expect( estimateOf() ).toBeNull();
		rooted( document.querySelector< HTMLElement >( '.other' ) );
		expect( estimateOf(), 'a builder with no bar' ).toBeNull();
		rooted( document.querySelector< HTMLElement >( '.cbuild' ) );
		expect( estimateOf()?.id ).toBe( 'own' );
	} );
} );
