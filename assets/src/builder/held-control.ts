/**
 * Notes the control under a press, from the pointer going down to its coming up, for a view on the same step to hold
 * in place (`steady.ts`).
 */

/**
 * The controls a press is noted on. A pressed radio is not among them: a view on the same step keeps the part picked
 * in place instead.
 */
export const PRESSABLE = 'button, a, summary, label';

/**
 * The control under a press, from the pointer going down to its coming up.
 */
let held: HTMLElement | null = null;

/**
 * Notes the control a press lands on. WebKit focuses no button a pointer presses, so the answer that arrives under the
 * press would otherwise be kept in place by what was focused before, and the button would move under the finger.
 *
 * @param event The pointer going down.
 */
export function press( event: Event ): void {
	held =
		event.target instanceof Element
			? event.target.closest< HTMLElement >( PRESSABLE )
			: null;
}

/**
 * Forgets the press once the pointer comes up, or the browser takes it over.
 */
export function release(): void {
	held = null;
}

/**
 * The control under the press, while the pointer is down.
 */
export function heldControl(): HTMLElement | null {
	return held;
}
