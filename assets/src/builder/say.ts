/**
 * Says a view to the shopper once it is shown: focus, the page's title and the status region after a step or a pick,
 * and an add once, whether the notice or a cart drawer takes focus (spec: Keyboard and screen readers).
 */
import { type Config, type Shown, type State } from './shape';
import { type Move } from './navigate';
import { root } from './root';

/**
 * The control of the last smart swap pressed, by its ID (#135, D-397): after its Undo, focus goes back to it.
 */
// Stryker disable next-line StringLiteral: set by a swap's press, and read only after an Undo's, which follows one.
let swappedFrom = '';

/**
 * Forget the control a smart swap was pressed on: for a test, which gives each its own page (TEST-3, D-2023).
 */
export function forgetSwapped(): void {
	// Stryker disable next-line StringLiteral: any name no control has is forgotten alike; focus goes to the heading.
	swappedFrom = '';
}

/**
 * What the shopper reads first after a step changes, by the template's classes.
 *
 * @param view The view now shown.
 */
function first( view: Shown ): string {
	if ( view.errors.shown ) {
		return '.cbuild-errors';
	}
	if ( view.isChanges ) {
		return '.cbuild-changes__heading';
	}
	// The deck step's artwork state: its one task is the editor on the stage, a phone's first block (#375, D-3881).
	return view.step.artwork ? EDITOR : '.cbuild__heading';
}

/** The editor on the stage, by its block's class, which only its section carries: the server writes its anchor once (FRT-301). */
const EDITOR = '.cbuild-graphic';

/**
 * Focus what the template's selector finds once the page shows the new view, as the Interactivity API renders it
 * before the next frame. The editor is brought to the top first and focused unscrolled: focus alone left the scroll
 * to the browser, and WebKit, finding it partly on the screen, did not move it; it then grew above the cards, and the
 * browser's scroll anchoring kept the card in place, the editor pushed off the top (CI run 51006983417; D-4058).
 *
 * @param target The selector.
 */
