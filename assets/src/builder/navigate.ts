/**
 * How the builder goes from one state to the next with JavaScript (D-148). A step's form, a link or the shopper's
 * Back each name a build link; the state route is asked for it, with the page and the language, and its answer
 * carries the view the server would have rendered, which the store shows. Nothing here decides fit, price or words.
 *
 * - **Picks wait.** The route is asked 150 ms after the last pick (spec: Performance), and a step change asks at
 *   once, taking the place of a pick still waiting. A pick made by a press, a tap or a click asks at once: it is one
 *   pick, not a run of arrows (D-308).
 * - **Pictures first.** An answer is shown once the store has its board's new image decoded, at most HOLD ms, so
 *   the old board stays whole until the new one can take its place (D-308).
 * - **The last request wins.** A request a later one overtakes is aborted, and its answer, should it arrive, dropped.
 * - **Asked ahead.** The store may ask ahead for a move the shopper is likely to make next, a step's lit Next (D-355):
 *   nothing is shown or said for it, and the move, made with the same fields within FRESH, takes its answer, or waits
 *   for it, rather than asking again. Any other move forgets it.
 * - **Anything but a view is a failure,** and the form or link does what it does without JavaScript, save the rate
 *   limit's refusal (spec: Search) and an answer past LIMIT (D-364), below.
 * - **A page being left waits for nothing.** Asked to unload, it drops the answer it awaits, and nothing falls back
 *   (D-4244).
 * - **An answer has LIMIT ms.** Past it the request is given up, and the step keeps what it shows and says so, as past
 *   the rate limit (D-364).
 * - **History.** A step change is a new entry, a pick replaces the current one, and going back makes none. The address
 *   is the one the answer says the view is at, which the server may have moved to another step. The store, shown the
 *   view, may say it is a step of its own though a pick brought it: the change panel (D-152).
 */

import { Limited, ask, limited, route, type Route } from './route-client';

/**
 * What the store shows: the server's view, of which the navigator reads the address alone.
 */
export interface View {
	url: string;
	[ key: string ]: unknown;
}

/**
 * Where a move goes: the fields a form or link would send, and what to do with history.
 */
export interface Move {
	/** The fields, in the order the form or link has them. */
	fields: Iterable< [ string, string ] >;
	/** A new entry, or the current one replaced. Left out when going back, which makes neither. */
	history?: 'push' | 'replace';
	/** What happens without JavaScript: the form sent, the link followed, the page reloaded. */
	fallback: () => void;
	/**
	 * The press that made the move, where focus after it depends on it: Help me choose's Show builds or Skip (F35,
	 * D-516), or a smart swap, by its control's ID, or its Undo (#135, D-397). Handed back with the move's own answer
	 * alone, so an answer to a later move, or none, never takes it (the auditor's M14 review, F3; D-479).
	 */
	press?: 'show' | 'skip' | 'undo' | { swap: string };
	/**
	 * Whether a pick made the move: handed back with its own answer alone, as the press is, so a Next pressed while the
	 * pick waited is no pick's (#228, D-2213).
	 */
	picked?: boolean;
	/**
	 * What the page keeps of its own since the move was asked, written on its own answer before it is shown: the
	 * graphic editor's words and placement, where the shopper acted while the view was on its way (#418, D-4094).
	 */
	kept?: ( view: View ) => void;
}

/**
 * What the navigator works with, given by the store or a test.
 */
export interface Deps extends Route {
	/**
	 * Shows a view, told how the move that brought it treats history: a pick replaces, a step pushes. Answers how
	 * history treats the view as shown, which is the move's unless the view is a step of its own. The move's press
	 * comes with its answer.
	 */
	show: (
		view: View,
		history: Move[ 'history' ],
		press: Move[ 'press' ],
		picked: boolean
	) => Move[ 'history' ];
	pending: ( on: boolean ) => void;
	/** Says the route's rate limit is reached, in its own words, which say when to try again. */
	limited: ( message: string ) => void;
	/** What the step says when the route has not answered within LIMIT, in the page's language (D-364). */
	late: string;
	push: ( url: string ) => void;
	replace: ( url: string ) => void;
	/**
	 * Readies what a view shows, its board's new image decoded, before it is shown: null where nothing needs readying,
	 * and the view shows at once. Left out, every view shows at once.
	 */
	settle?: ( view: View ) => Promise< void > | null;
	/**
	 * Whether the page holds the markup a view shows: the server leaves out what the page it renders can never show
	 * without a load, the guided start and the ready builds past the start (D-4002), so a view that shows one there,
	 * a Back to the start after a reload, takes the move's fallback, and the page is loaded. Left out, every view is.
	 */
	drawn?: ( view: View ) => boolean;
}

