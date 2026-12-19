/**
 * The Build tab's script (spec: Admin, The kit's Build tab): a notice's link opens the tab and moves to its field. The browser tests run it on the real screen (tests/e2e/build-tab.spec.ts).
 */
import { describe, expect, it, vi } from 'vitest';
import { field, find, open } from '../../assets/src/admin/build-link';
import { rows } from '../../assets/src/admin/build-rows';
import { cleanScreen, focus, screen } from './support/build-tab';

vi.mock(
	'../../assets/src/admin/form/draw',
	async () => ( await import( './support/build-tab-kit' ) ).draw
);

cleanScreen();

describe( 'field', () => {
	it( 'reads an ID of the tab from the address', () => {
		expect( field( '#cbuild-kit-slots-2-units' ) ).toBe(
			'cbuild-kit-slots-2-units'
		);
		expect( field( '#cbuild-kit-rules-r1-axle_fit' ) ).toBe(
			'cbuild-kit-rules-r1-axle_fit'
		);
		expect( field( '#cbuild-kit-presets' ) ).toBe( 'cbuild-kit-presets' );
	} );

	it( 'reads nothing from any other address', () => {
		for ( const hash of [
			'',
			'#',
			'#cbuild-kit',
			'#cbuild-kit-',
			'#cbuild-spec-deck-width',
			'#cbuild-kit-slots-2-units"]',
			'#xcbuild-kit-slots',
			'#cbuild-kit-Slots',
		] ) {
			expect( field( hash ) ).toBeNull();
		}
	} );
} );

describe( 'field, of an address with more before it', () => {
	it( 'reads nothing: the ID is the whole of the address', () => {
		expect( field( '#general#cbuild-kit-slots-1-units' ) ).toBeNull();
	} );
} );

describe( 'find', () => {
	it( "stops at the tab's own prefix, whatever else on the page is named like it", () => {
		screen();
		document.body.insertAdjacentHTML(
			'beforeend',
			'<div id="cbuild-kit"></div><div id="cbuild"></div><div id="cbuil"></div>'
		);
		expect( find( document, 'cbuild-kit-nowhere-1' ) ).toBeNull();
		expect( find( document, 'cbuild-kit' ) ).toBeNull();
	} );

	it( 'finds a field by its ID', () => {
		screen();
		expect( find( document, 'cbuild-kit-slots-1-units' )?.id ).toBe(
			'cbuild-kit-slots-1-units'
		);
	} );

	it( 'leads an ID inside a field to the field, and a field that is not there to its row or its section', () => {
		screen();
		expect(
			find( document, 'cbuild-kit-slots-1-sources-brands-0' )?.id
		).toBe( 'cbuild-kit-slots-1-sources-brands' );
		expect( find( document, 'cbuild-kit-slots-1-key' )?.id ).toBe(
			'cbuild-kit-slots-1'
		);
		expect( find( document, 'cbuild-kit-slots-9-units' )?.id ).toBe(
			'cbuild-kit-slots'
		);
	} );

	it( "finds nothing for an ID that is not the tab's, or for none", () => {
		screen();
		expect( find( document, 'cbuild-kit-nowhere-1' ) ).toBeNull();
		expect( find( document, 'cbuild-kit' ) ).toBeNull();
		expect( find( document, '' ) ).toBeNull();
	} );
} );

