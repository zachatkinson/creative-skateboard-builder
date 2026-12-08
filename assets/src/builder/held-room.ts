/**
 * The room a pick's answer may need, kept from the press until the shopper's next press (#228, D-2213). On a real host
 * the answer comes after the 500 ms CLS leaves out after a press (D-406), and what it brings that the store can't
 * foretell moved the page: the picked card's smart swaps (#135, D-397), and the next step where the answer moves the
 * builder on, as No risers does. web.dev: "reserving the space for them in the initial layout", with "the most likely
 * size" where the content has none fixed, and "Removing the space set aside for elements can cause just as much CLS as
 * inserting content": so the room is given back only at the next press, whose own 500 ms leave its shift out.
 *
 * - **The swaps' line:** at the press, the picked card keeps one line for its swaps, unseen, and every other card's go,
 *   as they are the picked card's alone. An answer with swaps fills the line; one without keeps it empty.
 * - **The step's height:** where a pick's answer moves the builder on to another step, the step stays at least as tall
 *   as it was, so what follows the builder stays where it was.
 */
import { root } from './root';
import type { Shown } from './shape';

/** A card as the state route gives it (the 1.9.0 audit's JS-3, D-2261). */
type Card = Shown[ 'step' ][ 'options' ][ number ];

/**
 * The step's cards in a view, none where it lists none: what else a plugin put in the list is left alone.
 *
 * @param view The view.
 */
function cards( view: Shown ): Card[] {
	// A view another plugin answered with may list none.
	const options: unknown = view.step.options;
	return Array.isArray( options )
		? options.filter(
				( option ): option is Card => option instanceof Object
			)
		: [];
}

/**
 * At a pick's press: the card picked keeps a line for its swaps, and every other card's swaps go. A slot left empty,
 * by No risers, keeps none, as no card has its value, and nor does the deck step's.
 *
 * @param view  The view shown.
 * @param value The radio's value: a part's ID, or "0" for leaving the slot empty.
 */
export function reserve( view: Shown, value: string ): void {
	// A deck is never swapped (#135, D-394).
	const swapped = 'deck' !== view.step.slot;
	for ( const card of cards( view ) ) {
		card.swapsHeld = swapped && card.value === value;
		card.hasSwaps = false;
	}
}

/**
 * At the answer: a card that kept its line at the press keeps it where the answer, on the same step, brings no swaps.
 *
 * @param before The view the press was made on.
 * @param after  The answer's view, before it is shown.
 */
export function carry( before: Shown, after: Shown ): void {
	if ( before.step.slot !== after.step.slot ) {
		return;
	}
	const held = new Set(
		cards( before )
			.filter( ( card ) => true === card.swapsHeld )
			.map( ( card ) => card.value )
	);
	for ( const card of cards( after ) ) {
		if ( held.has( card.value ) && true !== card.hasSwaps ) {
			card.swapsHeld = true;
		}
	}
}

/**
 * The step's form, where the builder has one.
 */
function stepOf(): HTMLElement | null {
	return root ? root.querySelector< HTMLElement >( '.cbuild-step' ) : null;
}

/**
 * At a view's answer: the picked card's line carried over, and, where a pick's answer moves the builder on to another
 * step, the step kept at least as tall as it was.
 *
 * @param before The view the press was made on.
 * @param after  The answer's view, before it is shown.
 * @param moved  Whether a pick's answer moves the builder on to another step.
 */
export function keep( before: Shown, after: Shown, moved: boolean ): void {
	carry( before, after );
	const step = stepOf();
	if ( moved && step ) {
		step.style.minBlockSize = `${ step.getBoundingClientRect().height }px`;
	}
}

/**
 * At the shopper's next press: the room kept is given back, inside the 500 ms CLS leaves out after it.
 *
 * @param view The view shown.
 */
export function roomGone( view: Shown ): void {
	for ( const card of cards( view ) ) {
		if ( true === card.swapsHeld ) {
			card.swapsHeld = false;
		}
	}
	stepOf()?.style.removeProperty( 'min-block-size' );
}
