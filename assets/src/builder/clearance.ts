/**
 * Keeps the control in focus clear of the phone bar at the foot and the stage that sticks on top (D-160, D-383).
 */
import { root } from './root';
import { OVER, above, size, stage } from './bar';

/**
 * Keep the bar's height on the page as its lines change, for the scroll padding that keeps focus clear of it (D-272).
 * A browser with no resize observer keeps the stylesheet's room for two rows.
 *
 * @param element The builder's element.
 */
export function measure( element: HTMLElement ): void {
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
		bar.querySelectorAll( OVER ).forEach( ( said ) =>
			sized.observe( said )
		);
	}
	// The stage sticks on top, or stands beside the panel, as the builder's width changes its size.
	if ( shown ) {
		new window.ResizeObserver( () => stage( element ) ).observe( shown );
	}
}

/**
 * Keep a focused control clear of the phone bar at the foot and the stage that sticks on top: the builder's focusin.
 *
 * @param event The focus that came in.
 */
export function reveal( event: FocusEvent ): void {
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
		place.bottom > bar.getBoundingClientRect().top - above( bar );
	const behind =
		!! shown &&
		! shown.contains( target ) &&
		'sticky' === window.getComputedStyle( shown ).position &&
		place.top < shown.getBoundingClientRect().bottom;
	if ( under || behind ) {
		target.scrollIntoView( { block: 'nearest' } );
	}
}
