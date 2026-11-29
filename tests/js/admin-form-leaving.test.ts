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

	it( "takes its listeners off the window and the server's form", () => {
		document.body.innerHTML = '<form></form>';
		const form = document.querySelector( 'form' )!;
		const off = vi.spyOn( form, 'removeEventListener' );
		guard( form, () => true )();
		expect( off ).toHaveBeenCalledWith( 'submit', expect.any( Function ) );
		expect( leaving().prevented ).toBe( false );
	} );
} );
