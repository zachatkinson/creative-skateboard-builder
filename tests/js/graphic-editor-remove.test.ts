/**
 * The editor's chunk (spec: The editor (A2)): Remove graphic takes the graphic off the deck, and a refusal changes nothing.
 */
import { describe, expect, it, vi } from 'vitest';
import { navigator } from './support/nav-mock';
import { SAYING } from '../../assets/src/builder/graphic/said';
import {
	REMOVED,
	ROUTES,
	art,
	UNSAVED,
	answer,
	editor,
	remove,
	resetEditor,
	sent,
	state,
	upload,
} from './support/graphic-editor';

resetEditor();

describe( 'Remove graphic', () => {
	it( 'takes the graphic off the deck, focuses the file field and says so once', async () => {
		const shop = state();
		shop.graphicSaid = 'something';
		// What an earlier refusal said goes with the graphic (D-2253).
		editor( shop ).said = 'Your graphic could not be saved.';
		const field = document.createElement( 'input' );
		field.type = 'file';
		document.body.append( field );
		sent.mockResolvedValueOnce( new Response( null, { status: 204 } ) );
		await remove( shop, field );
		expect( editor( shop ).said ).toBe( '' );
		const [ url, init ] = sent.mock.calls[ 0 ] as [ string, RequestInit ];
		expect( url ).toBe( ROUTES.remove );
		expect( init.method ).toBe( 'DELETE' );
		expect( init.headers ).toEqual( {
			'Content-Type': 'application/json',
			'X-CBuild-Nonce': 'n0nce',
		} );
		expect( JSON.parse( String( init.body ) ) ).toEqual( { kit: 7 } );
		expect( editor( shop ).art.shown ).toBe( false );
		expect(
			field.ownerDocument.activeElement,
			'focus to the file field (D-2226)'
		).toBe( field );
		await vi.advanceTimersByTimeAsync( SAYING );
		expect( shop.graphicSaid ).toBe( REMOVED );
		field.remove();
	} );

	// The 1.9.0 audit's UX-3 (D-2253).
	it( "leaves it where the server refuses, or the network fails, and says why in the server's words or the view's", async () => {
		const shop = state();
		const field = document.createElement( 'input' );
		document.body.append( field );
		sent.mockResolvedValueOnce(
			answer( 403, {
				code: 'cbuild_graphic_type',
				message: 'This page has been open too long.',
			} )
		);
		await remove( shop, field );
		expect( editor( shop ).art.shown ).toBe( true );
		expect( editor( shop ).said ).toBe(
			'This page has been open too long.'
		);
		sent.mockRejectedValueOnce( new TypeError( 'offline' ) );
		await remove( shop );
		expect( editor( shop ).art.shown ).toBe( true );
		expect( editor( shop ).said ).toBe( UNSAVED );
		expect( field.ownerDocument.activeElement ).not.toBe( field );
		await vi.advanceTimersByTimeAsync( SAYING );
		expect( shop.graphicSaid ).toBe( '' );
		field.remove();
	} );

	// CI's #376 run: the graphic removed and another chosen at once, as the focus on the file field invites. The view
	// Remove asked for came in while the upload was on its way, so the new graphic's token went with the old view, its
	// placement was sent for none (PUT graphics//placement, 404), and the deck stayed hidden.
	it( 'lets an upload made before its view comes in place the new graphic, or asks for the view again where it places nothing', async () => {
		const shop = state();
		sent.mockResolvedValueOnce( new Response( null, { status: 204 } ) );
		await remove( shop );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		const token = 'c'.repeat( 32 );
		// The view Remove asked for is shown as the upload goes, unless the upload dropped it.
		sent.mockImplementationOnce( async () => {
			if ( 0 === navigator.drop.mock.calls.length ) {
				shop.view = {
					...shop.view,
					graphic: {
						...editor( shop ),
						art: { ...editor( shop ).art, token: '', shown: false },
					},
				};
			}
			return answer( 201, { token } );
		} ).mockResolvedValueOnce( answer( 200, { ...art(), token } ) );
		document.body.innerHTML =
			'<form><input type="file" name="cbuild_graphic_file" required></form>';
		const form = document.querySelector( 'form' ) as HTMLFormElement;
		Object.defineProperty( form.querySelector( 'input' ), 'files', {
			value: [ new File( [ 'png' ], 'deck.png', { type: 'image/png' } ) ],
		} );
		await upload( shop, form );
		expect( sent.mock.calls[ 2 ]?.[ 0 ] ).toBe(
			ROUTES.place.replace( ROUTES.token, token )
		);
		expect( editor( shop ).art.shown ).toBe( true );
		expect( editor( shop ).art.token ).toBe( token );
		expect(
			navigator.go,
			'placed: the editor and the picture hold the answer, and the view is asked once more for the bar and the status (#405)'
		).toHaveBeenCalledTimes( 2 );
		// The next upload has no view of Remove's to drop.
		sent.mockResolvedValueOnce(
			answer( 201, { token } )
		).mockResolvedValueOnce( answer( 200, { ...art(), token } ) );
		await upload( shop, form );
		expect( navigator.drop ).toHaveBeenCalledTimes( 1 );
		// Removed again, and the next file refused: the view Remove asked for is asked again, so the picture drops it.
		sent.mockResolvedValueOnce( new Response( null, { status: 204 } ) );
		await remove( shop );
		sent.mockResolvedValueOnce(
			answer( 415, {
				code: 'cbuild_graphic_type',
				message: 'That file is not an image.',
			} )
		);
		await upload( shop, form );
		expect( navigator.drop ).toHaveBeenCalledTimes( 2 );
		expect( editor( shop ).art.shown ).toBe( false );
		expect( navigator.go ).toHaveBeenCalledTimes( 5 );
		document.body.innerHTML = '';
	} );
} );
