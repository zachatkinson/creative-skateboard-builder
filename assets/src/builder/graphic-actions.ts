/**
 * The editor of the shopper's own graphic in the store (spec: The editor (A2)): each control and key loads the
 * editor's chunk, once, and hands it the shopper's move. A key the editor takes is held from the page at once. The
 * upload and Remove graphic go through the graphics' routes with the script, and are the template's plain forms
 * without it, or where the chunk fails to load, which is tried again on the next press (JS-2, D-2252).
 */
import { getElement, withSyncEvent } from '@wordpress/interactivity';
import { keyed, named, type Move } from './graphic/keys';
import type { Pointer } from './graphic/index';
import { state } from './store-state';
import type { State } from './shape';

type Chunk = typeof import( './graphic/index' );

let loading: Promise< Chunk > | null = null;

/**
 * The editor's chunk, loaded at its first use. One that fails to load is forgotten, so the next press loads it again.
 */
export function chunk(): Promise< Chunk > {
	loading ??= import(
		/* webpackChunkName: "builder/graphic" */ './graphic/index'
	).catch( ( error: unknown ) => {
		loading = null;
		throw error;
	} );
	return loading;
}

/**
 * Hand the chunk what the shopper asked, once it is in; where it fails to load, the fallback, else nothing: the press
 * is lost, and the next one loads the chunk again. A fault in what the chunk was asked is reported, not left as a
 * rejection no one handles (ALL-H-8, D-3346).
 *
 * @param asked    What to do with the chunk.
 * @param fallback What to do without it.
 */
function using(
	asked: ( editor: Chunk ) => unknown,
	fallback: () => void = () => undefined
): void {
	chunk().then( asked, fallback ).catch( reportError );
}

/**
 * Hand the chunk a pointer's move or lift where it is in or on its way, as a drag starts with a pointer down; where it
 * fails to load, the move is lost, as a press is (the 1.10.0 audit's ALL-H-3), and a fault in it reported (ALL-H-8).
 *
 * @param asked What to do with the chunk.
 */
function underway( asked: ( editor: Chunk ) => unknown ): void {
	void loading?.then( asked, () => undefined ).catch( reportError );
}

/**
 * Move the graphic, once the chunk is in.
 *
 * @param move What the shopper asked.
 * @param far  Whether Shift is held (#377).
 */
function moving( move: Move | null, far = false ): void {
	if ( null !== move ) {
		using( ( editor ) => editor.move( state, move, far ) );
	}
}

/**
 * Whether a key is the browser's, not the editor's (UX-2, D-2252): with Command, with Ctrl but not Alt, which the
 * browser zooms and goes back by, or an arrow with Alt, which goes back; as the 3D view's keys (D-493). AltGr, Ctrl
 * and Alt together, types [ and ] on many keyboards, so it is the editor's.
 *
 * @param event The key.
 */
function browsers( event: KeyboardEvent ): boolean {
	return (
		event.metaKey ||
		( event.ctrlKey && ! event.altKey ) ||
		( event.altKey && ! event.ctrlKey && event.key.startsWith( 'Arrow' ) )
	);
}

/**
 * The element the directive is on.
 */
function on(): HTMLElement | null {
	const { ref } = getElement();
	return ref instanceof HTMLElement ? ref : null;
}

/**
 * A pointer on the deck, read as it happens: the editor's chunk may take it later. The corner handle it is on, if any,
 * and Option or Alt and Shift go with it (#377, D-3821).
 *
 * @param event The pointer's event.
 */
function pointed( event: PointerEvent ): Pointer {
	return {
		id: event.pointerId,
		x: event.clientX,
		y: event.clientY,
		across: on()?.getBoundingClientRect().width ?? 0,
		handle: ( event.target as HTMLElement | null )?.dataset.handle,
		alt: event.altKey,
		shift: event.shiftKey,
	};
}

/**
 * The artwork's end (#376, D-3825), for the deck step's own actions: the kept placement drawn once in the 3D view, the
 * preview off. Where the editor's chunk never loaded, nothing was edited.
 *
 * @param given The store's state.
 */
export async function done( given: State ): Promise< void > {
	// Stryker disable next-line ArrowFunction: equivalent, as undefined is as nullish as null.
	await ( await loading?.catch( () => null ) )?.done( given );
}

