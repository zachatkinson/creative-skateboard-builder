/**
 * Starts the part's product screen: its links opened where the address names them (part-link.ts), its spec groups
 * enabled as they open (spec-groups.ts), the admin kit loaded once the panel opens (part-kit.ts), and a preset's
 * photo chosen from the media library (media.ts).
 */
import { layers, type Media } from './media';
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
