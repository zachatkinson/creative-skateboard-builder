/**
 * The editor of the shopper's own graphic in the store (spec: The editor (A2)): each control and key loads the
 * editor's chunk, once, and hands it the shopper's move. A key the editor takes is held from the page at once. The
 * upload and Remove graphic go through the graphics' routes with the script, and are the template's plain forms
 * without it.
 */
import { getElement, withSyncEvent } from '@wordpress/interactivity';
import { keyed, named, type Move } from './graphic/keys';
import type { Pointer } from './graphic/index';
import { state } from './store-state';

type Chunk = typeof import( './graphic/index' );

let loading: Promise< Chunk > | null = null;

/**
 * The editor's chunk, loaded at its first use.
 */
export function chunk(): Promise< Chunk > {
	loading ??= import(
		/* webpackChunkName: "builder/graphic" */ './graphic/index'
	);
	return loading;
}

/**
 * Move the graphic, once the chunk is in.
 *
 * @param move What the shopper asked.
 */
function moving( move: Move | null ): void {
	if ( null !== move ) {
		void chunk().then( ( editor ) => editor.move( state, move ) );
	}
}

/**
 * The element the directive is on.
 */
function on(): HTMLElement | null {
	const { ref } = getElement();
	return ref instanceof HTMLElement ? ref : null;
}

/**
 * A pointer on the deck, read as it happens: the editor's chunk may take it later.
 *
 * @param event The pointer's event.
 */
function pointed( event: PointerEvent ): Pointer {
	return {
		id: event.pointerId,
		x: event.clientX,
		y: event.clientY,
		across: on()?.getBoundingClientRect().width ?? 0,
	};
}

export const graphicActions = {
	/**
	 * A move button: Move up, down, left or right, Larger, Smaller, or a turn.
	 */
	graphicMove(): void {
		moving( named( on()?.dataset.move ) );
	},
	/**
	 * A key in the editor's controls.
	 *
	 * @param event The key.
	 */
	graphicKey: withSyncEvent( ( event: KeyboardEvent ): void => {
		const move = keyed( event.key );
		if ( null !== move ) {
			event.preventDefault();
			moving( move );
		}
	} ),
	/**
	 * Fit to deck, Fill to edges or Reset.
	 */
	graphicFrame(): void {
		const frame = on()?.dataset.frame ?? '';
		void chunk().then( ( editor ) => editor.frame( state, frame ) );
	},
	/**
	 * The upload's form, sent to the graphics' route.
	 *
	 * @param event The form's submit.
	 */
	graphicUpload: withSyncEvent( ( event: SubmitEvent ): void => {
		event.preventDefault();
		const form = on();
		if ( form instanceof HTMLFormElement ) {
			void chunk().then( ( editor ) => editor.upload( state, form ) );
		}
	} ),
	/**
	 * Remove graphic, through the route; focus then goes to the upload's file field (D-2226).
	 *
	 * @param event The form's submit.
	 */
	graphicRemove: withSyncEvent( ( event: SubmitEvent ): void => {
		event.preventDefault();
		const field =
			on()
				?.closest( '.cbuild-graphic' )
				?.querySelector< HTMLElement >( 'input[type=file]' ) ?? null;
		void chunk().then( ( editor ) => editor.remove( state, field ) );
	} ),
	/**
	 * A pointer down on the deck.
	 *
	 * @param event The pointer's event.
	 */
	graphicGrab( event: PointerEvent ): void {
		on()?.setPointerCapture( event.pointerId );
		const pointer = pointed( event );
		void chunk().then( ( editor ) => editor.grab( state, pointer ) );
	},
	/**
	 * A pointer moving on the deck: only once the chunk is in, as a drag starts with a pointer down.
	 *
	 * @param event The pointer's event.
	 */
	graphicDrag( event: PointerEvent ): void {
		const pointer = pointed( event );
		void loading?.then( ( editor ) => editor.drag( state, pointer ) );
	},
	/**
	 * A pointer lifted from the deck.
	 *
	 * @param event The pointer's event.
	 */
	graphicDrop( event: PointerEvent ): void {
		const pointer = pointed( event );
		void loading?.then( ( editor ) => editor.drop( state, pointer ) );
	},
};
