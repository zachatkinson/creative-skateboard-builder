/**
 * The editor's moves (spec: The editor (A2)): a move is drawn at once, sent as numbers once the shopper pauses, and
 * the server's answer replaces it in the editor, then the picture (`shown.ts`) and the 3D view (`stage.ts`); a refusal
 * puts the graphic back where the server last kept it (COH-T-5, D-3104; F2-12).
 */
import type { State } from '../shape';
import type { Move } from '../graphic-keys';
import { framed, moved, styles, written, type Place } from './place';
import { artOf, asked, refusal, type Art, type Graphic } from './client';
import { say } from './said';
import { again, pictured } from './shown';
import { sayAgain } from '../say-again';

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
let pending: Promise< unknown > = Promise.resolve();

/**
 * Whether a placement waits for the shopper's pause, not yet sent.
 */
let due = false;

/**
 * Whether Remove graphic is on its way: a move, a turn or a framing pressed meanwhile is for the graphic being taken
 * off, and sends nothing (#402, D-4079).
 */
let removing = false;

/**
 * The placement the shopper drew last, and the graphic it was drawn on, until the server answers for it: a view shown
 * meanwhile, as the one asked after an upload (#405), brings an editor of its own, which the placement is sent from.
 */
let last: { art: Art; place: Place } | null = null;

/**
 * A new choice, an upload or Remove graphic, wins over the moves before it (#402, D-4079): a placement waiting for the
 * shopper's pause is not sent, and the answer of one on its way is not drawn, as it is the old graphic's.
 */
export function superseded(): void {
	// Stryker disable next-line UpdateOperator: equivalent, as only a change in the count is read.
	moves++;
	clearTimeout( sending );
	due = false;
	kept = null;
	last = null;
}

/**
 * Remove graphic is on its way, from now until `taken()`: the moves before it are superseded, and the placement still
 * on its way is waited for, so the server takes it before the removal (#402, D-4079).
 */
export async function taking(): Promise< void > {
	removing = true;
	superseded();
	await pending;
}

/**
 * Remove graphic is answered: the editor moves again what it shows.
 */
export function taken(): void {
	removing = false;
}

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
	last = { art, place };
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
	if ( ! art?.shown || removing ) {
		return;
	}
	drawn( art, moved( current( art ), wanted, art.pixels, far ) );
	later( state );
}

/**
 * A held pointer moves the graphic: it counts as a move, so the answer of a placement sent before it is not drawn over
 * the gesture, and the lift sends where the gesture left it (D-4202).
 */
export function touched(): void {
	// Stryker disable next-line UpdateOperator: equivalent, as only a change in the count is read.
	moves++;
}

/**
 * Send the placement once the shopper pauses.
 *
 * @param state The store's state.
 */
export function later( state: State ): void {
	if ( removing ) {
		return;
	}
	// Stryker disable next-line UpdateOperator: equivalent, as only a change in the count is read.
	moves++;
	clearTimeout( sending );
	due = true;
	sending = setTimeout( () => void sendNow( state ), PAUSE );
}

/**
 * Send now: the placement the view has, or a framing from it, in place of one waiting for the shopper's pause (FRT-810).
 *
 * @param state      The store's state.
 * @param sent       The framing, as `frame`, and where it starts from, as `at`; with none, the placement the view has now.
 * @param sent.frame
 * @param sent.at
 * @return The answer's wait, as `placed()` gives it.
 */
function sendNow(
	state: State,
	sent?: { frame: string; at?: string | undefined }
): Promise< boolean > {
	clearTimeout( sending );
	due = false;
	const answered = placed( state, sent );
	pending = answered;
	return answered;
}

/**
 * Fit to deck, Fill to edges or Reset: the server's.
 *
 * @param state The store's state.
 * @param which Which.
 */
