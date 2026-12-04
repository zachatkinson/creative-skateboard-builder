/**
 * The link AR's Share and the QR dialog send (D-902, D-1136), on a page a cache kept from 1.6.0 (UPD-1, D-1764).
 */
import { describe, expect, it } from 'vitest';
import { shareable } from '../../assets/src/builder/share-link';
import type { State } from '../../assets/src/builder/shape';

function state( review: Record< string, unknown > | undefined ): State {
	return { view: { review } } as unknown as State;
}

describe( 'shareable', () => {
	it( "sends the build's link where the kit offers it", () => {
		expect(
			shareable(
				state( {
					link: 'https://shop.example/build/?b=1',
					shares: true,
					page: 'https://shop.example/build/',
				} )
			)
		).toBe( 'https://shop.example/build/?b=1' );
	} );

	it( "sends the builder page's address as the server writes it where the kit offers no link", () => {
		expect(
			shareable(
				state( {
					link: 'https://shop.example/?page_id=5&b=1',
					shares: false,
					page: 'https://shop.example/?page_id=5',
				} )
			)
		).toBe( 'https://shop.example/?page_id=5' );
	} );

	it( "works the page's address out from the link on a page 1.6.0 rendered, which has no page", () => {
		expect(
			shareable(
				state( {
					link: 'https://shop.example/build/?b=1#top',
					shares: false,
				} )
			)
		).toBe( 'https://shop.example/build/' );
	} );

	it( "sends the window's address off the review step", () => {
		expect( shareable( state( undefined ) ) ).toBe( window.location.href );
	} );
} );
