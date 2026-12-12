/**
 * Properties of the link AR's Share and the QR dialog send (share-link.ts `shareable()`; M20 item 4, D-2120): for any
 * review the view carries, from this release or a page a cache kept, the link is a string the review or the page gave,
 * and nothing throws.
 */
import fc from 'fast-check';
import { describe, expect, it } from 'vitest';
import { shareable } from '../../assets/src/builder/share-link';
import type { State } from '../../assets/src/builder/shape';

/**
 * An address of any kind: a web address, a path, any text, or one the URL parser refuses even on a base, such as
 * `https://` or `//[`.
 */
const address = fc.oneof(
	fc.webUrl(),
	fc.webPath(),
	fc.string(),
	fc
		.tuple( fc.constantFrom( 'https://', 'http://[', '//[' ), fc.string() )
		.map( ( [ start, rest ] ) => start + rest )
);

/** A review as the server writes it, any field missing, as on a page a cache kept from an older release. */
const review = fc.record(
	{
		link: address,
		arLink: address,
		page: address,
		shares: fc.oneof( fc.boolean(), fc.constant( undefined ) ),
	},
	{ requiredKeys: [ 'link' ] }
);

/**
 * Whether the URL parser takes an address.
 *
 * @param link The address.
 */
function parses( link: string ): boolean {
	try {
		return '' !== new URL( link ).href;
	} catch {
		return false;
	}
}

describe( 'the link to share, from any review', () => {
	it( "is the review's own link, its page, or the page's address, and never throws", () => {
		fc.assert(
			fc.property( fc.option( review, { nil: undefined } ), ( shown ) => {
				const state = { view: { review: shown } } as unknown as State;
				const link = shareable( state );
				// The page's address with no review; the review's own link where the kit offers it; its page where it
				// has one; else a web address worked out from the link (below).
				let wanted: string | null = null;
				if ( undefined === shown ) {
					wanted = window.location.href;
				} else if ( false !== shown.shares ) {
					wanted = shown.arLink ?? shown.link;
				} else if ( undefined !== shown.page ) {
					wanted = shown.page;
				}
				// ALL-R-7 (D-2964): where neither gives one, the link is an address the parser takes, where this line
				// compared the link with itself.
				expect( null === wanted ? parses( link ) : link ).toBe(
					wanted ?? true
				);
			} )
		);
	} );

	// A page a cache kept from 1.6.0 has no `page`, and its address is worked out from the link (D-1764): a link the
	// URL parser refuses must not take Share and the QR dialog down with it.
	it( 'is an address where the kit offers no link and the review has no page, whatever its link', () => {
		fc.assert(
			fc.property( address, ( link ) => {
				const state = {
					view: { review: { link, shares: false } },
				} as unknown as State;
				const shared = shareable( state );
				expect( () => new URL( shared ) ).not.toThrow();
			} )
		);
	} );

	it( "is a web link's own origin and path where the kit offers no link and the review has no page", () => {
		fc.assert(
			fc.property(
				fc.webUrl( { withQueryParameters: true, withFragments: true } ),
				( link ) => {
					const state = {
						view: { review: { link, shares: false } },
					} as unknown as State;
					const at = new URL( link );
					expect( shareable( state ) ).toBe(
						at.origin + at.pathname
					);
				}
			)
		);
	} );
} );
