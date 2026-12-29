/**
 * The room a pick's answer may need, kept from the press until the shopper's next press (#228, D-2213). On a real host
 * the answer comes after the 500 ms CLS leaves out after a press (D-406), and what it brings that the store can't
 * foretell moved the page: the picked card's smart swaps (#135, D-397), and the next step where the answer moves the
 * builder on, as No risers does. web.dev: "reserving the space for them in the initial layout", with "the most likely
 * size" where the content has none fixed, and "Removing the space set aside for elements can cause just as much CLS as
 * inserting content": so the room is given back only at the next press, whose own 500 ms leave its shift out.
 *
 * - **The swaps' line:** at the press, the picked card keeps one line for its swaps, unseen, and every other card's go,
 *   as they are the picked card's alone. An answer with swaps fills the line; one without keeps it empty. From 1.10.0
 *   the line is as tall as the step's longest swap (D-2616), in two rows, a swap down's and a swap up's, which an
 *   answer's swaps fill and keep until the next press, one swap or two (D-2781).
 * - **The upload's line:** from 1.10.0, at a deck's press on a kit that offers the shopper's graphic, the picked card
 *   whose deck takes one keeps the line of its link to the upload, unseen, which its answer shows (#295, D-2814). A
 *   build that already has a graphic, placed or waiting for a deck, or a shop whose editor offers no upload, keeps
 *   none, as the answer brings no link.
 * - **The editor's room:** from 1.10.0, at the same press, where the editor is not shown yet, the editor keeps its room
 *   under the list, unseen, with its words, which the answer shows it in: on a phone or a tablet whose list is short
 *   it pushed the theme's footer down by 0.131 (#320, D-3100).
 * - **The change under each price:** from 1.10.0, at a part's press, every card but a deck's keeps the room of the
 *   step's longest change, which the answer's own words take (D-2616): "+$2.00 over your pick" took two lines where
 *   one was kept.
 * - **The estimate:** from 1.10.0, the bar's estimate keeps the height it had at the press, so an answer that changes
 *   it, as the last part's does, moves nothing in a phone's bar (D-2616). The height is read once a view is drawn, so
 *   the press itself lays nothing out (D-2782).
 * - **The step's height:** where a pick's answer moves the builder on to another step, the step stays at least as tall
 *   as it was, so what follows the builder stays where it was.
 * - **The stage's room:** from 1.10.0, at the first part's press, a bare stage, which on a tablet or a phone scrolls
 *   with the page at its outline's height (#82, D-303), takes the strip's height the answer gives it, the outline in
 *   it until the board is drawn: the answer grew it by about 200 px and pushed the panel and the theme's footer down
 *   by 0.134 on a tablet (N5, D-3150).
 */
import { estimateOf, root } from './root';
import type { StepCard } from '../types/state';
import type { Shown } from './shape';
import { cards } from './step-cards';
import { LEFT } from './pick-mark';

/** The estimate's own height, without the room kept, as the last view drawn has it, in px; none until one is read. */
// Stryker disable next-line StringLiteral: any word but a length is a value the browser, as jsdom, refuses, so the
// estimate keeps no height before the first read whatever this holds (D-2782).
let estimateRoom = '';

/**
 * Whether a deck's answer may bring the link to the upload: no graphic of the shopper's is placed or waits for a deck,
 * and the editor, where it is shown, offers an upload. As the server's `UploadLink` decides it.
 *
 * @param view The view shown.
 */
function offered( view: Shown ): boolean {
	const editor = view.graphic;
	return (
		true !== editor?.art.shown &&
		'' === ( editor?.kept ?? '' ) &&
		true !== editor?.closed
	);
}

/**
 * At a pick's press: the card picked keeps a line for its swaps, and every other card's swaps go. A slot left empty,
 * by No risers, keeps none, as no card has its value, and nor does the deck step's, whose picked card keeps the line
 * of its link to the upload where its deck takes a graphic. Each card keeps the room of the
 * step's longest change, but where the slot is left empty, whose answer says no change, and on the deck step, whose
 * compact cards keep their own; and the bar's estimate keeps its height.
 *
 * @param view  The view shown.
 * @param value The radio's value: a part's ID, or "0" for leaving the slot empty.
 */
