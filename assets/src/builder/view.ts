/**
 * The builder's store, `creative-skateboard-builder`: private and locked, so nothing can come to depend on it (spec:
 * Upgrades and the public API). The server renders the page, and the same template re-renders from the view the
 * state route answers with (D-148). The store holds that view and whether a request is out; every word and address in
 * it is the server's, and the script carries none.
 *
 * - **A step's form** sends its fields to the route, the button pressed among them. Without the route, the form is
 *   sent as it would be without JavaScript.
 * - **A pick** is the shopper's own radio, painted by the browser at once; the route is asked for the same step with it
 *   once the shopper stops picking.
 * - **The step's Next** is dimmed until the server's view says the step has a pick, or the shopper picks (#100). It
 *   stays a button in the tab order: pressed dimmed, it sends nothing, the words beside it say what is missing, and the status region says it once,
 *   in the server's words. Without the script nothing is dimmed, and the server answers the form as it always has.
 * - **A link** on the builder (Back, a step done, Change, an error) asks the route for its address. A link opened in
 *   another tab or window is left to the browser.
 * - **Back and Forward** ask the route for the address the browser is now at.
 * - **After a step changes,** focus goes to what the shopper reads first: the error summary, the change panel's
 *   heading, or the step's heading; the page's title says the step (D-149). **After a pick,** the status region says
 *   the build and its total, once (spec: Keyboard and screen readers). **A move that stays on the step** (assembly,
 *   a filter) keeps focus on the control used and says the total; after Show more, focus goes to the first new card.
 * - **Add to cart** posts the build to the Store API, then tells the carts (`wc-blocks_added_to_cart`, on which the
 *   Mini-Cart refreshes) and says so; without the Store API, the form goes to WooCommerce's own handler (D-155).
 * - **Two events** on the builder's element, bubbling, for a shop's own analytics under its own consent (spec:
 *   Privacy): `cbuild:pick`, with the kit, the slot and the part, and `cbuild:added`, with the kit, its picks and
 *   assembly. They carry IDs alone. A third, `cbuild:rendered`, with the kit and the step, tells another plugin the
 *   builder has drawn a view: once hydrated, and after each answer (#143, D-376).
 * - **The phone bar** never covers the control in focus: one the bar overlaps is scrolled clear of it (D-160).
 * - **Copy link** writes the build's shared link to the clipboard and says so. It is offered only where the browser
 *   has a clipboard to write to; the address is in the page as a field either way, and a refused copy selects it.
 * - **The board turns over** (#46). Each view says which side its step opens on, the side its part is seen on (F27,
 *   #127); the two buttons by the board, Underside and Top, turn it (F28, #128), and the side the shopper chose is kept on every view of that step that
 *   can draw it, until the step changes. The picture and the phone bar show the same side, and the stylesheet turns
 *   the board only where motion is allowed.
 */
import {
	getConfig,
	getContext,
	getElement,
	store,
	withSyncEvent,
} from '@wordpress/interactivity';
import { fit, size, stage } from './bar';
import { shut } from './row';
import { Navigator, type Move, type View } from './navigate';
import {
	build,
	calm,
	carted,
	close,
	count,
	cross,
	cut,
	measured,
	outline,
	play,
	type Currency,
} from './motion';
import { add, body } from './cart';
import {
	flat,
	nudgeOf,
	placeOf,
	trickOf,
	type Renderer,
	type Trick,
	type TrickName,
} from './picture';
import type { Scene } from './three/scene';
import type { Offer, QuickLook } from './three/ar/quicklook';
import type { WebXr } from './three/ar/webxr';
import { offered } from './ar-offered';
import { board, root, rooted } from './root';
import { held, press, release, scrollReady, steadyPress } from './press';
import type { Chipped, Config, Shown, State } from './shape';

export const NAME = 'creative-skateboard-builder';

let navigator: Navigator | undefined;

/**
 * Whether the shopper turned the board to its top with the button, once they have on the step shown: it then holds
 * over the step's own side until the step changes (F27, #127).
 */
let top: boolean | undefined;

/**
 * Show a view on the side the shopper chose, where it can draw it; a view whose board has no top shows its underside.
 *
 * @param view The view to be shown.
 */
function sided( view: Shown ): void {
	if ( view.picture && undefined !== top ) {
		view.picture.turned = view.picture.turnable && top;
	}
}

/**
 * Tell the page the builder has drawn a view (#143, D-376): `cbuild:rendered`, bubbling, with the kit and the step as
 * the build link names it, the review as `review`.
 *
 * @param builder The builder's element.
 * @param view    The view drawn.
 */
function rendered( builder: Element | null, view: Shown ): void {
	builder?.dispatchEvent(
		new CustomEvent( 'cbuild:rendered', {
			bubbles: true,
			detail: {
				kit: view.kit,
				step: true === view.isReview ? 'review' : view.step.slot,
			},
		} )
	);
}

/**
 * Whether an add is on its way: a second press while it is would put a second build in the cart.
 */
let adding = false;

/**
 * A smart swap's press (#135, D-397): the swap control pressed, by its ID, and whether the press was its Undo. After a
 * swap focus goes to the notice that says it, which holds Undo; after Undo, back to the control that made the swap.
 */
// Stryker disable next-line ObjectLiteral: a press not yet made is no swap's, as a false one is.
const swapPress: { from: string; undo: boolean; pressed: boolean } = {
	// Stryker disable next-line StringLiteral: set by a swap's press, and read only after an Undo's, which follows one.
	from: '',
	// Stryker disable next-line BooleanLiteral: set with the press, before it is read.
	undo: false,
	pressed: false,
};

/**
 * What the shopper reads first after a step changes, by the template's classes.
 *
 * @param view The view now shown.
 */
function first( view: Shown ): string {
	if ( view.errors.shown ) {
		return '.cbuild-errors';
	}
	return view.isChanges ? '.cbuild-changes__heading' : '.cbuild__heading';
}

/**
 * Says a view: the status region after a pick; after a step, the page's title, and focus once the page shows it. A
 * move that stays on the step (assembly, a filter, Show more) is no step: focus stays on the control used and the
 * region says the total, and after Show more focus goes to the first new card (spec: Keyboard and screen readers).
 *
 * @param state   The store's state.
 * @param view    The view now shown.
 * @param history How the move treats history.
 * @param config  The page's config.
 * @param before  The view it takes the place of.
 * @param guided  Help me choose's press that made the move (F35, D-516): Show builds, whose builds focus goes to by
 *                their heading, or Skip, which shuts the questions and takes focus to the step's heading, as the page
 *                that answers without the script has them. The move's own, so a later answer never takes it (D-479).
 */
function say(
	state: State,
	view: Shown,
	history: Move[ 'history' ],
	config: Partial< Config >,
	before: Shown,
	guided: Move[ 'press' ]
): void {
	if ( 'replace' === history ) {
		state.status = view.status;
		return;
	}
	const stays =
		! view.isChanges &&
		! before.isChanges &&
		! view.errors.shown &&
		view.step.slot === before.step.slot;
	if ( undefined !== guided ) {
		// The heading is read as focus comes to it; the region would say the build and its total over it.
		state.status = '';
		if ( 'skip' === guided ) {
			root?.querySelector( '.cbuild-guide__ask' )?.removeAttribute(
				'open'
			);
		}
		const asked =
			true === ( view as { guide?: { asked?: boolean } } ).guide?.asked;
		const target =
			'show' === guided && asked && ! view.errors.shown
				? '.cbuild-guide__heading'
				: first( view );
		window.requestAnimationFrame( () => {
			root?.querySelector< HTMLElement >( target )?.focus();
		} );
		return;
	}
	// A swap stays on the step, and the control pressed may be gone: focus goes to the notice, which says the swap and
	// holds Undo, and after Undo back to the control that made it (#135, D-397). The region says the build and total.
	const swapped = swapPress.pressed;
	swapPress.pressed = false;
	if ( stays && swapped ) {
		state.status = view.status;
		const undone = swapPress.undo && ! view.swapped.shown;
		window.requestAnimationFrame( () => {
			const control = undone
				? root?.querySelector< HTMLElement >(
						`[id="${ swapPress.from }"]`
					)
				: null;
			( view.swapped.shown
				? root?.querySelector< HTMLElement >( '.cbuild-swapped' )
				: ( control ??
					root?.querySelector< HTMLElement >( first( view ) ) )
			)?.focus();
		} );
		return;
	}
	if ( stays ) {
		const was = before.step.options ?? [];
		// A view with no list lists no more than the one before.
		const now = view.step.options ?? was;
		const shown = was.length;
		// Show more keeps the list and adds to it. A width, a chip or a search that lists more is no Show more: focus
		// stays on the control used. Each card asked for is in the longer list.
		const more =
			shown > 0 &&
			now.length > shown &&
			was.every(
				( option, at ) =>
					( option as { id?: unknown } ).id ===
					( now[ at ] as { id?: unknown } ).id
			);
		// After Show more the region says how many it added, and the card focus goes to is read with it.
		state.status = more ? ( view.step.more?.added ?? '' ) : view.status;
		if ( more ) {
			window.requestAnimationFrame( () => {
				root?.querySelector< HTMLElement >(
					`.cbuild-cards > li:nth-child(${ shown + 1 }) input`
				)?.focus();
			} );
		}
		return;
	}
	// The change panel says how many parts changed; a step is read from its heading, so the region says nothing.
	state.status = view.isChanges ? view.status : '';
	const around = config.title ?? { before: '', after: '' };
	document.title = around.before + view.title + around.after;
	const target = first( view );
	// The page shows the new view once the Interactivity API has rendered it, before the next frame.
	window.requestAnimationFrame( () => {
		root?.querySelector< HTMLElement >( target )?.focus();
	} );
}

