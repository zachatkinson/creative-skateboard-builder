import { sent } from './form/inputs';

/**
 * The media library's modal for a field that takes an attachment's ID: the Layer image field on a part (milestone 7)
 * and a preset's Photo on the kit's Build tab (D-252).
 */

/**
 * WooCommerce's variations box, the Variations tab's panel, where a variation's fields arrive after the page. Said here
 * once, which the product screen's modules read (the 1.14.0 audit's ADM-604): every screen that loads them loads this.
 */
export const VARIATIONS = 'variable_product_options';
/**
 * What WordPress's media modal hands back for the image chosen.
 */
export interface Chosen {
	id: number;
	url: string;
}

/**
 * As much of a media modal as this script uses.
 */
interface MediaFrame {
	on: ( event: 'select', heard: () => void ) => unknown;
	open: () => unknown;
	state: () => {
		get: ( name: 'selection' ) => {
			first: () => { toJSON: () => Chosen } | undefined;
		};
	};
}

/**
 * WordPress's `wp.media`, which makes a modal (wp-includes/js/media-models.js).
 */
export type Media = ( options: {
	title: string;
	multiple: false;
	library: { type: string[] };
} ) => MediaFrame;

const CHOOSE = '.cbuild-layer__choose';
const REMOVE = '.cbuild-layer__remove';

/**
 * Where a page's binding is kept: on the document, under a key every copy of this module shares. A kit's screen loads
 * Part specs' script and the Build tab's, each with its own copy, and one press opened two modals (the 1.6.0 audit's
 * S6-2).
 */
// Stryker disable next-line StringLiteral: any one key is shared by every copy of this module alike; no other script on the page asks for an empty one.
const BOUND: unique symbol = Symbol.for( 'cbuild.layers' );

type Bound = Document & { [ BOUND ]?: { media: Media } };

/**
 * The field a button names by its data attribute, where it is one.
 *
 * @param doc  The product screen.
 * @param name The ID the button names.
 */
function named(
	doc: Document,
	name: string | undefined
): HTMLInputElement | null {
	// Stryker disable next-line StringLiteral: no element has an empty ID or Stryker's placeholder for one, so a button that names no field finds none either way.
	const input = doc.getElementById( name ?? '' );
	return input instanceof HTMLInputElement ? input : null;
}

/**
 * Shows a Remove button while its field holds an image (D-1066).
 *
 * @param doc    The product screen.
 * @param remove The button.
 */
function removable( doc: Document, remove: HTMLButtonElement ): void {
	remove.hidden =
		'' === ( named( doc, remove.dataset.cbuildRemoveLayer )?.value ?? '' );
}

/**
 * Takes a field's image off: the field emptied and sent, its preview and Remove hidden, and focus on its Choose.
 *
 * @param doc    The product screen.
 * @param remove The Remove button pressed.
 */
function takeOff( doc: Document, remove: HTMLButtonElement ): void {
	const input = named( doc, remove.dataset.cbuildRemoveLayer );
	// A Remove hidden has nothing to take off.
	if ( ! input || remove.hidden ) {
		return;
	}
	input.value = '';
	sent( input );
	const image = doc
		.getElementById( `${ input.id }-preview` )
		?.querySelector( 'img' );
	if ( image ) {
		image.hidden = true;
	}
	remove.hidden = true;
	doc.querySelector< HTMLElement >(
		`${ CHOOSE }[data-cbuild-layer="${ CSS.escape( input.id ) }"]`
	)?.focus();
}

/**
 * Shows the Choose buttons that wait hidden for this script, and each Remove button not yet seen as its field says.
 *
 * @param doc The product screen.
 */
function reveal( doc: Document ): void {
	doc.querySelectorAll< HTMLButtonElement >( `${ CHOOSE }[hidden]` ).forEach(
		( button ) => {
			button.hidden = false;
			// Part specs' Picture shows the image and its buttons, not the ID's field, which is the page's without a
			// script (the admin styling research's Should 6, D-1066).
			const input = named( doc, button.dataset.cbuildLayer );
			if ( input?.classList.contains( 'cbuild-layer__id' ) ) {
				( input.closest( 'p' ) as HTMLElement ).hidden = true;
			}
		}
	);
	doc.querySelectorAll< HTMLButtonElement >(
		`${ REMOVE }:not([data-cbuild-shown])`
	).forEach( ( remove ) => {
		// Stryker disable next-line StringLiteral: the attribute's presence marks the button as seen; its value is never read.
		remove.dataset.cbuildShown = '';
		removable( doc, remove );
	} );
}

