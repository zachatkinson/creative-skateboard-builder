/**
 * Makes AR Quick Look's USDZ ahead and points the server's hidden anchor at it, so the press has nothing to wait for:
 * Quick Look's half of the AR chunk (M16, D-902, D-905, D-911, D-912).
 *
 * - **When:** once the open view settles, `QUIET` after it opens or after its last change, and never on a frame or on
 *   the press, and once the board's pictures are in, so a pick that brings one costs one export; a picture that keeps
 *   it waiting past `PATIENCE` waits no longer. An answer waits the same way until the 3D view has drawn it, which it
 *   does a frame after the store has it (#267). A change during an export makes the next one once it ends.
 * - **Only the board shown:** from a change until the model after it is made, the anchor holds no model and the press
 *   opens nothing, and the store is told, so it never opens the board from before a pick under the new build's Add to
 *   cart (F2, D-1852, reopening D-1038). A pick holds it from the moment it is sent: until its answer is in, the board
 *   shown is the one before it, so nothing is made or opened, and the answer makes the next (#257, D-2170).
 * - **One `blob:` at a time:** each new USDZ revokes the previous address, and closing revokes the last.
 * - **The anchor** is the server's (`templates/builder/three-ar.php`): `<a rel="ar" hidden>` holding one `img`, the
 *   form WebKit opens Quick Look from (D-902). Nothing here makes markup: an anchor a theme has changed opens nothing.
 *   Its `href` is the address with D-902's fragment (`fragment.ts`).
 * - **The press** clicks the anchor and leaves its click to WebKit, which opens Quick Look from the anchor's own
 *   handling, and not at all from a click a listener has stopped (`HTMLAnchorElement::handleClick`).
 * - **The banner's tap** comes to the anchor as a `message` event whose data is `TAPPED`, and is handed to the store.
 * - **What was left out** of each export, a slot whose texture was asked for and isn't drawn, is told with it.
 * - **The USDZ:** three's `USDZExporter` with Quick Look's options, 2048-pixel textures so the deck's rendition stays
 *   whole, on a horizontal plane (C-17: written here, its one caller, from the root `export.ts` makes).
 */
import type { Group, Object3D } from 'three';
import { USDZExporter } from 'three/examples/jsm/exporters/USDZExporter.js';
import type { Slot } from '../scene';
import { MOVE } from '../director';
import { exportRoot } from './export';
import { waiting } from '../materials';
import { fragment, type Offer } from './fragment';

/** How long the view stays unchanged before the USDZ is made, in milliseconds: the camera's move, so none is cut. */
export const QUIET = MOVE;

/** How many quiet waits a picture on its way may hold the export back: ten seconds, after which it is made as it is. */
export const PATIENCE = 20;

/** What Quick Look sends the anchor when its banner's button is tapped (Apple, "Adding an Apple Pay Button…"). */
export const TAPPED = '_apple_ar_quicklook_button_tapped';

/** The USDZ's media type. */
export const TYPE = 'model/vnd.usdz+zip';

/** The exporter's options (D-905). */
export const EXPORT = {
	quickLookCompatible: true,
	maxTextureSize: 2048,
	ar: {
		anchoring: { type: 'plane' },
		planeAnchoring: { alignment: 'horizontal' },
	},
} as const;

/** A USDZ made: its bytes, and the slots whose texture was asked for and isn't drawn. */
export interface Usdz {
	bytes: ArrayBuffer;
	missing: Slot[];
}

/** What the store gives Quick Look's half. */
export interface QuickLookNeeds {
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
	/** Told when the view changes after a model was made: that model is no longer the board shown (F2, D-1852). */
	stale?: () => void;
	/** Whether the board still waits on a picture, `waiting()` by default. */
	waiting?: ( board: Object3D ) => boolean;
	/**
	 * Whether the board is behind the store's view: an answer is in, and the 3D view has not drawn its scene yet, which
	 * it does after the next frame (#267). None where the board is always the view's.
	 */
	behind?: () => boolean;
	/** The export, `usdzOf()` by default. */
	make?: ( board: Object3D ) => Promise< Usdz >;
	/** The addresses, the page's `URL` by default. */
	urls?: Pick< typeof URL, 'createObjectURL' | 'revokeObjectURL' >;
	/** A wait, the page's timer by default; it gives back what cancels it. */
	later?: ( run: () => void, ms: number ) => () => void;
}

