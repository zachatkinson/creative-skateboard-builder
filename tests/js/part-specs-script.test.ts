/**
 * The product screen's script (D-083, D-086): its start, and the closed groups whose fields it enables.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { open, type Query } from '../../assets/src/admin/part-link';
import { start } from '../../assets/src/admin/part-specs';
import type { PackQuery } from '../../assets/src/admin/pack-order';
import { enable, groups } from '../../assets/src/admin/spec-groups';
import {
	clicks,
	focus,
	jQuery,
	recordScrolling,
	screen,
	variation,
} from './support/part-specs';

recordScrolling();

describe( 'the script', () => {
	it( 'waits for the page, then opens what the address names', () => {
		screen();
		const seen = clicks();
		const { $, ready } = jQuery();
		const spy = vi.fn( $ ) as unknown as Query & PackQuery;
		start( {
			jQuery: spy,
			document,
			location: { hash: '#cbuild_part_specs' },
			addEventListener: () => undefined,
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		expect( ready ).toHaveLength( 1 );
		expect( seen ).toEqual( [] );
		ready[ 0 ]?.();
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
	} );

	it( 'opens what the address names each time it changes', () => {
		screen();
		const seen = clicks();
		const { $, ready } = jQuery();
		const location = { hash: '' };
		const heard: Record< string, () => void > = {};
		start( {
			jQuery: $,
			document,
			location,
			addEventListener: ( event: string, run: () => void ) => {
				heard[ event ] = run;
			},
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		ready[ 0 ]?.();
		expect( seen ).toEqual( [] );
		location.hash = '#cbuild-spec-deck-width';
		heard.hashchange?.();
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
		expect( focus()?.id ).toBe( 'cbuild-spec-deck-width' );
		expect( Object.keys( heard ) ).toEqual( [ 'hashchange' ] );
	} );

	// The 1.8.0 release audit's UX-1 (D-2059): the Mixed pack's "Wheels in this pack" search, once WooCommerce has
	// drawn it, is named by its label, as the Build tab's searches are.
	it( "names the Mixed pack's search by its label once the page is ready", () => {
		screen();
		document
			.getElementById( 'cbuild_part_specs' )!
			.insertAdjacentHTML(
				'beforeend',
				'<label for="cbuild-pack" id="cbuild-pack-label">Wheels in this pack</label><select id="cbuild-pack" class="select2-hidden-accessible" multiple></select><span class="select2-container"><span class="select2-selection select2-selection--multiple"><ul class="select2-selection__rendered"><li class="select2-search"><input class="select2-search__field"></li></ul></span></span>'
			);
		const { $, ready } = jQuery();
		start( {
			jQuery: $,
			document,
			location: { hash: '' },
			addEventListener: () => undefined,
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		const box = document.querySelector(
			'#cbuild-pack + .select2-container .select2-selection'
		);
		expect( box?.hasAttribute( 'aria-labelledby' ) ).toBe( false );
		ready[ 0 ]?.();
		expect( box?.getAttribute( 'role' ) ).toBe( 'group' );
		expect( box?.getAttribute( 'aria-labelledby' ) ).toBe(
			'cbuild-pack-label'
		);
		expect(
			box
				?.querySelector( '.select2-search__field' )
				?.getAttribute( 'aria-labelledby' )
		).toBe( 'cbuild-pack-label' );
	} );

	// The 1.8.0 release audit's UX-2 (D-2059): the Mixed pack's wheels each have Move up and Move down, once the page
	// is ready.
	it( "gives the Mixed pack's wheels their moves once the page is ready", () => {
		screen();
		document
			.getElementById( 'cbuild_part_specs' )!
			.insertAdjacentHTML(
				'beforeend',
				'<select id="cbuild-pack" multiple><option value="1" selected>Retna 52</option><option value="2" selected>Retna 54</option></select><span data-cbuild-pack-order="cbuild-pack" data-cbuild-up="Move up" data-cbuild-down="Move down" hidden></span>'
			);
		const { $, ready } = jQuery();
		start( {
			jQuery: $,
			document,
			location: { hash: '' },
			addEventListener: () => undefined,
			// WordPress's scripts with no a11y among them: nothing is said.
			wp: {},
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		const list = document.querySelector< HTMLElement >(
			'[data-cbuild-pack-order]'
		)!;
		expect( list.hidden ).toBe( true );
		ready[ 0 ]?.();
		expect( list.hidden ).toBe( false );
		expect( list.querySelectorAll( 'button' ) ).toHaveLength( 4 );
	} );

	it( 'does nothing where jQuery is not loaded', () => {
		screen();
		const seen = clicks();
		expect( () =>
			start( {
				document,
				location: { hash: '#cbuild_part_specs' },
			} as unknown as Window )
		).not.toThrow();
		expect( seen ).toEqual( [] );
	} );

	it( 'hands jQuery itself on, so a variation is waited for', () => {
		screen( variation( 7, true ) );
		const { $, heard, ready } = jQuery();
		start( {
			jQuery: $,
			document,
			location: { hash: '#cbuild_variation_7' },
			addEventListener: () => undefined,
		} as unknown as Window & { jQuery?: Query & PackQuery } );
		ready[ 0 ]?.();
		expect( heard ).toHaveLength( 1 );
	} );
} );

// Issue #23 beside #19: a notice's link names a field in a group that is closed, whose fields are disabled.
describe( 'a field a notice names, in a closed group', () => {
	it( 'has its group opened and enabled before focus moves to it', () => {
		screen();
		const target = document.getElementById(
			'cbuild-spec-deck-width'
		) as HTMLInputElement;
		target.disabled = true;
		const { $ } = jQuery();
		open( document, '#cbuild-spec-deck-width', $ );
		expect( target.disabled ).toBe( false );
		expect( document.getElementById( 'group' ) ).toHaveProperty(
			'open',
			true
		);
		expect( focus() ).toBe( target );
	} );
} );

// Issue #23: a closed group's fields are drawn disabled, so a part with no specs adds nothing to the product's form.
describe( 'a closed group', () => {
	// Each test's own page, which neither the script's import nor an earlier test has listened on, so what a test
	// names as the listener is the one that hears (ALL-L4-10).
	let page: Document;
	beforeEach( () => {
		page = document.implementation.createHTMLDocument( '' );
	} );
	const drawn = () => {
		page.body.innerHTML = `
			<div class="cbuild-part-specs">
				<details id="deck"><summary>Deck</summary><input id="width" disabled><select id="pattern" disabled></select></details>
				<details id="trucks"><summary>Trucks</summary><input id="axle" disabled></details>
			</div>
			<details id="other"><summary>Another plugin's</summary><input id="theirs" disabled></details>`;
	};
	const disabled = ( id: string ) =>
		( page.getElementById( id ) as HTMLInputElement ).disabled;
	const toggle = ( id: string, isOpen: boolean ) => {
		const group = page.getElementById( id ) as HTMLDetailsElement;
		group.open = isOpen;
		// The browser's own event does not bubble; the script hears it on its way down.
		group.dispatchEvent( new Event( 'toggle' ) );
	};

	it( 'has its fields enabled when it opens, and no other group has', () => {
		drawn();
		groups( page );
		toggle( 'deck', true );
		expect( disabled( 'width' ) ).toBe( false );
		expect( disabled( 'pattern' ) ).toBe( false );
		expect( disabled( 'axle' ) ).toBe( true );
	} );

	it( 'keeps them enabled when it closes again, so what was typed is still sent', () => {
		drawn();
		groups( page );
		toggle( 'deck', true );
		toggle( 'deck', false );
		expect( disabled( 'width' ) ).toBe( false );
	} );

	it( 'is not touched while it stays closed, and nothing outside the panel is', () => {
		drawn();
		groups( page );
		toggle( 'trucks', false );
		toggle( 'other', true );
		expect( disabled( 'axle' ) ).toBe( true );
		expect( disabled( 'theirs' ) ).toBe( true );
	} );

	it( 'is heard in a variation WooCommerce loads later', () => {
		groups( page );
		drawn();
		toggle( 'trucks', true );
		expect( disabled( 'axle' ) ).toBe( false );
	} );

	it( 'can be enabled directly', () => {
		drawn();
		enable( page.getElementById( 'trucks' ) as Element );
		expect( disabled( 'axle' ) ).toBe( false );
		expect( disabled( 'width' ) ).toBe( true );
	} );

	it( 'is listened for when the script starts, with or without jQuery', () => {
		drawn();
		start( {
			document: page,
			location: { hash: '' },
		} as unknown as Window );
		toggle( 'deck', true );
		expect( disabled( 'width' ) ).toBe( false );
	} );

	// A page no other test has started the script on, so the listener is this start's own.
	it( 'is listened for by each start, on the page it is given', () => {
		page.body.innerHTML =
			'<div class="cbuild-part-specs"><details id="deck"><input id="width" disabled></details></div>';
		const group = page.getElementById( 'deck' ) as HTMLDetailsElement;
		const width = page.getElementById( 'width' ) as HTMLInputElement;
		group.open = true;
		group.dispatchEvent( new Event( 'toggle' ) );
		expect( width.disabled ).toBe( true );
		start( {
			document: page,
			location: { hash: '' },
		} as unknown as Window );
		group.dispatchEvent( new Event( 'toggle' ) );
		expect( width.disabled ).toBe( false );
	} );

	it( 'is listened for from the moment the page loads the script', async () => {
		const heard = vi.spyOn( document, 'addEventListener' );
		vi.resetModules();
		await import( '../../assets/src/admin/part-specs' );
		expect( heard ).toHaveBeenCalledWith(
			'toggle',
			expect.any( Function ),
			true
		);
	} );
} );

// Issue #23, seen once: the page moved after the jump, and the focused summary ended up above the viewport.
