/**
 * The control DataForm drew for a field, found by the field's label, since DataForm names its controls with ids of
 * its own. The summary's links (summary.ts) and a reach into the form (reach.ts) both find it here; it sat in the
 * summary's module, which reach.ts reached into (the 1.13.0 release audit's ADM-21, D-3899).
 */
/**
 * Whether a label's words are a field's label: the same, or the label and more after a space, as DataForm writes a
 * required field's "Assembly time (Required)", translated.
 *
 * @param words The label element's words.
 * @param label The field's label.
 * @param exact Whether only the same words will do.
 */
function names( words: string, label: string, exact: boolean ): boolean {
	return words === label || ( ! exact && words.startsWith( `${ label } ` ) );
}

/**
 * An element's words, trimmed. An element's `textContent` is never null, only a document's or a doctype's is.
 *
 * @param element The element.
 */
function wordsOf( element: Element ): string {
	return ( element.textContent as string ).trim();
}

/**
 * The control DataForm drew for a label: the one its label points to, a list's group (list.ts), or the first inside a
 * fieldset named by it. A label
 * of the same words is taken before one that only starts with them, so "Unit" never lands on "Unit price".
 *
 * @param app   DataForm's box.
 * @param label The field's label.
 */
export function control( app: HTMLElement, label: string ): HTMLElement | null {
	const labels = Array.from( app.querySelectorAll( 'label' ) );
	for ( const exact of [ true, false ] ) {
		const named = labels.find( ( one ) =>
			names( wordsOf( one ), label, exact )
		);
		if ( named ) {
			const pointed = named.htmlFor
				? app.ownerDocument.getElementById( named.htmlFor )
				: null;
			return (
				pointed ??
				named.querySelector< HTMLElement >( 'input, select, textarea' )
			);
		}
		// A list: a group named by its label (list.ts), which takes focus itself.
		const group = Array.from(
			app.querySelectorAll< HTMLElement >(
				'[role="group"][aria-labelledby]'
			)
		).find( ( one ) => {
			const heading = app.ownerDocument.getElementById(
				one.getAttribute( 'aria-labelledby' ) as string
			);
			return (
				null !== heading && names( wordsOf( heading ), label, exact )
			);
		} );
		if ( group ) {
			return group;
		}
		const legend = Array.from( app.querySelectorAll( 'legend' ) ).find(
			( one ) => names( wordsOf( one ), label, exact )
		);
		if ( legend ) {
			// A legend found inside the box has a parent: its fieldset.
			return (
				legend.parentElement as HTMLElement
			 ).querySelector< HTMLElement >( 'input, select, textarea' );
		}
	}
	return null;
}
