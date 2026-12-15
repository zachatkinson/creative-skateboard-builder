/**
 * Opens the Build tab at what a notice's link names: `#cbuild-kit-slots-2-units` opens the tab, the group the field is
 * in, or the admin kit's card for it, and moves to the field.
 */
import { openTab, reachControl } from './product-tab';

/** The Build tab's panel, `BuildTab::PANEL` (BuildLinkTest holds the two together). */
export const PANEL = 'cbuild_build';

/** The start of every ID on the tab, `Cards::IDS` (BuildLinkTest). */
const IDS = 'cbuild-kit';

/** An address that names one of the tab's IDs. */
const NAMED = new RegExp( `^#(${ IDS }(?:-[a-z0-9_]+)+)$` );

const CONTROLS =
	'input:not([type="hidden"]), select, textarea, button:not(:disabled)';

/**
 * The ID an address names, where it is one of the tab's, or nothing.
 *
 * @param hash The address's fragment, with its #.
 */
export function field( hash: string ): string | null {
	return hash.match( NAMED )?.[ 1 ] ?? null;
}

/**
 * The element an ID leads to: its own, or the nearest it is inside of by name. `cbuild-kit-slots-2-sources-brands-0`
 * leads to the brands field, and a field that is not on the page to its row.
 *
 * @param doc The product screen.
 * @param id  The ID.
 */
export function find( doc: Document, id: string ): HTMLElement | null {
	for ( let name = id; name.length > IDS.length; ) {
		const found = doc.getElementById( name );
		if ( found ) {
			return found;
		}
		name = name.slice( 0, name.lastIndexOf( '-' ) );
	}
	return null;
}

/**
 * The admin kit's link in its summary for the field an ID names: the one whose ID is the field's or names the most of
 * it, as a section's names each of its fields.
 *
 * @param server The server's form, hidden behind the kit.
 * @param id     The ID.
 */
function kitLink( server: HTMLElement, id: string ): HTMLElement | null {
	let best: HTMLElement | null = null;
	let length = 0;
	// The server's form is inside the kit's mount, beside its summary.
	( server.parentElement as HTMLElement )
		.querySelectorAll< HTMLAnchorElement >(
			'.cbuild-form__summary a[data-cbuild-field]'
		)
		.forEach( ( link ) => {
			// The address's fragment, without its #: none for a link with no address.
			const named = link.hash.slice( 1 );
			if (
				// Stryker disable next-line EqualityOperator: two links of the same length that both match name the same field, and no two of the summary's fields share one.
				named.length > length &&
				( id === named || id.startsWith( `${ named }-` ) )
			) {
				best = link;
				length = named.length;
			}
		} );
	return best;
}

/**
 * Opens the tab and moves to what the address names.
 *
 * @param doc  The product screen.
 * @param hash The address's fragment, with its #.
 */
export function open( doc: Document, hash: string ): void {
	const id = field( hash );
	const found = id ? find( doc, id ) : null;
	if ( ! found || ! id ) {
		return;
	}
	openTab( doc, PANEL );
	const hidden = found.closest< HTMLElement >( '.cbuild-form__server' );
	if ( hidden?.hidden ) {
		// Behind the admin kit: its own link for the field opens the card and moves to DataForm's control (summary.ts).
		kitLink( hidden, id )?.click();
		return;
	}
	// Every group the field is folded into, and no other.
	doc.querySelectorAll( 'details' ).forEach( ( group ) => {
		if ( group.contains( found ) ) {
			group.open = true;
		}
	} );
	// A row or a section takes no focus itself, so its first control does.
	const control = found.matches( CONTROLS )
		? found
		: ( found.querySelector< HTMLElement >( CONTROLS ) ?? found );
	reachControl( doc, control );
}
