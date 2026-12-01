/**
 * Part specs on the admin kit (D-621), loaded by part-specs.ts the first time the tab or a variation is opened. The
 * product's tab is mounted at once; each variation's forms once its row is opened, since WooCommerce loads a page of
 * them shut and the forms of a row never opened are not needed (docs/research/admin-ux-2026.md, "3. Part specs").
 * An address that names one of the server's controls the kit stands in front of, as the Catalogue check's do, is
 * handed here by part-specs.ts, and DataForm's own control for the field takes focus.
 */
import { mountAll, watchVariations } from './form/draw';
import { reach } from './form/reach';
import { settle } from './settle';

/** The event part-specs.ts hands a server's control the address names with. */
const REACH = 'cbuild-reach';

/**
 * Whether a kit is ready to mount: one outside a variation is, and one in a variation once its row is opened by its
 * heading, which takes the row's `closed` class off as it starts to slide open, or shown by Expand, which sets its
 * content's display and leaves the class (WooCommerce 11.3.1, `assets/js/admin/meta-boxes.js:104` and `:172`).
 *
 * @param kit The kit.
 */
export function opened( kit: HTMLElement ): boolean {
	const row = kit.closest( '.woocommerce_variation' );
	const content = kit.closest< HTMLElement >( '.wc-metabox-content' );
	return (
		null === row ||
		! row.classList.contains( 'closed' ) ||
		( null !== content && 'none' !== content.style.display )
	);
}

/**
 * Mounts the product's tab, watches the variations, and hears the addresses handed to the kit.
 *
 * @param doc The product screen.
 */
export function start( doc: Document ): void {
	const tab = doc.getElementById( 'cbuild_part_specs' );
	if ( tab ) {
		mountAll( tab );
	}
	watchVariations( doc, opened );
	doc.addEventListener( REACH, ( event ) => {
		if ( ! ( event.target instanceof Element ) ) {
			return;
		}
		void reach( event.target ).then( ( found ) => {
			found?.scrollIntoView( { block: 'center' } );
			settle( doc.defaultView, found );
		} );
	} );
}

start( document );
