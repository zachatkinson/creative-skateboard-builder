/**
 * The two moves a link into the product screen makes, written once (the 1.6.0 review's C-100): opening one of
 * WooCommerce's tabs, and reaching a control in it. The Build tab's links (build-link.ts), the Part specs links
 * (part-link.ts) and the kit's own reach (part-specs-form.ts) each make them.
 */
import { settle } from './settle';

/**
 * Opens one of WooCommerce's product tabs, as a press on its link does (assets/js/admin/meta-boxes.js:149). A page
 * without the tab is left as it is.
 *
 * @param doc   The product screen.
 * @param panel The tab's panel, by its ID.
 */
export function openTab( doc: Document, panel: string ): void {
	doc.querySelector< HTMLElement >(
		`ul.wc-tabs a[href="#${ panel }"]`
	)?.click();
}

/**
 * Brings a control to the middle of the screen and moves focus to it without a second scroll; a frame later, it is
 * brought back into view if the page moved under it. With no control, nothing moves.
 *
 * @param doc     The product screen.
 * @param control The control, or none where none was found.
 */
export function reachControl(
	doc: Document,
	control: HTMLElement | null
): void {
	control?.scrollIntoView( { block: 'center' } );
	control?.focus( { preventScroll: true } );
	settle( doc.defaultView, control );
}
