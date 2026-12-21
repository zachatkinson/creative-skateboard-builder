/**
 * The editor's requests (spec: The editor (A2)): a request the network fails is answered with null, which every caller
 * reads as no answer, and an answer, a refusal as well, is the route's own.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
	asked,
	sent,
	type Graphic,
} from '../../assets/src/builder/graphic/client';
import { setConfig } from './support/interactivity';
import { NAME } from '../../assets/src/builder/name';

const graphic = { nonce: 'n0nce' } as Graphic;

afterEach( () => {
	vi.unstubAllGlobals();
	setConfig( NAME, {} );
} );

describe( 'a request of a graphics route', () => {
	it( 'is null where the network fails, and the route’s answer where it answers', async () => {
		setConfig( NAME, {} );
		vi.stubGlobal(
			'fetch',
			vi.fn().mockRejectedValue( new TypeError( 'Load failed' ) )
		);
		expect( await asked( graphic, '/placement', 'POST', '{}' ) ).toBeNull();
		const refused = new Response( '{}', { status: 403 } );
		vi.stubGlobal( 'fetch', vi.fn().mockResolvedValue( refused ) );
		expect( await asked( graphic, '/placement', 'POST', '{}' ) ).toBe(
			refused
		);
	} );

	// W6-22 (D-3920): both ways of asking send the nonce in the header the routes read, GraphicAnswers::nonce().
	it( 'sends the editor’s nonce in the routes’ header, by fetch and by an upload alike', async () => {
		setConfig( NAME, {} );
		const fetched = vi.fn().mockResolvedValue( new Response( '{}' ) );
		vi.stubGlobal( 'fetch', fetched );
		await asked( graphic, '/placement', 'POST', '{}' );
		expect( fetched ).toHaveBeenCalledWith(
			'/placement',
			expect.objectContaining( {
				headers: { 'X-CBuild-Nonce': 'n0nce' },
			} )
		);
		const set: Record< string, string > = {};
		class Upload {
			upload = {};
			onerror = () => {};
			open() {}
			setRequestHeader( name: string, value: string ) {
				set[ name ] = value;
			}
			send() {
				this.onerror();
			}
		}
		vi.stubGlobal( 'XMLHttpRequest', Upload );
		await sent( graphic, '/graphics', new FormData(), () => {} );
		expect( set ).toEqual( { 'X-CBuild-Nonce': 'n0nce' } );
	} );
} );