/** How long a pick waits for the next before the route is asked. */
export const WAIT = 150;

/** How long the shopper waits for an answer before the builder says it is on its way: a quick one never flickers. */
export const SLOW = 300;

/** The longest an answer is held for its pictures: past it, the view shows and its image paints as it comes. */
export const HOLD = 1000;

/** How long the route has to answer, from the request to its whole answer read (D-364). */
export const LIMIT = 10000;

/**
 * Abort a request once it has had LIMIT ms (D-364), then do what else the caller waits on: the one home of the limit
 * (the 1.15.0 audit's F-3).
 *
 * @param giving The request's controller.
 * @param then   What happens after the abort, if anything.
 */
function expire(
	giving: AbortController,
	then?: () => void
): ReturnType< typeof setTimeout > {
	return setTimeout( () => {
		giving.abort();
		then?.();
	}, LIMIT );
}

/**
 * A request given LIMIT ms, as the state route's: past it, it is aborted through the signal it is asked with and
 * answered with null, so whatever waits for it is free again, whether or not the request heeds the signal (the 1.14.0
 * rotation's ROT-F-502 and ROT-F-702, D-4130). A request that fails before then fails as it would.
 *
 * @param asking Asks the request with the signal that aborts it.
 */
export async function inTime< T >(
	asking: ( signal: AbortSignal ) => Promise< T >
): Promise< T | null > {
	const giving = new AbortController();
	let limit: ReturnType< typeof setTimeout > | undefined;
	const late = new Promise< null >( ( resolve ) => {
		limit = expire( giving, () => resolve( null ) );
	} );
	try {
		return await Promise.race( [ asking( giving.signal ), late ] );
	} finally {
		clearTimeout( limit );
	}
}

/** How long an answer asked ahead may stand for the move, in ms: past it, the move asks again (D-355). */
export const FRESH = 60_000;

export class Navigator {
	private timer: ReturnType< typeof setTimeout > | undefined;
	private slow: ReturnType< typeof setTimeout > | undefined;
	private asking: AbortController | undefined;
	private ahead:
		| { url: string; at: number; view: Promise< View | Limited | null > }
		| undefined;

	constructor( private readonly deps: Deps ) {}

	/**
	 * A pick: the route is asked once the shopper has stopped picking for a moment.
	 *
	 * @param move    Where the pick leaves the build.
	 * @param pressed Whether a press, a tap or a click made it, which asks at once.
	 */
	pick( move: Move, pressed = false ): void {
		clearTimeout( this.timer );
		// The fields are read now: the form may change before the wait is over.
		const picked = { ...move, fields: [ ...move.fields ], picked: true };
		if ( pressed ) {
			this.go( picked );
			return;
		}
		this.waiting();
		this.timer = setTimeout( () => this.go( picked ), WAIT );
	}

	/**
	 * Forget the answer asked ahead: what it was asked for has changed since, as a graphic placed on the deck (D-2162).
	 */
	forget(): void {
		this.ahead = undefined;
	}

	/**
	 * Drop the answer waited for, and any pick waiting to be asked: the shopper has gone on typing, and the answer would
	 * put the search box back to what it was asked with (the auditor's M10 review, 19). The next move asks again.
	 */
	drop(): void {
		clearTimeout( this.timer );
		this.asking?.abort();
		this.asking = undefined;
		this.done();
	}

	/**
	 * Ask ahead for where a move would go, saying nothing and showing nothing (D-355). Asked again only once the last
	 * answer for the same fields is past FRESH.
	 *
	 * @param fields The fields of the move the shopper is likely to make next, as it would send them.
	 */
	prefetch( fields: Iterable< [ string, string ] > ): void {
		const list = [ ...fields ];
		const url = route( this.deps, list );
		if ( this.fresh( url ) ) {
			return;
		}
		// It has LIMIT ms too, so a move that waits for it is not left waiting on a request that hangs (D-364).
		const giving = new AbortController();
		const limit = expire( giving );
		this.ahead = {
			url,
			at: Date.now(),
			// Its own request: no later move aborts it, and an answer no move takes is dropped. Its history and what
			// happens without JavaScript are the move's that takes it.
			view: ask( this.deps, list, giving.signal, limit ),
		};
	}

