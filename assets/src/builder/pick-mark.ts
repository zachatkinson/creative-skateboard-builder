/**
 * Marks a pick in the store at its press as its answer will show it, so the late answer moves nothing (#47; F20, #118;
 * D-356).
 */
import type { Shown } from './shape';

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
