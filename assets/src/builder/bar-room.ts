/**
 * Keeps the sizes of what covers the page's edges where the page reads them: the phone bar at the foot, with what it
 * says over itself, and the stage that sticks on top (D-160, D-272, D-383), on the page's root for its scroll padding,
 * and the bar's layout mark, `data-tall` (D-3841). Split from clearance.ts, which keeps focus clear of them (F3-4).
 */
import { barOf, panelOf, stageOf } from './root';

/** What the bar says over itself while it says something: what a press of the dimmed Next says, and the limit's line. */
export const OVER = '.cbuild-bar__missing, .cbuild__limited';

/** What a press of the dimmed Next says over the bar: the one line over it that a press brings. */
const PRESSED = '.cbuild-bar__missing';

/**
 * A length in whole CSS pixels, rounded up, as a size is kept (FRT-612).
 *
 * @param length The length.
 */
function px( length: number ): string {
	return `${ Math.ceil( length ) }px`;
}

/**
 * How far what the bar says over itself rises above its top while it says something, what a press of the dimmed Next
 * says (#100) and the limit's line (D-383), in CSS pixels. Empty or hidden, each has no height, and with neither the
 * bar covers from its own top.
 *
 * @param bar   The bar.
 * @param lines The lines read, all of them by default.
 */
export function above( bar: Element, lines: string = OVER ): number {
	const top = bar.getBoundingClientRect().top;
	let rise = 0;
	for ( const line of bar.querySelectorAll( lines ) ) {
		const said = line.getBoundingClientRect();
		if ( said.height > 0 ) {
			rise = Math.max( rise, top - said.top );
		}
	}
	return rise;
}

/**
 * Keep one of the two sizes where it is read: on the page's root, for its scroll padding, and on the graphic editor,
 * whose room reads both (`--cbuild-graphic-room`, D-2251). Both are registered not to inherit, so a write restyles
 * those two alone, not the page under them (#338, D-3173, D-3221). None takes it away: CSSOM's setProperty() removes a
 * property given no value.
 *
 * @param builder The builder's element.
 * @param name    The size's custom property.
 * @param value   Its value, or none.
 */
function keepSize(
	builder: Element,
	name: string,
	value: string | null
): void {
	for ( const at of [
		builder.ownerDocument.documentElement,
		builder.querySelector< HTMLElement >( '.cbuild-graphic__editor' ),
	] ) {
		at?.style.setProperty( name, value );
	}
}

/**
 * The bar's room, as read: what the bar says over itself, its height on the page, none where it covers nothing, and
 * what it takes from the panel's end (#382, D-3793).
 */
interface BarRoom {
	rise: number;
	height: string | null;
	panel: string | null;
	tall: boolean;
}

/**
 * Read the bar's room: as tall as its lines make it, the total, the estimate, and Back and Next on a row of their own
 * where they do not fit beside the total (D-272). Pinned under the panel on a desktop, it covers nothing. Reads only.
 *
 * @param builder The builder's element.
 */
function barRoom( builder: Element ): BarRoom {
	const bar = barOf( builder );
	const view = builder.ownerDocument.defaultView;
	// The bar, where it is drawn on a page with a window.
	const shown = view && bar && 0 !== bar.getClientRects().length ? bar : null;
	// What a press of the dimmed Next says, and the limit's line (D-383), sit over the bar while they say something,
	// and cover what is under them as the bar does (WCAG 2.4.11). Empty or hidden, each has no height.
	const rise = shown ? above( shown ) : 0;
	const said = rise > 0 ? px( rise ) : null;
	const panel = panelOf( builder );
	// Where the panel scrolls on its own beside the stage, room at its end moves nothing on the screen, and it keeps
	// room for what lies over its foot: what the bar says over itself, and where the bar sticks over its foot, as it
	// does wherever the builder's foot is below the window's, all of the bar. Elsewhere the panel is in the page's
	// flow with the bar after it, and room moves the bar as it comes: it is kept for what a press of the dimmed Next
	// says, which the press asked for, and not for the limit's line, which comes on its own and would move the bar
	// with no input (D-364); the scroll padding keeps focus clear of it (#382, D-3793).
	const own =
		!! shown &&
		!! panel &&
		'auto' === ( view as Window ).getComputedStyle( panel ).overflowY;
	const drawn = shown ? shown.getBoundingClientRect().height : 0;
	// Taller than a third of the window, as large text makes it on a phone, the bar scrolls with the page at the
	// builder's foot, and the cards keep the screen (WCAG 1.4.4, 1.4.10; #387, D-3841). A bar shown is on a page with
	// a window, and its height is the same sticky or not.
	const tall = !! shown && drawn > ( view as Window ).innerHeight / 3;
	if (
		! shown ||
		tall ||
		'sticky' !== ( view as Window ).getComputedStyle( shown ).position
	) {
		return {
			rise,
			height: null,
			panel: own || ! shown ? said : pressed( shown ),
			tall,
		};
	}
	const height = px( drawn + rise );
	return { rise, height, panel: own ? height : pressed( shown ), tall };
}

