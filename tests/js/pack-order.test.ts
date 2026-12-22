/**
 * The Mixed pack's order by keyboard (the 1.8.0 release audit's UX-2, D-2059): WooCommerce's search orders its wheels
 * by dragging its chips alone, so each wheel has Move up and Move down, as the Build tab's rows do (WCAG 2.5.7). A
 * move reorders the select's options, which the form posts in order, and redraws the chips. The browser tests press
 * them on the real screen and read the order saved (tests/e2e/part-specs-mixed-pack.spec.ts).
 */
import { afterEach, describe, expect, it, onTestFinished, vi } from 'vitest';
import { order, type PackQuery } from '../../assets/src/admin/pack-order';

const SAID = '%1$s is now wheel %2$d of %3$d.';

// The card's field as the template draws it, with these wheels chosen and one not.
function field( chosen: string[] ) {
	const options = chosen
		.map(
			( name, at ) =>
				`<option value="${ 10 + at }" selected="selected">${ name }</option>`
		)
		.join( '' );
	document.body.innerHTML = `<div id="cbuild_part_specs"><p id="pack-field">
		<label for="pack" id="pack-label">Wheels in this pack</label>
		<select id="pack" multiple>${ options }<option value="99">Not chosen</option></select>
		<span class="cbuild-pack-order" role="list" aria-label="Order of the wheels" data-cbuild-pack-order="pack" data-cbuild-up="Move up" data-cbuild-down="Move down" data-cbuild-up-named="Move up %s" data-cbuild-down-named="Move down %s" data-cbuild-moved="${ SAID }" hidden></span>
	</p></div>`;
}

const list = () =>
	document.querySelector< HTMLElement >( '[data-cbuild-pack-order]' )!;
const names = () =>
	Array.from( list().querySelectorAll( '.cbuild-pack-order__name' ) ).map(
		( name ) => name.textContent
	);
const posted = () =>
	Array.from(
		document.querySelectorAll< HTMLOptionElement >( '#pack option' )
	)
		.filter( ( option ) => option.selected )
		.map( ( option ) => option.value );
const button = ( at: number, way: 'up' | 'down' ) =>
	list().querySelectorAll< HTMLButtonElement >(
		`button[data-cbuild-move="${ way }"]`
	)[ at ]!;

// jQuery as the page has it: what each element was told to listen for, and each event triggered on it.
function jQuery() {
	const heard: Array< { element: Element; event: string; run: () => void } > =
		[];
	const $ = ( ( element: Element ) => ( {
		on: ( event: string, run: () => void ) =>
			heard.push( { element, event, run } ),
	} ) ) as PackQuery;
	return { $, heard };
}

afterEach( () => {
	document.body.innerHTML = '';
	vi.useRealTimers();
} );

