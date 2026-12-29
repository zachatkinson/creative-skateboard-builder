/**
 * Opens the product screen at what an address names, as the Catalogue check's links do (D-083, D-086, D-791): the Part
 * specs tab, a field of it, a variation's fields, or the part's stock. WooCommerce's product screen opens no tab from
 * the address, so a link would land on General with the field out of sight.
 *
 * WooCommerce's tabs and rows open on a click (assets/js/admin/meta-boxes.js:149), which a native click reaches. Two
 * things are jQuery's alone: the Variations tab announces its rows with a jQuery event
 * (assets/js/admin/meta-boxes-product-variation.js:636), which the DOM never hears, and a row opens with a jQuery
 * animation, whose end only jQuery can promise. So jQuery is used for those two and nothing else. Focus follows the
 * scroll, and a frame later what has focus is checked to be in view still.
 */
import { VARIATIONS } from './media';
import { PANEL, drawn } from './part-kit';
import { REACH } from './reach-event';
import { CONTROLS } from './form/controls';
import { untilFrames } from './form/frames';
import { unfold } from './form/unfold';
import { openTab, reachControl } from './product-tab';
import { settle } from './settle';
import { enable } from './spec-groups';
import { KIT } from './form/classes';

/**
 * As much of a jQuery collection as this script uses.
 */
interface Collection {
	one: ( event: string, heard: () => void ) => unknown;
	off: ( event: string ) => unknown;
	promise: () => { done: ( finished: () => void ) => unknown };
}

/**
 * As much of jQuery as this script uses: a collection of one element, and a callback for when the page is ready.
 */
export interface Query {
	( element: Element ): Collection;
	( ready: () => void ): unknown;
}

// How many frames focus waits for a field to be drawn: half a second at 60 a second.
const FRAMES = 30;

// The part's stock's anchor: `StockPlace::ANCHOR`, which FindingPlaceTest holds this to (ALL-A-4, D-3501).
const STOCK = 'cbuild_stock';

const INVENTORY = 'inventory_product_data';

/** The part's stock, in the order it is set: its quantity where managed, its status, whether it is managed. */
const STOCKS = [ '#_stock', '[name="_stock_status"]', '#_manage_stock' ];

// A group of fields opens from its summary, or in the kit from its card's heading, a div with the button role
// (D-1066), so those come before the kit's own list (form/controls.ts, F4-5, D-3937).
const OPENERS = `summary, [role="button"], ${ CONTROLS }`;

/**
 * What an address names: the panel, a variation's ID, or nothing of ours.
 *
 * @param hash The address's fragment, with its #.
 */
