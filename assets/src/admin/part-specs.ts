/**
 * The product screen opens the part's fields when its address names them, as the Catalogue check's links do (D-083,
 * D-086). WooCommerce's product screen opens no tab from the address, so a link would land on General with the
 * field out of sight.
 *
 * - `#cbuild_part_specs` opens the Part specs tab.
 * - `#cbuild-spec-<key>` opens the Part specs tab and the group the field is in, and moves to the field, as the
 *   notice for a value that was not saved does.
 * - `#cbuild_variation_<id>` opens the Variations tab, then the variation once WooCommerce has loaded it, and
 *   scrolls to its fields. A variation on a later page is left to WooCommerce's own paging.
 * - `#cbuild_stock` opens the Inventory tab and moves to the part's stock: its quantity where it is managed, its
 *   status where not, as the Catalogue check's link for a part a preset names sold out does (D-791). A field of the
 *   panel the part does not have, such as a spec its kind lacks, opens the panel.
 *
 * WooCommerce's tabs and rows open on a click (assets/js/admin/meta-boxes.js:149), which a native click reaches.
 * Two things are jQuery's alone: the Variations tab announces its rows with a jQuery event
 * (assets/js/admin/meta-boxes-product-variation.js:636), which the DOM never hears, and a row opens with a jQuery
 * animation, whose end only jQuery can promise. So jQuery is used for those two and nothing else. No data is read
 * and no markup is built. Focus follows the scroll, and a frame later what has focus is checked to be in view still.
 *
 * It also keeps the product's form small (issue #23). A group of fields that is closed is drawn with its fields
 * disabled, so a part with no specs sends none: 21 fields in each of 15 variations took a product's form past PHP's
 * max_input_vars on a host that leaves it at 1,000. A group's fields are enabled when it opens and stay so.
 *
 * From 1.5.0 it loads the admin kit's entry for the panel (part-specs-form.ts) the first time the tab or a variation
 * is opened, so a product screen that never opens them loads none of DataForm (D-621). The tab's panel carries its
 * address.
 * Once it is loaded, an address that names a field the kit stands in front of is handed to the kit, which moves to
 * DataForm's own control for it; without it, the server's controls are the panel, as before.
 */

/**
 * As much of a jQuery collection as this script uses.
 */
export interface Collection {
	one: ( event: string, heard: () => void ) => unknown;
	promise: () => { done: ( finished: () => void ) => unknown };
}

/**
 * As much of jQuery as this script uses: a collection of one element, and a callback for when the page is ready.
 */
export interface Query {
	( element: Element ): Collection;
	( ready: () => void ): unknown;
}

import { settle } from './settle';
import { layers, type Media } from './media';

export { settle };

const PANEL = 'cbuild_part_specs';
const VARIATIONS = 'variable_product_options';
// How many frames focus waits for a field to be drawn: half a second at 60 a second.
const FRAMES = 30;
const STOCK = 'cbuild_stock';
const INVENTORY = 'inventory_product_data';
/** The part's stock, in the order it is set: its quantity where managed, its status, whether it is managed. */
const STOCKS = [ '#_stock', '[name="_stock_status"]', '#_manage_stock' ];
// A group of fields opens from its summary, or in the kit from its card's heading, a div with the button role
// (D-1066), so that comes first where the fields are grouped.
const CONTROLS =
	'summary, [role="button"], input:not([type="hidden"]), select, textarea';

const FIELDS = '.cbuild-part-specs';

/** What opens the panel: its tab, a variation's heading, or the variations' Expand. */
const OPENS = `a[href="#${ PANEL }"], #${ VARIATIONS } .wc-metabox > h3, #${ VARIATIONS } .expand_all`;

/** The event that hands a server's control the address names to the kit (part-specs-form.ts). */
export const REACH = 'cbuild-reach';

/** Each window's load of the kit: one, however often it is asked for. */
const loads = new WeakMap< Window, Promise< boolean > >();

