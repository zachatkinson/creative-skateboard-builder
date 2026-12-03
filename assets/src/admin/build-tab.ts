/**
 * Starts the Build tab on a kit's product screen (spec: Admin, The kit's Build tab), once the page is ready.
 *
 * - A slot's row moves with its Move up and Move down buttons, as WCAG 2.2 asks beside dragging (2.5.7). Focus stays
 *   on the button pressed, or goes to the row's other button once the row is at an end, and a screen reader hears
 *   where the row now is. The rows are sent in the order they stand in, which is the order the kit keeps.
 * - The rows also drag by their handle, with jQuery UI's sortable, which WooCommerce's product screen loads.
 * - A notice's link names a field: `#cbuild-kit-slots-2-units`. WooCommerce's product screen opens no tab from the
 *   address, so this opens the Build tab, opens the group the field is in, and moves to the field. An address that
 *   names something inside a field, one ID in a list of them, leads to the field.
 *
 * - From 1.5.0 the admin kit stands in front of the tab (D-609): a card a section, drawn by DataForm, with Slots and
 *   Presets shown in theirs as the server drew them. A notice's link to a field the kit has hidden leads to the kit's
 *   own link for it, which opens its card, and a slot moved counts as a change, so the page warns before it is left.
 *
 * No data is read and no markup is built: every word comes from the page.
 */
import { adds } from './build-adds';
import { headings } from './build-headings';
import { open } from './build-link';
import { rows, type Query } from './build-rows';
import { searches } from './build-searches';
import { mountAll } from './form/draw';
import type { Speak } from './form/rows';
import { layers, type Media } from './media';

/**
 * Makes the rows move, then opens what the address names once the page is ready, and again each time the address
 * changes, as it does when a notice's link is followed.
 *
 * @param win The window.
 */
export function start(
	win: Window & {
		jQuery?: Query;
		wp?: { a11y?: { speak?: Speak }; media?: Media };
	}
): void {
	const doc = win.document;
	// A preset's Photo: the media library's modal (D-252).
	layers( doc, win.wp?.media );
	const now = () => open( doc, win.location.hash );
	const ready = () => {
		rows( doc, win.wp?.a11y?.speak, win.jQuery );
		headings( doc );
		adds( doc, win.wp?.a11y?.speak );
		searches( doc );
		now();
	};
	if ( win.jQuery ) {
		// After WooCommerce's own ready callbacks, which show the first tab.
		win.jQuery( ready );
	} else if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
	win.addEventListener( 'hashchange', now );
}

// The admin kit first, so the parts the server drew are in their cards before the address is followed.
mountAll();
start( window );
