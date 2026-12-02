/**
 * Enables a group of the part's spec fields as it opens. A closed group is drawn with its fields disabled, so a part
 * with no specs sends none: 21 fields in each of 15 variations took a product's form past PHP's max_input_vars on a
 * host that leaves it at 1,000 (issue #23). A group's fields stay enabled once it has opened.
 */

const FIELDS = '.cbuild-part-specs';

/**
 * Enables a group's fields, so the form sends them.
 *
 * @param group The group: a details element.
 */
export function enable( group: Element ): void {
	group
		.querySelectorAll< HTMLInputElement | HTMLSelectElement >(
			'input:disabled, select:disabled'
		)
		.forEach( ( control ) => {
			control.disabled = false;
		} );
}

/**
 * Enables each of the panel's groups as it opens, in the product's tab and in every variation, whenever WooCommerce
 * loads it. A group that closes again keeps its fields enabled: what was typed in it is still to be sent.
 *
 * @param doc The product screen.
 */
export function groups( doc: Document ): void {
	// A details element's toggle does not bubble, so it is heard on its way down.
	doc.addEventListener(
		'toggle',
		( event ) => {
			const group = event.target;
			if (
				group instanceof HTMLDetailsElement &&
				group.open &&
				group.closest( FIELDS )
			) {
				enable( group );
			}
		},
		true
	);
}
