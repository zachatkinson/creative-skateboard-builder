/**
 * The editor's moves (spec: The editor (A2)): a move is drawn at once, sent as numbers once the shopper pauses, and
 * the server's answer replaces it, in the editor, the picture and the 3D view; a refusal puts the graphic back where
 * the server last kept it (COH-T-5, D-3104).
 */
import { nav } from '../nav';
import type { State } from '../shape';
import type { Move } from './keys';
import { framed, moved, styles, written, type Place } from './place';
import { artOf, asked, refusal, type Art, type Graphic } from './client';
import { say } from './said';

/** How long the editor waits after a move before it sends the placement. */
export const PAUSE = 150;

/** Where the graphic was when the server last kept it, while a move drawn since waits for its answer (D-2253). */
let kept: Place | null = null;

let sending: ReturnType< typeof setTimeout > | undefined;

/** How many moves the shopper has made: an answer to an ask made before the last of them is not drawn (D-2159). */
let moves = 0;

/**
 * The placement on its way, or the last one sent, which the 3D view waits for (#376, D-3825).
 */
let pending: Promise< void > = Promise.resolve();

/**
 * Whether a placement waits for the shopper's pause, not yet sent.
 */
let due = false;

/**
 * The editor's view, where the view has one.
 *
 * @param state The store's state.
 */
export function editing( state: State ): Graphic | null {
	return state.view.graphic ?? null;
}

/**
 * Where the graphic is now, as the view has it.
 *
 * @param art The placed graphic.
 */
export function current( art: Art ): Place {
	return { ...art.place };
}

/**
 * Draw a placement at once, before the server answers.
 *
 * @param art   The placed graphic.
 * @param place Where it is now.
 */
export function drawn( art: Art, place: Place ): void {
	kept ??= current( art );
	const shown = styles(
		framed( art.box ),
		{
			width: art.guides.bleed.width,
			height: art.guides.bleed.height,
		},
		place
	);
	art.place = place;
	art.at = written( place );
	art.styles.outside = shown.outside;
	art.styles.art = shown.art;
}

/**
 * Move the graphic as a control or a key asks.
 *
 * @param state  The store's state.
 * @param wanted What the shopper asked.
 * @param far    Whether Shift is held (#377).
 */
export function move( state: State, wanted: Move, far = false ): void {
	const art = editing( state )?.art;
	if ( ! art?.shown ) {
		return;
	}
	drawn( art, moved( current( art ), wanted, art.pixels, far ) );
	later( state );
}

/**
 * Send the placement once the shopper pauses.
 *
 * @param state The store's state.
 */
export function later( state: State ): void {
	// Stryker disable next-line UpdateOperator: equivalent, as only a change in the count is read.
	moves++;
	clearTimeout( sending );
	due = true;
	sending = setTimeout( () => {
		due = false;
		pending = placed( state );
	}, PAUSE );
}

/**
 * Fit to deck, Fill to edges or Reset: the server's.
 *
 * @param state The store's state.
 * @param which Which.
 */
export async function frame( state: State, which: string ): Promise< void > {
	clearTimeout( sending );
	due = false;
	pending = placed( state, { frame: which } );
	await pending;
}

/**
 * Send a placement or a framing, and show the server's answer.
 *
 * @param state      The store's state.
 * @param sent       The framing, as `frame`; with none, the placement the view has now.
 * @param sent.frame
 */
export async function placed(
	state: State,
	sent?: { frame: string }
): Promise< void > {
	const graphic = editing( state );
	if ( null === graphic ) {
		return;
	}
	const made = moves;
	const answer = await asked(
		graphic,
		graphic.routes.place.replace( 'TOKEN', graphic.art.token ),
		'PUT',
		JSON.stringify( {
			kit: graphic.kit,
			deck: graphic.deck,
			...( sent ?? { at: graphic.art.at } ),
		} ),
		{ 'Content-Type': 'application/json' }
	);
	// A move made since is drawn already and sent once the shopper pauses: its own answer is the one drawn.
	if ( made !== moves ) {
		return;
	}
	// An answer that says ok but holds no graphic the editor can draw is a lost one (D-2644).
	// Stryker disable next-line ArrowFunction: equivalent, as an unread body of undefined is no graphic, as null is.
	const body = answer?.ok ? await answer.json().catch( () => null ) : null;
	const art = artOf( body );
	if ( null === art ) {
		// Refused or lost, the placement is not kept: the editor says why, and the graphic goes back to where the server
		// last kept it, which the picture, the 3D view and the cart still hold (D-2253).
		graphic.said = answer?.ok
			? graphic.unsaved
			: await refusal( graphic, answer );
		if ( null !== kept ) {
			const back = kept;
			drawn( graphic.art, back );
		}
		kept = null;
		return;
	}
	kept = null;
	graphic.said = '';
	graphic.art = art;
	pictured( state, art );
	// Deck-alone mode's panel holds the server's proof of the placement, so the view is asked again (#374, D-3813).
	if ( state.view.alone?.on ) {
		again( state );
	}
	// The server's sentences as it put them together, in the shopper's language, never joined here (U-1, D-3545).
	say( state, art.spoken );
}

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
 * Wait for the placement: one waiting for the shopper's pause is sent now, and the last answer is in. The last change
 * wins, as a move made meanwhile drops an earlier answer (#376, D-3825).
 *
 * @param state The store's state.
 */
export async function settled( state: State ): Promise< void > {
	if ( due ) {
		clearTimeout( sending );
		due = false;
		pending = placed( state );
	}
	await pending;
}

/**
 * The kept placement into the 3D view's scene, which the scene's watch then draws once (#376, D-3825). While the
 * shopper edits, the placements are not written there, so the 3D deck takes no texture while a graphic is dragged:
 * Preview in 3D and the artwork's end write it, and a new view from the server carries its own.
 *
 * @param state The store's state.
 */
export function staged( state: State ): void {
	const art = editing( state )?.art;
	const deck = state.view.scene?.deck;
	if ( deck && art?.shown ) {
		deck.texture.bottom = art.src;
		deck.art = { ...art.place };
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
