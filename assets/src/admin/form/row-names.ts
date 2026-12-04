/**
 * Names each table row's buttons for a screen reader by its row, as DataViews draws the rows and draws them anew
 * (D-792, D-801, D-1000; the 1.6.0 audit's S6-20).
 */
import { filled } from './filled';
import type { TableDescription } from './table';

/**
 * Names each row's button that opens it for a screen reader by the row's link, such as "Fix Katie (DK-1)": DataViews
 * gives an action's button its label alone, so a list of them read "Fix" over and over (the M15 walkthrough's #19,
 * D-792). The words shown stay the label.
 *
 * @param box   What holds the table.
 * @param opens The table's action that opens a row.
 */
export function nameButtons(
	box: ParentNode,
	opens: TableDescription[ 'opens' ]
): void {
	if ( undefined === opens?.named ) {
		return;
	}
	const { named, label } = opens;
	box.querySelectorAll( 'tbody tr' ).forEach( ( row ) => {
		// Stryker disable next-line OptionalChaining: an element's text is never null, only a document's.
		const words = row.querySelector( 'a[href]' )?.textContent?.trim() ?? '';
		if ( '' === words ) {
			return;
		}
		row.querySelectorAll( 'button' ).forEach( ( button ) => {
			// Stryker disable next-line OptionalChaining: an element's text is never null, only a document's.
			if ( button.textContent?.trim() === label ) {
				button.setAttribute( 'aria-label', filled( named, words ) );
			}
		} );
	} );
}

/**
 * Names each row's menu of actions for a screen reader by the row's title, or its first cell where it has none, such
 * as "Actions for Independent": DataViews names every row's menu "Actions", so a list of them read the same word over
 * and over (M15's audit, D-801). The title alone: the first cell also holds the description under it, which ran into
 * the name (the M15 walkthrough's should-fix 1, D-1000). The menu's icon and tooltip stay as DataViews draws them. A
 * row whose title or first cell is empty keeps DataViews' name.
 *
 * @param box   What holds the table.
 * @param named The words that name a menu, with `%s` for the row's title.
 */
export function nameMenus( box: ParentNode, named: string ): void {
	box.querySelectorAll( 'tbody tr' ).forEach( ( row ) => {
		const menu = row.querySelector( '.dataviews-all-actions-button' );
		// The row's title, or the first cell of the row's own: not the box that picks it, nor the one that holds its
		// actions.
		const cell =
			row.querySelector( '.dataviews-title-field' ) ??
			row.querySelector(
				'td:not(.dataviews-view-table__checkbox-column):not(.dataviews-view-table__actions-column)'
			);
		// Stryker disable next-line StringLiteral: an element's text is never null, only a document's.
		const words = null === cell ? '' : ( cell.textContent ?? '' ).trim();
		if ( null !== menu && '' !== words ) {
			menu.setAttribute( 'aria-label', filled( named, words ) );
		}
	} );
}

/**
 * Keeps each row's menu named by its row (nameMenus()) as DataViews draws its rows, and again as it draws them anew:
 * after a move, an edit or a removal, and when a phone turns.
 *
 * @param box   What holds the table.
 * @param named The words that name a menu, with `%s` for the row's first cell.
 * @return What stops it.
 */
export function keepMenusNamed( box: HTMLElement, named: string ): () => void {
	return keepNamed( box, () => nameMenus( box, named ) );
}

/**
 * Names a table's rows' buttons now, and again each time DataViews draws its rows or their words change: the one
 * watch every table's names keep to (the 1.6.0 audit's S6-20).
 *
 * @param box  What holds the table.
 * @param name What names them.
 * @return What stops it.
 */
export function keepNamed( box: HTMLElement, name: () => void ): () => void {
	name();
	const names = new MutationObserver( () => name() );
	names.observe( box, {
		childList: true,
		subtree: true,
		characterData: true,
	} );
	return () => names.disconnect();
}
