/**
 * Fetches and decodes a deck's board image before the view that draws it, so the old board stays whole until the new
 * one takes its place (D-308).
 */
import type { Shown, State } from './shape';
import type { Drawn } from '../types/state';
import { cards } from './step-cards';
import { type View } from './navigate';
import { board, root } from './root';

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
		board( false, root ?? document )
			?.querySelector< HTMLImageElement >( '.cbuild-board__image' )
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
 * The board image of a deck's card, as the view's step carries it in its options: none for a value no card has, and
 * none for anything in the list that is no card (C-25).
 *
 * @param view  The view shown.
 * @param value The card's radio's value.
 */
export function preloadOf(
	view: Pick< Shown, 'step' >,
	value: string | undefined
): Preload | undefined {
	return cards( view ).find( ( option ) => String( option.id ) === value )
		?.preload;
}

/**
 * Ready a view before it is shown: where it draws another deck, that deck's board image fetched and decoded, so the
 * old board stays whole until the new one takes its place (D-308). The navigator holds it at most HOLD.
 *
 * @param state The store's state.
 * @param view  The view to show.
 */
export function ready( state: State, view: View ): Promise< void > | null {
	const deck = deckLayer( view as Shown );
	const now = deckLayer( state.view );
	// A deck with no image fetches none: fetchBoard() gives back none for it.
	if ( undefined === deck?.src || deck.src === now?.src ) {
		return null;
	}
	return fetchBoard( preloaded( deck, deck.src ) )?.decode() ?? null;
}

/**
 * The keys of the deck's layer and of the shopper's graphic over it, as the server's `LayerKey` makes them: the slot,
 * and which of its layers it is.
 */
export const LAYER_DECK = 'deck-1';
export const LAYER_GRAPHIC = 'graphic-1';

/** A view's board layer. */
type Layer = Drawn[ 'layers' ][ number ];

/**
 * The deck's layer of a view's board, if it draws one.
 *
 * @param view The view.
 */
export function deckLayer( view: Shown ): Layer | undefined {
	return view.picture?.board?.layers.find(
		( layer ) => LAYER_DECK === layer.key
	);
}

/**
 * The board image a deck's layer draws, as its card would carry it.
 *
 * @param deck The deck's layer.
 * @param src  Its image, which it has.
 */
function preloaded( deck: Layer, src: string ): Preload {
	const of = ( type: string ): string =>
		deck.sources?.find( ( source ) => type === source.type )?.srcset ?? '';
	return {
		shown: true,
		src,
		avif: of( 'image/avif' ),
		webp: of( 'image/webp' ),
		sizes: deck.sizes ?? '',
	};
}

/**
 * Draw a board image in a deck's layer, as its card carries it: the inverse of preloaded().
 *
 * @param deck    The deck's layer.
 * @param preload The image.
 */
export function paint( deck: Layer, preload: Preload ): void {
	deck.src = preload.src;
	deck.sizes = preload.sizes;
	for ( const source of deck.sources ?? [] ) {
		source.srcset =
			'image/avif' === source.type ? preload.avif : preload.webp;
		source.sizes = preload.sizes;
	}
}

/**
 * Forget the board images fetched: for tests, which give each its own page.
 */
export function resetBoards(): void {
	boards.clear();
}