/**
 * How long after an add a cart drawer that opens on it may still take focus, in milliseconds. The Mini-Cart opens on
 * the add's event and moves focus into its drawer once it has drawn it, which may come after the builder's next
 * frame (Cowork's recheck, finding 10; D-183).
 */
export const SETTLE = 2000;

/**
 * Whether focus is somewhere a drawer or another part of the page took it: not in the builder, and not an element the
 * builder is inside, such as the page's body or what a theme may focus on a click (Storefront's content, in WebKit).
 *
 * @param focused The element with focus.
 */
function taken( focused: Element | null ): boolean {
	return (
		null !== focused &&
		null !== root &&
		! root.contains( focused ) &&
		! focused.contains( root )
	);
}

/**
 * Say an add once, the same way whichever comes first, the builder's next frame or a cart drawer that opens on the
 * add and takes focus (Cowork's review, minor 10; recheck, finding 10). With no drawer, the notice takes focus and is
 * read, and the status says nothing more. Where a drawer has focus, or takes it within SETTLE, focus is left there
 * and the status says the add.
 *
 * @param state The store's state.
 * @param page  The page.
 */
function told( state: State, page: Document ): void {
	const announce = (): void => {
		state.status = state.view.review.added;
	};
	window.requestAnimationFrame( () => {
		if ( taken( page.activeElement ) ) {
			announce();
			return;
		}
		root?.querySelector< HTMLElement >( '.cbuild-review__added' )?.focus();
		// Watched until a drawer takes focus or the add has settled, whichever comes first.
		const watching = new AbortController();
		page.addEventListener(
			'focusin',
			( event: FocusEvent ): void => {
				if ( taken( event.target as Element | null ) ) {
					watching.abort();
					announce();
				}
			},
			{ signal: watching.signal }
		);
		window.setTimeout( () => watching.abort(), SETTLE );
	} );
}

/**
 * Whether the browser is sending a form the store let go: its submit handlers then leave the event alone.
 */
let leaving = false;

/**
 * What the builder does without JavaScript's help, named so that a test can see it done.
 */
export const browser = {
	assign: ( url: string ): void => window.location.assign( url ),
	reload: window.location.reload.bind( window.location ),
	/**
	 * Send a form as the browser would without JavaScript, the button pressed among its fields: the browser's own
	 * submit, which the store's handlers stand aside for, so no field is made to carry the button (no markup is
	 * built in the script).
	 *
	 * @param form      The form.
	 * @param submitter The button pressed, if any: sent only where it is the form's own.
	 */
	submit: ( form: HTMLFormElement, submitter?: HTMLElement | null ): void => {
		const own =
			( submitter instanceof HTMLButtonElement ||
				submitter instanceof HTMLInputElement ) &&
			submitter.form === form
				? submitter
				: undefined;
		leaving = true;
		try {
			form.requestSubmit( own );
		} finally {
			leaving = false;
		}
	},
};

/**
 * Where a view is among the steps: the current step's place on the rail, or -1 with none.
 *
 * @param view The view.
 */
function railPlace( view: Shown ): number {
	const rail = ( view as { progress?: Array< { current?: boolean } > } )
		.progress;
	// Stryker disable next-line ArrayDeclaration: a word is no step, so a list of one finds none, as an empty one.
	return ( rail ?? [] ).findIndex( ( step ) => true === step.current );
}

/**
 * Show a new step: crossed over with a view transition, the panel sliding the way the shopper is going, or faded where
 * moments only fade (D-256); at once where the browser has none. The transition waits for the Interactivity API's
 * render, which runs on a microtask, before it takes the new picture; the stylesheet sets its timing.
 *
 * @param change What changes the view.
 * @param before The view before.
 * @param after  The view now.
 */
function motion( change: () => void, before: Shown, after: Shown ): void {
	// A step drawn with a part already picked shows it as it is: the card settles at a pick alone.
	root?.removeAttribute( 'data-picked' );
	cross( change, railPlace( after ) >= railPlace( before ), calm( root ) );
}

/**
 * The board turns over like a card, to the side now shown (spec: Milestone 11, Show the top).
 *
 * @param toTop Whether the top is now shown.
 */
function turnOver( toTop: boolean ): void {
	const shown = board( toTop );
	if ( shown ) {
		play(
			shown,
			'turn',
			[ { transform: 'scaleX(0.1)' }, { transform: 'none' } ],
			calm( root )
		);
	}
}

/**
 * Turn the board to a side, from the buttons by it (#46, F28): the side the shopper chose is kept until the step
 * changes (F27, #127). The side already shown, or a board with no top, is left as it is.
 *
 * @param toTop Whether the top is to be shown.
 */
function turnTo( toTop: boolean ): void {
	const picture = state.view.picture;
	if ( ! picture?.turnable || picture.turned === toTop ) {
		return;
	}
	top = toTop;
	state.turning = true;
	picture.turned = toTop;
	window.requestAnimationFrame( () => turnOver( toTop ) );
}

/**
 * Whether a view takes a part off the stage that the last one had.
 *
 * @param before The view before.
 * @param after  The view now.
 */
function removes( before: Shown, after: Shown ): boolean {
	const now = new Set( after.picture?.items?.map( ( item ) => item.key ) );
	return ( before.picture?.items ?? [] ).some(
		( item ) => ! now.has( item.key )
	);
}

/**
 * Play what a new view shows on the stage, once it is drawn: each part new to the board or swapped, the grip on its
 * top, the photos closing over a part removed, and the board turning to a side shown that was not.
 *
 * @param before The view before.
 * @param after  The view now.
 * @param was    Where the stage's photos were, where a part was removed.
 */
function moments(
	before: Shown,
	after: Shown,
	was: Map< Element, DOMRect > | undefined
): void {
	const quiet = calm( root );
	// The side shown alone: the top has a deck and wheels of its own, keyed as the underside's are.
	const upper = true === after.picture?.turned;
	const side = upper ? 'top' : 'board';
	const from =
		before.picture?.turned === after.picture?.turned ? before : after;
	// Stryker disable next-line ArrayDeclaration: a word is no layer, so a list of one cues nothing, as an empty one.
	const then = from.picture?.[ side ]?.layers ?? [];
	const now = after.picture?.[ side ]?.layers ?? [];
	build( board( upper ), then, now, quiet );
	// The part picked, outlined on the board for the eye (#138, D-413).
	outline( board( upper ), then, now, quiet );
	if ( was ) {
		close( was, quiet );
	}
	if ( state.turning ) {
		turnOver( upper );
	}
}

/**
 * The total counts from the old amount to the new, each frame in the bar, and ends on the server's string; the
 * estimate under it fades in when it changes (spec: Milestone 11, Price changes; D-257). The status region says the
 * total once, as before: the bar's amount is hidden from screen readers.
 *
 * @param before The view before.
 * @param after  The view now, just shown.
 */
function priced( before: Shown, after: Shown ): void {
	const quiet = calm( root );
	if ( before.money && after.money && after.bar ) {
		const bar = after.bar;
		count(
			before.money.amount,
			after.money.amount,
			bar.amount,
			after.money.currency as unknown as Currency,
			( text ) => {
				state.view.bar!.amount = text;
			},
			quiet
		);
	}
	const estimate = root?.querySelector( '.cbuild-bar__estimate' );
	const was = ( before.bar as { estimate?: string } | undefined )?.estimate;
	const now = ( after.bar as { estimate?: string } | undefined )?.estimate;
	if ( estimate && was !== now ) {
		play(
			estimate,
			'total',
			[ { opacity: 0 }, { opacity: 1 } ],
			quiet,
			0,
			'none'
		);
	}
}

/**
 * How many times the page is scrolled to bring a control back where it was after a view on the same step: the bar's
 * stuck and unstuck places take two; the third is spare.
 */
const SETTLE_PASSES = 3;

/**
 * Show a view on the same step with the control the shopper is on where it was on the screen: the one with focus in
 * the builder, or else the part picked on the step, as WebKit gives a pressed radio no focus. The first deck's answer
 * starts every later slot on its recommendation, so the picture comes in and the presets go above the step, and Next
 * moved by 166 pixels; WebKit drops a press that starts on a button and ends off it, so a Next pressed as the answer
 * came was lost (CI run 43520699158). The page is scrolled by what the view moved the control, once the Interactivity
 * API has drawn it and before the browser paints, as a browser's own scroll anchoring does where it has one (D-185).
 *
 * @param change What changes the view.
 */
