/**
 * Properties of a texture's address, as the 3D view reads it from the scene (three/images.ts `source()`; M20 item 4,
 * D-2120): for any address, only an `http:` or `https:` one loads, as itself resolved on the page, and it is another
 * origin's exactly where its origin is not the page's. Nothing throws.
 */
import fc from 'fast-check';
import { describe, expect, it } from 'vitest';
import { source } from '../../assets/src/builder/three/images';

/** Addresses of every kind the scene could carry: web addresses, paths, other schemes, and any text. */
const address = fc.oneof(
	fc.webUrl( { withQueryParameters: true, withFragments: true } ),
	fc.webPath(),
	fc
		.tuple(
			fc.constantFrom(
				'javascript:',
				'data:',
				'blob:',
				'file:',
				'ftp:',
				'HTTP:',
				'//'
			),
			fc.string()
		)
		.map( ( [ scheme, rest ] ) => scheme + rest ),
	fc.string()
);

const page = fc.webUrl();

describe( "a texture's address, from any text", () => {
	it( 'loads only http and https, resolved on the page, and names another origin as foreign', () => {
		fc.assert(
			fc.property(
				fc.option( address, { nil: undefined } ),
				page,
				( url, at ) => {
					const loaded = source( url, at );
					if ( null === loaded ) {
						return;
					}
					const resolved = new URL( loaded.url );
					expect( [ 'http:', 'https:' ] ).toContain(
						resolved.protocol
					);
					expect( loaded.url ).toBe( new URL( url ?? '', at ).href );
					expect( loaded.foreign ).toBe(
						resolved.origin !== new URL( at ).origin
					);
				}
			)
		);
	} );

	// ALL-R-7 (D-2964): the property above holds for a reader that loads nothing at all, so the half of its name
	// that says what does load is held here.
	it( 'loads every web address, as itself', () => {
		fc.assert(
			fc.property(
				fc.webUrl( { withQueryParameters: true, withFragments: true } ),
				page,
				( url, at ) => {
					expect( source( url, at )?.url ).toBe(
						new URL( url ).href
					);
				}
			)
		);
	} );

	it( 'loads nothing from an address of another scheme', () => {
		fc.assert(
			fc.property(
				fc.constantFrom( 'javascript:', 'data:', 'blob:', 'file:' ),
				fc.string(),
				page,
				( scheme, rest, at ) => {
					expect( source( scheme + rest, at ) ).toBeNull();
				}
			)
		);
	} );
} );