/**
 * Fills a field with the image chosen in the modal: its ID in the field, the image in the preview, and Remove shown.
 *
 * @param doc    The product screen.
 * @param input  The field.
 * @param chosen The image chosen.
 */
function fill( doc: Document, input: HTMLInputElement, chosen: Chosen ): void {
	input.value = String( chosen.id );
	// WooCommerce marks a variation as changed when one of its fields is (meta-boxes-product-variation.js).
	sent( input );
	const image = doc
		.getElementById( `${ input.id }-preview` )
		?.querySelector( 'img' );
	if ( image ) {
		image.src = chosen.url;
		image.hidden = false;
	}
	doc.querySelectorAll< HTMLButtonElement >(
		`${ REMOVE }[data-cbuild-remove-layer="${ CSS.escape( input.id ) }"]`
	).forEach( ( shown ) => removable( doc, shown ) );
}

/**
 * Opens the media modal for a Choose button's field, offering the layer types the server accepts.
 *
 * @param doc    The product screen.
 * @param media  WordPress's `wp.media`.
 * @param button The Choose button.
 */
function choose(
	doc: Document,
	media: Media,
	button: HTMLButtonElement
): void {
	const input = named( doc, button.dataset.cbuildLayer );
	if ( ! input ) {
		return;
	}
	const frame = media( {
		title: button.dataset.cbuildTitle ?? '',
		multiple: false,
		// The layer types the server accepts, from the one list it keeps (D-210).
		library: {
			type: ( button.dataset.cbuildTypes ?? '' )
				.split( ',' )
				.filter( Boolean ),
		},
	} );
	frame.on( 'select', () => {
		const chosen = frame.state().get( 'selection' ).first()?.toJSON();
		if ( chosen ) {
			fill( doc, input, chosen );
		}
	} );
	// WordPress's modal gives the focus back on close to what had it as it opened (media-views.js, Modal). Safari on a
	// Mac doesn't focus a button on a click, so the focus went to the page instead of Choose (#286, D-2613).
	button.focus();
	frame.open();
}

/**
 * A field's Choose button (spec: Admin, Milestone 7; D-252). Without this script the field takes an attachment's ID
 * and the button stays hidden; with WordPress's media modal on the page, the button shows and opens it, offering the
 * types its `data-cbuild-types` names, the server's own list, and the image chosen fills the field and the preview. A
 * variation's fields arrive after the page, so their buttons are shown as they arrive in the variations box, and a
 * click is heard on the document. The server checks what is sent.
 *
 * @param doc   The product screen.
 * @param media WordPress's `wp.media`, when the page has it.
 */
export function layers( doc: Document, media: Media | undefined ): void {
	if ( ! media ) {
		return;
	}
	const page = doc as Bound;
	reveal( doc );
	// Bound already: the modal is the one given last, and nothing more is heard.
	const bound = page[ BOUND ];
	if ( bound ) {
		bound.media = media;
		return;
	}
	const held = { media };
	page[ BOUND ] = held;
	// Only a variation's fields arrive after the page, inside WooCommerce's variations box, which its product data box
	// draws on every product type; the Build tab's buttons are all in its first HTML, so it watches nothing
	// (the front-end whole read's F4-8, D-3939).
	const variations = doc.getElementById( VARIATIONS );
	if ( variations ) {
		new MutationObserver( () => reveal( doc ) ).observe( variations, {
			childList: true,
			subtree: true,
		} );
	}
	doc.addEventListener( 'click', ( event ) => {
		const target = event.target instanceof Element ? event.target : null;
		const remove = target?.closest( REMOVE );
		if ( remove instanceof HTMLButtonElement ) {
			takeOff( doc, remove );
			return;
		}
		const button = target?.closest( CHOOSE );
		if ( button instanceof HTMLButtonElement ) {
			event.preventDefault();
			choose( doc, held.media, button );
		}
	} );
}
