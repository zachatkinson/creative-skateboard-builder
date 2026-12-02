/**
 * Keeps the control under a press where it is under the pointer: noted, for a view on the same step to hold in place,
 * and kept from the focus WebKit would give its ancestor, which scrolls the page.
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

/**
 * Keeps a press on a button inside an element the page can focus, the picture's figure among them, from focusing
 * that element: WebKit focuses no button a pointer presses but hands focus to the nearest such ancestor, and scrolls it
 * into view, which moved the button from under the pointer before the click landed. The click still fires.
 *
 * @param event The mouse going down, on the builder it is listened for on.
 */
export function steadyPress( event: Event ): void {
	const builder = event.currentTarget as Element;
	const control = ( event.target as Element ).closest( 'button' );
	// A button cannot hold another, so the nearest such element that is no button is the button's own ancestor; it
	// counts only inside the builder, and a button the page focuses itself is left alone.
	const focusable = ':not(button)[tabindex="-1"]';
	const inside = builder.querySelectorAll< Element >(
		`${ focusable } button`
	);
	const within = [ ...inside ].some(
		( button ) =>
			button === control &&
			builder.contains( button.closest( focusable ) )
	);
	if ( within ) {
		event.preventDefault();
	}
}