/**
 * The room a press of the dimmed Next's words takes over the bar, or none while they say nothing. Reads only.
 *
 * @param bar The bar, shown.
 */
function pressed( bar: Element ): string | null {
	const rise = above( bar, PRESSED );
	return rise > 0 ? px( rise ) : null;
}

/**
 * Keep the bar's room read: its height on the page, for the page's scroll padding to keep focus clear of it, and what
 * it takes from the panel's end, for the room there (#382, D-3793). Writes only.
 *
 * @param builder The builder's element.
 * @param was     The bar's room, as read.
 * @return The bar's room kept: read again where the mark changed.
 */
function keepBar( builder: Element, was: BarRoom ): BarRoom {
	let room = was;
	// The mark is written only where it changes. Taken away, the bar sticks again, and its room is read as it now is.
	if ( builder.hasAttribute( 'data-tall' ) !== room.tall ) {
		builder.toggleAttribute( 'data-tall', room.tall );
		room = room.tall ? room : barRoom( builder );
	}
	// Under the panel on a desktop, the lines lie over the foot of the panel, which scrolls inside itself: its own
	// scroll padding keeps focus clear of them, sticky or not (D-383).
	const panel = panelOf( builder );
	if ( panel && room.rise > 0 ) {
		panel.style.scrollPaddingBlockEnd = px( room.rise );
	} else if ( panel ) {
		panel.style.removeProperty( 'scroll-padding-block-end' );
	}
	// The room at the panel's end, on the panel alone: registered not to inherit, the write restyles it alone (#382).
	panel?.style.setProperty( '--cbuild-bar-size', room.panel );
	keepSize( builder, '--cbuild-bar-size', room.height );
	return room;
}

/**
 * Set the bar's own height on the page while it sticks over the page, for the page's scroll padding to keep focus
 * clear of it: it is as tall as its lines make it, the total, the estimate, and Back and Next on a row of their own
 * where they do not fit beside the total (D-272). Pinned under the panel on a desktop, it covers nothing.
 *
 * @param builder The builder's element.
 */
export function size( builder: Element ): void {
	keepBar( builder, barRoom( builder ) );
}

/**
 * Read where the stage's foot is on the page while it sticks at the top of the screen, narrower than 64rem, for the
 * scroll padding that keeps focus clear of it (WCAG 2.4.11; the auditor's M10 review, 1). Nothing to clear, 0, where
 * it sits beside the panel or scrolls with the page. Reads only.
 *
 * @param builder The builder's element.
 */
function stageRoom( builder: Element ): string {
	const shown = stageOf( builder );
	const view = builder.ownerDocument.defaultView;
	const sticks =
		!! shown &&
		!! view &&
		0 !== shown.getClientRects().length &&
		'sticky' === view.getComputedStyle( shown ).position;
	// Where its foot is once it sticks: its sticky top and its height, not where it stands now, which before it
	// sticks is further down the page.
	return sticks && shown && view
		? px(
				( parseFloat( view.getComputedStyle( shown ).top ) || 0 ) +
					shown.getBoundingClientRect().height
			)
		: '0px';
}

/**
 * Keep where the stage's foot is on the page while it sticks at the top of the screen (stageRoom). The observer's
 * frame reads it before it writes the bar's room, and keeps it itself.
 *
 * @param builder The builder's element.
 * @return Where the stage's foot is, as kept.
 */
export function stage( builder: Element ): string {
	const foot = stageRoom( builder );
	keepSize( builder, '--cbuild-stage-size', foot );
	return foot;
}

/**
 * The bar's room and the stage's foot, as one text, to tell whether what was kept is what the page now reads.
 *
 * @param bar   The bar's room.
 * @param shown Where the stage's foot is.
 */
function sizes( bar: BarRoom, shown: string ): string {
	return JSON.stringify( [ bar, shown ] );
}

/** The sizes the builder's observer heard change and keeps at the next frame, while they wait for it (D-3170). */
let keepNow: ( () => void ) | null = null;

