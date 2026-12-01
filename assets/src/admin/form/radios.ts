/**
 * The admin kit's radio groups named as radio groups on every WordPress the plugin supports (D-870). DataForm's radio
 * control is WordPress's own `RadioControl` (dataform-controls/radio.mjs), taken from `wp-components`, so it is drawn
 * by the release the site runs:
 *
 * - WordPress 7.1's components (37.0.0) draw a `fieldset` with `role="radiogroup"`, named by its legend;
 * - WordPress 7.0's (32.2.1) draw the same `fieldset` with no role, so a screen reader hears a group, not a radio group.
 *
 * The role is given here to each of the kit's radio groups that has none, as DataForm draws it. React never sets the
 * role on 7.0's fieldset, so it never takes it away; 7.1's has it already and is left as it is.
 */

/** A radio group WordPress's components drew with no role. */
const UNNAMED = 'fieldset.components-radio-control:not([role])';

/**
 * Gives each radio group in DataForm's box the role of one, now and as DataForm draws more.
 *
 * @param app DataForm's box.
 * @return What stops watching the box.
 */
export function grouped( app: HTMLElement ): () => void {
	const name = (): void => {
		for ( const group of app.querySelectorAll( UNNAMED ) ) {
			group.setAttribute( 'role', 'radiogroup' );
		}
	};
	name();
	// A card opened or a field shown draws its controls afresh. A role given is an attribute, not a child, so it is
	// never seen as a change, and no group is named twice.
	const watching = new MutationObserver( name );
	watching.observe( app, { childList: true, subtree: true } );
	return () => watching.disconnect();
}