export function named( hash: string ): 'panel' | string | null {
	if ( hash === `#${ PANEL }` ) {
		return 'panel';
	}
	return hash.match( /^#cbuild_variation_(\d+)$/ )?.[ 1 ] ?? null;
}

/**
 * The field of the product's panel an address names, by its ID, or nothing.
 *
 * @param hash The address's fragment, with its #.
 */
export function field( hash: string ): string | null {
	return hash.match( /^#(cbuild-spec-[a-z]+(?:-[a-z]+)*)$/ )?.[ 1 ] ?? null;
}

/**
 * Whether WooCommerce shows a control: it hides what a product's type or settings leave out with jQuery's `hide()`,
 * which writes `display: none` on the field's wrapper.
 *
 * @param control The control.
 */
function shown( control: HTMLElement ): boolean {
	for (
		let at: HTMLElement | null = control;
		null !== at;
		at = at.parentElement
	) {
		if ( at.hidden || 'none' === at.style.display ) {
			return false;
		}
	}
	return true;
}

/**
 * Opens a field of the server's form and moves to it: its group opened, and its fields enabled before focus moves to
 * one, since a closed group's are disabled (issue #23).
 *
 * @param doc The product screen.
 * @param own The field.
 */
function reachServer( doc: Document, own: HTMLElement ): void {
	unfold( own );
	const group = own.closest( 'details' );
	if ( group ) {
		enable( group );
	}
	reachControl( doc, own );
}

/**
 * Scroll to an element and move focus to its first control that is shown, so a keyboard or a screen reader lands
 * where the eye does. The kit hides the server's controls it stands in front of. A variation's kit is drawn a few
 * frames after its script loads, and with every card shut its headings are all it shows (D-1066): where the kit shows
 * nothing yet, focus waits a frame at a time, up to FRAMES, while the element is on the page.
 *
 * @param doc     The product screen.
 * @param element The element.
 */
function land( doc: Document, element: Element | null ): void {
	element?.scrollIntoView( { block: 'start' } );
	const win = doc.defaultView;
	untilFrames(
		( last ) => {
			const control =
				Array.from(
					element?.querySelectorAll< HTMLElement >( OPENERS ) ?? []
				).find( ( one ) => null === one.closest( '[hidden]' ) ) ?? null;
			if (
				null === control &&
				! last &&
				win &&
				true === element?.isConnected &&
				null !== element.querySelector( KIT )
			) {
				return false;
			}
			control?.focus( { preventScroll: true } );
			settle( win, control );
			return true;
		},
		FRAMES,
		// Stryker disable next-line OptionalChaining: a look with no window is done, so no frame is asked of none.
		( run ) => win?.requestAnimationFrame( run )
	);
}

/** What opening an address needs. */
interface Opening {
	doc: Document;
	$: Query;
	/** What loads the admin kit, where the page has it: what is shown waits for it. */
	load: ( () => Promise< boolean > ) | undefined;
}

/**
 * Show an element, once the kit is drawn where the page loads it.
 *
 * @param at      What opening needs.
 * @param element The element.
 */
function show( at: Opening, element: Element | null ): void {
	if ( at.load ) {
		void drawn( at.doc.defaultView, at.load ).then( () =>
			land( at.doc, element )
		);
	} else {
		land( at.doc, element );
	}
}

/**
 * Open a field of the panel. A field the kit stands in front of: the kit moves to its own control for it, once drawn.
 * Where the kit did not load, the server's control is the field, as before.
 *
 * @param at  What opening needs.
 * @param own The field.
 */
function reachField( at: Opening, own: HTMLElement ): void {
	const { doc, load } = at;
	openTab( doc, PANEL );
	if ( ! load || ! own.closest( KIT ) ) {
		reachServer( doc, own );
		return;
	}
	void drawn( doc.defaultView, load ).then( ( loaded ) => {
		if ( loaded ) {
			own.dispatchEvent( new CustomEvent( REACH, { bubbles: true } ) );
		} else {
			reachServer( doc, own );
		}
	} );
}

/**
 * Open the Inventory tab at the part's stock: its quantity where it is managed, its status where not (D-791).
 *
 * @param doc The product screen.
 */
function reachStock( doc: Document ): void {
	openTab( doc, INVENTORY );
	// A screen with no Inventory panel, as a product type that hides it, is left as it is (the 1.10.0 audit's
	// ALL-I-13).
	const stock =
		STOCKS.map( ( one ) =>
			// Not words: a selector, the stock field inside the Inventory panel.
			doc.querySelector< HTMLElement >( `#${ INVENTORY } ${ one }` )
		).find( ( one ) => null !== one && shown( one ) ) ??
		doc.getElementById( INVENTORY );
	if ( stock ) {
		reachServer( doc, stock );
	}
}

// WooCommerce's event once it has loaded a page of variations, in the script's own namespace, so a link followed again
// drops the wait the last one left and no other script's.
const LOADED = 'woocommerce_variations_loaded.cbuildPartLink';

// The rows WooCommerce has loaded: it loads them, and says so, only where there are none (WooCommerce 11.4.0,
// meta-boxes-product-variation.js:753-761, `initial_load`). Not words: a selector.
const LOADED_ROWS =
	'#variable_product_options .woocommerce_variations .woocommerce_variation';

/**
 * Open the Variations tab, then the variation once WooCommerce has loaded it, and scroll to its fields. A variation
 * on a later page is left to WooCommerce's own paging. Where the rows are loaded already, as for a second link, the
 * variation is reached at once, since WooCommerce loads nothing and says nothing; and a wait an earlier link left is
 * dropped, so it never moves focus later (the 1.14.0 rotation read's ROT-A-603).
 *
 * @param at   What opening needs.
 * @param part The variation's ID.
 */
function reachVariation( at: Opening, part: string ): void {
	const { doc, $ } = at;
	const box = doc.getElementById( 'woocommerce-product-data' );
	if ( ! box ) {
		return;
	}
	$( box ).off( LOADED );
	if ( doc.querySelector( LOADED_ROWS ) ) {
		openTab( doc, VARIATIONS );
		reachRow( at, part );
		return;
	}
	$( box ).one( LOADED, () => reachRow( at, part ) );
	openTab( doc, VARIATIONS );
}

/**
 * Open the variation's row where it is loaded, and scroll to its fields once it has opened.
 *
 * @param at   What opening needs.
 * @param part The variation's ID.
 */
function reachRow( at: Opening, part: string ): void {
	const { doc, $ } = at;
	const row = Array.from(
		doc.querySelectorAll< HTMLInputElement >( 'input.variable_post_id' )
	)
		.find( ( input ) => input.value === part )
		?.closest( '.woocommerce_variation' );
	if ( ! row ) {
		return;
	}
	if ( row.classList.contains( 'closed' ) ) {
		row.querySelector< HTMLElement >( 'h3' )?.click();
	}
	const fields = () =>
		show( at, row.querySelector( '.cbuild-part-specs' ) ?? row );
	const content = row.querySelector( '.wc-metabox-content' );
	if ( content ) {
		// The row opens with an animation; its fields have no place on the page until it ends.
		$( content ).promise().done( fields );
	} else {
		fields();
	}
}

/**
 * Opens what the address names.
 *
 * @param doc  The product screen.
 * @param hash The address's fragment, with its #.
 * @param $    jQuery.
 * @param load What loads the admin kit, where the page has it: what is shown waits for it.
 */
export function open(
	doc: Document,
	hash: string,
	$: Query,
	load?: () => Promise< boolean >
): void {
	const at: Opening = { doc, $, load };
	// The field's ID is the address without its #, where the address names a field.
	const own = field( hash ) && doc.getElementById( hash.slice( 1 ) );
	if ( own ) {
		reachField( at, own );
		return;
	}
	if ( hash === `#${ STOCK }` ) {
		reachStock( doc );
		return;
	}
	const part = named( hash );
	// A field the part does not have opens the panel, so the link still lands on the part's specs.
	if ( field( hash ) || 'panel' === part ) {
		openTab( doc, PANEL );
		show( at, doc.getElementById( PANEL ) );
	} else if ( null !== part ) {
		reachVariation( at, part );
	}
}
