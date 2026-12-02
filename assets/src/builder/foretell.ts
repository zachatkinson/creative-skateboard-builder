/**
 * Makes at a press what its answer will show, so the late answer moves nothing (F20, #118; D-356): the pick marked, the
 * lines the answer takes gone, a width's question folded, Next's step begun and the deck's board drawn.
 */
import { type Preload, fetchBoard } from './board-image';

import { type Shown } from './shape';
import { board, root } from './root';
import { build, calm, outline } from './motion';

/**
 * Mark a pick in the store at once: the step's cards bind their radios' checked to it, so a card drawn again while the
 * route is asked would otherwise put the pick back as it was until the answer came (#47). The answer then says the
 * same, or what the server found instead.
 *
 * @param view  The view shown.
 * @param value The radio's value: a part's ID, a size's (which is a part's ID too), or "0" for leaving the slot empty.
 */
export function chosen( view: Shown, value: string ): void {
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
export function foretell( view: Shown, value: string ): void {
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
export function folding(
	view: Shown,
	button: HTMLElement | null | undefined
): ( () => void ) | null {
	const known = view as Widthed;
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
		// A press the rate limit or the store's limit stops asks the question again, with the width it pressed (D-364).
		unfold = refolding( known, width, button );
		fold( known, width, pressed );
	};
}

/** The width question as the view gives it. */
interface Width {
	name?: string;
	asking?: boolean;
	chosen?: string;
	options: {
		value: string;
		text: string;
		pressed: string;
	}[];
}

/** What a width's press reads and changes of the view. */
interface Widthed {
	guide?: { shown?: boolean; asked?: boolean };
	swapped?: { shown?: boolean };
	step: {
		hasLead?: boolean;
		more?: { count?: string };
		shelf?: { width?: Width };
	};
}

/**
 * What asks the width question again as it was before its press, with focus on the width pressed.
 *
 * @param known  The view shown.
 * @param width  Its width question.
 * @param button The button pressed.
 */
function refolding(
	known: Widthed,
	width: Width,
	button: HTMLElement
): () => void {
	const said = width.chosen ?? '';
	const was = width.options.map( ( option ) => option.pressed );
	const { step, guide, swapped: notice } = known;
	const more = step.more;
	const counted = more?.count ?? '';
	const led = true === step.hasLead;
	const guided = true === guide?.shown;
	const noticed = true === notice?.shown;
	return () => {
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
}

/**
 * Fold the width question to the line that says the width pressed, as its answer will.
 *
 * @param known   The view shown.
 * @param width   Its width question.
 * @param pressed The width pressed.
 */
function fold(
	known: Widthed,
	width: Width,
	pressed: Width[ 'options' ][ number ]
): void {
	const { step, guide, swapped: notice } = known;
	width.asking = false;
	width.chosen = pressed.text;
	for ( const option of width.options ) {
		option.pressed = option === pressed ? 'true' : 'false';
	}
	root?.setAttribute( 'data-folded', '' );
	pressFolded = true;
	// The step's lead and the guided start go with a width, as the answer will take them (D-360, D-404): gone at the
	// press, within the 500 ms CLS leaves out, they leave the late answer nothing to move up (F30, D-405). Builds the
	// guide was asked for stay, as the answer keeps them.
	step.hasLead = false;
	if ( guide && true !== guide.asked ) {
		guide.shown = false;
	}
	// A smart swap's notice lasts until the next move, which this is, so the answer takes it too (#135, D-397).
	if ( notice ) {
		notice.shown = false;
	}
	// "Showing 0 of 0" until the answer lists the decks: a line the cards would push down.
	if ( step.more ) {
		step.more.count = '';
	}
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
export function onward(
	view: Shown,
	button: HTMLElement | null | undefined
): ( () => void ) | null {
	const step = ( view as Onward ).step;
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
		unfold = backward( step, width, ahead );
		if ( width ) {
			width.shown = false;
			if ( step.more ) {
				step.more.count = '';
			}
		}
		if ( ahead ) {
			ahead.shown = true;
			ahead.url = ahead.ahead.url;
			ahead.label = ahead.ahead.label;
		}
	};
}

/** What Next's press reads and changes of the view's step. */
interface Onward {
	step: {
		slot?: string;
		stepName?: string;
		next?: { value?: string };
		more?: { count?: string };
		shelf?: { width?: { shown?: boolean } };
	};
}

/**
 * What leaves the step as it was before Next's press, where the rate limit or the store's limit stops it (D-364).
 *
 * @param step  The view's step.
 * @param width The width line Next's press hides, if it does.
 * @param ahead The bar's Back Next's press brings, if it does.
 */
function backward(
	step: Onward[ 'step' ],
	width: { shown?: boolean } | null,
	ahead: NonNullable< Shown[ 'bar' ] >[ 'back' ] | null
): () => void {
	const more = step.more;
	const counted = more?.count ?? '';
	const was = ahead
		? { back: ahead, url: ahead.url, label: ahead.label }
		: null;
	return () => {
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
 * A view is shown: a deck drawn at its press is the view's to confirm or put back from now (D-357), and a width's fold
 * is the view's.
 */
export function answered(): void {
	swapping = undefined;
	unfold = undefined;
}

/**
 * The route's limit stopped a press: undo the width's fold made at it, if any.
 */
export function unfolded(): void {
	unfold?.();
	unfold = undefined;
}

/**
 * Whether the view now shown answers a width folded at its press, which the shopper may have opened since; read once.
 */
export function foldedAtPress(): boolean {
	const kept = pressFolded;
	pressFolded = false;
	return kept;
}

/**
 * Forget the deck drawn at a press: for tests, which give each its own page.
 */
export function resetForetell(): void {
	swapping = undefined;
}
