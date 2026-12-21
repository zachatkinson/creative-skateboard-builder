/**
 * The summary of the server's refusals (summary.ts, D-577): which of DataForm's controls a field's label finds, and the
 * summary's links moving focus there, or leaving the page to go where the link goes.
 */
import { afterEach, describe, expect, it } from 'vitest';
import { control } from '../../assets/src/admin/form/labelled';
import { summarise } from '../../assets/src/admin/form/summary';

/**
 * A box of DataForm's markup.
 *
 * @param html Its markup.
 */
function app( html: string ): HTMLElement {
	document.body.innerHTML = `<div class="cbuild-form"><div class="cbuild-form__summary" tabindex="-1"><a href="#a" data-cbuild-field="unit">Unit: No.</a><a href="#b" data-cbuild-field="gone">Gone: No.</a><a href="#c">Elsewhere</a><p>Fix these.</p></div><div class="cbuild-form__app">${ html }</div></div>`;
	return document.querySelector< HTMLElement >( '.cbuild-form__app' )!;
}

afterEach( () => {
	document.body.innerHTML = '';
} );

describe( 'the control for a label', () => {
	it( 'is the one its label points to, the label of the same words first', () => {
		const box = app(
			'<label for="b"> Unit price </label><input id="b"><label for="a">\n Unit </label><input id="a">'
		);
		expect( control( box, 'Unit' )?.id ).toBe( 'a' );
		expect( control( box, 'Unit price' )?.id ).toBe( 'b' );
	} );

	it( 'is found by a label that only starts with its words, as a required field is labelled', () => {
		const box = app(
			'<label for="a">Assembly time (Required)</label><input id="a"><label for="b">Assembly timer</label><input id="b">'
		);
		expect( control( box, 'Assembly time' )?.id ).toBe( 'a' );
		expect( control( box, 'Assembly tim' ) ).toBeNull();
	} );

	it( 'is the one inside a label that points to none', () => {
		const box = app(
			'<label>Unit <span>mm</span><select id="s"></select></label>'
		);
		expect( control( box, 'Unit mm' )?.id ).toBe( 's' );
		expect(
			control( app( '<label for="none">Unit</label>' ), 'Unit' )
		).toBeNull();
	} );

	it( "is a list's group, named by its heading", () => {
		const box = app(
			'<div role="group" aria-labelledby="gone"></div><div id="g" role="group" aria-labelledby="h"><div id="h"> Rules </div></div><div id="g2" role="group" aria-labelledby="h2"><div id="h2">Rules of thumb (Required)</div></div>'
		);
		expect( control( box, 'Rules' )?.id ).toBe( 'g' );
		expect( control( box, 'Rules of thumb' )?.id ).toBe( 'g2' );
	} );

	it( 'is the first inside a fieldset its legend names, a legend of the same words first', () => {
		const box = app(
			'<fieldset><legend> Sides (Required) </legend><input id="x"></fieldset><fieldset><legend>Sides</legend><p></p><input id="y"><input id="z"></fieldset><fieldset><legend>Empty</legend></fieldset>'
		);
		expect( control( box, 'Sides' )?.id ).toBe( 'y' );
		expect( control( box, 'Empty' ) ).toBeNull();
		expect( control( box, 'Nothing' ) ).toBeNull();
	} );

	it( 'is a label before a group, and a group before a legend', () => {
		const box = app(
			'<fieldset><legend>Rules</legend><input id="l"></fieldset><div id="g" role="group" aria-labelledby="h"><div id="h">Rules</div></div><label for="c">Rules</label><input id="c">'
		);
		expect( control( box, 'Rules' )?.id ).toBe( 'c' );
		box.querySelector( 'label' )!.remove();
		expect( control( box, 'Rules' )?.id ).toBe( 'g' );
	} );
} );

describe( "the summary's links", () => {
	const labels = new Map( [
		[ 'unit', 'Unit' ],
		[ 'gone', 'Gone' ],
	] );

	/**
	 * Clicks an element, and says whether the page was left to follow it.
	 *
	 * @param element The element.
	 */
	function click( element: Element ): boolean {
		return element.dispatchEvent(
			new MouseEvent( 'click', { bubbles: true, cancelable: true } )
		);
	}

	it( "takes focus as the page loads, and moves it from a link to the field's control", () => {
		const box = app( '<label for="a">Unit</label><input id="a">' );
		const kit = box.parentElement!;
		summarise( kit, box, labels );
		expect( document.body.ownerDocument.activeElement ).toBe(
			kit.querySelector( '.cbuild-form__summary' )
		);
		expect(
			click( kit.querySelector( '[data-cbuild-field="unit"]' )! )
		).toBe( false );
		expect( document.body.ownerDocument.activeElement?.id ).toBe( 'a' );
	} );

	it( 'leaves a link to a field DataForm is not showing, or to no field, to the page', () => {
		const box = app( '<label for="a">Unit</label><input id="a">' );
		const kit = box.parentElement!;
		summarise( kit, box, labels );
		expect(
			click( kit.querySelector( '[data-cbuild-field="gone"]' )! )
		).toBe( true );
		expect( click( kit.querySelector( 'a[href="#c"]' )! ) ).toBe( true );
		expect( click( kit.querySelector( 'p' )! ) ).toBe( true );
	} );

	it( "looks for no control for a field it has no label for, whatever the box's labels say", () => {
		const box = app(
			'<label for="a">undefined</label><input id="a"><label for="b">undefined (Required)</label><input id="b">'
		);
		const kit = box.parentElement!;
		summarise( kit, box, new Map() );
		expect(
			click( kit.querySelector( '[data-cbuild-field="unit"]' )! )
		).toBe( true );
		expect( [ 'a', 'b' ] ).not.toContain(
			document.body.ownerDocument.activeElement?.id
		);
	} );

	it( 'takes its handling away', () => {
		const box = app( '<label for="a">Unit</label><input id="a">' );
		const kit = box.parentElement!;
		summarise( kit, box, labels )();
		expect(
			click( kit.querySelector( '[data-cbuild-field="unit"]' )! )
		).toBe( true );
	} );

	it( 'does nothing where the mount has no summary', () => {
		document.body.innerHTML = '<div class="cbuild-form"><div></div></div>';
		const kit = document.querySelector< HTMLElement >( '.cbuild-form' )!;
		const stop = summarise(
			kit,
			kit.firstElementChild as HTMLElement,
			labels
		);
		expect( document.body.ownerDocument.activeElement ).toBe(
			document.body
		);
		expect( stop() ).toBeUndefined();
	} );
} );
