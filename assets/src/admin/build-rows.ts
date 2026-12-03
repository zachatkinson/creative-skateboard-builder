/**
 * Moves the Build tab's rows by their Move up and Move down buttons, as WCAG 2.2 asks beside dragging (2.5.7), or by
 * their handles where jQuery UI's sortable is loaded.
 */
import { filled } from './form/filled';
import { placed, type Speak } from './form/rows';

/**
 * As much of jQuery as this script uses: the rows made to drag, and a callback for when the page is ready.
 */
export interface Query {
	( list: Element ): { sortable?: ( options: object ) => unknown };
	( ready: () => void ): unknown;
}

const LIST = '.cbuild-kit-rows';

const ROW = '.cbuild-kit-row';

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
	const other = all[ up ? at - 1 : at + 1 ];
	if ( ! other ) {
		return;
	}
	list.insertBefore( up ? row : other, up ? other : row );
	edges( list );
	// A change of the form, which the admin kit counts, so the page warns before it is left (D-609).
	list.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	// A button that is switched off cannot hold focus, so the row's other one takes it.
	( pressed.disabled ? button( row, up ? 'down' : 'up' ) : pressed )?.focus();

	const said = list.dataset.cbuildMoved;
	if ( said && speak ) {
		const label =
			row.querySelector< HTMLInputElement >( 'input[id$="-label"]' )
				?.value ||
			row.querySelector( 'legend' )?.textContent ||
			'';
		speak(
			placed(
				said,
				label.trim(),
				rowsOf( list ).indexOf( row ) + 1,
				all.length
			)
		);
	}
}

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
 * Makes each list's rows move: by their buttons, and by dragging where jQuery UI is loaded.
 *
 * @param doc   The product screen.
 * @param speak Says a sentence to a screen reader.
 * @param $     jQuery, where the page has it.
 */
export function rows( doc: Document, speak?: Speak, $?: Query ): void {
	doc.querySelectorAll( LIST ).forEach( ( list ) => {
		edges( list );
		$?.( list ).sortable?.( {
			items: `> ${ ROW }`,
			handle: '.cbuild-kit-handle',
			axis: 'y',
			update: () => edges( list ),
		} );
		list.addEventListener( 'input', ( event ) => {
			const row =
				event.target instanceof Element &&
				event.target.matches( '[id$="-label"], [id$="-units"]' )
					? event.target.closest( ROW )
					: null;
			if ( row ) {
				heading(
					row,
					( list as HTMLElement ).dataset.cbuildPer ?? '%s'
				);
			}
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