/** What the store calls. */
export interface QuickLook {
	/** The view has changed: a part, or a texture that arrived. */
	changed: () => void;
	/** A pick was sent: nothing is opened or made until its answer is in (#257, D-2170). */
	hold: () => void;
	/** The answer to the moves sent is in, or failed: what a pick held is made from the board shown. */
	answered: () => void;
	/** A new link or banner, written into the fragment at once. */
	offer: ( offer: Offer ) => void;
	/** Open what is ready; false where nothing is yet. */
	press: () => boolean;
	/** Give back the wait, the address, the `href` and the listener. */
	close: () => void;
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
 * The USDZ of a root, for Quick Look.
 *
 * @param root The export's root.
 */
export async function usdz( root: Group ): Promise< ArrayBuffer > {
	const bytes = await new USDZExporter().parseAsync( root, EXPORT );
	return bytes.buffer.slice(
		bytes.byteOffset,
		bytes.byteOffset + bytes.byteLength
	) as ArrayBuffer;
}

/**
 * The board's USDZ and what it left out (D-904, D-905).
 *
 * @param board The 3D view's board.
 */
export async function usdzOf( board: Object3D ): Promise< Usdz > {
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
 * Quick Look's half on the server's anchor: each USDZ made once the open view settles, and the anchor pointed at it.
 */
class Ahead implements QuickLook {
	private readonly make: ( board: Object3D ) => Promise< Usdz >;

	private readonly urls: Pick<
		typeof URL,
		'createObjectURL' | 'revokeObjectURL'
	>;

	private readonly later: ( run: () => void, ms: number ) => () => void;

	/** The link and the banner, as they stand. */
	private offered: Offer;

	/** The ready USDZ's address, if one is ready. */
	private url: string | null = null;

	/** What cancels the wait for the view to settle, while there is one. */
	private cancel: ( () => void ) | null = null;

	/** Whether the ready USDZ is the board shown: no change since it was made (F2). */
	private fresh = false;

	/** How many quiet waits the board's pictures have held the export back. */
	private held = 0;

	/** Whether an export is being made, and whether the view changed meanwhile. */
	private making = false;

	private again = false;

	/** Whether a pick waits for its answer: the board shown is the one before it (#257). */
	private holding = false;

	private closed = false;

	/**
	 * Listen for the banner's tap, and wait for the open view to settle.
	 *
	 * @param needs The anchor, the board, the offer and whom it tells.
	 */
	constructor( private readonly needs: QuickLookNeeds ) {
		this.make = needs.make ?? usdzOf;
		this.urls = needs.urls ?? URL;
		this.later = needs.later ?? wait;
		this.offered = needs.offer;
		needs.anchor.addEventListener( 'message', this.heard );
		this.changed();
	}

	/** Point the anchor at the ready USDZ, with the fragment as it stands, only while it is the board shown. */
	private write(): void {
		if ( this.url && this.fresh ) {
			this.needs.anchor.href = `${ this.url }#${ fragment( this.offered ) }`;
		}
	}

	/**
	 * A message to the anchor: the banner's tap is handed to the store.
	 *
	 * @param event The message.
	 */
	private readonly heard = ( event: Event ): void => {
		if ( TAPPED === ( event as MessageEvent ).data ) {
			this.needs.tapped();
		}
	};

	/** Make the board's USDZ, and make it the one the press opens. */
	private readonly run = async (): Promise< void > => {
		const { needs, urls } = this;
		this.cancel = null;
		const board = needs.board();
		if ( ! board ) {
			return;
		}
		// A picture on its way arrives as a change, which waits again; one that never comes waits no longer than this. An
		// answer the 3D view has yet to draw waits the same way: until then the board is the one before it (#267).
		if (
			( ( needs.waiting ?? waiting )( board ) || needs.behind?.() ) &&
			this.held < PATIENCE
		) {
			this.held++;
			this.cancel = this.later( () => void this.run(), QUIET );
			return;
		}
		this.held = 0;
		this.making = true;
		try {
			const { bytes, missing } = await this.make( board );
			if ( this.closed ) {
				return;
			}
			const next = urls.createObjectURL(
				new Blob( [ bytes ], { type: TYPE } )
			);
			if ( this.url ) {
				urls.revokeObjectURL( this.url );
			}
			this.url = next;
			// A change while it was made leaves it the board from before: the next is made, and this one never shown.
			// A pick sent meanwhile does too, once its answer is in.
			if ( ! this.again && ! this.holding ) {
				this.fresh = true;
				this.write();
				needs.ready( missing );
			}
		} catch ( why ) {
			if ( ! this.closed ) {
				needs.failed( why );
			}
		} finally {
			this.making = false;
			if ( this.again ) {
				this.again = false;
				this.changed();
			}
		}
	};

	readonly changed = (): void => {
		if ( this.closed ) {
			return;
		}
		this.unfresh();
		if ( this.holding ) {
			return;
		}
		if ( this.making ) {
			this.again = true;
			return;
		}
		this.cancel?.();
		this.cancel = this.later( () => void this.run(), QUIET );
	};

	readonly hold = (): void => {
		if ( this.closed ) {
			return;
		}
		this.holding = true;
		this.cancel?.();
		this.cancel = null;
		this.unfresh();
	};

	readonly answered = (): void => {
		if ( ! this.holding ) {
			return;
		}
		this.holding = false;
		this.changed();
	};

	/** The ready USDZ is no longer the board shown: the anchor lets it go and the store is told, once. */
	private unfresh(): void {
		if ( this.fresh ) {
			this.fresh = false;
			this.needs.anchor.removeAttribute( 'href' );
			this.needs.stale?.();
		}
	}

	readonly offer = ( next: Offer ): void => {
		this.offered = next;
		this.write();
	};

	readonly press = (): boolean => {
		if ( ! this.url || ! this.fresh ) {
			return false;
		}
		this.needs.anchor.click();
		return true;
	};

	readonly close = (): void => {
		const { anchor } = this.needs;
		// A second close finds nothing left to give back.
		this.closed = true;
		this.cancel?.();
		this.cancel = null;
		anchor.removeEventListener( 'message', this.heard );
		anchor.removeAttribute( 'href' );
		if ( this.url ) {
			this.urls.revokeObjectURL( this.url );
		}
		this.url = null;
	};
}

/**
 * Open Quick Look's half on the server's anchor, the first USDZ made once the open view settles.
 *
 * @param needs The anchor, the board, the offer and whom it tells.
 * @return The half, or none where the anchor isn't the server's form.
 */
export function quickLook( needs: QuickLookNeeds ): QuickLook | null {
	return fits( needs.anchor ) ? new Ahead( needs ) : null;
}
