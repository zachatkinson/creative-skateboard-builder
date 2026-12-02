/**
 * Fetches and decodes a deck's board image before the view that draws it, so the old board stays whole until the new
 * one takes its place (D-308).
 */
import type { Shown, State } from './shape';
import { type View } from './navigate';
import { getElement } from '@wordpress/interactivity';
import { root } from './root';

/** The board images fetched, by their files, each once. */
const boards = new Map< string, HTMLImageElement >();

/** A deck's board image, as its card carries it and as a view's deck layer gives it. */
export interface Preload {
	shown: boolean;
	src: string;
	avif: string;
	webp: string;
	sizes: string;
}

/**
 * Fetch a board's image in the type the stage draws, once, as the stage will ask for it: the same files and sizes,
 * so the browser chooses the same one and has it in its cache. Where nothing is drawn yet, WebP, which every browser
 * the builder supports reads.
 *
 * @param preload The image.
 */
export function fetchBoard(
	preload: Preload | undefined
): HTMLImageElement | null {
	if ( ! preload?.shown || '' === preload.src ) {
		return null;
	}
	const avif =
		true ===
		( root ?? document )
			.querySelector< HTMLImageElement >(
				'.cbuild-picture .cbuild-board:not(.cbuild-board--top) .cbuild-board__image'
			)
			?.currentSrc.endsWith( '.avif' );
	const srcset = ( avif && preload.avif ) || preload.webp;
	const key = srcset || preload.src;
	let image = boards.get( key );
	if ( undefined === image ) {
		image = new Image();
		image.decoding = 'async';
		if ( '' !== srcset ) {
			// Sizes before the files, so the browser chooses once.
			image.sizes = preload.sizes;
			image.srcset = srcset;
		}
		image.src = preload.src;
		boards.set( key, image );
	}
	return image;
}

/**
 * The board image of the deck whose card the element is, as the step's options carry it.
 *
 * @param state The store's state.
 */
export function pointedAt( state: State ): Preload | undefined {
	const value =
		getElement().ref?.querySelector< HTMLInputElement >(
			'input[type=radio]'
		)?.value;
	const options = ( state.view.step.options ?? [] ) as Array< {
		id?: number;
		preload?: Preload;
	} >;
	return options.find( ( option ) => String( option.id ) === value )?.preload;
}

/**
 * Ready a view before it is shown: where it draws another deck, that deck's board image fetched and decoded, so the
 * old board stays whole until the new one takes its place (D-308). The navigator holds it at most HOLD.
 *
 * @param state The store's state.
 * @param view  The view to show.
 */
export function ready( state: State, view: View ): Promise< void > | null {
	const deck = ( view as Shown ).picture?.board?.layers.find(
		( layer ) => 'deck-1' === layer.key
	);
	const now = state.view.picture?.board?.layers.find(
		( layer ) => 'deck-1' === layer.key
	);
	// A deck with no image fetches none: fetchBoard() gives back none for it.
	if ( undefined === deck?.src || deck.src === now?.src ) {
		return null;
	}
	const of = ( type: string ): string =>
		deck.sources?.find( ( source ) => type === source.type )?.srcset ?? '';
	const image = fetchBoard( {
		shown: true,
		src: deck.src,
		avif: of( 'image/avif' ),
		webp: of( 'image/webp' ),
		sizes: deck.sizes ?? '',
	} );
	return image?.decode() ?? null;
}

/**
 * Forget the board images fetched: for tests, which give each its own page.
 */
export function resetBoards(): void {
	boards.clear();
}
