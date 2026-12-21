/**
 * A part's card in the store: a pointer resting on a deck's card fetches its board image, and a pick is marked,
 * foretold and asked at once (D-308).
 */
import { getElement } from '@wordpress/interactivity';
import { chosen, foretell } from './pick-mark';
import { reserve } from './held-room';
import { passBy } from './press-fold';
import { leave as leaveSlot } from './press-leave';
import { swap } from './board-swap';
import { cut } from './cut';
import { fetchBoard, preloadOf } from './board-image';
import { fields } from './forms';
import { narrows, nav, picks } from './nav';
import { root } from './root';
import { state } from './store-state';
import { tell } from './tell';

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

export const cardActions = {
	/**
	 * A pointer on a deck's card: resting on it, its board's image is fetched after INTENT; pressing it, at
	 * once, and the pick it makes is asked at once (D-308).
	 *
	 * @param event The pointer's event.
	 */
	point( event: PointerEvent ): void {
		window.clearTimeout( resting );
		const preload = preloadOf(
			state.view,
			getElement().ref?.querySelector< HTMLInputElement >(
				'input[type=radio]'
			)?.value
		);
		if ( 'pointerdown' === event.type ) {
			pressed = performance.now();
			fetchBoard( preload );
			return;
		}
		resting = window.setTimeout( () => fetchBoard( preload ), INTENT );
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
		narrows( false );
		chosen( state.view, input.value );
		foretell( state.view, input.value );
		passBy( state.view.step );
		// No risers takes the slot's photo off the stage now, and where it moves the builder on, its "Showing" line
		// (#228, D-2617). First: it measures the stage's photos, which the room written below would make the browser
		// lay out again to answer (COH-T-3, D-3107).
		if ( '0' === input.value ) {
			leaveSlot( state.view );
		}
		// The picked card keeps a line for the swaps its answer may bring, each card the room of its change (#228,
		// D-2213, D-2616), and a bare stage the strip the answer makes it (D-3150).
		reserve( state.view, input.value );
		// The stylesheet settles the card picked under this mark alone, never as a page or a step is drawn.
		root?.setAttribute( 'data-picked', '' );
		swap( state.view, input.value );
		state.missing = '';
		tell( 'cbuild:pick', {
			kit: state.view.kit,
			slot: state.view.step.slot,
			part: Number( input.value ),
		} );
		picks();
		// A press, a tap or a click is one pick, asked at once; the arrows wait for the last (D-308).
		const byPress = performance.now() - pressed < PRESSED;
		pressed = Number.NEGATIVE_INFINITY;
		nav( state ).pick(
			{
				fields: [
					...fields( input.form ),
					[ state.view.step.stepName, state.view.step.slot ],
				],
				history: 'replace',
				// The radio stays picked, and the form's Next sends it.
				fallback: () => undefined,
			},
			byPress
		);
	},
};

/**
 * The picked card has settled, or its settle was cancelled: the builder's mark goes, so the card's settle no longer
 * matches. Chromium restyles an element whose CSS animation still matches, though it has ended, as its own each time
 * the cards are restyled, which a press's focus and its pick both do (#268, D-2472). The next pick marks it again.
 *
 * @param event The animation's end or cancel, from anywhere in the builder, heard on the builder's own element.
 */
export function settled( event: AnimationEvent ): void {
	if ( 'cbuild-settle' === event.animationName ) {
		// Heard only on the builder's own element (builder-callbacks.ts).
		( event.currentTarget as Element ).removeAttribute( 'data-picked' );
	}
}

/**
 * Forget the card pressed and the pointer resting: for tests, which give each its own page.
 */
export function resetCards(): void {
	pressed = Number.NEGATIVE_INFINITY;
	window.clearTimeout( resting );
}