/**
 * Loads the admin kit's entry for the panel, once, and says whether it loaded. The panel names its scripts' addresses
 * in order, separated by spaces: the script every screen on the kit shares, then the panel's own (D-681). Each is
 * fetched at once and run in that order, and the kit has loaded once all of them have. A page whose server gave no
 * address, as a checkout never built, has none, and the server's controls are the panel.
 *
 * @param win The window.
 */
export function kit( win: Window ): Promise< boolean > {
	const addresses = (
		win.document.getElementById( PANEL )?.dataset.cbuildKit ?? ''
	)
		.split( ' ' )
		.filter( ( address ) => '' !== address );
	if ( 0 === addresses.length ) {
		return Promise.resolve( false );
	}
	let loading = loads.get( win );
	if ( undefined === loading ) {
		loading = Promise.all(
			addresses.map(
				( address ) =>
					new Promise< boolean >( ( done ) => {
						const script = win.document.createElement( 'script' );
						script.src = address;
						// A script added by a script runs as soon as it arrives; these run in the order named.
						script.async = false;
						script.addEventListener( 'load', () => done( true ) );
						script.addEventListener( 'error', () => done( false ) );
						win.document.head.append( script );
					} )
			)
		).then( ( loaded ) => loaded.every( Boolean ) );
		loads.set( win, loading );
	}
	return loading;
}

/**
 * Loads the kit the first time something that opens the panel is pressed, on its way down, before WooCommerce opens it.
 *
 * @param win The window.
 */
export function opens( win: Window ): void {
	win.document.addEventListener(
		'click',
		( event ) => {
			if (
				event.target instanceof Element &&
				event.target.closest( OPENS )
			) {
				void kit( win );
			}
		},
		true
	);
}

/**
 * Waits for the kit, and then for two frames, as React draws DataForm after the
 * mount: what is shown is then the kit's.
 *
 * @param win  The window.
 * @param load What loads the kit.
 */
function drawn(
	win: Window | null,
	load: () => Promise< boolean >
): Promise< boolean > {
	return load().then(
		( loaded ) =>
			new Promise< boolean >( ( done ) => {
				const frame = win?.requestAnimationFrame.bind( win );
				if ( ! loaded || ! frame ) {
					done( loaded );
					return;
				}
				frame( () => frame( () => done( true ) ) );
			} )
	);
}

/**
 * Enables a group's fields, so the form sends them.
 *
 * @param group The group: a details element.
 */
export function enable( group: Element ): void {
	group
		.querySelectorAll< HTMLInputElement | HTMLSelectElement >(
			'input:disabled, select:disabled'
		)
		.forEach( ( control ) => {
			control.disabled = false;
		} );
}

/**
 * Enables each of the panel's groups as it opens, in the product's tab and in every variation, whenever WooCommerce
 * loads it. A group that closes again keeps its fields enabled: what was typed in it is still to be sent.
 *
 * @param doc The product screen.
 */
