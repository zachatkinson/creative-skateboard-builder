/**
 * Lays out the brand chips' row (#98): the values that don't fit beside "N more", measured until they settle.
 */
import type { Chipped, State } from './shape';
import { shut } from './row';

/**
 * How many frames a row is measured in at most: the button's words change with how many it holds, so its width is
 * measured again once it says them, and only ever taken as wider, so the row settles.
 */
const ROW_PASSES = 3;

/**
 * The frame the row waits for.
 */
let frame = 0;

/**
 * The chips each row was last laid out for, so a view that changes none of them leaves the row as it is.
 */
export const laid = new WeakMap< Element, string >();

/**
 * What a row of chips is laid out for: each chip's value, count and whether it is chosen. A view that changes any of
 * them lays the row out again.
 *
 * @param group The chips' group.
 */
export function marked( group: NonNullable< Chipped[ 'group' ] > ): string {
	return ( group.inputs ?? [] )
		.map( ( chip ) => [ chip.value, chip.count, chip.checked ].join( ':' ) )
		.join( ' ' );
}

/**
 * Each row's watcher for a change of size, its own or a chip's.
 */
export const rowWatchers = new WeakMap< Element, ResizeObserver >();

/**
 * Lay out a row of brand chips (#98): in the next frame, the values that don't fit beside "N more", measured again
 * until they settle.
 *
 * @param state   The store's state.
 * @param options The group's row of chips.
 * @param least   The button's width at least.
 * @param passes  How many frames it may still take.
 */
export function lay(
	state: State,
	options: HTMLElement,
	least = 0,
	passes = ROW_PASSES
): void {
	window.cancelAnimationFrame( frame );
	frame = window.requestAnimationFrame( () => {
		const found = shut( options, least );
		// The row's marks, which row() notes before it lays the row out.
		if ( found.values.join( '\n' ) === state.shut.join( '\n' ) ) {
			state.laid = laid.get( options ) as string;
			return;
		}
		state.shut = found.values;
		if ( passes > 1 ) {
			lay( state, options, found.button, passes - 1 );
			return;
		}
		state.laid = laid.get( options ) as string;
	} );
}

/**
 * Whether the shopper opened the rest of the step's chips.
 *
 * @param state The store's state.
 */
export function opened( state: State ): boolean {
	// No step's slot is empty, so the rest of none is opened.
	return state.opened === state.view.step.slot;
}