function steady( change: () => void ): void {
	// With no builder found, there is nothing on it to keep in place.
	const builder = root;
	if ( ! builder ) {
		change();
		return;
	}
	const focused = builder.ownerDocument.activeElement;
	const anchor =
		held ??
		( focused instanceof HTMLElement &&
		focused !== builder &&
		builder.contains( focused )
			? focused
			: builder.querySelector< HTMLElement >(
					'.cbuild-step input[type="radio"]:checked'
				) );
	const before = anchor?.getBoundingClientRect().top ?? 0;
	// The view that answers a width folded at its press leaves the widths as they are: the press closed them, so they
	// are open only where the shopper pressed Change before the answer came. Read before the change, since the press's
	// own fold sets it.
	const kept = pressFolded;
	pressFolded = false;
	change();
	window.requestAnimationFrame( () => {
		// Once a width is chosen the widths fold behind its line after every answer. Change opens them natively, and
		// the server's `asking` stays false throughout, so the bound `open` never changes and would leave them open.
		builder
			.querySelectorAll< HTMLDetailsElement >(
				'details.cbuild-width__pick'
			)
			.forEach( ( fold ) => {
				const line =
					fold.querySelector< HTMLElement >( ':scope > summary' );
				if ( line && ! ( kept && fold.open ) ) {
					fold.open = true === line.hidden;
				}
			} );
	} );
	if ( ! anchor ) {
		return;
	}
	window.requestAnimationFrame( () => {
		// A control the view folds away, as a width once chosen is, hands focus to its fold's summary: the line that
		// now says the width, with Change (the spec reviewer's M10 minor M1). Not where the view has put focus elsewhere
		// already, as Skip in Help me choose's questions does (F35, D-516).
		const now = builder.ownerDocument.activeElement;
		const fold =
			anchor === focused &&
			( now === anchor || now === builder.ownerDocument.body )
				? anchor.closest( 'details:not([open])' )
				: null;
		const summary =
			fold?.querySelector< HTMLElement >( ':scope > summary' );
		if ( summary && ! summary.hidden ) {
			summary.focus();
		}
		// A control in the phone bar moves as the bar does: stuck at the foot of the screen, then, once the scroll
		// brings the builder's end into view, at that end. So the scroll is measured again, a few times at most, until
		// the control is back; each pass lays the page out, and none paints (D-267).
		for ( let pass = 0; pass < SETTLE_PASSES; pass++ ) {
			const moved = anchor.isConnected
				? anchor.getBoundingClientRect().top - before
				: 0;
			if ( Math.abs( moved ) < 1 ) {
				return;
			}
			window.scrollBy( 0, moved );
		}
	} );
}

/**
 * Keep the bar's height on the page as its lines change, for the scroll padding that keeps focus clear of it (D-272).
 * A browser with no resize observer keeps the stylesheet's room for two rows.
 *
 * @param element The builder's element.
 */
function measure( element: HTMLElement ): void {
	size( element );
	stage( element );
	if ( 'function' !== typeof window.ResizeObserver ) {
		return;
	}
	const bar = element.querySelector( '.cbuild-bar' );
	const shown = element.querySelector( '.cbuild__stage' );
	if ( bar ) {
		// The control in focus keeps it while the bar or a line over it grows: the limit's line comes 10 s after a
		// press, over a card picked with Space just above the bar, and nothing else scrolls it clear (D-383).
		const sized = new window.ResizeObserver( () => {
			size( element );
			clear( element.ownerDocument.activeElement );
		} );
		sized.observe( bar );
		// What a press of the dimmed Next says, and the limit's line, sit over the bar, outside its box: their
		// heights count as the bar's (D-383).
		bar.querySelectorAll(
			'.cbuild-bar__missing, .cbuild__limited'
		).forEach( ( said ) => sized.observe( said ) );
	}
	// The stage sticks on top, or stands beside the panel, as the builder's width changes its size.
	if ( shown ) {
		new window.ResizeObserver( () => stage( element ) ).observe( shown );
	}
}

/**
 * How many frames a row is measured in at most: the button's words change with how many it holds, so its width is
 * measured again once it says them, and only ever taken as wider, so the row settles.
 */
const ROW_PASSES = 3;

/**
 * The frame the row waits for.
 */
let frame = 0;

/**
 * The chips each row was last laid out for, so a view that changes none of them leaves the row as it is.
 */
const laid = new WeakMap< Element, string >();

/**
 * What a row of chips is laid out for: each chip's value, count and whether it is chosen. A view that changes any of
 * them lays the row out again.
 *
 * @param group The chips' group.
 */
function marked( group: NonNullable< Chipped[ 'group' ] > ): string {
	return ( group.inputs ?? [] )
		.map( ( chip ) => [ chip.value, chip.count, chip.checked ].join( ':' ) )
		.join( ' ' );
}

/**
 * Each row's watcher for a change of size, its own or a chip's.
 */
const rowWatchers = new WeakMap< Element, ResizeObserver >();

/**
 * Lay out a row of brand chips (#98): in the next frame, the values that don't fit beside "N more", measured again
 * until they settle.
 *
 * @param options The group's row of chips.
 * @param least   The button's width at least.
 * @param passes  How many frames it may still take.
 */
function lay( options: HTMLElement, least = 0, passes = ROW_PASSES ): void {
	window.cancelAnimationFrame( frame );
	frame = window.requestAnimationFrame( () => {
		const found = shut( options, least );
		// The row's marks, which row() notes before it lays the row out.
		if ( found.values.join( '\n' ) === state.shut.join( '\n' ) ) {
			state.laid = laid.get( options ) as string;
			return;
		}
		state.shut = found.values;
		if ( passes > 1 ) {
			lay( options, found.button, passes - 1 );
			return;
		}
		state.laid = laid.get( options ) as string;
	} );
}

/**
 * Whether the shopper opened the rest of the step's chips.
 */
function opened(): boolean {
	// No step's slot is empty, so the rest of none is opened.
	return state.opened === state.view.step.slot;
}

/**
 * Mark a pick in the store at once: the step's cards bind their radios' checked to it, so a card drawn again while the
 * route is asked would otherwise put the pick back as it was until the answer came (#47). The answer then says the
 * same, or what the server found instead.
 *
 * @param view  The view shown.
 * @param value The radio's value: a part's ID, a size's (which is a part's ID too), or "0" for leaving the slot empty.
 */
function chosen( view: Shown, value: string ): void {
	const step = view.step as {
		options?: unknown;
		leave?: unknown;
	};
	if ( Array.isArray( step.options ) ) {
		for ( const option of step.options as unknown[] ) {
			if ( option instanceof Object ) {
				const card = option as {
					value?: unknown;
					checked?: boolean;
					sizeGroup?: {
						inputs?: { value?: unknown; checked?: boolean }[];
					};
				};
				// A size picked after its card is a part of the card's look: the card stays picked (D-279).
				const sizes = card.sizeGroup?.inputs ?? [];
				let sized = false;
				for ( const input of sizes ) {
					input.checked = input.value === value;
					sized = sized || input.checked;
				}
				card.checked = card.value === value || sized;
			}
		}
	}
	if ( step.leave instanceof Object ) {
		( step.leave as { checked?: boolean } ).checked = '0' === value;
	}
	// A radio of the step is checked, a part or No risers, so Next sends a pick: lit before the route answers, as the
	// card is, so that a Next pressed straight after the pick goes on (#100). The answer then says the same.
	if ( view.bar ) {
		view.bar.next.ready = true;
	}
}

/**
 * Make at a pick what the store already knows its answer will show, so that the answer, which on a real host comes
 * after the 500 ms CLS leaves out after a press, moves nothing on the page (F20, #118; D-356). The answer then says
 * the same, or what the server found instead.
 *
 * - The ready builds are offered at the start alone: a build begun is the shopper's own.
 * - The deck step's line ("Start with a width") goes once its deck is chosen.
 * - Once the step has a part picked, each card says its price against it under its own (D-249): the line is kept,
 *   empty, for the server's words. Left empty, as by No risers, the step says no such prices.
 * - A step recommends a part only while it has none picked.
 * - The bar keeps the estimate's line once the build has a part, so the estimate the answer brings moves nothing.
 *
 * @param view  The view shown.
 * @param value The radio's value: a part's ID, or "0" for leaving the slot empty.
 */
function foretell( view: Shown, value: string ): void {
	const known = view as {
		presets?: { shown?: boolean };
		bar?: { started?: boolean };
		step: { slot: string; hasLead?: boolean; options?: unknown };
	};
	if ( known.presets ) {
		known.presets.shown = false;
	}
	const part = '0' !== value;
	// The build has a part: the bar keeps the line for the estimate its answer brings (D-374).
	if ( known.bar && part ) {
		known.bar.started = true;
	}
	if ( 'deck' === known.step.slot && part ) {
		known.step.hasLead = false;
	}
	if ( Array.isArray( known.step.options ) ) {
		for ( const option of known.step.options as unknown[] ) {
			if ( option instanceof Object ) {
				const card = option as {
					hasDelta?: boolean;
					recommended?: boolean;
				};
				card.hasDelta = part;
				// A step recommends a part only while it has none picked.
				card.recommended = true === card.recommended && ! part;
			}
		}
	}
}

/**
 * Fold the width question to its chosen line at the press of a width, as its answer will: the widths behind the line
 * that says the one pressed, with Change, and the step's list, which the answer fills, under it (F20, #118; D-356).
 * The ready builds wait for the answer out of sight, in their place (`data-folded`), so the decks it brings take it
 * rather than push them down, and the page under the builder does not move twice. The step's lead, the guided
 * start and a smart swap's notice go at the press too, as the answer takes them (F30, D-405). Null where the press is
 * no width the step asks for.
 *
 * @param view   The view shown.
 * @param button The button pressed.
 */
