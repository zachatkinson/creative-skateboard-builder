/**
 * What the editor's answers show outside it (spec: The editor (A2)): the server's placement in the picture, and the
 * view asked again once the graphic is taken off, or deck-alone mode's panel needs the server's proof (COH-T-5, D-3104;
 * F2-12).
 */
import { LAYER_GRAPHIC } from '../board-image';
import { nav } from '../nav';
import type { Shown, State } from '../shape';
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
	drawnOn( state.view, art );
}

/**
 * Draw a placed graphic on a view's picture: the graphic's layer, the deck's photo where it stands in for the board,
 * and the caption.
 *
 * @param view The view.
 * @param art  The placed graphic.
 */
function drawnOn( view: Shown, art: Art ): void {
	const layer = view.picture?.board?.layers.find(
		( one ) => LAYER_GRAPHIC === one.key
	);
	if ( layer ) {
		layer.src = art.src;
		layer.width = art.pixels.width;
		layer.height = art.pixels.height;
		layer.inner = art.styles.deck;
	}
	// A deck drawn by its photo takes the graphic in the photo's place, cut by the cut line's box (D-2250).
	const photo = view.picture?.items?.find( ( one ) => one.art )?.art;
	if ( photo ) {
		photo.src = art.src;
		photo.shape = art.styles.shape;
		photo.inner = art.styles.deck;
	}
	// The caption and the 3D canvas's name say the graphic (UX-11, D-2265): Remove graphic asks for the view again.
	const picture = view.picture;
	if ( picture?.graphic ) {
		picture.description = picture.graphic;
	}
}

/**
 * Ask the server for the view again, at the address it has: once the graphic is taken off, the picture and the 3D
 * view draw the deck as it is. What the editor did while the view was on its way is the shopper's later choice, and
 * the view, asked before it, keeps it (#418, D-4094).
 *
 * @param state The store's state.
 */
export function again( state: State ): void {
	const asked = state.view.graphic;
	const was = { said: asked?.said, art: asked?.art };
	const go = nav( state );
	go.forget();
	go.go( {
		fields: new URL( state.view.url ).searchParams,
		history: 'replace',
		fallback: () => undefined,
		kept: ( view ) => kept( state, view as Shown, was ),
	} );
}

/**
 * What the editor said or placed since the view was asked, and an upload on its way, written on the view before it is
 * shown: a refusal said meanwhile stays on the screen, and a placement the server kept meanwhile is not put back
 * (#418, D-4094). A move not yet answered is drawn again at its pause, as ever.
 *
 * @param state    The store's state.
 * @param view     The view the server answered with.
 * @param was      The editor's words and placement as the view was asked.
 * @param was.said
 * @param was.art
 */
function kept(
	state: State,
	view: Shown,
	was: { said: string | undefined; art: Art | undefined }
): void {
	const now = state.view.graphic;
	const next = view.graphic;
	if ( ! now || true !== next?.shown ) {
		return;
	}
	if ( now.said !== was.said ) {
		next.said = now.said;
	}
	// The store's placement, copied: the view is the server's plain answer until it is shown.
	if ( now.art !== was.art ) {
		next.art = JSON.parse( JSON.stringify( now.art ) ) as Art;
		drawnOn( view, next.art );
	}
	// An upload chosen since is on its way: its words, its progress and its file stay.
	if ( state.graphicSending ) {
		next.sending = now.sending;
		next.progress = now.progress;
		next.chosen = now.chosen;
		next.thumb = now.thumb;
	}
}
