/**
 * Names each of WooCommerce's product searches on a product tab of ours by its field's label, for a screen reader: the
 * Build tab's (#200), and the Part specs panel's Mixed pack (the 1.8.0 release audit's UX-1, D-2059).
 */
import { PANEL } from './build-link';

/**
 * Names each of WooCommerce's searches on a tab by its field's label (#200). selectWoo hides the select, whose label
 * names it, and draws a box of its own, read by the value it holds or by nothing. A search for one part is named by
 * the label, then the part; a search for several is a group named by the label, and so is its search box.
 *
 * @param doc   The product screen, once WooCommerce has drawn its searches.
 * @param panel The tab's panel: the Build tab's unless another is given.
 */
export function searches( doc: Document, panel: string = PANEL ): void {
	doc.querySelectorAll< HTMLSelectElement >(
		`#${ panel } select.select2-hidden-accessible`
	).forEach( ( select ) => {
		const label = doc.getElementById( `${ select.id }-label` );
		const box =
			select.nextElementSibling?.querySelector< HTMLElement >(
				'.select2-selection'
			);
		if ( null === label || ! box ) {
			return;
		}
		if ( select.multiple ) {
			box.setAttribute( 'role', 'group' );
			box.setAttribute( 'aria-labelledby', label.id );
			box.querySelector( '.select2-search__field' )?.setAttribute(
				'aria-labelledby',
				label.id
			);
			return;
		}
		const value = box.querySelector( '.select2-selection__rendered' );
		box.setAttribute(
			'aria-labelledby',
			// Not words: aria-labelledby's list of two IDs, which the screen reader reads in turn.
			value ? `${ label.id } ${ value.id }` : label.id
		);
		value?.setAttribute( 'aria-labelledby', label.id );
	} );
}