export function reserve( view: Shown, value: string ): void {
	// A deck is never swapped (#135, D-394).
	const swapped = 'deck' !== view.step.slot;
	const changed = LEFT !== value && true !== view.step.compact;
	const upload = ! swapped && offered( view );
	for ( const card of cards( view ) ) {
		card.swapsHeld = swapped && card.value === value;
		card.hasSwaps = false;
		if ( ! swapped ) {
			// The words are on each card whose deck takes a graphic; the line shown is the last pick's, and goes.
			card.uploadHeld =
				upload && card.value === value && '' !== ( card.upload ?? '' );
			card.hasUpload = false;
		}
		card.deltaHeld = changed;
	}
	holdEditor( view, ! swapped );
	holdStage( view, value );
	const estimate = estimateOf();
	if ( estimate ) {
		estimate.style.minBlockSize = estimateRoom;
	}
}

/**
 * At a deck's press, the editor keeps its room where the picked card keeps its link's line and the editor is not shown
 * yet: the answer that shows the link shows the editor under the list (#320, D-3100). Its words, the lead among them,
 * are the view's, which the server gives on the deck step whether or not the editor shows.
 *
 * @param view The view shown.
 * @param deck Whether the press is a deck's.
 */
function holdEditor( view: Shown, deck: boolean ): void {
	const editor = view.graphic;
	if ( ! deck || ! editor ) {
		return;
	}
	editor.held =
		true !== editor.shown &&
		cards( view ).some( ( card ) => true === card.uploadHeld );
}

/**
 * At a part's press, a bare stage keeps the room of the stage a part shows: any part's answer captions the picture.
 * Leaving the slot empty shows none.
 *
 * @param view  The view shown.
 * @param value The radio's value: a part's ID, or "0" for leaving the slot empty.
 */
function holdStage( view: Shown, value: string ): void {
	const picture = view.picture;
	if ( false === picture?.captioned && LEFT !== value ) {
		picture.held = true;
	}
}

/**
 * Read the estimate's own height in the frame after a view is drawn, the room it keeps set aside for the read, so a
 * press keeps it without a layout of its own inside the interaction (D-2782). Nothing outside a builder.
 */
export function measureEstimate(): void {
	window.requestAnimationFrame( () => {
		const estimate = estimateOf();
		if ( ! estimate ) {
			return;
		}
		const kept = estimate.style.minBlockSize;
		estimate.style.removeProperty( 'min-block-size' );
		estimateRoom = `${ estimate.getBoundingClientRect().height }px`;
		estimate.style.minBlockSize = kept;
	} );
}

/**
 * Forget the estimate's height: for a test, which gives each its own page.
 */
export function forgetEstimate(): void {
	estimateRoom = '';
}

/**
 * At the answer, on the same step: a card that kept its line for swaps or the room of its change keeps it whatever
 * the answer brings, so swaps or words shorter than the room take nothing back before the next press (D-2781).
 *
 * @param before The view the press was made on.
 * @param after  The answer's view, before it is shown.
 */
export function carry( before: Shown, after: Shown ): void {
	// Whatever the step: an answer that shows no part yet, as a refusal, keeps the stage's room to the next press.
	if ( true === before.picture?.held && false === after.picture?.captioned ) {
		after.picture.held = true;
	}
	if ( before.step.slot !== after.step.slot ) {
		return;
	}
	const kept = cards( before );
	const swaps = held( kept, ( card ) => card.swapsHeld );
	const changes = held( kept, ( card ) => card.deltaHeld );
	const uploads = held( kept, ( card ) => card.uploadHeld );
	if ( true === before.graphic?.held && after.graphic ) {
		after.graphic.held = true;
	}
	for ( const card of cards( after ) ) {
		if ( uploads.has( card.value ) ) {
			card.uploadHeld = true;
		}
		if ( swaps.has( card.value ) ) {
			card.swapsHeld = true;
		}
		if ( changes.has( card.value ) ) {
			card.deltaHeld = true;
		}
	}
}

/**
 * The values of the cards that keep a room.
 *
 * @param kept  The cards.
 * @param keeps Whether a card keeps the room.
 */
function held(
	kept: StepCard[],
	keeps: ( card: StepCard ) => boolean | undefined
): Set< string > {
	return new Set(
		kept
			.filter( ( card ) => true === keeps( card ) )
			.map( ( card ) => card.value )
	);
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
		if ( true === card.deltaHeld ) {
			card.deltaHeld = false;
		}
		if ( true === card.uploadHeld ) {
			card.uploadHeld = false;
		}
	}
	if ( true === view.graphic?.held ) {
		view.graphic.held = false;
	}
	if ( true === view.picture?.held ) {
		view.picture.held = false;
	}
	stepOf()?.style.removeProperty( 'min-block-size' );
	estimateOf()?.style.removeProperty( 'min-block-size' );
}
