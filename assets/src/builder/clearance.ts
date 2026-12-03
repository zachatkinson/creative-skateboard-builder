/**
 * Keeps the control in focus clear of what covers the page's edges: the phone bar at the foot, with what it says over
 * itself, and the stage that sticks on top (D-160, D-383). Their sizes are kept on the page for its scroll padding, and
 * a control they cover is brought into view (C-24).
 */
import { root } from './root';

/** What the bar says over itself while it says something: what a press of the dimmed Next says, and the limit's line. */
export const OVER = '.cbuild-bar__missing, .cbuild__limited';

/**
 * How far what the bar says over itself rises above its top while it says something, what a press of the dimmed Next
 * says (#100) and the limit's line (D-383), in CSS pixels. Empty or hidden, each has no height, and with neither the
 * bar covers from its own top.
 *
 * @param bar The bar.
 */
export function above( bar: Element ): number {
	const top = bar.getBoundingClientRect().top;
	let rise = 0;
	for ( const line of bar.querySelectorAll( OVER ) ) {
		const said = line.getBoundingClientRect();
		if ( said.height > 0 ) {
			rise = Math.max( rise, top - said.top );
		}
	}
	return rise;
}

/**
 * Set the bar's own height on the page while it sticks over the page, for the page's scroll padding to keep focus
 * clear of it: it is as tall as its lines make it, the total, the estimate, and Back and Next on a row of their own
 * where they do not fit beside the total (D-272). Pinned under the panel on a desktop, it covers nothing.
 *
 * @param builder The builder's element.
 */
export function size( builder: Element ): void {
	const bar = builder.querySelector( '.cbuild-bar' );
	const page = builder.ownerDocument.documentElement;
	const view = builder.ownerDocument.defaultView;
	// The bar, where it is drawn on a page with a window.
	const shown = view && bar && 0 !== bar.getClientRects().length ? bar : null;
	// What a press of the dimmed Next says, and the limit's line (D-383), sit over the bar while they say something,
	// and cover what is under them as the bar does (WCAG 2.4.11). Empty or hidden, each has no height.
	const rise = shown ? above( shown ) : 0;
	// Under the panel on a desktop, the lines lie over the foot of the panel, which scrolls inside itself: its own
	// scroll padding keeps focus clear of them, sticky or not (D-383).
	const panel = builder.querySelector< HTMLElement >( '.cbuild__body' );
	if ( panel && rise > 0 ) {
		panel.style.scrollPaddingBlockEnd = `${ Math.ceil( rise ) }px`;
	} else if ( panel ) {
		panel.style.removeProperty( 'scroll-padding-block-end' );
	}
	// A bar shown is on a page with a window.
	if (
		! shown ||
		'sticky' !== ( view as Window ).getComputedStyle( shown ).position
	) {
		page.style.removeProperty( '--cbuild-bar-size' );
		return;
	}
	page.style.setProperty(
		'--cbuild-bar-size',
		`${ Math.ceil( shown.getBoundingClientRect().height + rise ) }px`
	);
}

/**
 * Keep where the stage's foot is on the page while it sticks at the top of the screen, narrower than 64rem, for the
 * scroll padding that keeps focus clear of it (WCAG 2.4.11; the auditor's M10 review, 1). Nothing to clear, 0, where
 * it sits beside the panel or scrolls with the page.
 *
 * @param builder The builder's element.
 */
export function stage( builder: Element ): void {
	const shown = builder.querySelector( '.cbuild__stage' );
	const page = builder.ownerDocument.documentElement;
	const view = builder.ownerDocument.defaultView;
	const sticks =
		!! shown &&
		!! view &&
		0 !== shown.getClientRects().length &&
		'sticky' === view.getComputedStyle( shown ).position;
	// Where its foot is once it sticks: its sticky top and its height, not where it stands now, which before it
	// sticks is further down the page.
	page.style.setProperty(
		'--cbuild-stage-size',
		sticks && shown && view
			? `${ Math.ceil(
					( parseFloat( view.getComputedStyle( shown ).top ) || 0 ) +
						shown.getBoundingClientRect().height
				) }px`
			: '0px'
	);
}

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