function folding(
	view: Shown,
	button: HTMLElement | null | undefined
): ( () => void ) | null {
	const known = view as {
		guide?: { shown?: boolean; asked?: boolean };
		swapped?: { shown?: boolean };
		step: {
			hasLead?: boolean;
			more?: { count?: string };
			shelf?: {
				width?: {
					name?: string;
					asking?: boolean;
					chosen?: string;
					options: {
						value: string;
						text: string;
						pressed: string;
					}[];
				};
			};
		};
	};
	const width = known.step.shelf?.width;
	if (
		! button ||
		true !== width?.asking ||
		button.getAttribute( 'name' ) !== width.name
	) {
		return null;
	}
	const value = button.getAttribute( 'value' );
	const pressed = width.options.find( ( option ) => option.value === value );
	if ( ! pressed ) {
		return null;
	}
	return () => {
		const said = width.chosen ?? '';
		const was = width.options.map( ( option ) => option.pressed );
		const more = known.step.more;
		const counted = more?.count ?? '';
		const step = known.step;
		const led = true === step.hasLead;
		const guide = known.guide;
		const guided = true === guide?.shown;
		const notice = known.swapped;
		const noticed = true === notice?.shown;
		// A press the rate limit or the store's limit stops asks the question again, with the width it pressed (D-364).
		unfold = () => {
			pressFolded = false;
			width.asking = true;
			width.chosen = said;
			width.options.forEach( ( option, at ) => {
				option.pressed = was[ at ] ?? 'false';
			} );
			if ( more ) {
				more.count = counted;
			}
			step.hasLead = led;
			if ( guide ) {
				guide.shown = guided;
			}
			if ( notice ) {
				notice.shown = noticed;
			}
			window.requestAnimationFrame( () => button.focus() );
		};
		width.asking = false;
		width.chosen = pressed.text;
		for ( const option of width.options ) {
			option.pressed = option === pressed ? 'true' : 'false';
		}
		root?.setAttribute( 'data-folded', '' );
		pressFolded = true;
		// The step's lead and the guided start go with a width, as the answer will take them (D-360, D-404): gone at
		// the press, within the 500 ms CLS leaves out, they leave the late answer nothing to move up (F30, D-405).
		// Builds the guide was asked for stay, as the answer keeps them.
		step.hasLead = false;
		if ( guide && true !== guide.asked ) {
			guide.shown = false;
		}
		// A smart swap's notice lasts until the next move, which this is, so the answer takes it too (#135, D-397).
		if ( notice ) {
			notice.shown = false;
		}
		// "Showing 0 of 0" until the answer lists the decks: a line the cards would push down.
		if ( more ) {
			more.count = '';
		}
	};
}

/**
 * What Next's press to another step can show before its answer, as the answer will (D-406, D-408, D-512):
 * - the deck step's width line goes, as no later step asks the width, with the "Showing" line, as the answer lists the
 *   next step's own. It otherwise stayed until the answer, a second late on a real host, took it and moved the cards up
 *   under the heading;
 * - on the first step, which has no Back, the bar's Back comes, as the next step's: the view gives its words. It
 *   otherwise came in with the answer, narrowed the total and moved Next.
 *
 * Null where the press is no Next to another step, or there is nothing to show.
 *
 * @param view   The view shown.
 * @param button The button pressed.
 */
function onward(
	view: Shown,
	button: HTMLElement | null | undefined
): ( () => void ) | null {
	const known = view as {
		step: {
			slot?: string;
			stepName?: string;
			next?: { value?: string };
			more?: { count?: string };
			shelf?: { width?: { shown?: boolean } };
		};
	};
	const step = known.step;
	const to = step.next?.value;
	if (
		! button ||
		! to ||
		to === step.slot ||
		button.getAttribute( 'name' ) !== step.stepName ||
		button.getAttribute( 'value' ) !== to
	) {
		return null;
	}
	const width = true === step.shelf?.width?.shown ? step.shelf.width : null;
	const back = view.bar?.back;
	const ahead = back && ! back.shown && '' !== back.ahead.url ? back : null;
	if ( ! width && ! ahead ) {
		return null;
	}
	return () => {
		const more = step.more;
		const counted = more?.count ?? '';
		const was = ahead
			? { back: ahead, url: ahead.url, label: ahead.label }
			: null;
		// A press the rate limit or the store's limit stops leaves the step as it was (D-364).
		unfold = () => {
			if ( width ) {
				width.shown = true;
				if ( more ) {
					more.count = counted;
				}
			}
			if ( was ) {
				was.back.shown = false;
				was.back.url = was.url;
				was.back.label = was.label;
			}
		};
		if ( width ) {
			width.shown = false;
			if ( more ) {
				more.count = '';
			}
		}
		if ( ahead ) {
			ahead.shown = true;
			ahead.url = ahead.ahead.url;
			ahead.label = ahead.ahead.label;
		}
	};
}

/** Undo a width's fold made at its press, until the answer comes. */
let unfold: ( () => void ) | undefined;

