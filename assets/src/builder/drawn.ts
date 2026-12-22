/**
 * Whether the page holds the markup a view shows. The server leaves out the guided start and the ready builds where
 * the page it renders opens past the start, as no press brings either back without a load (D-4002); a view that shows
 * one, a Back to the start after a reload, needs the page loaded.
 */
import { root } from './root';
import type { Shown } from './shape';

/**
 * Whether each piece the view shows is on the page.
 *
 * @param view The view.
 */
export function drawn( view: Shown ): boolean {
	return (
		( ! view.guide.shown ||
			null !== root?.querySelector( '.cbuild-guide' ) ) &&
		( ! view.presets.shown ||
			null !== root?.querySelector( '.cbuild-presets' ) )
	);
}