describe( "the Mixed pack's order", () => {
	it( 'lists the chosen wheels in order, each with its moves, and switches off the moves with nowhere to go', () => {
		field( [ 'Retna 52', 'Retna 54', 'Retna 56' ] );
		order( document );
		expect( list().hidden ).toBe( false );
		expect( names() ).toEqual( [ 'Retna 52', 'Retna 54', 'Retna 56' ] );
		expect(
			Array.from( list().children ).map( ( wheel ) =>
				wheel.getAttribute( 'role' )
			)
		).toEqual( [ 'listitem', 'listitem', 'listitem' ] );
		// Each button's name is one translated pattern filled with the wheel's, starting with the words it shows
		// (WCAG 2.5.3); the words shown are hidden from a screen reader, so the name is not said twice (F4-2, D-3936).
		const spoken = ( way: 'up' | 'down' ) =>
			Array.from( button( 1, way ).children ).map( ( part ) => [
				part.getAttribute( 'aria-hidden' ),
				part.className,
				part.textContent,
			] );
		expect( spoken( 'up' ) ).toEqual( [
			[ 'true', '', 'Move up' ],
			[ null, 'screen-reader-text', 'Move up Retna 54' ],
		] );
		expect( spoken( 'down' ) ).toEqual( [
			[ 'true', '', 'Move down' ],
			[ null, 'screen-reader-text', 'Move down Retna 54' ],
		] );
		// WordPress's own looks: the admin's small buttons, the wheel's name for a screen reader alone.
		expect( list().children[ 1 ]!.className ).toBe(
			'cbuild-pack-order__wheel'
		);
		expect( button( 1, 'up' ).className ).toBe( 'button button-small' );
		// The two together in a group, which wraps as one (D-2065).
		const moves = list().children[ 1 ]!.lastElementChild!;
		expect( moves.className ).toBe( 'cbuild-pack-order__moves' );
		expect( Array.from( moves.children ) ).toEqual( [
			button( 1, 'up' ),
			button( 1, 'down' ),
		] );
		expect(
			button( 1, 'up' ).querySelector( '.screen-reader-text' )!
				.textContent
		).toBe( 'Move up Retna 54' );
		expect( button( 1, 'up' ).type ).toBe( 'button' );
		expect( button( 0, 'up' ).disabled ).toBe( true );
		expect( button( 0, 'down' ).disabled ).toBe( false );
		expect( button( 2, 'down' ).disabled ).toBe( true );
	} );

	it( 'is hidden with fewer than two wheels chosen, with nothing to order', () => {
		field( [ 'Retna 52' ] );
		order( document );
		expect( list().hidden ).toBe( true );
		expect( list().children ).toHaveLength( 0 );
	} );

	it( 'moves a wheel, so the form posts the new order, redraws the chips and says where the wheel is now', () => {
		field( [ 'Retna 52', 'Retna 54', 'Retna 56' ] );
		const { $ } = jQuery();
		const speak = vi.fn();
		const changed = vi.fn();
		// The test's own listener, taken off after it, passed or not (ALL-L4-10).
		const heard = new AbortController();
		onTestFinished( () => heard.abort() );
		document.body.addEventListener( 'change', changed, {
			signal: heard.signal,
		} );
		order( document, $, speak );
		button( 0, 'down' ).click();
		expect( posted() ).toEqual( [ '11', '10', '12' ] );
		expect( names() ).toEqual( [ 'Retna 54', 'Retna 52', 'Retna 56' ] );
		// A change the page hears, as jQuery, and so Select2's chips, and the admin kit do.
		expect( changed ).toHaveBeenCalledTimes( 1 );
		expect( changed.mock.calls[ 0 ]![ 0 ].target ).toBe(
			document.getElementById( 'pack' )
		);
		expect( speak ).toHaveBeenCalledWith( 'Retna 52 is now wheel 2 of 3.' );
		// Focus stays on the wheel moved, on the button pressed.
		expect( list().ownerDocument.activeElement ).toBe(
			button( 1, 'down' )
		);
		button( 1, 'down' ).click();
		expect( posted() ).toEqual( [ '11', '12', '10' ] );
		// At the end its Move down is switched off, so its Move up takes focus.
		expect( list().ownerDocument.activeElement ).toBe( button( 2, 'up' ) );
		button( 2, 'up' ).click();
		button( 1, 'up' ).click();
		expect( posted() ).toEqual( [ '10', '11', '12' ] );
		expect( list().ownerDocument.activeElement ).toBe(
			button( 0, 'down' )
		);
	} );

	// ALL-H-6 (D-3344): the wheel moved is found again by its value, whatever the value holds: a quote in it made the
	// selector throw, and the press left focus nowhere.
	it( 'keeps focus on the wheel moved, whatever its value holds', () => {
		field( [ 'Retna 52', 'Retna 54' ] );
		document
			.querySelectorAll< HTMLOptionElement >( '#pack option' )
			.forEach( ( option ) => ( option.value = `"${ option.value }\\` ) );
		order( document, undefined, vi.fn() );
		expect( () => button( 0, 'down' ).click() ).not.toThrow();
		expect( list().ownerDocument.activeElement ).toBe( button( 1, 'up' ) );
	} );

	it( 'moves without jQuery, telling the form of the change', () => {
		field( [ 'Retna 52', 'Retna 54' ] );
		const changed = vi.fn();
		document
			.getElementById( 'pack' )!
			.addEventListener( 'change', changed );
		order( document );
		button( 1, 'up' ).click();
		expect( posted() ).toEqual( [ '11', '10' ] );
		expect( changed ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'lists the wheels again when the search adds or takes one, and once a chip is dragged', () => {
		vi.useFakeTimers();
		field( [ 'Retna 52', 'Retna 54' ] );
		document
			.getElementById( 'pack' )!
			.insertAdjacentHTML(
				'afterend',
				'<span class="select2-container"><ul class="select2-selection__rendered"></ul></span>'
			);
		const { $, heard } = jQuery();
		order( document, $ );
		const select = document.getElementById( 'pack' ) as HTMLSelectElement;
		expect(
			heard.map( ( { element, event } ) => [ element.tagName, event ] )
		).toEqual( [
			[ 'SELECT', 'change' ],
			[ 'UL', 'sortstop' ],
		] );
		// The search adds a wheel.
		select.insertAdjacentHTML(
			'beforeend',
			'<option value="20" selected="selected">Spitfire 53</option>'
		);
		heard[ 0 ]!.run();
		expect( names() ).toEqual( [ 'Retna 52', 'Retna 54', 'Spitfire 53' ] );
		// A chip dragged: WooCommerce reorders the options after the event, so the list is drawn on the next turn.
		select.prepend( select.querySelector( 'option[value="20"]' )! );
		heard[ 1 ]!.run();
		expect( names() ).toEqual( [ 'Retna 52', 'Retna 54', 'Spitfire 53' ] );
		vi.runAllTimers();
		expect( names() ).toEqual( [ 'Spitfire 53', 'Retna 52', 'Retna 54' ] );
	} );

	it( 'leaves a list with no words its wheels names, and says nothing of a move', () => {
		field( [ 'Retna 52', 'Retna 54' ] );
		for ( const words of [
			'cbuildUp',
			'cbuildDown',
			'cbuildUpNamed',
			'cbuildDownNamed',
			'cbuildMoved',
		] ) {
			delete list().dataset[ words ];
		}
		const speak = vi.fn();
		order( document, undefined, speak );
		expect( button( 0, 'down' ).textContent ).toBe( 'Retna 52' );
		button( 0, 'down' ).click();
		expect( posted() ).toEqual( [ '11', '10' ] );
		expect( speak ).not.toHaveBeenCalled();
	} );

	it( 'moves nothing where the wheels changed since the list was drawn, and was not told', () => {
		field( [ 'Retna 52', 'Retna 54', 'Retna 56' ] );
		const speak = vi.fn();
		order( document, undefined, speak );
		const options = (
			document.getElementById( 'pack' ) as HTMLSelectElement
		 ).options;
		// The last wheel taken: the middle one's Move down has nowhere to go.
		options[ 2 ]!.selected = false;
		button( 1, 'down' ).click();
		expect( posted() ).toEqual( [ '10', '11' ] );
		// The first taken too: its own Move down finds no wheel.
		options[ 0 ]!.selected = false;
		button( 0, 'down' ).click();
		expect( posted() ).toEqual( [ '11' ] );
		expect( speak ).not.toHaveBeenCalled();
	} );

	it( 'moves nothing on a click beside the buttons', () => {
		field( [ 'Retna 52', 'Retna 54' ] );
		order( document );
		list()
			.querySelector< HTMLElement >( '.cbuild-pack-order__name' )!
			.click();
		expect( posted() ).toEqual( [ '10', '11' ] );
	} );

	it( 'listens for the search alone where Select2 drew no chips', () => {
		field( [ 'Retna 52', 'Retna 54' ] );
		const { $, heard } = jQuery();
		order( document, $ );
		expect(
			heard.map( ( { element, event } ) => [ element.tagName, event ] )
		).toEqual( [ [ 'SELECT', 'change' ] ] );
		// Nor where the select is the last thing in its field.
		list().remove();
		document.body.insertAdjacentHTML(
			'beforeend',
			'<span data-cbuild-pack-order="pack" hidden></span>'
		);
		expect( () => order( document, $ ) ).not.toThrow();
	} );

	it( 'leaves a page with no pack, or a list with no select, alone', () => {
		document.body.innerHTML =
			'<span data-cbuild-pack-order="gone" hidden></span>';
		expect( () => order( document ) ).not.toThrow();
		expect( list().hidden ).toBe( true );
	} );
} );
