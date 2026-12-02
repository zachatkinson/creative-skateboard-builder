/**
 * AR Quick Look's half of the AR chunk (M16, D-902, D-905, D-911, D-912): the USDZ made ahead, and the server's hidden
 * anchor pointed at it, so the press has nothing to wait for.
 *
 * - **When:** once the open view settles, `QUIET` after it opens or after its last change, and never on a frame or on
 *   the press. A change during an export makes the next one once it ends. The one that is ready stays the one the
 *   press opens until the next replaces it.
 * - **One `blob:` at a time:** each new USDZ revokes the previous address, and closing revokes the last.
 * - **The anchor** is the server's (`templates/builder/three-ar.php`): `<a rel="ar" hidden>` holding one `img`, the
 *   form WebKit opens Quick Look from (D-902). Nothing here makes markup: an anchor a theme has changed opens nothing.
 *   Its `href` is the address with D-902's fragment, and Apple's banner where the build can go to the cart.
 * - **The press** clicks the anchor and leaves its click to WebKit, which opens Quick Look from the anchor's own
 *   handling, and not at all from a click a listener has stopped (`HTMLAnchorElement::handleClick`).
 * - **The banner's tap** comes to the anchor as a `message` event whose data is `TAPPED`, and is handed to the store.
 * - **What was left out** of each export, a slot whose texture was asked for and isn't drawn, is told with it.
 */
import type { Object3D } from 'three';
import type { Slot } from '../scene';
import { MOVE } from '../director';
import { exportRoot, usdz } from './export';

/** How long the view stays unchanged before the USDZ is made, in milliseconds: the camera's move, so none is cut. */
export const QUIET = MOVE;

/** What Quick Look sends the anchor when its banner's button is tapped (Apple, "Adding an Apple Pay Button…"). */
export const TAPPED = '_apple_ar_quicklook_button_tapped';

/** The USDZ's media type. */
export const TYPE = 'model/vnd.usdz+zip';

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

/** An export: the USDZ's bytes, and the slots whose texture was asked for and isn't drawn. */
export interface Made {
	bytes: ArrayBuffer;
	missing: Slot[];
}

/** What the store gives Quick Look's half. */
export interface Needs {
	/** The server's hidden anchor. */
	anchor: HTMLAnchorElement;
	/** The 3D view's board, or none where the view has none. */
	board: () => Object3D | null;
	/** The link and the banner, as they stand. */
	offer: Offer;
	/** Told after each USDZ is ready, with what it left out. */
	ready: ( missing: Slot[] ) => void;
	/** Told when an export fails. */
	failed: ( why: unknown ) => void;
	/** Told when the banner's button is tapped. */
	tapped: () => void;
	/** The export, `made()` by default. */
	make?: ( board: Object3D ) => Promise< Made >;
	/** The addresses, the page's `URL` by default. */
	urls?: Pick< typeof URL, 'createObjectURL' | 'revokeObjectURL' >;
	/** A wait, the page's timer by default; it gives back what cancels it. */
	later?: ( run: () => void, ms: number ) => () => void;
}

/** What the store calls. */
export interface QuickLook {
	/** The view has changed: a part, or a texture that arrived. */
	changed: () => void;
	/** A new link or banner, written into the fragment at once. */
	offer: ( offer: Offer ) => void;
	/** Open what is ready; false where nothing is yet. */
	press: () => boolean;
	/** Give back the wait, the address, the `href` and the listener. */
	close: () => void;
}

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
			( [ key, value ] ) => `${ key }=${ encodeURIComponent( value ) }`
		)
		.join( '&' );
}

/**
 * Whether an element is the anchor WebKit opens Quick Look from: an `a` with `ar` in its `rel`, holding one element,
 * an `img` (D-902).
 *
 * @param anchor The element.
 */
export function fits( anchor: Element ): boolean {
	return (
		anchor.matches( 'a[rel~="ar"]' ) &&
		1 === anchor.childElementCount &&
		anchor.firstElementChild instanceof HTMLImageElement
	);
}

/**
 * The board's USDZ and what it left out (D-904, D-905).
 *
 * @param board The 3D view's board.
 */
export async function made( board: Object3D ): Promise< Made > {
	const { root, missing } = exportRoot( board );
	return { bytes: await usdz( root ), missing };
}

/**
 * Wait on the page's timer.
 *
 * @param run What runs.
 * @param ms  How long.
 */
function wait( run: () => void, ms: number ): () => void {
	const timer = window.setTimeout( run, ms );
	return () => window.clearTimeout( timer );
}

/**
 * Open Quick Look's half on the server's anchor, the first USDZ made once the open view settles.
 *
 * @param needs The anchor, the board, the offer and whom it tells.
 * @return The half, or none where the anchor isn't the server's form.
 */
export function quickLook( needs: Needs ): QuickLook | null {
	const { anchor } = needs;
	if ( ! fits( anchor ) ) {
		return null;
	}
	const make = needs.make ?? made;
	const urls = needs.urls ?? URL;
	const later = needs.later ?? wait;
	let { offer } = needs;
	let url: string | null = null;
	let cancel: ( () => void ) | null = null;
	let making = false;
	let again = false;
	let closed = false;

	const write = (): void => {
		if ( url ) {
			anchor.href = `${ url }#${ fragment( offer ) }`;
		}
	};

	const heard = ( event: Event ): void => {
		if ( TAPPED === ( event as MessageEvent ).data ) {
			needs.tapped();
		}
	};

	const run = async (): Promise< void > => {
		cancel = null;
		const board = needs.board();
		if ( ! board ) {
			return;
		}
		making = true;
		try {
			const { bytes, missing } = await make( board );
			if ( closed ) {
				return;
			}
			const next = urls.createObjectURL(
				new Blob( [ bytes ], { type: TYPE } )
			);
			if ( url ) {
				urls.revokeObjectURL( url );
			}
			url = next;
			write();
			needs.ready( missing );
		} catch ( why ) {
			if ( ! closed ) {
				needs.failed( why );
			}
		} finally {
			making = false;
			if ( again ) {
				again = false;
				changed();
			}
		}
	};

	const changed = (): void => {
		if ( closed ) {
			return;
		}
		if ( making ) {
			again = true;
			return;
		}
		cancel?.();
		cancel = later( () => void run(), QUIET );
	};

	anchor.addEventListener( 'message', heard );
	changed();

	return {
		changed,
		offer( next ) {
			offer = next;
			write();
		},
		press() {
			if ( ! url ) {
				return false;
			}
			anchor.click();
			return true;
		},
		close() {
			// A second close finds nothing left to give back.
			closed = true;
			cancel?.();
			cancel = null;
			anchor.removeEventListener( 'message', heard );
			anchor.removeAttribute( 'href' );
			if ( url ) {
				urls.revokeObjectURL( url );
			}
			url = null;
		},
	};
}
