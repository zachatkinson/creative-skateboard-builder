/**
 * One place's move in an ordered list the staff reorder by Move up and Move down: the Build tab's rows
 * (`build-rows.ts`) and the Mixed pack's wheels (`pack-order.ts`). Each swapped two of its parent's children and told
 * the form of it in its own copy (the 1.13.0 release audit's ADM-20, D-3899).
 */

/**
 * Moves an item one place among the items given, which are its parent's children in order, and tells the form: a
 * change the admin kit counts, so the page warns before it is left (D-609), and which jQuery hears, so Select2 draws
 * its chips again.
 *
 * @param parent The items' parent.
 * @param items  The items, in order.
 * @param at     Where the one moved is.
 * @param up     Up, else down.
 * @return The item it changed places with, or undefined where there is none.
 */
export function moveStep< T extends Element >(
	parent: HTMLElement,
	items: readonly T[],
	at: number,
	up: boolean
): T | undefined {
	const item = items[ at ];
	const other = items[ up ? at - 1 : at + 1 ];
	if ( ! item || ! other ) {
		return undefined;
	}
	parent.insertBefore( up ? item : other, up ? other : item );
	told( parent );
	return other;
}

/**
 * Tells the form a list's order changed: a change the admin kit counts, so the page warns before it is left (D-609),
 * and which jQuery hears. A move by its buttons and a drag both tell it (the front-end whole read's F4-1, D-3935).
 *
 * @param parent The list.
 */
export function told( parent: HTMLElement ): void {
	parent.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}