/** Whether the next view shown answers a width folded at its press, whose widths the shopper may have opened since. */
let pressFolded = false;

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
function swap( view: Shown, value: string ): void {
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
	const deck = layers.find( ( layer ) => 'deck-1' === layer.key );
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
			deck.src = preload.src;
			deck.sizes = preload.sizes;
			for ( const source of deck.sources ?? [] ) {
				source.srcset =
					'image/avif' === source.type ? preload.avif : preload.webp;
				source.sizes = preload.sizes;
			}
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
 * Ask ahead for the step's Next once it is lit, so the next step can be shown at the press of it (F20, #118; D-355):
 * on a real host its answer comes after the 500 ms CLS leaves out after a press, and the new step it brings would be
 * counted as layout shift. Its fields are the form's, sent by the bar's Next, as a press of it sends them. Not on a
 * view a search, a chip or Sort brought: a shopper narrowing the shelf asks often, and the route counts each request.
 */
function foresee(): void {
	const view = state.view;
	const next = view.bar?.next as
		| { ready?: boolean; onStep?: boolean; name?: string; value?: string }
		| undefined;
	const form = root?.querySelector< HTMLFormElement >( 'form.cbuild-step' );
	if (
		true !== next?.ready ||
		true !== next.onStep ||
		view.isChanges ||
		! form
	) {
		return;
	}
	const button = [ ...form.elements ].find(
		( control ): control is HTMLButtonElement =>
			control instanceof HTMLButtonElement &&
			control.classList.contains( 'cbuild-bar__next' ) &&
			control.name === next.name &&
			control.value === next.value
	);
	if ( button ) {
		nav( state ).prefetch( fields( form, button ) );
	}
}

/** Whether the last move narrowed the shelf: its answer asks nothing ahead. */
let narrowing: boolean | undefined;

/**
 * How long, in ms, a pointer rests on a deck's card before its board's image is fetched: one passing over the shelf
 * fetches nothing (D-308).
 */
export const INTENT = 80;

/** How long after a press on a card the pick it makes counts as pressed, and is asked at once. */
const PRESSED = 1000;

/** The pointer resting on a card, waiting out INTENT. */
let resting: number | undefined;

/** When a card was last pressed. */
let pressed = Number.NEGATIVE_INFINITY;

/** Whether a pick waits for its answer: only that wait says the picture is being drawn. */
let picking = false;

/** The board images fetched, by their files, each once. */
const boards = new Map< string, HTMLImageElement >();

/** A deck's board image, as its card carries it and as a view's deck layer gives it. */
interface Preload {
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
function fetchBoard( preload: Preload | undefined ): HTMLImageElement | null {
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
 */
function pointedAt(): Preload | undefined {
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
 * @param view The view to show.
 */
function ready( view: View ): Promise< void > | null {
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
 * The navigator, made on first use from the page's config.
 *
 * @param state The store's state.
 */
function nav( state: State ): Navigator {
	if ( undefined === navigator ) {
		const config = getConfig( NAME ) as Partial< Config >;
		navigator = new Navigator( {
			endpoint: String( config.endpoint ),
			page: Number( config.page ?? 0 ),
			locale: String( config.locale ?? '' ),
			late: String( config.late ?? '' ),
			fetch: ( input, init ) => window.fetch( input, init ),
			show: ( view, history, guided ) => {
				const shown = view as Shown;
				// A pick that opens the change panel is a step: an entry of its own, which Back leaves for the step
				// the pick was made on, with focus on the panel's heading, as Next would have it (D-152).
				const turned =
					'replace' === history &&
					shown.isChanges &&
					! state.view.isChanges
						? 'push'
						: history;
				const before = state.view;
				// A new answer ends whatever moment the last one started.
				cut();
				const moved =
					shown.step.slot !== before.step.slot ||
					shown.isChanges !== before.isChanges;
				// A new step opens on its own side: the shopper's turn was the last step's (F27, #127).
				if ( moved ) {
					top = undefined;
				}
				sided( shown );
				// A side shown that was not is a turn the shopper sees, where motion is allowed; the same side ends the
				// last turn, so a board shown again later is not turned.
				state.turning =
					undefined !== shown.picture &&
					undefined !== before.picture &&
					shown.picture.turned !== before.picture.turned;
				// Where a part comes off the stage, its photos are measured before, to close the gap after.
				const was =
					root && removes( before, shown )
						? measured( [
								...root.querySelectorAll(
									'.cbuild-picture .cbuild-picture__item'
								),
							] )
						: undefined;
				// A deck drawn at its press is the view's to confirm or put back from now (D-357).
				swapping = undefined;
				unfold = undefined;
				const ahead = ! narrowing;
				const change = () => {
					state.view = shown;
					state.added = false;
					state.limited = '';
					state.missing = '';
					say( state, shown, turned, config, before, guided );
					priced( before, shown );
					// The Interactivity API draws the view in a microtask queued as it is set, so one queued after it finds the
					// view drawn, in the same task: what another plugin adds on the event is laid out with the answer, not a
					// frame after it, where it would move the cards (F39, D-517).
					void Promise.resolve()
						.then( () => undefined )
						.then( () => rendered( root, shown ) );
					window.requestAnimationFrame( () => {
						moments( before, shown, was );
						if ( ahead ) {
							foresee();
						}
					} );
				};
				// Only a new step crosses over (spec: Motion): a transition takes the screen's taps while it
				// runs, so one for a view on the same step would lose a Next tapped straight after a pick.
				if ( moved ) {
					motion( change, before, shown );
				} else {
					steady( change );
				}
				return turned;
			},
			pending: ( on ) => {
				state.pending = on;
				state.drawing = on && picking;
				if ( ! on ) {
					picking = false;
					// The answer is in, or failed: what the press foretold gives way to it.
					root?.removeAttribute( 'data-folded' );
					root?.removeAttribute( 'data-swapped' );
				}
			},
			settle: ( view ) => ready( view ),
			limited: ( message ) => {
				unfold?.();
				unfold = undefined;
				state.limited = message;
				state.status = message;
			},
			push: ( url ) => window.history.pushState( null, '', url ),
			replace: ( url ) => window.history.replaceState( null, '', url ),
		} );
	}
	return navigator;
}

/**
 * The picture's renderer (SPEC: Ready for 3D): the 2D board's, which the template draws, until the 3D view opens.
 */
let renderer: Renderer = flat;

/** The 3D view's tricks, from its script once it has loaded. */
let tricks: Partial< Record< TrickName, Trick > > = {};

/** Each press of View in 3D, so a press that closes it while its script is on its way leaves it closed. */
let opening = 0;

/** The 3D view's board, for AR's export, while the view is open (M16, D-904). */
let threeBoard: ( () => import( 'three' ).Object3D ) | null = null;

/** Quick Look's half of AR, while the open view offers it (M16, D-902). */
let quick: QuickLook | null = null;

/** WebXR's half of AR, while the open view offers it (M16, D-906). */
let session: WebXr | null = null;

/**
 * The link AR's Share sends (D-902): the build's where the kit offers Link to this build, and the builder page's
 * otherwise.
 *
 * @param state The store's state.
 */
function shareable( state: State ): string {
	const review = state.view.review;
	if ( ! review ) {
		return window.location.href;
	}
	// Without the build's link, the builder page's address as the server writes it: on plain permalinks its query is
	// the page (`?page_id=N`), which the link's origin and path alone lose (S5-6, D-1136).
	return false === review.shares ? review.page : review.link;
}

/**
 * What AR's anchor offers for a view: the link Share sends (D-902), and Quick Look's Add to cart banner where the
 * build can go to the cart (D-1039, D-1044).
 *
 * @param state The store's state.
 */
function offering( state: State ): Offer {
	return {
		link: shareable( state ),
		banner: state.view.review?.banner ?? null,
	};
}

/**
 * Quick Look's banner was tapped: the review's form is sent, as its Add to cart sends it, whatever step the builder
 * shows (D-1044).
 */
function tapped(): void {
	root?.querySelector< HTMLFormElement >(
		'#cbuild-review-form'
	)?.requestSubmit();
}

/**
 * Tell the page AR opened or failed, for a shop's analytics (D-911): the kit, the mode and which, and nothing else.
 *
 * @param state   The store's state.
 * @param outcome Which: Quick Look was handed the model or the session started, or AR failed on the device.
 * @param mode    Quick Look or WebXR.
 */
function realised(
	state: State,
	outcome: 'opened' | 'failed',
	mode: 'quick-look' | 'webxr' = 'quick-look'
): void {
	root?.dispatchEvent(
		new CustomEvent( 'cbuild:ar', {
			bubbles: true,
			detail: { kit: state.view.kit, mode, outcome },
		} )
	);
}

/**
 * Open the QR dialog on a desktop (D-1046): the link at once, then its code once the encoder's chunk is in. A code that
 * can't be made, or a chunk that doesn't load, leaves the link and Copy link, which carry the build as well.
 *
 * @param state The store's state.
 */
async function coded( state: State ): Promise< void > {
	const dialog = root?.querySelector< HTMLDialogElement >( '.cbuild-3d__qr' );
	if ( ! dialog ) {
		return;
	}
	state.ar.link = shareable( state );
	state.ar.copied = '';
	// The focus goes back to the button on close: a browser gives it back to what had it, and Safari never gave it the
	// button on its press.
	dialog.addEventListener(
		'close',
		() =>
			// Stryker disable next-line OptionalChaining: equivalent, as the dialog was found under root and the button's own press opened it.
			root
				?.querySelector< HTMLElement >( '.cbuild-3d__ar-button' )
				?.focus(),
		{ once: true }
	);
	dialog.showModal();
	try {
		const { qr } = await import(
			/* webpackChunkName: "builder/qr" */ './qr'
		);
		state.ar.qr = qr( state.ar.link );
	} catch {
		state.ar.qr = '';
	}
}

/**
 * Copy a link, for the review's Copy link and the QR dialog's (the milestone 16 review, A2): where the browser refuses,
 * as one may without a secure page or the shopper's leave, the link is selected in its field for the shopper to copy.
 *
 * @param link  The link.
 * @param field The selector of the field that shows it.
 * @return Whether it was copied.
 */
async function copied( link: string, field: string ): Promise< boolean > {
	try {
		await window.navigator.clipboard.writeText( link );
		return true;
	} catch {
		const shown = root?.querySelector< HTMLInputElement >( field );
		shown?.focus();
		shown?.select();
		return false;
	}
}

/**
 * AR failed on the device (D-912): its button hides, its line shows, the status region says the line once, in the
 * server's words, and `cbuild:ar` tells the page (D-911). The reason goes to the console, as the 3D view's does. Focus
 * that was in AR's block, on the button or in WebXR's overlay, both now hidden, goes to the canvas, the view the
 * button belongs to (the milestone 16 review, A3 and A11; D-1071).
 *
 * @param state The store's state.
 * @param mode  Quick Look or WebXR.
 * @param why   What failed, for the console.
 */
function unrealised(
	state: State,
	mode: 'quick-look' | 'webxr',
	why: unknown
): void {
	const block = root?.querySelector( '.cbuild-3d__ar' );
	const within =
		true === block?.contains( block.ownerDocument.activeElement );
	state.ar.failed = true;
	state.ar.ready = false;
	state.status = (
		root?.querySelector( '.cbuild-3d__ar-failed' )?.textContent ?? ''
	).trim();
	// eslint-disable-next-line no-console
	console.warn( `See it at real size failed (${ mode }).`, why );
	realised( state, 'failed', mode );
	if ( within ) {
		// Stryker disable next-line OptionalChaining: equivalent, as the focus was found in AR's block under root.
		root?.querySelector< HTMLElement >( '.cbuild-3d__canvas' )?.focus();
	}
}

/**
 * Close AR, giving its address and its listener back, and hide its button.
 *
 * @param state The store's state.
 */
function unreal( state: State ): void {
	quick?.close();
	quick = null;
	session?.close();
	session = null;
	threeBoard = null;
	state.ar.ready = false;
	state.ar.plain = false;
	state.ar.failed = false;
	state.ar.desk = false;
	state.ar.denied = false;
	state.ar.copied = '';
	state.ar.qr = '';
	state.ar.link = '';
	state.ar.said = '';
}

/**
 * Offer See it at real size once the 3D view is open (M16): where the kit offers it (D-910) and the device's own test
 * says Quick Look works (D-903), AR's chunk is loaded and the first USDZ made before the button shows, so its press
 * waits for nothing. Where it says WebXR, the chunk's WebXR half is given the server's overlay and the 3D view's
 * renderer, and the press asks for the session (D-906). A chunk that fails to load leaves no button and says so (D-908,
 * D-912).
 *
 * @param state  The store's state.
 * @param chunk  The 3D view's chunk.
 * @param ticket The opening this belongs to.
 */
async function real(
	state: State,
	chunk: typeof import( './three/index' ),
	ticket: number
): Promise< void > {
	// Stryker disable next-line OptionalChaining: equivalent, as rise() found the canvas under root in this same task.
	const anchor = root?.querySelector< HTMLAnchorElement >(
		'.cbuild-3d__ar-anchor'
	);
	if ( true !== state.view.three?.ar || ! anchor ) {
		return;
	}
	const route = await offered( window.navigator as never, anchor );
	if ( ticket !== opening ) {
		return;
	}
	// A desktop, where a mouse points, offers the build's link as a QR code for a phone (Zach's N1, D-1046); a phone
	// with no AR offers nothing.
	if ( null === route ) {
		state.ar.desk = window.matchMedia( '(pointer: fine)' ).matches;
		return;
	}
	const mode = 'webxr' === route ? 'webxr' : 'quick-look';
	// WebXR's overlay is the server's; a page a theme has changed without it offers no session.
	const overlay = root?.querySelector< HTMLElement >(
		'.cbuild-3d__ar-overlay'
	);
	if ( 'webxr' === route && ! overlay ) {
		return;
	}
	let loaded: typeof import( './three/ar/index' );
	try {
		loaded = await chunk.ar();
	} catch ( why ) {
		unrealised( state, mode, why );
		return;
	}
	if ( ticket !== opening ) {
		return;
	}
	const shown = renderer as Renderer & {
		board?: () => import( 'three' ).Object3D;
		lend?: () => () => void;
		gl?: unknown;
	};
	threeBoard = shown.board ?? null;
	const made = ( missing: string[] ): void => {
		// A model made after one failed is shown; a session the device refused stays refused until the view closes.
		if ( 'quick-look' === mode ) {
			state.ar.failed = false;
		}
		state.ar.ready = true;
		const graphic = scened( state.view )?.deck.texture.bottom;
		state.ar.plain =
			missing.includes( 'deck' ) &&
			true === chunk.source( graphic, window.location.href )?.foreign;
	};
	const failed = ( why: unknown ): void => unrealised( state, mode, why );
	const drawn = () => threeBoard?.() ?? null;
	if ( overlay && 'webxr' === route ) {
		session = loaded.webXr( {
			xr: ( window.navigator as unknown as { xr: XRSystem } ).xr,
			overlay,
			renderer: shown.gl as never,
			board: drawn,
			// Stryker disable next-line OptionalChaining,ArrowFunction: the 3D view's chunk always lends; a renderer without it, a test's, draws nothing to hold.
			lend: () => shown.lend?.() ?? ( () => undefined ),
			ready: made,
			opened: () => {
				realised( state, 'opened', mode );
				// The overlay the browser now shows takes the focus, on its first line, so nothing hidden holds it (S9-8).
				overlay
					.querySelector< HTMLElement >( '.cbuild-3d__ar-tip' )
					?.focus();
			},
			said: ( said ) => {
				state.ar.said = said ?? '';
			},
			failed,
			// The shopper declined the camera: the button stays, its line says to allow it, and the status says it once
			// (D-1072). No failure is told: the device can show the board.
			denied: () => {
				state.ar.denied = true;
				state.status = (
					root?.querySelector( '.cbuild-3d__ar-denied' )
						?.textContent ?? ''
				).trim();
			},
			permissions: window.navigator.permissions,
			ended: () => {
				// A session that failed has given the focus to the canvas already, its button hidden.
				if ( ! state.ar.failed ) {
					root?.querySelector< HTMLElement >(
						'.cbuild-3d__ar-button'
					)?.focus();
				}
			},
		} );
		return;
	}
	quick = loaded.quickLook( {
		anchor,
		board: drawn,
		offer: offering( state ),
		ready: made,
		failed,
		tapped,
	} );
}

/**
 * The scene the server measured for a view, where the kit offers 3D and a deck is picked.
 *
 * @param view The view.
 */
function scened( view: Shown ): Scene | null {
	return ( view as Shown & { scene?: Scene | null } ).scene ?? null;
}

/**
 * Close the 3D view, giving everything it holds back, and show the board.
 *
 * @param state The store's state.
 */
function flatten( state: State ): void {
	opening++;
	unreal( state );
	renderer.close();
	renderer = flat;
	state.three.open = false;
	state.three.loading = false;
	state.three.playing = false;
}

/**
 * Why the 3D view could not be shown, or stopped, as `cbuild:3d-failed` says it (F8, D-481): its script did not load,
 * the browser draws no WebGL 2, its context was lost, or anything else was thrown while it drew.
 */
export type Fall = 'load' | 'webgl' | 'lost' | 'error';

/**
 * The 3D view could not be shown, or stopped: the board comes back, the message shows under it, and the status
 * region says it once, in the server's words. The reason goes to the console and in `cbuild:3d-failed`, for a shop's
 * analytics (F8, D-481). Focus that was in the view, which is now hidden, goes to View in 3D on the next frame, not to
 * the page (F2, D-480).
 *
 * @param state  The store's state.
 * @param reason Why, as the event says it.
 * @param why    What failed, for the console.
 */
function fell( state: State, reason: Fall, why: unknown ): void {
	const view3d = root?.querySelector( '.cbuild-3d__stage' );
	const within =
		view3d?.contains( view3d.ownerDocument.activeElement ) ?? false;
	flatten( state );
	state.three.failed = true;
	const said = root?.querySelector( '.cbuild-3d__failed' );
	// An element's words are never null.
	state.status = ( said?.textContent ?? '' ).trim();
	// eslint-disable-next-line no-console
	console.warn( `The 3D view stopped (${ reason }).`, why );
	root?.dispatchEvent(
		new CustomEvent( 'cbuild:3d-failed', {
			bubbles: true,
			detail: { kit: state.view.kit, reason },
		} )
	);
	if ( within ) {
		window.requestAnimationFrame( () => {
			// Where the board opens in 3D there is no View in 3D: the picture takes it (D-690).
			(
				root?.querySelector< HTMLElement >( '.cbuild-3d__open' ) ??
				root?.querySelector< HTMLElement >( '.cbuild-picture' )
			)?.focus();
		} );
	}
}

/**
 * Whether the board opens in 3D, the kit's Board view the 3D view (1.5.0, #156, D-690).
 *
 * @param state The store's state.
 */
function solid( state: State ): boolean {
	return true === state.view.three?.first;
}

/**
 * Open the 3D view once the page is idle, where the board opens in 3D (D-690): after the page's first paint and its
 * script's own work, and within two seconds. It opens only while the view has a scene and is neither open, on its way
 * nor fallen back to the board, which stays where the view can't be shown.
 *
 * @param state The store's state.
 */
function soon( state: State ): void {
	const go = (): void => {
		if (
			null !== scened( state.view ) &&
			! ( state.three.open || state.three.loading || state.three.failed )
		) {
			void rise( state, false );
		}
	};
	if ( 'function' === typeof window.requestIdleCallback ) {
		window.requestIdleCallback( go, { timeout: 2000 } );
	} else {
		window.setTimeout( go, 1 );
	}
}

/**
 * Open the 3D view: its script, loaded now and not before, drawing the view's scene on the canvas the server
 * rendered. No WebGL 2, a lost context or anything thrown goes back to the board.
 *
 * @param state The store's state.
 * @param asked Whether View in 3D was pressed, not the view opening itself where the board opens in 3D (D-690).
 */
async function rise( state: State, asked = true ): Promise< void > {
	const canvas =
		root?.querySelector< HTMLCanvasElement >( '.cbuild-3d__canvas' );
	if ( ! canvas ) {
		return;
	}
	const ticket = ++opening;
	state.three.loading = true;
	state.three.failed = false;
	let chunk: typeof import( './three/index' );
	try {
		chunk = await import(
			/* webpackChunkName: "builder/three" */ './three/index'
		);
	} catch ( error ) {
		fell( state, 'load', error );
		return;
	}
	tricks = chunk.tricks;
	if ( ticket !== opening ) {
		return;
	}
	state.three.open = true;
	try {
		renderer = chunk.open( {
			canvas,
			reduced: () => calm( root ),
			opens: state.view.three?.opens ?? 'reset',
			changed: () => {
				quick?.changed();
				session?.changed();
			},
			failed: ( why ) =>
				fell(
					state,
					why instanceof Event && 'webglcontextlost' === why.type
						? 'lost'
						: 'error',
					why
				),
		} );
	} catch ( error ) {
		fell( state, 'webgl', error );
		return;
	}
	try {
		renderer.show(
			scened( state.view ),
			true === state.view.picture?.turned
		);
	} catch ( error ) {
		fell( state, 'error', error );
		return;
	}
	state.three.loading = false;
	void real( state, chunk, ticket );
	// The stage stops sticking as the view opens and grows by the view's height, above the cards: on a phone the
	// browser's scroll anchoring then kept the cards where they were and left the canvas above the screen (M14's
	// walkthrough, D-523). Once the open view is laid out, its canvas comes on to the screen by the least scroll, its
	// top first where it is above, and nothing moves where it is already shown. A view that opens itself, in the
	// picture's own place, scrolls nothing (D-690).
	window.requestAnimationFrame( () => {
		if ( asked && ticket === opening ) {
			canvas.scrollIntoView( { block: 'nearest' } );
		}
	} );
}

/**
 * Forget the navigator: for tests, which give each its own page.
 */
export function reset(): void {
	navigator = undefined;
	rooted( null );
	release();
	top = undefined;
	boards.clear();
	renderer.close();
	renderer = flat;
	quick?.close();
	quick = null;
	session?.close();
	session = null;
	threeBoard = null;
	tricks = {};
	opening = 0;
	pressed = Number.NEGATIVE_INFINITY;
	picking = false;
	narrowing = undefined;
	swapping = undefined;
	window.clearTimeout( resting );
}

/**
 * A form's fields as text, the button pressed among them.
 *
 * @param form      The form.
 * @param submitter The button pressed, if any.
 */
function fields(
	form: HTMLFormElement,
	submitter?: HTMLElement | null
): Array< [ string, string ] > {
	return [ ...new FormData( form, submitter ?? null ) ].filter(
		( field ): field is [ string, string ] => typeof field[ 1 ] === 'string'
	);
}

/**
 * How long search waits after the last key, in milliseconds.
 */
const SEARCH_WAIT = 150;

/**
 * The search waiting to be sent.
 */
let typing: number | undefined;

/**
 * Lists the step again as its shelf's fields now ask: its search, chips and sort, on the step it is on. The
 * address is replaced, not pushed, so Back leaves the step rather than undoing each chip.
 *
 * @param form The step's form.
 */
function narrowed( form: HTMLFormElement ): void {
	narrowing = true;
	nav( state ).go( {
		fields: [ ...fields( form ), [ 'cbuild[step]', state.view.step.slot ] ],
		history: 'replace',
		fallback: () => send( form ),
	} );
}

/**
 * Send a form as the browser would without JavaScript, the button pressed among its fields.
 *
 * @param form      The form.
 * @param submitter The button pressed, if any.
 */
function send( form: HTMLFormElement, submitter?: HTMLElement | null ): void {
	browser.submit( form, submitter ?? null );
}

/**
 * The top of what the bar covers: its own top, or the top of what it says over itself while it says something, what
 * a press of the dimmed Next says (#100) and the limit's line (D-383), as `size()` counts them for the page's scroll
 * padding (D-388). Empty or hidden, each has no height.
 *
 * @param bar The bar.
 */
function covers( bar: HTMLElement ): number {
	let at = bar.getBoundingClientRect().top;
	for ( const line of bar.querySelectorAll(
		'.cbuild-bar__missing, .cbuild__limited'
	) ) {
		const said = line.getBoundingClientRect();
		if ( said.height > 0 ) {
			at = Math.min( at, said.top );
		}
	}
	return at;
}

/**
 * Keep a focused control clear of the phone bar at the foot and the stage that sticks on top: the builder's focusin.
 *
 * @param event The focus that came in.
 */
function reveal( event: FocusEvent ): void {
	clear( event.target );
}

/**
 * Bring a control clear of the bar and the stage where either covers it: the one focus comes to, or the one that keeps
 * it while the bar grows or says something over itself (D-383).
 *
 * @param target The control.
 */
function clear( target: EventTarget | null ): void {
	if ( ! ( target instanceof HTMLElement ) || ! root?.contains( target ) ) {
		return;
	}
	const bar = root.querySelector< HTMLElement >( '.cbuild-bar' );
	const shown = root.querySelector< HTMLElement >( '.cbuild__stage' );
	const place = target.getBoundingClientRect();
	// A browser that scrolls a focused control only when it leaves the screen (Firefox, WebKit) leaves it under
	// the bar at the foot, or the stage that sticks on top; scrolling it into view honours the page's scroll
	// padding, which clears both (D-160; the auditor's M10 review, 1).
	const under =
		!! bar &&
		0 !== bar.getClientRects().length &&
		! bar.contains( target ) &&
		place.bottom > covers( bar );
	const behind =
		!! shown &&
		! shown.contains( target ) &&
		'sticky' === window.getComputedStyle( shown ).position &&
		place.top < shown.getBoundingClientRect().bottom;
	if ( under || behind ) {
		target.scrollIntoView( { block: 'nearest' } );
	}
}

const { state } = store(
	NAME,
	{
		state: {
			pending: false,
			drawing: false,
			status: '',
			added: false,
			canCopy: false,
			canTurn: false,
			live: false,
			turning: false,
			limited: '',
			folded: false,
			three: {
				open: false,
				loading: false,
				failed: false,
				playing: false,
			},
			ar: {
				ready: false,
				plain: false,
				failed: false,
				desk: false,
				denied: false,
				copied: '',
				qr: '',
				link: '',
				said: '',
			},
			missing: '',
			get arShown(): boolean {
				return (
					( state.ar.ready || state.ar.desk ) &&
					! state.ar.failed &&
					true !== state.view.three?.veiled
				);
			},
			get arPointing(): boolean {
				return 'floor' === state.ar.said;
			},
			get arPlaced(): boolean {
				return 'placed' === state.ar.said;
			},
			get turns(): boolean {
				// Where the board opens in 3D the turn shows only once the view has fallen back to the board (D-690).
				return (
					state.canTurn &&
					! state.three.open &&
					( state.three.failed || ! solid( state ) )
				);
			},
			get dimmed(): boolean {
				return state.live && false === state.view.bar?.next.ready;
			},
			shut: [] as string[],
			opened: '',
			get past(): boolean {
				const { group, chip } = getContext< Chipped >();
				return (
					true === group?.more?.shown &&
					! opened() &&
					state.shut.includes( chip?.value ?? '' )
				);
			},
			get rests(): boolean {
				return (
					state.live &&
					true === getContext< Chipped >().group?.more?.shown
				);
			},
			get idle(): boolean {
				return 0 === state.shut.length;
			},
			laid: '',
			get laying(): boolean {
				const { group } = getContext< Chipped >();
				return (
					true === group?.more?.shown &&
					! opened() &&
					marked( group ) !== state.laid
				);
			},
			get open(): boolean {
				return opened();
			},
			get rest(): string {
				const more = getContext< Chipped >().group?.more;
				return opened()
					? ( more?.fewer ?? '' )
					: ( more?.texts?.[ Math.max( state.shut.length, 1 ) - 1 ] ??
							'' );
			},
		} as State,
		callbacks: {
			/**
			 * Lay out the brand chips in one row (#98), once hydrated, again when a view changes a chip, what it
			 * counts or what is chosen, and again when the row's size changes.
			 */
			row(): void {
				const { group } = getContext< Chipped >();
				const options = getElement().ref;
				if ( true !== group?.more?.shown || ! options ) {
					return;
				}
				// Read here, so a view that changes the chips runs this again.
				const marks = marked( group );
				if ( 'function' === typeof window.ResizeObserver ) {
					let watcher = rowWatchers.get( options );
					if ( ! watcher ) {
						watcher = new window.ResizeObserver( () =>
							lay( options )
						);
						rowWatchers.set( options, watcher );
						watcher.observe( options );
					}
					// Each chip as well, as when a web font arrives after the first measure; a view may bring new
					// chips, and observing one twice does nothing.
					for ( const chip of options.querySelectorAll(
						'.cbuild-chips__chip'
					) ) {
						watcher.observe( chip );
					}
				}
				if ( marks !== laid.get( options ) ) {
					laid.set( options, marks );
					lay( options );
				}
			},
			/**
			 * Draw each view's scene in the 3D view, once it is open, on its step's side (1.4.0, #139): a part changed
			 * swaps that part alone. The board's renderer has nothing to draw.
			 */
			scene(): void {
				// A view with no scene, a deck sold out or a step back to before one, closes the view: the board is
				// shown again, and View in 3D, hidden with the scene, is not left pressed (F6, D-482).
				// Closing a view already closed gives back nothing, as there is nothing to give.
				const shown = scened( state.view );
				if ( null === shown ) {
					flatten( state );
					return;
				}
				// Where the board opens in 3D, a view with a scene opens it once the page is idle (D-690).
				if ( solid( state ) ) {
					soon( state );
				}
				renderer.show( shown, true === state.view.picture?.turned );
				// A new view may bring a new total, a build now ready for the cart, or another link (D-1044).
				quick?.offer( offering( state ) );
			},
			/**
			 * Say on the builder whether an answer is awaited: its root is no region, so no directive binds it (D-296).
			 */
			busy(): void {
				const busy = String( state.pending );
				getElement()
					.ref?.closest( '.cbuild' )
					?.setAttribute( 'aria-busy', busy );
			},
			/**
			 * Mark the builder ready: run by the bar, its last region, so every piece has been hydrated before it
			 * (D-296). A press before then goes as the page would send it without the script.
			 */
			ready(): void {
				const builder = getElement().ref?.closest( '.cbuild' );
				if ( builder ) {
					builder.setAttribute( 'data-ready', '' );
					scrollReady( builder );
				}
				rendered( builder ?? null, state.view );
			},
			init(): void {
				// The builder's pieces are regions of their own, each hydrated in its own task (D-296), so the root
				// is the builder around the one this runs in.
				rooted(
					getElement().ref?.closest< HTMLElement >( '.cbuild' ) ??
						null
				);
				state.canCopy =
					'function' === typeof window.navigator.clipboard?.writeText;
				// The button turns the board in the page; without the script the step's own side is shown.
				state.canTurn = true;
				state.live = true;
				// On a phone the cards come first, and the filters wait behind their button (spec: Phone).
				state.folded = true;
				if ( root ) {
					fit( root );
					measure( root );
					root.addEventListener( 'focusin', reveal );
					root.addEventListener( 'pointerdown', press );
					root.addEventListener( 'mousedown', steadyPress );
					root.ownerDocument.addEventListener( 'pointerup', release );
					root.ownerDocument.addEventListener(
						'pointercancel',
						release
					);
				}
			},
		},
		actions: {
			submit: withSyncEvent( ( event: SubmitEvent ): void => {
				const form = getElement().ref;
				if ( leaving || ! ( form instanceof HTMLFormElement ) ) {
					return;
				}
				event.preventDefault();
				// The step's Next pressed before the step has a pick says what is missing beside it, and sends nothing:
				// the error summary the server would answer with is for a page with no script (#100).
				if (
					event.submitter?.hasAttribute( 'aria-disabled' ) &&
					state.dimmed
				) {
					// Dimmed, the view has its bar; a bar from before 1.1.0 says nothing of what is missing.
					const missing =
						(
							state.view.bar as NonNullable<
								typeof state.view.bar
							>
						 ).next.missing ?? '';
					state.missing = missing;
					// Heard once, in the builder's one status region; the words beside Next are its description. A second
					// press would set the words the region already holds, which a polite region does not say again: it is
					// emptied, and the words come back on the next frame unless something else has spoken.
					if ( state.status !== missing ) {
						state.status = missing;
						return;
					}
					state.status = '';
					window.requestAnimationFrame( () => {
						if ( '' === state.status ) {
							state.status = missing;
						}
					} );
					return;
				}
				// A search still waiting from the keys typed would go out after this and undo it, as Clear search was.
				// The form carries the box as it is, so nothing typed is lost.
				window.clearTimeout( typing );
				narrowing = false;
				// The width pressed folds behind its line, which takes focus from it as an answer's fold does.
				const fold = folding( state.view, event.submitter );
				if ( fold ) {
					steady( fold );
				}
				// Next leaves the step, so nothing on it is held in place: the page's own scroll anchoring has the say.
				onward( state.view, event.submitter )?.();
				const move: Move = {
					fields: fields( form, event.submitter ),
					history: 'push',
					fallback: () => send( form, event.submitter ),
				};
				if ( form.classList.contains( 'cbuild-guide__form' ) ) {
					move.press = 'show';
				}
				nav( state ).go( move );
			} ),
			narrow( event: Event ): void {
				const control = event.target;
				if (
					! (
						control instanceof HTMLInputElement ||
						control instanceof HTMLSelectElement
					) ||
					null === control.form
				) {
					return;
				}
				narrowed( control.form );
			},
			search( event: Event ): void {
				const input = event.target;
				if (
					! ( input instanceof HTMLInputElement ) ||
					null === input.form
				) {
					return;
				}
				const form = input.form;
				window.clearTimeout( typing );
				nav( state ).drop();
				// 150 ms after the last key (SPEC-CONFIGURATOR, Search); the navigator drops an answer a later one overtakes.
				typing = window.setTimeout(
					() => narrowed( form ),
					SEARCH_WAIT
				);
			},
			/**
			 * A pointer on a deck's card: resting on it, its board's image is fetched after INTENT; pressing it, at
			 * once, and the pick it makes is asked at once (D-308).
			 *
			 * @param event The pointer's event.
			 */
			point( event: PointerEvent ): void {
				window.clearTimeout( resting );
				const preload = pointedAt();
				if ( 'pointerdown' === event.type ) {
					pressed = performance.now();
					fetchBoard( preload );
					return;
				}
				resting = window.setTimeout(
					() => fetchBoard( preload ),
					INTENT
				);
			},
			/**
			 * The pointer has left the card before INTENT: nothing is fetched.
			 */
			leave(): void {
				window.clearTimeout( resting );
			},
			pick( event: Event ): void {
				const input = event.target;
				if (
					! ( input instanceof HTMLInputElement ) ||
					'radio' !== input.type ||
					null === input.form
				) {
					return;
				}
				cut();
				narrowing = false;
				chosen( state.view, input.value );
				foretell( state.view, input.value );
				// The stylesheet settles the card picked under this mark alone, never as a page or a step is drawn. The
				// phone's stage does not stick at this mark: it starts to stick at the answer (D-303, D-356).
				root?.setAttribute( 'data-picked', '' );
				swap( state.view, input.value );
				state.missing = '';
				root?.dispatchEvent(
					new CustomEvent( 'cbuild:pick', {
						bubbles: true,
						detail: {
							kit: state.view.kit,
							slot: state.view.step.slot,
							part: Number( input.value ),
						},
					} )
				);
				picking = true;
				// A press, a tap or a click is one pick, asked at once; the arrows wait for the last (D-308).
				const byPress = performance.now() - pressed < PRESSED;
				pressed = Number.NEGATIVE_INFINITY;
				nav( state ).pick(
					{
						fields: [
							...fields( input.form ),
							[ 'cbuild[step]', state.view.step.slot ],
						],
						history: 'replace',
						// The radio stays picked, and the form's Next sends it.
						fallback: () => undefined,
					},
					byPress
				);
			},
			add: withSyncEvent(
				async ( event: SubmitEvent ): Promise< void > => {
					const form = getElement().ref;
					if ( leaving || ! ( form instanceof HTMLFormElement ) ) {
						return;
					}
					event.preventDefault();
					if ( adding ) {
						return;
					}
					adding = true;
					state.status = '';
					const sent = fields( form, event.submitter );
					const config = getConfig( NAME ) as Partial< Config >;
					state.pending = true;
					const added = await add(
						{
							cart: String( config.cart ?? '' ),
							fetch: ( input, init ) =>
								window.fetch( input, init ),
						},
						sent
					);
					state.pending = false;
					adding = false;
					if ( ! added ) {
						send( form, event.submitter );
						return;
					}
					const item = body( sent );
					// The Mini-Cart listens on the document, as for any product added (D-155).
					form.ownerDocument.body.dispatchEvent(
						new CustomEvent( 'wc-blocks_added_to_cart', {
							bubbles: true,
							cancelable: true,
						} )
					);
					root?.dispatchEvent(
						new CustomEvent( 'cbuild:added', {
							bubbles: true,
							detail: {
								kit: item.id,
								picks: item.cbuild.picks,
								assembly: item.cbuild.assembly ?? false,
							},
						} )
					);
					state.added = true;
					told( state, form.ownerDocument );
					carted(
						board( true === state.view.picture?.turned ),
						calm( root )
					);
				}
			),
			/**
			 * Open or fold the phone's filters behind their button.
			 */
			filters(): void {
				state.folded = ! state.folded;
			},
			/**
			 * Open the brand chips past the row in place, with focus on the first of them, or fold them again (#98).
			 */
			more(): void {
				if ( opened() ) {
					state.opened = '';
					return;
				}
				const shown = getElement()
					.ref?.closest( '.cbuild-chips__options' )
					?.querySelector< HTMLElement >(
						'.cbuild-chips__chip--past .cbuild-chips__control'
					);
				state.opened = state.view.step.slot;
				// The chip shows once the Interactivity API has rendered the open row, before the next frame.
				window.requestAnimationFrame( () => shown?.focus() );
			},
			/**
			 * Show the underside: its button by the board, pressed while it is shown (F28, #128).
			 */
			under(): void {
				turnTo( false );
			},
			/**
			 * Show the top: its button by the board, pressed while it is shown (F28, #128).
			 */
			over(): void {
				turnTo( true );
			},
			/**
			 * View in 3D (1.4.0, #139): open the 3D view, or close it and show the board again. A press while its
			 * script is on its way closes it as well. Focus stays on the button, which keeps its name and says it is
			 * pressed: a mouse press in Safari gives a button no focus, and the view drawn above moves it down the
			 * page (the walkthrough of M15, finding 17; D-774).
			 */
			async three(): Promise< void > {
				const button = getElement().ref as HTMLElement | null;
				if ( state.three.open || state.three.loading ) {
					flatten( state );
				} else {
					await rise( state );
				}
				button?.focus();
			},
			/**
			 * One of the 3D view's camera buttons: the button's value names where it sends the camera.
			 */
			look(): void {
				const where = placeOf(
					( getElement().ref as HTMLButtonElement | null )?.value
				);
				if ( where ) {
					renderer.look( where );
				}
			},
			/**
			 * One of the 3D view's turn and zoom buttons (F49, D-589): the button's value names the camera's step.
			 */
			nudge(): void {
				const which = nudgeOf(
					( getElement().ref as HTMLButtonElement | null )?.value
				);
				if ( which ) {
					renderer.nudge( which );
				}
			},
			/**
			 * One of the 3D view's trick buttons (1.4.0, #139): the button's value names the trick. While one plays
			 * the buttons say they are disabled, and a press does nothing; with reduced motion the view plays none.
			 */
			async trick(): Promise< void > {
				const name = trickOf(
					( getElement().ref as HTMLButtonElement | null )?.value
				);
				const played = name ? tricks[ name ] : undefined;
				if ( ! played || ! state.three.open || state.three.playing ) {
					return;
				}
				const playing = renderer;
				state.three.playing = true;
				await playing.play( played );
				// Closed meanwhile, the view has freed its buttons already.
				if ( playing === renderer ) {
					state.three.playing = false;
				}
			},
			/**
			 * See it at real size (1.6.0, M16): asks for WebXR's session, or opens what is ready in Quick Look, inside the
			 * press, so the browser counts it the shopper's own (D-902, D-906); on a desktop, opens the QR code (D-1046).
			 */
			async ar(): Promise< void > {
				// WebXR's session is asked for first, before anything is awaited (D-906).
				if ( session ) {
					state.ar.denied = false;
					session.press();
					return;
				}
				if ( state.ar.desk ) {
					await coded( state );
					return;
				}
				if ( quick?.press() ) {
					realised( state, 'opened' );
				}
			},
			/**
			 * WebXR's overlay: Turn left and Turn right turn the placed board by a step, and Exit ends the session
			 * (D-907).
			 */
			arTurnLeft(): void {
				session?.turn( 1 );
			},
			arTurnRight(): void {
				session?.turn( -1 );
			},
			arExit(): void {
				session?.exit();
			},
			/**
			 * The QR dialog's Copy link: the link it carries, or, where the browser refuses, the link selected in its
			 * field for the shopper to copy (D-1046).
			 */
			async arCopy(): Promise< void > {
				// Said in the dialog's own status: showModal() makes the builder's, outside it, inert (D-1073).
				if ( await copied( state.ar.link, '.cbuild-3d__qr-link' ) ) {
					state.ar.copied = state.view.review.copied;
				}
			},
			/**
			 * The screen changed: fit the phone bar into the theme again (D-163).
			 */
			fit(): void {
				if ( root ) {
					fit( root );
					size( root );
				}
			},
			reveal( event: FocusEvent ): void {
				reveal( event );
			},
			async copy(): Promise< void > {
				if (
					await copied(
						state.view.review.link,
						'.cbuild-share__link'
					)
				) {
					state.status = state.view.review.copied;
				}
			},
			follow: withSyncEvent( ( event: MouseEvent ): void => {
				const link = getElement().ref;
				if (
					! ( link instanceof HTMLAnchorElement ) ||
					0 !== event.button ||
					event.metaKey ||
					event.ctrlKey ||
					event.shiftKey ||
					event.altKey
				) {
					return;
				}
				const url = new URL( link.href );
				if ( url.origin !== window.location.origin ) {
					return;
				}
				event.preventDefault();
				narrowing = false;
				// A smart swap or its Undo, for where focus goes after it (#135, D-397).
				swapPress.pressed =
					link.classList.contains( 'cbuild-swap' ) ||
					link.classList.contains( 'cbuild-swapped__undo' );
				swapPress.undo = link.classList.contains(
					'cbuild-swapped__undo'
				);
				if ( link.classList.contains( 'cbuild-swap' ) ) {
					swapPress.from = link.id;
				}
				nav( state ).go( {
					fields: [ ...url.searchParams ],
					history: 'push',
					fallback: () => browser.assign( url.href ),
					...( link.classList.contains( 'cbuild-guide__skip' )
						? { press: 'skip' as const }
						: {} ),
				} );
			} ),
			back(): void {
				narrowing = false;
				nav( state ).go( {
					fields: [
						...new URLSearchParams( window.location.search ),
					],
					fallback: () => browser.reload(),
				} );
			},
		},
	},
	{ lock: true }
);