/**
 * Keep the bar's height on the page as its lines change, for the scroll padding that keeps focus clear of it (D-272).
 * A browser with no resize observer keeps the stylesheet's room for two rows.
 *
 * @param element The builder's element.
 * @param covered Whether the bar or the stage covers a control (clearance.ts), handed in so neither module imports the
 *                other's caller.
 */
export function measure(
	element: HTMLElement,
	covered: ( target: EventTarget | null ) => target is HTMLElement
): void {
	// Kept at once, for the first focus: the hydration's autofocus can come before the observer's first delivery.
	const bar = keepBar( element, barRoom( element ) );
	const foot = stage( element );
	if ( 'function' === typeof window.ResizeObserver ) {
		observe( element, covered, sizes( bar, foot ) );
	}
}

/**
 * Observe the bar, what it says over itself and the stage, with the one observer.
 *
 * @param element The builder's element.
 * @param covered Whether the bar or the stage covers a control.
 * @param kept    The sizes `measure()` kept, as `sizes()` writes them.
 */
function observe(
	element: HTMLElement,
	covered: ( target: EventTarget | null ) => target is HTMLElement,
	kept: string
): void {
	const bar = barOf( element );
	const shown = stageOf( element );
	const sized = new window.ResizeObserver(
		heard( element, shown, covered, kept )
	);
	if ( bar ) {
		sized.observe( bar );
		// What a press of the dimmed Next says, and the limit's line, sit over the bar, outside its box: their
		// heights count as the bar's (D-383).
		bar.querySelectorAll( OVER ).forEach( ( said ) =>
			sized.observe( said )
		);
	}
	// The stage sticks on top, or stands beside the panel, as the builder's width changes its size.
	if ( shown ) {
		sized.observe( shown );
	}
}

/**
 * What the one observer of the bar, what it says over itself and the stage does as they resize. Each size is a custom
 * property on the page's root, which the browser restyles whole once it is written: two observers, each reading after
 * the other's write, restyled the page twice inside a part's first press, which grows a bare stage as the bar changes
 * (D-3150), so every size is read before any is written. And they are kept in the frame after the one the resize is
 * drawn in, so the press's own frame paints without the page's restyle (D-3170). Its first delivery, an observation
 * of each box it was given, is of what `measure()` has just kept: where the sizes are still those, it writes nothing
 * again (F3-2).
 *
 * @param element The builder's element.
 * @param shown   The stage, where the builder has one.
 * @param covered Whether the bar or the stage covers a control.
 * @param kept    The sizes `measure()` kept, as `sizes()` writes them.
 */
function heard(
	element: HTMLElement,
	shown: Element | null,
	covered: ( target: EventTarget | null ) => target is HTMLElement,
	kept: string
): ResizeObserverCallback {
	let first = true;
	let staged = false;
	let barred = false;
	let waiting = false;
	const keep = (): void => {
		waiting = false;
		keepNow = null;
		const barNow = barred ? barRoom( element ) : null;
		const stageNow = staged ? stageRoom( element ) : null;
		staged = false;
		barred = false;
		if ( null !== stageNow ) {
			keepSize( element, '--cbuild-stage-size', stageNow );
		}
		if ( barNow ) {
			keepBar( element, barNow );
		}
	};
	return ( entries ) => {
		if ( first ) {
			first = false;
			// Read after the layout the observer delivers in, so the reads force none.
			if ( kept === sizes( barRoom( element ), stageRoom( element ) ) ) {
				return;
			}
		}
		staged ||= entries.some( ( entry ) => entry.target === shown );
		barred ||= entries.some( ( entry ) => entry.target !== shown );
		// The control in focus keeps it while the bar or a line over it grows: the limit's line comes 10 s after a
		// press, over a card picked with Space just above the bar, and nothing else scrolls it clear (D-383). Where
		// the bar now covers it, the sizes are kept at once, for the scroll that honours them, as the page is now:
		// a frame later the shopper may have scrolled it away on purpose.
		const focused = element.ownerDocument.activeElement;
		if ( barred && covered( focused ) ) {
			keep();
			focused.scrollIntoView( { block: 'nearest' } );
			return;
		}
		if ( ! waiting ) {
			waiting = true;
			keepNow = keep;
			window.requestAnimationFrame( keep );
		}
	};
}

/**
 * Keep now the sizes the observer heard change and that still wait for their frame: before a focus is brought clear,
 * for the scroll padding its scroll honours.
 */
export function keepWaiting(): void {
	keepNow?.();
}
