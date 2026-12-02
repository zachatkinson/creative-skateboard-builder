/**
 * The brand chips in the store (#98): the row laid out, "N more" opening the rest, and what each chip and the button
 * show.
 */
import { type Chipped } from './shape';
import { getContext, getElement } from '@wordpress/interactivity';
import { laid, lay, marked, opened, rowWatchers } from './chips';
import { state } from './store-state';
export const chipState = {
	get past(): boolean {
		const { group, chip } = getContext< Chipped >();
		return (
			true === group?.more?.shown &&
			! opened( state ) &&
			state.shut.includes( chip?.value ?? '' )
		);
	},
	get rests(): boolean {
		return (
			state.live && true === getContext< Chipped >().group?.more?.shown
		);
	},
	get idle(): boolean {
		return 0 === state.shut.length;
	},
	get laying(): boolean {
		const { group } = getContext< Chipped >();
		return (
			true === group?.more?.shown &&
			! opened( state ) &&
			marked( group ) !== state.laid
		);
	},
	get open(): boolean {
		return opened( state );
	},
	get rest(): string {
		const more = getContext< Chipped >().group?.more;
		return opened( state )
			? ( more?.fewer ?? '' )
			: ( more?.texts?.[ Math.max( state.shut.length, 1 ) - 1 ] ?? '' );
	},
};

export const chipActions = {
	/**
	 * Open the brand chips past the row in place, with focus on the first of them, or fold them again (#98).
	 */
	more(): void {
		if ( opened( state ) ) {
			state.opened = '';
			return;
		}
		const shown = getElement()
			.ref?.closest( '.cbuild-chips__options' )
			?.querySelector< HTMLElement >(
				'.cbuild-chips__chip--past .cbuild-chips__control'
			);
		state.opened = state.view.step.slot;
		// The chip shows once the Interactivity API has rendered the open row, before the next frame.
		window.requestAnimationFrame( () => shown?.focus() );
	},
};

export const chipCallbacks = {
	/**
	 * Lay out the brand chips in one row (#98), once hydrated, again when a view changes a chip, what it
	 * counts or what is chosen, and again when the row's size changes.
	 */
	row(): void {
		const { group } = getContext< Chipped >();
		const options = getElement().ref;
		if ( true !== group?.more?.shown || ! options ) {
			return;
		}
		// Read here, so a view that changes the chips runs this again.
		const marks = marked( group );
		if ( 'function' === typeof window.ResizeObserver ) {
			let watcher = rowWatchers.get( options );
			if ( ! watcher ) {
				watcher = new window.ResizeObserver( () =>
					lay( state, options )
				);
				rowWatchers.set( options, watcher );
				watcher.observe( options );
			}
			// Each chip as well, as when a web font arrives after the first measure; a view may bring new
			// chips, and observing one twice does nothing.
			for ( const chip of options.querySelectorAll(
				'.cbuild-chips__chip'
			) ) {
				watcher.observe( chip );
			}
		}
		if ( marks !== laid.get( options ) ) {
			laid.set( options, marks );
			lay( state, options );
		}
	},
};
