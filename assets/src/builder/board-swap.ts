/**
 * Draws the pressed deck's board at its press, once its image is decoded, until the answer confirms it or puts it back
 * (F23, #121; D-357).
 */
import { type Preload, deckLayer, drawn, fetchBoard } from './board-image';
import { board, root } from './root';
import { build, outline } from './board-moments';
import { calm } from './motion';
import type { Shown } from './shape';

/** The pick whose board is being drawn at its press, until a view is shown, so one decoded late draws over nothing. */
let swapping: object | undefined;

/**
 * Draw the pressed deck's board at the press, from its card's image, which pointing at the card fetched (F23, #121;
 * D-357), once it is decoded, so the board never shows half drawn. The rest of the picture keeps the cue that its
 * answer is on its way. The answer then confirms the deck, or brings the change panel or a refusal, and the board is
 * drawn as it says: put back, where the server refused the deck. The server still decides fit and price; this shows.
 *
 * @param view  The view shown.
 * @param value The radio's value.
 */
export function swap( view: Shown, value: string ): void {
	const now = {};
	swapping = now;
	// Anything in the list that is not a card is no deck.
	const options = ( view.step.options ?? [] ) as Array< {
		id?: number;
		preload?: Preload;
	} | null >;
	const preload = options.find(
		( option ) => String( option?.id ) === value
	)?.preload;
	// Stryker disable next-line ArrayDeclaration: a word is no deck, so a list of one finds none, as an empty one.
	const layers = view.picture?.board?.layers ?? [];
	const deck = deckLayer( view );
	if (
		! preload?.shown ||
		true === view.picture?.turned ||
		! deck ||
		deck.src === preload.src
	) {
		return;
	}
	const image = fetchBoard( preload );
	void image?.decode().then(
		() => {
			if ( now !== swapping ) {
				return;
			}
			const before = layers.map( ( layer ) => ( { ...layer } ) );
			drawn( deck, preload );
			root?.setAttribute( 'data-swapped', '' );
			window.requestAnimationFrame( () => {
				build( board( false ), before, layers, calm( root ) );
				outline( board( false ), before, layers, calm( root ) );
			} );
		},
		// Not decoded: the old board stays whole until the answer.
		() => undefined
	);
}

/**
 * A view is shown: a deck drawn at its press is the view's to confirm or put back from now (D-357).
 */
export function forgetSwap(): void {
	swapping = undefined;
}