export async function frame( state: State, which: string ): Promise< void > {
	if ( removing ) {
		return;
	}
	// Sent with where the editor shows the graphic, and framed from it, a move waiting for the shopper's pause too
	// (#423, D-4229): `placed()` sends the editor's `at` with it. A new image's Fit to deck (`files.ts`) sends none.
	await sendNow( state, { frame: which } );
}

/**
 * Send a placement or a framing, and show the server's answer.
 *
 * @param state      The store's state.
 * @param sent       The framing, as `frame`, from the placement the view has now, unless `at` says another or none
 *                   (`undefined`, which JSON leaves out); with no framing, that placement.
 * @param sent.frame
 * @param sent.at
 * @return Whether the server kept the placement: drawn, or answered after a move made since.
 */
export async function placed(
	state: State,
	sent?: { frame: string; at?: string | undefined }
): Promise< boolean > {
	const graphic = editing( state );
	// A graphic with no token is none the server can place: nothing is sent for it (#402, D-4079).
	if ( ! graphic?.art.token ) {
		return false;
	}
	// The shopper's last move, drawn on an editor a view has replaced since, is drawn on this one, and sent.
	if ( undefined === sent && null !== last ) {
		drawn( graphic.art, last.place );
	}
	const made = moves;
	const answer = await asked(
		graphic,
		graphic.routes.place.replace( graphic.routes.token, graphic.art.token ),
		'PUT',
		JSON.stringify( {
			kit: graphic.kit,
			deck: graphic.deck,
			at: graphic.art.at,
			...sent,
		} ),
		{ 'Content-Type': 'application/json' }
	);
	// A move made since is drawn and sent at the pause, its answer drawn: the server kept this one where it says so.
	if ( made !== moves ) {
		return true === answer?.ok;
	}
	// An answer that says ok but holds no graphic the editor can draw is a lost one (D-2644).
	// Stryker disable next-line ArrowFunction: equivalent, as an unread body of undefined is no graphic, as null is.
	const body = answer?.ok ? await answer.json().catch( () => null ) : null;
	const art = artOf( body );
	if ( null === art ) {
		return unkept( state, graphic, answer );
	}
	// The editor the page shows now: a view asked since, as the one after an upload (#405), replaced the one asked with.
	const now = editing( state ) ?? graphic;
	kept = null;
	last = null;
	now.said = '';
	now.art = art;
	pictured( state, art );
	// Deck-alone mode's panel holds the server's proof of the placement, so the view is asked again (#374, D-3813).
	if ( state.view.alone?.on ) {
		again( state );
	}
	// The server's sentences as it put them together, in the shopper's language, never joined here (U-1, D-3545).
	say( state, art.spoken );
	return true;
}

/**
 * Refused or lost, the placement is not kept: the editor says why, and the graphic goes back to where the server last
 * kept it, which the picture, the 3D view and the cart still hold (D-2253). Said again where the alert holds the same
 * words, as a second placement refused (ROT-F-703, D-4131). They go to the editor the page shows once they are read: a
 * view shown while they were on their way, as the one asked after an upload, has replaced the one asked with (#438,
 * D-4237).
 *
 * @param state   The store's state.
 * @param graphic The editor the placement was asked from.
 * @param answer  The server's answer, or none.
 * @return That the placement was not kept.
 */
async function unkept(
	state: State,
	graphic: Graphic,
	answer: Response | null
): Promise< false > {
	const words = answer?.ok
		? graphic.unsaved
		: await refusal( graphic, answer );
	const now = editing( state ) ?? graphic;
	sayAgain( now, 'said', words );
	if ( null !== kept ) {
		const back = kept;
		drawn( now.art, back );
	}
	kept = null;
	last = null;
	return false;
}

/**
 * Wait for the placement: one waiting for the shopper's pause is sent now, and the last answer is in. The last change
 * wins, as a move made meanwhile drops an earlier answer (#376, D-3825).
 *
 * @param state The store's state.
 */
export async function settled( state: State ): Promise< void > {
	if ( due ) {
		void sendNow( state );
	}
	await pending;
}
