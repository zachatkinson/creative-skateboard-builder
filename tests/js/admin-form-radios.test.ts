/**
 * The admin kit's radio groups (radios.ts, D-870): WordPress 7.0's components draw DataForm's radio control as a
 * fieldset with no role, and 7.1's as one with `role="radiogroup"`. The kit gives 7.0's the role, as it is drawn and as
 * more are drawn, and leaves 7.1's and every other fieldset as they were.
 */
import { afterEach, describe, expect, it } from 'vitest';
import { grouped } from '../../assets/src/admin/form/radios';

/** WordPress 7.0's RadioControl, as components 32.2.1 draws it. */
const OLDEST =
	'<fieldset class="components-radio-control"><legend>Board view</legend><div class="components-radio-control__group-wrapper"><input type="radio" name="a" value="2d"><input type="radio" name="a" value="3d"></div></fieldset>';

/**
 * DataForm's box, with its markup.
 *
 * @param html Its markup.
 */
function app( html: string ): HTMLElement {
	document.body.innerHTML = `<div class="cbuild-form__app">${ html }</div>`;
	return document.querySelector< HTMLElement >( '.cbuild-form__app' )!;
}

/** What a MutationObserver has seen is handed over once the microtasks run. */
async function settled(): Promise< void > {
	await Promise.resolve();
}

const live: ( () => void )[] = [];

afterEach( () => {
	live.splice( 0 ).forEach( ( stop ) => stop() );
	document.body.innerHTML = '';
} );

describe( "the kit's radio groups", () => {
	it( "names WordPress 7.0's radio group a radio group as it is drawn", () => {
		const box = app( OLDEST );
		live.push( grouped( box ) );
		expect( box.querySelector( 'fieldset' )?.getAttribute( 'role' ) ).toBe(
			'radiogroup'
		);
	} );

	it( "leaves WordPress 7.1's group and every other fieldset as they were", () => {
		const box = app(
			'<fieldset class="components-radio-control" role="presentation"></fieldset><fieldset class="other"></fieldset>'
		);
		live.push( grouped( box ) );
		const [ kept, other ] = Array.from(
			box.querySelectorAll( 'fieldset' )
		);
		expect( kept!.getAttribute( 'role' ) ).toBe( 'presentation' );
		expect( other!.hasAttribute( 'role' ) ).toBe( false );
	} );

	it( 'names a group drawn later, deep in the box, as a card opens', async () => {
		const box = app( '<div class="card"><div class="body"></div></div>' );
		live.push( grouped( box ) );
		box.querySelector( '.body' )!.innerHTML = OLDEST;
		await settled();
		expect( box.querySelector( 'fieldset' )?.getAttribute( 'role' ) ).toBe(
			'radiogroup'
		);
	} );

	// TJS-8: the outside group is drawn while the box is watched, so a watch of the whole document would name it.
	it( 'names none drawn outside the box, nor any once it is given back', async () => {
		const box = app( '' );
		const stop = grouped( box );
		document.body.insertAdjacentHTML(
			'beforeend',
			`<div class="outside">${ OLDEST }</div>`
		);
		box.innerHTML = OLDEST;
		await settled();
		expect(
			document
				.querySelector( '.outside fieldset' )
				?.hasAttribute( 'role' )
		).toBe( false );
		expect( box.querySelector( 'fieldset' )?.getAttribute( 'role' ) ).toBe(
			'radiogroup'
		);
		stop();
		box.innerHTML = OLDEST;
		await settled();
		expect( box.querySelector( 'fieldset' )?.hasAttribute( 'role' ) ).toBe(
			false
		);
	} );
} );
