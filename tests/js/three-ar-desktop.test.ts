/**
 * The store's side of See it at real size (M16): on a device with a fine pointer, the QR code and its copy in place of AR.
 */
import { describe, expect, it, vi } from 'vitest';
import { reset } from '../../assets/src/builder/reset';
import { putBack } from './support/put-back';
import { coder, device, opened, quick, route } from './support/three-ar-mocks';
import {
	actions,
	hear,
	page,
	resetStore,
	settle,
	state,
} from './support/three-ar-store';

vi.mock(
	'../../assets/src/builder/three/index',
	async () => ( await import( './support/three-ar-mocks' ) ).opened
);
vi.mock(
	'../../assets/src/builder/ar-offered',
	async () => ( await import( './support/three-ar-mocks' ) ).route
);
vi.mock(
	'../../assets/src/builder/qr',
	async () => ( await import( './support/three-ar-mocks' ) ).coder
);

resetStore();

describe( 'See it at real size', () => {
	describe( 'on a desktop', () => {
		it( 'offers the QR code where the device has no AR and a fine pointer, and loads no AR code', async () => {
			device.fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			expect( state.ar.desk ).toBe( true );
			expect( state.arShown ).toBe( true );
			expect( opened.ar ).not.toHaveBeenCalled();
		} );

		it( 'offers nothing on a phone with no AR', async () => {
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			expect( state.ar.desk ).toBe( false );
			expect( state.arShown ).toBe( false );
		} );

		it( 'offers nothing where the view closed while the device was asked', async () => {
			device.fine = true;
			page();
			let answer: ( value: null ) => void = () => undefined;
			route.offered.mockReturnValue(
				new Promise( ( done ) => {
					answer = done;
				} )
			);
			await actions.three();
			await actions.three();
			answer( null );
			await settle();
			expect( state.ar.desk ).toBe( false );
		} );

		it( 'opens the dialog on the press, with the link and its code, and no event', async () => {
			device.fine = true;
			const heard = hear();
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			state.ar.copied = 'Link copied.';
			await actions.ar();
			const dialog = document.querySelector( 'dialog' )!;
			expect( dialog.showModal ).toHaveBeenCalledTimes( 1 );
			expect( state.ar.link ).toBe(
				'https://shop.test/build/?cbuild[deck]=7#x'
			);
			expect( coder.qr ).toHaveBeenCalledWith( state.ar.link );
			expect( state.ar.copied ).toBe( '' );
			expect( state.ar.qr ).toBe( 'data:image/svg+xml;base64,QR' );
			expect( quick.press ).not.toHaveBeenCalled();
			expect( heard ).toEqual( [] );
		} );

		it( 'gives the focus back to its button when the dialog closes, as Safari never focused it', async () => {
			device.fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			await actions.ar();
			const dialog = document.querySelector( 'dialog' )!;
			const opener = document.querySelector< HTMLElement >(
				'.cbuild-3d__ar-button'
			)!;
			const other =
				document.querySelector< HTMLElement >( '.cbuild-3d__open' )!;
			other.focus();
			dialog.dispatchEvent( new Event( 'close' ) );
			expect( dialog.ownerDocument.activeElement ).toBe( opener );
			// Once: a later close, of a dialog opened another way, leaves the focus where it is.
			other.focus();
			dialog.dispatchEvent( new Event( 'close' ) );
			expect( dialog.ownerDocument.activeElement ).toBe( other );
		} );

		it( 'keeps the link, with no code, where the code can’t be made', async () => {
			device.fine = true;
			page();
			route.offered.mockResolvedValue( null );
			coder.qr.mockImplementation( () => {
				throw new Error( 'too long' );
			} );
			await actions.three();
			await settle();
			await actions.ar();
			expect( state.ar.qr ).toBe( '' );
			expect( state.ar.link ).not.toBe( '' );
		} );

		it( 'gives everything back when the view closes', async () => {
			device.fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			await actions.ar();
			state.ar.copied = 'Link copied.';
			await actions.three();
			expect( state.ar ).toMatchObject( {
				ready: false,
				desk: false,
				qr: '',
				link: '',
				copied: '',
			} );
		} );

		it( 'copies the link, and selects it where the browser refuses', async () => {
			page();
			state.ar.link = 'https://shop.test/b/';
			const written = vi.fn( () => Promise.resolve() );
			putBack( window.navigator, 'clipboard' );
			Object.defineProperty( window.navigator, 'clipboard', {
				configurable: true,
				value: { writeText: written },
			} );
			( state.view.review as Record< string, unknown > ).copied =
				'Link copied.';
			await actions.arCopy();
			expect( written ).toHaveBeenCalledWith( 'https://shop.test/b/' );
			// Said inside the dialog, as showModal() makes everything outside it inert (the review's A4).
			expect( state.ar.copied ).toBe( 'Link copied.' );
			expect( state.status ).toBe( '' );
			// S9-11: pressed again, the dialog's status is emptied and says it again on the next frame.
			const frames: FrameRequestCallback[] = [];
			const frame = vi
				.spyOn( window, 'requestAnimationFrame' )
				.mockImplementation( ( run ) => frames.push( run ) );
			await actions.arCopy();
			expect(
				state.ar.copied,
				'emptied, so the region hears a change'
			).toBe( '' );
			frames.forEach( ( run ) => run( 0 ) );
			expect( state.ar.copied ).toBe( 'Link copied.' );
			frame.mockRestore();
			written.mockRejectedValue( new Error( 'refused' ) );
			const field = document.querySelector< HTMLInputElement >(
				'.cbuild-3d__qr-link'
			)!;
			// Copy link is pressed in the open dialog.
			document.querySelector( 'dialog' )!.setAttribute( 'open', '' );
			field.value = 'https://shop.test/b/';
			state.ar.copied = '';
			await actions.arCopy();
			expect( field.ownerDocument.activeElement ).toBe( field );
			expect( field.selectionEnd ).toBe( field.value.length );
			expect( state.ar.copied ).toBe( '' );
			reset();
			await expect( actions.arCopy() ).resolves.toBeUndefined();
		} );

		it( 'leaves an earlier code out where the next can’t be made', async () => {
			device.fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			state.ar.qr = 'data:image/svg+xml;base64,OLD';
			coder.qr.mockImplementation( () => {
				throw new Error( 'too long' );
			} );
			await actions.ar();
			expect( state.ar.qr ).toBe( '' );
		} );

		it( 'opens nothing once the builder has gone', async () => {
			device.fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			state.ar.desk = true;
			reset();
			state.ar.desk = true;
			await expect( actions.ar() ).resolves.toBeUndefined();
			expect( coder.qr ).not.toHaveBeenCalled();
		} );

		it( 'opens nothing on a press where the page has no dialog', async () => {
			device.fine = true;
			document.body.innerHTML = '';
			page();
			document.querySelector( 'dialog' )!.remove();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			await expect( actions.ar() ).resolves.toBeUndefined();
			expect( coder.qr ).not.toHaveBeenCalled();
		} );
	} );
} );