export const graphicState = {
	/**
	 * Whether the editor holds the stage: the deck step's artwork, no preview asked (#376, D-3825).
	 */
	get graphicStaged(): boolean {
		return true === state.view.step.artwork && ! state.graphicPreview;
	},
};

export const graphicActions = {
	/**
	 * Preview in 3D (#376, D-3825).
	 */
	graphicPreview(): void {
		using( ( editor ) => editor.preview( state ) );
	},
	/**
	 * Back to your artwork (#376, D-3825).
	 */
	graphicDone(): void {
		underway( ( editor ) => editor.back( state ) );
	},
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
		if ( null !== move && ! browsers( event ) ) {
			event.preventDefault();
			moving( move, event.shiftKey );
		}
	} ),
	/**
	 * Fit to deck, Fill to edges or Reset.
	 */
	graphicFrame(): void {
		const frame = on()?.dataset.frame ?? '';
		using( ( editor ) => editor.frame( state, frame ) );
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
			using(
				( editor ) => editor.upload( state, form ),
				() => form.submit()
			);
		}
	} ),
	/**
	 * A file chosen, dragged over, out of or dropped on the upload, or pasted (#390): held from the browser at once, and
	 * handed to the chunk with its files, which a drag or a paste holds only while it runs. With the script a file is
	 * sent as it comes, focus kept where it is (D-2749). Where the chunk can't load, a chosen file goes in the plain form.
	 *
	 * @param event The change, the drag or the paste.
	 */
	graphicFiles: withSyncEvent(
		( event: DragEvent & ClipboardEvent ): void => {
			const zone = on() as HTMLInputElement | null;
			const files = ( event.dataTransfer ?? event.clipboardData ?? zone )
				?.files;
			if ( 'paste' !== event.type || files?.length ) {
				event.preventDefault();
			}
			using(
				( editor ) => editor.dropped( state, event, files, zone ),
				() => zone?.form?.submit()
			);
		}
	),
	/**
	 * The picked deck's link to its upload, under the list: focus goes to the file field, which the browser brings into
	 * view clear of the bar (#295, D-2736): the one in the section the link's address names. Without one the browser
	 * follows the link.
	 *
	 * @param event The link's click.
	 */
	graphicOpen: withSyncEvent( ( event: MouseEvent ): void => {
		// The section the link's own address names, as the template writes it, not an ID kept here too (D-2743).
		const link = on();
		const field =
			link instanceof HTMLAnchorElement
				? ( document
						.getElementById( link.hash.slice( 1 ) )
						?.querySelector< HTMLElement >( 'input[type=file]' ) ??
					null )
				: null;
		if ( null !== field ) {
			event.preventDefault();
			field.focus();
		}
	} ),
	/**
	 * Remove graphic, through the route; focus then goes to the upload's file field (D-2226).
	 *
	 * @param event The form's submit.
	 */
	graphicRemove: withSyncEvent( ( event: SubmitEvent ): void => {
		event.preventDefault();
		const form = on();
		const field =
			form
				?.closest( '.cbuild-graphic' )
				?.querySelector< HTMLElement >( 'input[type=file]' ) ?? null;
		using(
			( editor ) => editor.remove( state, field ),
			() => {
				if ( form instanceof HTMLFormElement ) {
					form.submit();
				}
			}
		);
	} ),
	/**
	 * A pointer down on the deck.
	 *
	 * @param event The pointer's event.
	 */
	graphicGrab( event: PointerEvent ): void {
		on()?.setPointerCapture( event.pointerId );
		const pointer = pointed( event );
		using( ( editor ) => editor.grab( state, pointer ) );
	},
	/**
	 * A pointer moving on the deck: only once the chunk is in, as a drag starts with a pointer down.
	 *
	 * @param event The pointer's event.
	 */
	graphicDrag( event: PointerEvent ): void {
		const pointer = pointed( event );
		underway( ( editor ) => editor.drag( state, pointer ) );
	},
	/**
	 * A pointer lifted from the deck.
	 *
	 * @param event The pointer's event.
	 */
	graphicDrop( event: PointerEvent ): void {
		const pointer = pointed( event );
		underway( ( editor ) => editor.drop( state, pointer ) );
	},
};
