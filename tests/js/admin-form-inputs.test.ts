/**
 * The admin kit writes each value DataForm changes into the server form's own control, so the form posts what it
 * always did (M15's principle 1). The control fires a bubbling change, as WooCommerce's Settings (its Save button)
 * and its variations (the mark that saves one) wait for one (docs/research/admin-handbooks-2026.md).
 */
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { write } from '../../assets/src/admin/form/inputs';
import { takeOver } from '../../assets/src/admin/form/take-over';

let form: HTMLFormElement;
let changes: string[];

beforeEach( () => {
	document.body.innerHTML = `<form id="mainform">
		<div class="cbuild-form__server">
			<input type="text" name="cbuild[lead_days]" value="3">
			<input type="hidden" name="cbuild[assembly]" value="0"><input type="checkbox" name="cbuild[assembly]" value="1">
			<select name="map[0][unit]"><option value="mm">mm</option><option value="in">in</option></select>
			<input type="radio" name="kind" value="deck" checked><input type="radio" name="kind" value="wheel">
			<textarea name="note">Old</textarea>
			<input type="number" name="cbuild[weight]" value="">
		</div>
		<input type="text" name="cbuild[lead_days]" value="outside the kit's part of the form">
	</form>`;
	form = document.querySelector( 'form' )!;
	changes = [];
	form.addEventListener( 'change', ( event ) =>
		changes.push( ( event.target as HTMLInputElement ).name )
	);
} );

afterEach( () => {
	document.body.innerHTML = '';
} );

const server = () =>
	document.querySelector< HTMLElement >( '.cbuild-form__server' )!;
const control = < T extends Element >( selector: string ) =>
	server().querySelector< T >( selector )!;

describe( 'writing a value into the server form', () => {
	it( "sets a text field's value and fires a bubbling change", () => {
		write( server(), 'cbuild[lead_days]', 5 );
		expect(
			control< HTMLInputElement >( '[name="cbuild[lead_days]"]' ).value
		).toBe( '5' );
		expect( changes ).toEqual( [ 'cbuild[lead_days]' ] );
		expect(
			document.querySelectorAll< HTMLInputElement >(
				'[name="cbuild[lead_days]"]'
			)[ 1 ]!.value,
			"only the kit's part of the form"
		).toBe( "outside the kit's part of the form" );
	} );

	it( 'ticks and clears a checkbox, leaving the hidden 0 beside it as the server wrote it', () => {
		write( server(), 'cbuild[assembly]', true );
		const box = control< HTMLInputElement >( '[type=checkbox]' );
		expect( box.checked ).toBe( true );
		write( server(), 'cbuild[assembly]', false );
		expect( box.checked ).toBe( false );
		expect( control< HTMLInputElement >( '[type=hidden]' ).value ).toBe(
			'0'
		);
		expect( changes ).toEqual( [ 'cbuild[assembly]', 'cbuild[assembly]' ] );
	} );

	it( 'chooses an option and a radio by value', () => {
		write( server(), 'map[0][unit]', 'in' );
		expect( control< HTMLSelectElement >( 'select' ).value ).toBe( 'in' );
		write( server(), 'kind', 'wheel' );
		expect( control< HTMLInputElement >( '[value=wheel]' ).checked ).toBe(
			true
		);
		expect( control< HTMLInputElement >( '[value=deck]' ).checked ).toBe(
			false
		);
	} );

	it( 'writes a textarea, and an empty number as empty', () => {
		write( server(), 'note', 'New' );
		expect( control< HTMLTextAreaElement >( 'textarea' ).value ).toBe(
			'New'
		);
		write( server(), 'cbuild[weight]', '' );
		expect( control< HTMLInputElement >( '[type=number]' ).value ).toBe(
			''
		);
	} );

	// Issue #23: a closed group's controls are drawn turned off, so a part with no specs sends none. One the kit writes
	// is turned on, so what was typed is sent, and no other is (D-620).
	it( 'turns on a control the server drew turned off once it writes a new value into it, and no other', () => {
		const days = control< HTMLInputElement >(
			'[name="cbuild[lead_days]"]'
		);
		const note = control< HTMLTextAreaElement >( 'textarea' );
		days.disabled = true;
		note.disabled = true;
		write( server(), 'cbuild[lead_days]', 3 );
		expect( days.disabled, 'the same value is no change' ).toBe( true );
		write( server(), 'cbuild[lead_days]', 4 );
		expect( days.disabled ).toBe( false );
		expect( note.disabled ).toBe( true );
	} );

	it( 'fires nothing when the value is what the control holds', () => {
		write( server(), 'cbuild[lead_days]', '3' );
		write( server(), 'kind', 'deck' );
		expect( changes ).toEqual( [] );
	} );

	it( 'refuses a name the server form has not, as the description and the template disagree', () => {
		expect( () => write( server(), 'cbuild[gone]', 'x' ) ).toThrow(
			'cbuild[gone]'
		);
	} );
} );

describe( 'taking over the form', () => {
	it( "turns off the browser's own checks, so a hint never blocks a save the server would take, and gives them back", () => {
		expect( form.noValidate ).toBe( false );
		const giveBack = takeOver( form );
		expect( form.noValidate ).toBe( true );
		giveBack();
		expect( form.noValidate ).toBe( false );
	} );

	it( 'holds the checks off until the last of several kits in one form gives it back, in any order', () => {
		// The product page: one form, and a kit in each variation.
		const first = takeOver( form );
		const second = takeOver( form );
		first();
		expect( form.noValidate ).toBe( true );
		first();
		expect( form.noValidate ).toBe( true );
		second();
		expect( form.noValidate ).toBe( false );
		// ALL-L4-7: and the other way round, the later kit giving them back first.
		const third = takeOver( form );
		const fourth = takeOver( form );
		fourth();
		expect( form.noValidate ).toBe( true );
		third();
		expect( form.noValidate ).toBe( false );
	} );

	it( 'leaves a form that had them off as it was', () => {
		form.noValidate = true;
		takeOver( form )();
		expect( form.noValidate ).toBe( true );
	} );
} );

describe( 'writing a value, to the letter', () => {
	it( 'says a change of a box only when it changes', () => {
		write( server(), 'cbuild[assembly]', true );
		write( server(), 'cbuild[assembly]', true );
		expect( changes ).toEqual( [ 'cbuild[assembly]' ] );
	} );

	it( 'says a change of a radio, and ticks only the one of the value', () => {
		const deck = control< HTMLInputElement >( '[value=deck]' );
		const wheel = control< HTMLInputElement >( '[value=wheel]' );
		write( server(), 'kind', 'wheel' );
		expect( changes ).toEqual( [ 'kind' ] );
		write( server(), 'kind', 'deck' );
		expect( [ deck.checked, wheel.checked ] ).toEqual( [ true, false ] );
		expect( changes ).toEqual( [ 'kind', 'kind' ] );
	} );

	it( 'leaves an element that is no form control alone, whatever its type says', () => {
		server().insertAdjacentHTML(
			'beforeend',
			'<object name="plain" type="checkbox"></object><object name="text" type="text"></object>'
		);
		write( server(), 'plain', true );
		write( server(), 'text', 'x' );
		expect( changes ).toEqual( [] );
		expect(
			( control( '[name=plain]' ) as unknown as { checked?: unknown } )
				.checked
		).toBeUndefined();
	} );
} );

describe( 'taking over the form again', () => {
	it( 'reads the checks afresh once the last kit has given the form back', () => {
		takeOver( form )();
		form.noValidate = true;
		takeOver( form )();
		expect( form.noValidate ).toBe( true );
	} );
} );
