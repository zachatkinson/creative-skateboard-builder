/**
 * What the editor's answers show outside it (spec: The editor (A2)): the server's placement in the picture, and the
 * view asked again once the graphic is taken off, or deck-alone mode's panel needs the server's proof (COH-T-5, D-3104;
 * F2-12).
 */
import { nav } from '../nav';
import type { State } from '../shape';
import type { Art } from './client';

/**
 * Show the server's placement in the picture at once (D-2162; from 1.13.0 the 3D view waits for `staged()`, #376): the graphic's layer over the deck, there
 * with no image until one is placed, takes the graphic and its new place, as does the deck's photo where it stands in
 * for the board (D-2250), and the 3D deck's underside takes the graphic where it lies. The view is not asked again, so
 * a move made meanwhile is not undone. An answer asked ahead was asked before the move, and is forgotten.
 *
 * @param state The store's state.
 * @param art   The placed graphic, as the server answered.
 */
export function pictured( state: State, art: Art ): void {
	nav( state ).forget();
	const layer = state.view.picture?.board?.layers.find(
		( one ) => 'graphic-1' === one.key
	);
	if ( layer ) {
		layer.src = art.src;
		layer.width = art.pixels.width;
		layer.height = art.pixels.height;
		layer.inner = art.styles.deck;
	}
	// A deck drawn by its photo takes the graphic in the photo's place, cut by the cut line's box (D-2250).
	const photo = state.view.picture?.items?.find( ( one ) => one.art )?.art;
	if ( photo ) {
		photo.src = art.src;
		photo.shape = art.styles.shape;
		photo.inner = art.styles.deck;
	}
	// The caption and the 3D canvas's name say the graphic (UX-11, D-2265): Remove graphic asks for the view again.
	const picture = state.view.picture;
	if ( picture?.graphic ) {
		picture.description = picture.graphic;
	}
}

/**
 * Ask the server for the view again, at the address it has: once the graphic is taken off, the picture and the 3D
 * view draw the deck as it is.
 *
 * @param state The store's state.
 */
export function again( state: State ): void {
	const go = nav( state );
	go.forget();
	go.go( {
		fields: new URL( state.view.url ).searchParams,
		history: 'replace',
		fallback: () => undefined,
	} );
}