	/**
	 * The answer asked ahead for an address, while it is fresh: the one home of FRESH's rule.
	 *
	 * @param url The state route's address.
	 */
	private fresh( url: string ): Navigator[ 'ahead' ] {
		const ahead = this.ahead;
		return ahead?.url === url && Date.now() - ahead.at < FRESH
			? ahead
			: undefined;
	}

	/**
	 * The view for a move: the answer asked ahead where the move is the one asked for and still fresh, unless it was no
	 * view; otherwise the route, asked now.
	 *
	 * @param move   Where to go.
	 * @param signal Aborts the request asked now.
	 */
	private answer(
		move: Move,
		signal: AbortSignal
	): Promise< View | Limited | null > {
		const fields = [ ...move.fields ];
		// The address is written only where an answer waits: a move's own request says what fails.
		const ahead = this.ahead && this.fresh( route( this.deps, fields ) );
		this.ahead = undefined;
		if ( ! ahead ) {
			return ask( this.deps, fields, signal );
		}
		return ahead.view.then( ( view ) =>
			view instanceof Limited || null === view
				? ask( this.deps, fields, signal )
				: view
		);
	}

	/**
	 * Any other move: the route is asked at once, or the answer asked ahead for it taken.
	 *
	 * @param move Where to go.
	 */
	go( move: Move ): void {
		clearTimeout( this.timer );
		this.asking?.abort();
		const asking = new AbortController();
		this.asking = asking;
		this.waiting();
		// A request that hangs would keep the builder busy until the browser gives up (D-364).
		const limit = expire( asking );
		// Heard while the answer is awaited alone, as Firefox keeps no page listening for it for Back (#436, D-4244).
		const leave = () => this.drop();
		addEventListener( 'beforeunload', leave );
		void this.answer( move, asking.signal ).then( ( answer ) => {
			clearTimeout( limit );
			removeEventListener( 'beforeunload', leave );
			return this.land( move, asking, answer );
		} );
	}

	/**
	 * A move's answer landed: shown once readied, unless a later move has taken its place; the rate limit's or the
	 * limit's words said; or the move's fallback taken (the 1.15.0 audit's F-4).
	 *
	 * @param move   Where the move went.
	 * @param asking The move's request.
	 * @param answer The route's answer.
	 */
	private async land(
		move: Move,
		asking: AbortController,
		answer: View | Limited | null
	): Promise< void > {
		if ( asking !== this.asking ) {
			return;
		}
		// Only the limit aborts the request still asked: a later one or the shopper's typing takes its place first.
		// A page cached before its words were in the config has none, and sends the form, as a 429 with none does.
		const view = asking.signal.aborted ? limited( this.deps.late ) : answer;
		const readying =
			view && ! ( view instanceof Limited ) && this.deps.settle?.( view );
		if ( readying ) {
			await this.held( readying );
			if ( asking !== this.asking ) {
				return;
			}
		}
		this.done();
		// Past the rate limit, the step keeps what it shows and says when to try again (spec: Search).
		if ( view instanceof Limited ) {
			this.deps.limited( view.message );
			return;
		}
		if ( null === view || false === this.deps.drawn?.( view ) ) {
			move.fallback();
			return;
		}
		move.kept?.( view );
		const history = this.deps.show(
			view,
			move.history,
			move.press,
			true === move.picked
		);
		if ( 'push' === history ) {
			this.deps.push( view.url );
		} else if ( 'replace' === history ) {
			this.deps.replace( view.url );
		}
	}

	/**
	 * The store's readying of a view, waited for at most HOLD ms.
	 *
	 * @param readying The readying.
	 */
	private async held( readying: Promise< void > ): Promise< void > {
		let cap: ReturnType< typeof setTimeout > | undefined;
		await Promise.race( [
			readying.catch( () => undefined ),
			new Promise< void >( ( resolve ) => {
				cap = setTimeout( resolve, HOLD );
			} ),
		] );
		clearTimeout( cap );
	}

	/**
	 * The shopper waits no longer: the pending state goes, or never shows.
	 */
	private done(): void {
		clearTimeout( this.slow );
		this.slow = undefined;
		this.deps.pending( false );
	}

	/**
	 * The shopper is waiting from now, unless already: the pending state shows once they have waited SLOW.
	 */
	private waiting(): void {
		if ( undefined === this.slow ) {
			this.slow = setTimeout( () => this.deps.pending( true ), SLOW );
		}
	}
}
