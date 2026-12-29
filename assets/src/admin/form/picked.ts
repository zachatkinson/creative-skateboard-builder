/**
 * Carries out a table's action on the rows picked through the server's own form, in the action's words (D-630).
 */
import { filled } from './filled';
import { written } from './number';
import type { Picked, Record_ } from './table';

/**
 * Whether a row is one the action on the rows picked takes.
 *
 * @param picked The action.
 * @param row    The row.
 */
export function takes( picked: Picked, row: Record_ ): boolean {
	return picked.values.includes( row[ picked.column ] ?? '' );
}

/**
 * How many rows are picked, in the action's words.
 *
 * @param picked The action.
 * @param count  How many.
 * @param locale The page's language, such as fr-CA; `written()`'s own, the page's, where none is given (the 1.14.0
 *               audit's ADM-616).
 */
export function counted(
	picked: Picked,
	count: number,
	locale?: string
): string {
	return filled( picked.words.count, written( count, locale ) );
}

/** The class of the inputs the kit adds for the rows picked, so a second post replaces the first's. */
const PICKED = 'cbuild-table__picked';

/**
 * Posts the rows picked through the server's own form: its checkboxes for them are cleared, an input for each id is
 * added, and the form is sent by the server's own button, so the request is the one the page makes with no script.
 *
 * @param kit    The mount.
 * @param picked The action.
 * @param ids    The rows' ids.
 * @return Whether the form was sent.
 */
export function send(
	kit: HTMLElement,
	picked: Picked,
	ids: string[]
): boolean {
	const button = document.getElementById( picked.submit );
	const form = kit.closest( 'form' );
	if (
		! ( button instanceof HTMLButtonElement ) ||
		null === form ||
		button.form !== form
	) {
		return false;
	}
	const server = kit.querySelector( ':scope > .cbuild-table__server' );
	form.querySelectorAll< HTMLInputElement >( 'input' ).forEach( ( input ) => {
		if ( input.name !== picked.name ) {
			return;
		}
		if ( input.classList.contains( PICKED ) ) {
			input.remove();
		} else {
			input.checked = false;
		}
	} );
	for ( const id of ids ) {
		const input = document.createElement( 'input' );
		input.type = 'hidden';
		input.name = picked.name;
		input.value = id;
		input.className = PICKED;
		( server ?? kit ).append( input );
	}
	form.requestSubmit( button );
	return true;
}