function focusOn( target: string ): void {
	window.requestAnimationFrame( () => {
		const found = root?.querySelector< HTMLElement >( target );
		if ( EDITOR !== target ) {
			found?.focus();
			return;
		}
		found?.scrollIntoView( { block: 'start' } );
		found?.focus( { preventScroll: true } );
	} );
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
 * @param guided  The press that made the move, the move's own, so a later answer never takes it (D-479): Help me
 *                choose's Show builds, whose builds focus goes to by their heading, or Skip, which shuts the questions
 *                and takes focus to the step's heading, as the page that answers without the script has them (F35,
 *                D-516); or a smart swap or its Undo (#135, D-397).
 */
export function say(
	state: State,
	view: Shown,
	history: Move[ 'history' ],
	config: Partial< Config >,
	before: Shown,
	guided: Move[ 'press' ]
): void {
	if ( guided instanceof Object ) {
		swappedFrom = guided.swap;
	}
	// A view that begins the artwork state: the cards a pick or the upload's link was pressed on give way to the editor
	// (#375, D-3881). A step change focuses the same below.
	if ( view.step.artwork && ! before.step.artwork ) {
		focusOn( first( view ) );
	}
	if ( 'replace' === history ) {
		state.status = view.status;
		return;
	}
	const stays =
		! view.isChanges &&
		! before.isChanges &&
		! view.errors.shown &&
		view.step.slot === before.step.slot;
	if ( 'show' === guided || 'skip' === guided ) {
		guide( state, view, guided );
		return;
	}
	if ( stays && undefined !== guided ) {
		swap( state, view, 'undo' === guided );
		return;
	}
	if ( stays ) {
		stay( state, view, before );
		return;
	}
	// The change panel says how many parts changed; a step is read from its heading, so the region says nothing.
	state.status = view.isChanges ? view.status : '';
	const around = config.title ?? { before: '', after: '' };
	document.title = around.before + view.title + around.after;
	focusOn( first( view ) );
}

/**
 * Says a view Help me choose's press brought (F35, D-516): focus goes to the builds by their heading after Show builds,
 * or to the step's heading after Skip, which shuts the questions.
 *
 * @param state  The store's state.
 * @param view   The view now shown.
 * @param guided The press.
 */
function guide( state: State, view: Shown, guided: 'show' | 'skip' ): void {
	// The heading is read as focus comes to it; the region would say the build and its total over it.
	state.status = '';
	if ( 'skip' === guided ) {
		root?.querySelector( '.cbuild-guide__ask' )?.removeAttribute( 'open' );
	}
	focusOn(
		'show' === guided && true === view.guide?.asked && ! view.errors.shown
			? '.cbuild-guide__heading'
			: first( view )
	);
}

/**
 * Says a swap, which stays on the step, and the control pressed may be gone: focus goes to the notice, which says the
 * swap and holds Undo, and after Undo back to the control that made it (#135, D-397). The region says the build and
 * total.
 *
 * @param state The store's state.
 * @param view  The view now shown.
 * @param undo  Whether the press was the swap's Undo.
 */
function swap( state: State, view: Shown, undo: boolean ): void {
	state.status = view.status;
	const undone = undo && ! view.swapped.shown;
	window.requestAnimationFrame( () => {
		const control = undone
			? root?.querySelector< HTMLElement >(
					`[id="${ CSS.escape( swappedFrom ) }"]`
				)
			: null;
		( view.swapped.shown
			? root?.querySelector< HTMLElement >( '.cbuild-swapped' )
			: ( control ?? root?.querySelector< HTMLElement >( first( view ) ) )
		)?.focus();
	} );
}

/**
 * Says a move that stays on the step: the total, with focus left on the control used; after Show more, how many it
 * added, with focus on the first new card.
 *
 * @param state  The store's state.
 * @param view   The view now shown.
 * @param before The view it takes the place of.
 */
function stay( state: State, view: Shown, before: Shown ): void {
	const was = before.step.options ?? [];
	// A view with no list lists no more than the one before.
	const now = view.step.options ?? was;
	const shown = was.length;
	// Show more keeps the list and adds to it. A width, a chip or a search that lists more is no Show more: focus stays
	// on the control used. Each card asked for is in the longer list.
	const more =
		shown > 0 &&
		now.length > shown &&
		// Stryker disable next-line OptionalChaining: now is the longer list, so it has a card at each of was's places.
		was.every( ( option, at ) => option.id === now[ at ]?.id );
	// After Show more the region says how many it added, and the card focus goes to is read with it.
	state.status = more ? ( view.step.more?.added ?? '' ) : view.status;
	if ( more ) {
		focusOn( `.cbuild-cards > li:nth-child(${ shown + 1 }) input` );
	}
	// The width guide's link, followed, gives way to the guide open, which takes focus at its summary (D-4000). Read
	// before the view is drawn, while the link still has it.
	const ask = root?.querySelector( '.cbuild-width__ask a' );
	if ( ask && ask === ask.ownerDocument.activeElement ) {
		focusOn( '.cbuild-width__guide > summary' );
	}
	// Choose a different deck ends the artwork state, its link gone with it: focus goes to the picked deck's card in the
	// cards it brings back (the M23 walkthrough's W6, D-4034).
	if ( before.step.artwork && ! view.step.artwork ) {
		focusOn( '.cbuild-card__control:checked' );
	}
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
function elsewhere( focused: Element | null ): boolean {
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
export function told( state: State, page: Document ): void {
	const announce = (): void => {
		state.status = state.view.review.added;
	};
	window.requestAnimationFrame( () => {
		if ( elsewhere( page.activeElement ) ) {
			announce();
			return;
		}
		root?.querySelector< HTMLElement >( '.cbuild-review__added' )?.focus();
		// Watched until a drawer takes focus or the add has settled, whichever comes first.
		const watching = new AbortController();
		page.addEventListener(
			'focusin',
			( event: FocusEvent ): void => {
				if ( elsewhere( event.target as Element | null ) ) {
					watching.abort();
					announce();
				}
			},
			{ signal: watching.signal }
		);
		window.setTimeout( () => watching.abort(), SETTLE );
	} );
}
