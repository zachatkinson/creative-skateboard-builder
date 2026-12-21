/**
 * Keeps the control in focus clear of what covers the page's edges: the phone bar at the foot, with what it says over
 * itself, and the stage that sticks on top (D-160, D-383). A control they cover, or one the browser left off the
 * screen, is brought into view (C-24); their sizes are bar-room.ts's (F3-4).
 */
import { above, keepWaiting } from './bar-room';
import { root } from './root';

/**
 * Keep a focused control clear of the phone bar at the foot and the stage that sticks on top: the builder's focusin.
 *
 * @param event The focus that came in.
 */
export function reveal( event: FocusEvent ): void {
	// Sizes still waiting for their frame are kept first, for the scroll padding the scroll honours.
	keepWaiting();
	clear( event.target );
}

/**
 * Bring a control clear of the bar and the stage where either covers it, or onto the screen where the browser left
 * it off (#355): the one focus comes to (D-383).
 *
 * @param target The control.
 */
function clear( target: EventTarget | null ): void {
	if ( covered( target ) || offScreen( target ) ) {
		target.scrollIntoView( { block: 'nearest' } );
	}
}

/**
 * Whether no pixel of a control of the builder's is on the screen: WebKit at 320 by 180, the stage and the bar
 * static, left a card's radio reached by Tab wholly below it (#355). One partly seen, as a press lands on, is left
 * where the shopper put it. Only for the focus that comes in: a control the shopper scrolled away keeps its place.
 *
 * @param target The control.
 */
function offScreen( target: EventTarget | null ): target is HTMLElement {
	if ( ! ( target instanceof HTMLElement ) || ! root?.contains( target ) ) {
		return false;
	}
	const place = target.getBoundingClientRect();
	// A control with no box has no place to bring in.
	if ( ! place.width && ! place.height ) {
		return false;
	}
	return place.bottom <= 0 || place.top >= window.innerHeight;
}

/**
 * Whether the bar or the stage covers a control of the builder's: the one focus comes to, or the one that keeps it
 * while the bar grows or says something over itself (D-383). Reads only.
 *
 * @param target The control.
 */
export function covered( target: EventTarget | null ): target is HTMLElement {
	if ( ! ( target instanceof HTMLElement ) || ! root?.contains( target ) ) {
		return false;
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
		place.bottom > bar.getBoundingClientRect().top - above( bar );
	const behind =
		!! shown &&
		! shown.contains( target ) &&
		'sticky' === window.getComputedStyle( shown ).position &&
		place.top < shown.getBoundingClientRect().bottom;
	return under || behind;
}