describe( 'open', () => {
	it( 'opens the Build tab and moves to the field', () => {
		screen();
		const tab = vi.fn();
		document
			.querySelector( 'a[href="#cbuild_build"]' )
			?.addEventListener( 'click', tab );
		const other = vi.fn();
		document
			.querySelector( 'a[href="#general"]' )
			?.addEventListener( 'click', other );

		open( document, '#cbuild-kit-slots-1-units' );

		expect( tab ).toHaveBeenCalledTimes( 1 );
		expect( other ).not.toHaveBeenCalled();
		const target = document.getElementById( 'cbuild-kit-slots-1-units' );
		expect( focus() ).toBe( target );
		expect( target?.scrollIntoView ).toHaveBeenCalledWith( {
			block: 'center',
		} );
	} );

	it( 'opens the group a field is folded into', () => {
		screen();
		const outer = document.querySelector(
			'#cbuild-kit-slots-2 details.cbuild-kit-fold'
		) as HTMLDetailsElement;
		const group = document.querySelector(
			'#cbuild-kit-slots-2 details.inner'
		) as HTMLDetailsElement;
		expect( outer.open ).toBe( false );
		expect( group.open ).toBe( false );
		open( document, '#cbuild-kit-slots-2-sources-attributes-pa_width-0' );
		expect( group.open ).toBe( true );
		expect( outer.open ).toBe( true );
		expect( focus()?.id ).toBe(
			'cbuild-kit-slots-2-sources-attributes-pa_width'
		);
		// A field in the outer group alone leaves another row's groups shut.
		open( document, '#cbuild-kit-slots-1-units' );
		expect(
			document.querySelectorAll( '#cbuild-kit-slots-1 details[open]' )
				.length
		).toBe( 1 );
	} );

	it( 'moves to the first control of a row or a section, which take no focus themselves', () => {
		screen();
		open( document, '#cbuild-kit-presets' );
		expect( focus()?.id ).toBe( 'cbuild-kit-presets-0-name' );
		// A row's first control that can take focus: Move up is switched off on the first row once the rows are made to move.
		rows( document );
		open( document, '#cbuild-kit-slots-0-key' );
		expect( ( focus() as HTMLElement ).dataset.cbuildMove ).toBe( 'down' );
	} );

	it( 'does nothing for an address that names nothing of the tab, and survives a section with no control', () => {
		screen();
		const tab = vi.fn();
		document
			.querySelector( 'a[href="#cbuild_build"]' )
			?.addEventListener( 'click', tab );
		open( document, '#cbuild_part_specs' );
		open( document, '#cbuild-kit-nowhere' );
		expect( tab ).not.toHaveBeenCalled();
		open( document, '#cbuild-kit-empty' );
		expect( tab ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'moves focus without a scroll of its own, and brings the field back a frame later if the page moved', () => {
		screen();
		const target = document.getElementById(
			'cbuild-kit-slots-1-units'
		) as HTMLElement;
		const focused = vi.spyOn( target, 'focus' );
		target.getBoundingClientRect = () =>
			( { top: -300, bottom: -270 } ) as DOMRect;
		const frames: Array< () => void > = [];
		const view = document.defaultView as Window;
		const real = view.requestAnimationFrame;
		view.requestAnimationFrame = ( run: FrameRequestCallback ) =>
			frames.push( () => run( 0 ) );
		try {
			open( document, '#cbuild-kit-slots-1-units' );
		} finally {
			view.requestAnimationFrame = real;
		}

		expect( focused ).toHaveBeenCalledWith( { preventScroll: true } );
		expect( target.scrollIntoView ).toHaveBeenCalledTimes( 1 );
		expect( frames ).toHaveLength( 1 );
		frames[ 0 ]?.();
		expect( target.scrollIntoView ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'works on a screen with no tabs', () => {
		screen();
		document.querySelector( '.wc-tabs' )?.remove();
		open( document, '#cbuild-kit-slots-0-label' );
		expect( focus()?.id ).toBe( 'cbuild-kit-slots-0-label' );
	} );
} );

describe( 'open, while the admin kit stands in front of the tab', () => {
	// The tab inside the kit's mount (D-609): the server's controls hidden behind DataForm's, the slots moved into their
	// card, and the kit's summary of what was refused, its links to the server's ids.
	function kit() {
		screen();
		const panel = document.getElementById( 'cbuild_build' )!;
		const slots = document.getElementById( 'cbuild-kit-slots' )!;
		panel.innerHTML = `<div class="cbuild-form">
			<div class="notice cbuild-form__summary"><ul>
				<li><a href="#cbuild-kit-settings" data-cbuild-field="stage_side">Stage side: choose one.</a></li>
				<li><a href="#cbuild-kit-settings-lead_days" data-cbuild-field="lead_days">Assembly time: type days.</a></li>
			</ul></div>
			<div class="cbuild-form__app"><div id="cbuild-kit-slots-card"></div></div>
			<div class="cbuild-form__server" hidden>
				<div id="cbuild-kit-settings"><input id="cbuild-kit-settings-lead_days"><input id="cbuild-kit-settings-motion"></div>
			</div>
		</div>`;
		document.getElementById( 'cbuild-kit-slots-card' )!.append( slots );
		const clicked: string[] = [];
		panel.querySelectorAll( '.cbuild-form__summary a' ).forEach( ( link ) =>
			link.addEventListener( 'click', ( event ) => {
				event.preventDefault();
				clicked.push( link.getAttribute( 'data-cbuild-field' )! );
			} )
		);
		return clicked;
	}

	it( "leads a notice's link to the kit's own link for the field, which opens its card", () => {
		const clicked = kit();
		open( document, '#cbuild-kit-settings-lead_days' );
		expect( clicked ).toEqual( [ 'lead_days' ] );
		expect( focus()?.id ).not.toBe( 'cbuild-kit-settings-lead_days' );
	} );

	it( 'takes the link that names the most of the field, and none that names another', () => {
		const clicked = kit();
		open( document, '#cbuild-kit-settings-motion' );
		expect( clicked, 'the section, which names it' ).toEqual( [
			'stage_side',
		] );
	} );

	it( 'moves to a field in a part the server drew, which the kit shows as it is', () => {
		const clicked = kit();
		open( document, '#cbuild-kit-slots-1-units' );
		expect( clicked ).toEqual( [] );
		expect( focus()?.id ).toBe( 'cbuild-kit-slots-1-units' );
	} );

	it( 'takes the link that names the most of the field, whatever their order', () => {
		const clicked = kit();
		const list = document.querySelector( '.cbuild-form__summary ul' )!;
		list.append( list.firstElementChild! );
		open( document, '#cbuild-kit-settings-lead_days' );
		expect( clicked ).toEqual( [ 'lead_days' ] );
	} );

	it( 'reads a link with no address as naming no field', () => {
		const clicked = kit();
		document
			.querySelectorAll( '.cbuild-form__summary a' )
			.forEach( ( link ) => link.removeAttribute( 'href' ) );
		open( document, '#cbuild-kit-settings-lead_days' );
		expect( clicked ).toEqual( [] );
	} );

	it( 'does nothing for a hidden field the kit has no link for', () => {
		const clicked = kit();
		document.querySelector( '.cbuild-form__summary' )!.remove();
		open( document, '#cbuild-kit-settings-motion' );
		expect( clicked ).toEqual( [] );
		expect( focus() ).toBe( document.body );
	} );
} );
