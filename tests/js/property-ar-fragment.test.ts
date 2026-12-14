/**
 * Properties of what AR hands Quick Look (ar-view.ts `offering()`, three/ar/fragment.ts; M20 item 4, D-2120): for any
 * review the view carries, the link and the banner, of any text, are written into the fragment so that it reads back as
 * the same values, and nothing throws.
 */
import fc from 'fast-check';
import { describe, expect, it } from 'vitest';
import { fragment } from '../../assets/src/builder/three/ar/fragment';

/** Text of any characters, a lone half of a surrogate pair among them, as JSON's `\ud800` gives one. */
const text = fc.oneof(
	fc.string( { unit: 'grapheme' } ),
	fc
		.tuple(
			fc.string(),
			fc.integer( { min: 0xd800, max: 0xdfff } ),
			fc.string()
		)
		.map(
			( [ before, half, after ] ) =>
				before + String.fromCharCode( half ) + after
		)
);

const banner = fc.record(
	{ action: text, title: text, subtitle: text, price: text },
	{ requiredKeys: [ 'action', 'title', 'price' ] }
);

describe( "Quick Look's fragment, from any link and banner", () => {
	it( 'reads back as the link and the banner given, and never throws', () => {
		fc.assert(
			fc.property(
				text,
				fc.option( banner, { nil: null } ),
				( link, shown ) => {
					const read = new URLSearchParams(
						fragment( { link, banner: shown } )
					);
					// A lone half reads back as U+FFFD, as the text's UTF-8 does.
					const well = ( value: string ) =>
						new TextDecoder().decode(
							new TextEncoder().encode( value )
						);
					expect( read.get( 'allowsContentScaling' ) ).toBe( '0' );
					expect( read.get( 'canonicalWebPageURL' ) ).toBe(
						well( link )
					);
					// The banner's four, the line under the name only where there is one, or none of them.
					expect( [
						read.get( 'callToAction' ),
						read.get( 'checkoutTitle' ),
						read.get( 'checkoutSubtitle' ),
						read.get( 'price' ),
					] ).toEqual(
						null === shown
							? [ null, null, null, null ]
							: [
									well( shown.action ),
									well( shown.title ),
									shown.subtitle
										? well( shown.subtitle )
										: null,
									well( shown.price ),
								]
					);
				}
			)
		);
	} );
} );
