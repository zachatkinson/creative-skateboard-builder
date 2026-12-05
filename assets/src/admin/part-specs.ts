/**
 * Starts the part's product screen: its links opened where the address names them (part-link.ts), its spec groups
 * enabled as they open (spec-groups.ts), the admin kit loaded once the panel opens (part-kit.ts), a preset's photo
 * chosen from the media library (media.ts), and the Mixed pack's search named by its label (build-searches.ts, UX-1)
 * and its wheels ordered by keyboard (pack-order.ts, UX-2).
 */
import { searches } from './build-searches';
import type { Speak } from './form/rows';
import { layers, type Media } from './media';
import { order, type PackQuery } from './pack-order';
import { open, type Query } from './part-link';
import { PANEL, kit, opens } from './part-kit';
import { groups } from './spec-groups';

/**
 * Waits for the page, then opens what its address names, and again each time the address changes, as it does when
 * a notice's link is followed. Does nothing where jQuery is not loaded.
 *
 * @param win The window.
 */
export function start(
	win: Window & {
		jQuery?: Query & PackQuery;
		wp?: { a11y?: { speak?: Speak }; media?: Media };
	}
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
	$( () => {
		// Once WooCommerce has drawn its searches, at its own ready (the 1.8.0 release audit's UX-1, D-2059).
		searches( win.document, PANEL );
		// The page's jQuery, which answers this script's two uses of it as well as part-link's.
		order( win.document, $, win.wp?.a11y?.speak );
		now();
	} );
	win.addEventListener( 'hashchange', now );
}

start( window );
