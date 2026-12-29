/**
 * Every group a control is folded into, opened: a group folded shut holds its controls out of reach of focus. The
 * kit's reach, the Build tab's links and Part specs' each open them (the 1.14.0 audit's ADM-607).
 *
 * @param found The control, or the row it sits in.
 */
export function unfold( found: HTMLElement ): void {
	for (
		let group = found.closest( 'details' );
		group;
		// A group inside the box has a parent.
		group = ( group.parentElement as HTMLElement ).closest( 'details' )
	) {
		group.open = true;
	}
}
