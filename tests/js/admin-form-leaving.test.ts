/**
 * The admin kit's leaving warning (leaving.ts, D-576), as the browser asks for it: the event cancelled and its
 * `returnValue` set, which Chrome before 119 and Safari need, and every listener given back.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { guard } from '../../assets/src/admin/form/leaving';

/**
 * A `beforeunload` that keeps what the kit does to it.
 */
function leaving() {
	const event = new Event( 'beforeunload', { cancelable: true } );
	const prevent = vi.spyOn( event, 'preventDefault' );
	Object.defineProperty( event, 'returnValue', {
		value: 'unset',
		writable: true,
	} );
	window.dispatchEvent( event );
	return {
		prevented: prevent.mock.calls.length > 0,
		returnValue: ( event as unknown as { returnValue: unknown } )
			.returnValue,
	};
}

afterEach( () => {
	vi.restoreAllMocks();
	document.body.innerHTML = '';
} );

describe( 'the leaving warning', () => {
	it( "cancels the leaving and sets its returnValue, as the browser's prompt needs", () => {
		const stop = guard( null, () => true );
		expect( leaving() ).toEqual( { prevented: true, returnValue: '' } );
		stop();
	} );

	it( 'leaves the event alone with nothing changed', () => {
		const stop = guard( null, () => false );
		expect( leaving() ).toEqual( {
			prevented: false,
			returnValue: 'unset',
		} );
		stop();
	} );

	// #201: WooCommerce's product screen stops a Save while a variation is changed, saves the variations, and sends
	// the form by its submit(), which fires no submit event but still makes the form's entries.
	describe( 'a Save', () => {
		function form() {
			document.body.innerHTML = '<form></form>';
			return document.querySelector( 'form' )!;
		}
		function save( on: HTMLFormElement, stopped: boolean ) {
			const event = new Event( 'submit', { cancelable: true } );
			if ( stopped ) {
				event.preventDefault();
			}
			on.dispatchEvent( event );
		}
		const sent = ( on: HTMLFormElement ) =>
			on.dispatchEvent( new Event( 'formdata' ) );

		it( 'leaves without a word', () => {
			const on = form();
			const stop = guard( on, () => true );
			save( on, false );
			expect( leaving().prevented ).toBe( false );
			stop();
		} );

		it( 'that something stopped still warns', () => {
			const on = form();
			const stop = guard( on, () => true );
			save( on, true );
			expect( leaving().prevented ).toBe( true );
			stop();
		} );

		it( 'that something stopped and then sent leaves without a word', () => {
			const on = form();
			const stop = guard( on, () => true );
			save( on, true );
			sent( on );
			expect( leaving().prevented ).toBe( false );
			stop();
		} );

		it( 'is asked for again, and stopped, and warns once more, though the last one was sent', () => {
			const on = form();
			const stop = guard( on, () => true );
			save( on, true );
			sent( on );
			save( on, true );
			expect( leaving().prevented ).toBe( true );
			stop();
		} );

		it( 'is not made by the entries alone, with no Save asked for', () => {
			const on = form();
			const stop = guard( on, () => true );
			sent( on );
			expect( leaving().prevented ).toBe( true );
			stop();
		} );
	} );

	it( "takes its listeners off the window and the server's form", () => {
		document.body.innerHTML = '<form></form>';
		const form = document.querySelector( 'form' )!;
		const off = vi.spyOn( form, 'removeEventListener' );
		guard( form, () => true )();
		expect( off ).toHaveBeenCalledWith( 'submit', expect.any( Function ) );
		expect( off ).toHaveBeenCalledWith(
			'formdata',
			expect.any( Function )
		);
		expect( leaving().prevented ).toBe( false );
	} );
} );
