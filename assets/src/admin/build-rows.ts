/**
 * Moves the Build tab's rows by their Move up and Move down buttons, as WCAG 2.2 asks beside dragging (2.5.7), or by
 * their handles where jQuery UI's sortable is loaded.
 */
import { placed, type Speak } from './form/rows';
import { moveStep, told } from './move-step';

/**
 * As much of jQuery as this script uses: the rows made to drag, and a callback for when the page is ready.
 */
export interface Query {
	( list: Element ): { sortable?: ( options: object ) => unknown };
	( ready: () => void ): unknown;
}

/**
 * A list of rows, and a row in it: the Build tab's slots, layers and rules. The headings read them too (M17's second
 * pass, ADMIN-9, D-1637).
 */
export const LIST = '.cbuild-kit-rows';

export const ROW = '.cbuild-kit-row';

/**
 * What a row's field holds, trimmed, or '' where the row has no such field. The row's name and its heading
 * (build-headings.ts) both read their fields through it (the front-end whole read's F4-6, D-3939).
 *
 * @param row      The row.
 * @param selector The field.
 */
export function fieldValue( row: Element, selector: string ): string {
	return (
		row.querySelector< HTMLInputElement >( selector )?.value.trim() ?? ''
	);
}

/**
 * A slot row's name, as its heading and the words for its move both give it: its label trimmed, or its key where the
 * label is empty or only spaces (ALL-L4-11, D-3452).
 *
 * @param row The row.
 */
export function rowName( row: Element ): string {
	return (
		fieldValue( row, 'input[id$="-label"]' ) ||
		fieldValue( row, 'input[name$="[key]"]' )
	);
}

/**
 * The rows of a list, in the order they stand in.
 *
 * @param list The list.
 */
function rowsOf( list: Element ): Element[] {
	return Array.from( list.children ).filter( ( row ) => row.matches( ROW ) );
}

/**
 * A row's button.
 *
 * @param row       The row.
 * @param direction Which way it moves the row.
 */
function button( row: Element, direction: string ): HTMLButtonElement | null {
	return row.querySelector< HTMLButtonElement >(
		`button[data-cbuild-move="${ direction }"]`
	);
}

/**
 * Switches off the buttons that have nowhere to go: Move up on the first row and Move down on the last.
 *
 * @param list The list.
 */
export function edges( list: Element ): void {
	const all = rowsOf( list );
	all.forEach( ( row, at ) => {
		const up = button( row, 'up' );
		const down = button( row, 'down' );
		if ( up ) {
			up.disabled = at === 0;
		}
		if ( down ) {
			down.disabled = at === all.length - 1;
		}
	} );
}

/**
 * Moves a row one place, keeps focus in it, and says where it now is.
 *
 * @param pressed The button pressed.
 * @param speak   Says a sentence to a screen reader.
 */
export function move( pressed: HTMLButtonElement, speak?: Speak ): void {
	const row = pressed.closest( ROW );
	const list = row?.parentElement;
	if ( ! row || ! list ) {
		return;
	}
	const all = rowsOf( list );
	const at = all.indexOf( row );
	const up = pressed.dataset.cbuildMove === 'up';
	if ( ! moveStep( list, all, at, up ) ) {
		return;
	}
	edges( list );
	// A button that is switched off cannot hold focus, so the row's other one takes it.
	( pressed.disabled ? button( row, up ? 'down' : 'up' ) : pressed )?.focus();

	const said = list.dataset.cbuildMoved;
	if ( said && speak ) {
		// A row with no key, the guide's, is named by its legend.
		const label =
			rowName( row ) ||
			row.querySelector( 'legend' )?.textContent.trim() ||
			'';
		speak(
			placed( said, label, rowsOf( list ).indexOf( row ) + 1, all.length )
		);
	}
}

/**
 * Makes each list's rows move: by their buttons, and by dragging where jQuery UI is loaded.
 *
 * @param doc   The product screen.
 * @param speak Says a sentence to a screen reader.
 * @param $     jQuery, where the page has it.
 */
export function rows( doc: Document, speak?: Speak, $?: Query ): void {
	doc.querySelectorAll< HTMLElement >( LIST ).forEach( ( list ) => {
		edges( list );
		$?.( list ).sortable?.( {
			items: `> ${ ROW }`,
			handle: '.cbuild-kit-handle',
			axis: 'y',
			update: () => {
				edges( list );
				told( list );
			},
		} );
		list.addEventListener( 'click', ( event ) => {
			const pressed =
				event.target instanceof Element
					? event.target.closest< HTMLButtonElement >(
							'button[data-cbuild-move]'
						)
					: null;
			if ( pressed ) {
				move( pressed, speak );
			}
		} );
	} );
}
