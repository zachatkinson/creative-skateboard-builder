/**
 * The editor's chunk (spec: The editor (A2)): Remove graphic takes the graphic off the deck, and a refusal changes nothing.
 */
import { describe, expect, it, vi } from 'vitest';
import { SAYING, remove } from '../../assets/src/builder/graphic/index';
import {
	REMOVED,
	ROUTES,
	UNSAVED,
	answer,
	editor,
	resetEditor,
	sent,
	state,
} from './support/graphic-editor';

vi.mock( '../../assets/src/builder/nav', async () => {
	const { navigator } = await import( './support/nav-mock' );
	return { nav: () => navigator };
} );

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
			answer( 403, { message: 'This page has been open too long.' } )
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
} );
