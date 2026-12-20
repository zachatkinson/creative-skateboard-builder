/**
 * The Build tab's script (spec: Admin, The kit's Build tab): each row's heading, named by its slot.
 */
import { describe, expect, it, vi } from 'vitest';
import { heading, headings } from '../../assets/src/admin/build-headings';
import { cleanScreen, screen } from './support/build-tab';

vi.mock(
	'../../assets/src/admin/form/draw',
	async () => ( await import( './support/build-tab-kit' ) ).draw
);

cleanScreen();

describe( 'heading', () => {
	function slot( at: number ) {
		return document.getElementById(
			`cbuild-kit-slots-${ at }`
		) as HTMLElement;
	}
	function headed( at: number ) {
		const count = slot( at ).querySelector< HTMLElement >(
			'.cbuild-kit-slot__count'
		) as HTMLElement;
		return [
			slot( at ).querySelector( '.cbuild-kit-slot__name' )?.textContent,
			count.hidden ? null : count.textContent,
		];
	}
	function typed( at: number, name: string, value: string ) {
		const input = document.getElementById(
			`cbuild-kit-slots-${ at }-${ name }`
		) as HTMLInputElement;
		input.value = value;
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	it( 'writes the label and the units, in the words the page gives, as they are typed', () => {
		screen();
		headings( document );
		typed( 1, 'label', '  Hangers ' );
		typed( 1, 'units', ' 4 ' );
		expect( headed( 1 ) ).toEqual( [ 'Hangers', '4 per build' ] );
		expect( headed( 0 ) ).toEqual( [ 'Deck', '1 per build' ] );
	} );

	it( 'names a slot with its label emptied by its key, and hides the count with no units', () => {
		screen();
		headings( document );
		typed( 2, 'label', ' ' );
		typed( 2, 'units', '' );
		expect( headed( 2 ) ).toEqual( [ 'k2', null ] );
		typed( 2, 'units', '2' );
		expect( headed( 2 ) ).toEqual( [ 'k2', '2 per build' ] );
	} );

	// The 1.6.0 audit's S6-7: a string replace() read "$&" in what was typed as the match.
	it( 'writes the units in as they are typed', () => {
		screen();
		headings( document );
		typed( 1, 'units', '$&' );
		expect( headed( 1 ) ).toEqual( [ 'Trucks', '$& per build' ] );
	} );

	it( 'leaves the heading alone for typing elsewhere, and a row with no heading or fields', () => {
		const { list } = screen();
		headings( document );
		const brands = document.getElementById(
			'cbuild-kit-slots-0-sources-brands'
		) as HTMLElement;
		(
			slot( 0 ).querySelector( '.cbuild-kit-slot__name' ) as HTMLElement
		 ).textContent = 'Kept';
		brands.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		expect( headed( 0 ) ).toEqual( [ 'Kept', '1 per build' ] );
		list.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		const bare = document.createElement( 'fieldset' );
		bare.className = 'cbuild-kit-row';
		expect( () => heading( bare, '%s per build' ) ).not.toThrow();
		// A heading with no fields to read is emptied, its count hidden with no words left in it.
		bare.innerHTML =
			'<summary><span class="cbuild-kit-slot__name">Old</span><span class="cbuild-kit-slot__count">2 per build</span></summary>';
		heading( bare, '%s per build' );
		expect(
			Array.from( bare.querySelectorAll< HTMLElement >( 'span' ) ).map(
				( span ) => [ span.textContent, span.hidden ]
			)
		).toEqual( [
			[ '', false ],
			[ '', true ],
		] );
	} );

	it( 'shows the units alone where the page gives no words for them', () => {
		const { list } = screen();
		delete list.dataset.cbuildPer;
		headings( document );
		typed( 0, 'units', '3' );
		expect( headed( 0 ) ).toEqual( [ 'Deck', '3' ] );
	} );
} );
