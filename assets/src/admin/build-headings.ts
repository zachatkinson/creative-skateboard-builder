/**
 * Keeps each slot's heading on the Build tab in step with its fields as they are typed, as a DataForm card's summary
 * follows its field (the admin styling research's Should 5, D-1065). It was in build-rows.ts, which moves rows (M17's
 * cohesion review, C-102).
 */
import { filled } from './form/filled';

const LIST = '.cbuild-kit-rows';

const ROW = '.cbuild-kit-row';

/**
 * Writes a slot's heading from its fields as they are typed, as a DataForm card's summary follows its field: its label,
 * or its key where the label is emptied, and how many a build takes in the page's words, hidden with none (the admin
 * styling research's Should 5, D-1065).
 *
 * @param row The slot's row.
 * @param per The words for how many a build takes, with `%s` for the number.
 */
export function heading( row: Element, per: string ): void {
	const value = ( selector: string ) =>
		row.querySelector< HTMLInputElement >( selector )?.value.trim() ?? '';
	const name = row.querySelector( '.cbuild-kit-slot__name' );
	const count = row.querySelector< HTMLElement >( '.cbuild-kit-slot__count' );
	const units = value( 'input[id$="-units"]' );
	if ( name ) {
		name.textContent =
			value( 'input[id$="-label"]' ) || value( 'input[name$="[key]"]' );
	}
	if ( count ) {
		count.textContent = units ? filled( per, units ) : '';
		count.hidden = ! units;
	}
}

/**
 * Writes each list's slot headings again as a slot's label or units are typed.
 *
 * @param doc The product screen.
 */
export function headings( doc: Document ): void {
	doc.querySelectorAll< HTMLElement >( LIST ).forEach( ( list ) => {
		list.addEventListener( 'input', ( event ) => {
			const row =
				event.target instanceof Element &&
				event.target.matches( '[id$="-label"], [id$="-units"]' )
					? event.target.closest( ROW )
					: null;
			if ( row ) {
				heading( row, list.dataset.cbuildPer ?? '%s' );
			}
		} );
	} );
}