export function groups( doc: Document ): void {
	// A details element's toggle does not bubble, so it is heard on its way down.
	doc.addEventListener(
		'toggle',
		( event ) => {
			const group = event.target;
			if (
				group instanceof HTMLDetailsElement &&
				group.open &&
				group.closest( FIELDS )
			) {
				enable( group );
			}
		},
		true
	);
}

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
	const group = own.closest( 'details' );
	if ( group ) {
		group.open = true;
		enable( group );
	}
	own.scrollIntoView( { block: 'center' } );
	own.focus( { preventScroll: true } );
	settle( doc.defaultView, own );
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
	// Scrolled to, and focus moved to its first control that is shown, so a keyboard or a screen reader lands where
	// the eye does. The kit hides the server's controls it stands in front of.
	// A variation's kit is drawn a few frames after its script loads, and with every card shut its headings are
	// all it shows (D-1066): where the kit shows nothing yet, focus waits a frame at a time, up to FRAMES,
	// while the element is on the page.
	const now = ( element: Element | null, left = FRAMES ) => {
		if ( left === FRAMES ) {
			element?.scrollIntoView( { block: 'start' } );
		}
		const control =
			Array.from(
				element?.querySelectorAll< HTMLElement >( CONTROLS ) ?? []
			).find( ( one ) => null === one.closest( '[hidden]' ) ) ?? null;
		const frame = doc.defaultView?.requestAnimationFrame;
		if (
			null === control &&
			left > 0 &&
			frame &&
			true === element?.isConnected &&
			null !== element.querySelector( '.cbuild-form' )
		) {
			frame.call( doc.defaultView, () => now( element, left - 1 ) );
			return;
		}
		control?.focus( { preventScroll: true } );
		settle( doc.defaultView, control );
	};
	const show = ( element: Element | null ) => {
		if ( load ) {
			void drawn( doc.defaultView, load ).then( () => now( element ) );
		} else {
			now( element );
		}
	};
	const tab = ( id: string ) =>
		doc
			.querySelector< HTMLElement >( `ul.wc-tabs a[href="#${ id }"]` )
			?.click();

	// The field's ID is the address without its #, where the address names a field.
	const own = field( hash ) && doc.getElementById( hash.slice( 1 ) );
	if ( own && load && own.closest( '.cbuild-form' ) ) {
		// A field the kit stands in front of: the kit moves to its own control for it, once drawn. Where the kit
		// did not load, the server's control is the field, as before.
		tab( PANEL );
		void drawn( doc.defaultView, load ).then( ( loaded ) => {
			if ( loaded ) {
				own.dispatchEvent(
					new CustomEvent( REACH, { bubbles: true } )
				);
			} else {
				reachServer( doc, own );
			}
		} );
		return;
	}
	if ( own ) {
		tab( PANEL );
		reachServer( doc, own );
		return;
	}
	if ( hash === `#${ STOCK }` ) {
		tab( INVENTORY );
		reachServer(
			doc,
			STOCKS.map( ( one ) =>
				doc.querySelector< HTMLElement >( `#${ INVENTORY } ${ one }` )
			).find( ( one ) => null !== one && shown( one ) ) ??
				( doc.getElementById( INVENTORY ) as HTMLElement )
		);
		return;
	}
	if ( field( hash ) ) {
		// A field the part does not have: the panel, so the link still lands on the part's specs.
		tab( PANEL );
		show( doc.getElementById( PANEL ) );
		return;
	}
	const part = named( hash );
	if ( part === null ) {
		return;
	}
	if ( part === 'panel' ) {
		tab( PANEL );
		show( doc.getElementById( PANEL ) );
		return;
	}
	const box = doc.getElementById( 'woocommerce-product-data' );
	if ( ! box ) {
		return;
	}
	$( box ).one( 'woocommerce_variations_loaded', () => {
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
			show( row.querySelector( '.cbuild-part-specs' ) ?? row );
		const content = row.querySelector( '.wc-metabox-content' );
		if ( content ) {
			// The row opens with an animation; its fields have no place on the page until it ends.
			$( content ).promise().done( fields );
		} else {
			fields();
		}
	} );
	tab( VARIATIONS );
}

export { layers, type Chosen, type Media, type MediaFrame } from './media';

/**
 * Waits for the page, then opens what its address names, and again each time the address changes, as it does when
 * a notice's link is followed. Does nothing where jQuery is not loaded.
 *
 * @param win The window.
 */
export function start(
	win: Window & { jQuery?: Query; wp?: { media?: Media } }
): void {
	groups( win.document );
	layers( win.document, win.wp?.media );
	opens( win );
	const $ = win.jQuery;
	if ( ! $ ) {
		return;
	}
	const load = win.document.getElementById( PANEL )?.dataset.cbuildKit
		? () => kit( win )
		: undefined;
	const now = () => open( win.document, win.location.hash, $, load );
	$( now );
	win.addEventListener( 'hashchange', now );
}

start( window );
