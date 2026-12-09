/**
 * Writes the fragment Quick Look reads after the USDZ's address: the link Share sends, and Apple's banner where the
 * build can go to the cart (D-902).
 */

/** Apple's banner: its button's words, the build's name, an optional line under it and the build's total, as text. */
export interface Banner {
	action: string;
	title: string;
	subtitle?: string;
	price: string;
}

/** What the anchor offers: the link Share sends (D-902), and the banner where the build can go to the cart. */
export interface Offer {
	link: string;
	banner?: Banner | null;
}

/**
 * Half of a surrogate pair standing alone, which `encodeURIComponent()` refuses with a URIError: JSON can carry one
 * (`"\ud800"`), so a build's name could take AR down with it. Each is written as U+FFFD, as UTF-8 writes it (D-2644).
 */
const LONE =
	/[\uD800-\uDBFF](?![\uDC00-\uDFFF])|(?<![\uD800-\uDBFF])[\uDC00-\uDFFF]/g;

/**
 * The fragment after the USDZ's address: no pinch off the real size, the link to share, and the banner where there is
 * one, each value escaped.
 *
 * @param offer The link and the banner.
 */
export function fragment( offer: Offer ): string {
	const pairs: [ string, string ][] = [
		[ 'allowsContentScaling', '0' ],
		[ 'canonicalWebPageURL', offer.link ],
	];
	const { banner } = offer;
	if ( banner ) {
		pairs.push(
			[ 'callToAction', banner.action ],
			[ 'checkoutTitle', banner.title ]
		);
		if ( banner.subtitle ) {
			pairs.push( [ 'checkoutSubtitle', banner.subtitle ] );
		}
		pairs.push( [ 'price', banner.price ] );
	}
	return pairs
		.map(
			( [ key, value ] ) =>
				`${ key }=${ encodeURIComponent( value.replace( LONE, '\uFFFD' ) ) }`
		)
		.join( '&' );
}
