/**
 * Whether the page holds the markup a view shows. The server leaves out the guided start and the ready builds where
 * the page it renders opens past the start, as no press brings either back without a load, and marks each place with
 * an empty template (D-4002); a view that shows one of them there, a Back to the start after a reload, needs the page
 * loaded.
 */
import { root } from './root';
import type { Shown } from './shape';

/**
 * Whether the server left a piece out of the page.
 *
 * @param piece The piece, as the template marks it.
 */
function left( piece: string ): boolean {
	return (
		null !==
		( root?.querySelector( `[data-cbuild-left="${ piece }"]` ) ?? null )
	);
}

/**
 * Whether each piece the view shows is on the page.
 *
 * @param view The view.
 */
export function drawn( view: Shown ): boolean {
	// A view with neither piece, as a test's or a plugin's may be, shows neither.
	return (
		! ( true === view.guide?.shown && left( 'guide' ) ) &&
		! ( true === view.presets?.shown && left( 'presets' ) )
	);
}
