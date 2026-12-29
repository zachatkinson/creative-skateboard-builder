/**
 * Layout shifts, recorded one way for every browser test that reads them (the 1.11.0 audit's ALL-J-3, D-3434).
 *
 * The observer was written in nine places with three counting rules: one counted every shift, recent input too; two
 * weren't buffered; two counted only the builder's own once the page had loaded. A rule mended in one home (D-405's
 * recent-input window, F30) stayed wrong in the others. Here the page records every shift, buffered from the page's
 * start, with what moved and which of the scopes asked it lies in; each test then says which it counts, by
 * `counted()`'s options, and the rule a test keeps is read in its call.
 */
import type { Page } from '@playwright/test';

/** One layout shift, as the page recorded it. */
export interface Recorded {
	/** When, in the page's milliseconds. */
	at: number;
	value: number;
	/** Whether it came within 500 ms of an input, which CLS leaves out. */
	input: boolean;
	/** The scopes asked for that hold a node it moved. */
	within: string[];
	/** Each node moved, as its tag and classes, and its box before and after, for a failure's message. */
	moved: string[];
}

/** Which shifts a test counts. */
export interface Counted {
	/** Only those from this page time on. */
	since?: number;
	/** Only those that moved a node inside this scope, one of those `recordShifts` was given. */
	within?: string;
	/** Those within 500 ms of an input too, which CLS leaves out: a test of a shift the shopper's own press makes. */
	withInput?: boolean;
}

/**
 * In the page: record every layout shift from the page's start, once, into `window.cbuildRecorded`. Given to
 * `page.addInitScript()` to hear the page's load, or to `page.evaluate()` to start from there (the buffer still holds
 * what came before). It holds all it needs.
 *
 * @param scopes The selectors a shift's nodes are looked up in.
 */
export function recordShifts( scopes: string[] ): void {
	const seen = window as unknown as { cbuildRecorded?: unknown[] };
	if (
		undefined !== seen.cbuildRecorded ||
		! PerformanceObserver.supportedEntryTypes?.includes( 'layout-shift' )
	) {
		seen.cbuildRecorded ??= [];
		return;
	}
	const recorded: unknown[] = [];
	seen.cbuildRecorded = recorded;
	const rect = ( r: DOMRectReadOnly ) =>
		[ r.x, r.y, r.width, r.height ].map( Math.round ).join( ',' );
	const note = ( entries: PerformanceEntryList ): void => {
		for ( const entry of entries as unknown as {
			value: number;
			hadRecentInput: boolean;
			startTime: number;
			sources?: {
				node?: Node | null;
				previousRect: DOMRectReadOnly;
				currentRect: DOMRectReadOnly;
			}[];
		}[] ) {
			const sources = entry.sources ?? [];
			const elements = sources.map( ( source ) =>
				source.node instanceof Element
					? source.node
					: ( source.node?.parentElement ?? null )
			);
			recorded.push( {
				at: entry.startTime,
				value: entry.value,
				input: entry.hadRecentInput,
				within: scopes.filter( ( scope ) =>
					elements.some(
						( element ) => null !== element?.closest( scope )
					)
				),
				moved: sources.map(
					( source, at ) =>
						`${ entry.value.toFixed( 4 ) } at ${ Math.round(
							entry.startTime
						) } ms: ${
							elements[ at ]
								? `${ elements[ at ]!.tagName.toLowerCase() }.${ String(
										elements[ at ]!.className
									).replace( / /g, '.' ) }`
								: String( source.node?.nodeName )
						} ${ rect( source.previousRect ) } to ${ rect(
							source.currentRect
						) }`
				),
			} );
		}
	};
	const observer = new PerformanceObserver( ( list ) =>
		note( list.getEntries() )
	);
	observer.observe( { type: 'layout-shift', buffered: true } );
	// The shifts the engine has queued for the observer and not yet handed it, taken now: read after a drawn frame,
	// nothing reported waits on the observer's own task (the 1.11.0 release audit's T-8, D-3592).
	( seen as { cbuildTakeShifts?: () => void } ).cbuildTakeShifts = () =>
		note( observer.takeRecords() );
}

/**
 * Waits for the page to draw two frames: what the page changed before it is laid out and painted, and what a resize
 * observer or a frame's callback moved in answer to it laid out too.
 *
 * @param page The page.
 */
export async function twoFrames( page: Page ): Promise< void > {
	await page.evaluate(
		() =>
			new Promise( ( done ) =>
				requestAnimationFrame( () => requestAnimationFrame( done ) )
			)
	);
}

/**
 * The shifts recorded that a test counts, once the page has drawn two more frames, with those the engine has queued
 * and not yet reported taken from the observer.
 *
 * @param page  The page, recording (`recordShifts`).
 * @param which Which shifts count: none within 500 ms of an input unless said.
 */
export async function shiftsOf(
	page: Page,
	which: Counted = {}
): Promise< Recorded[] > {
	await twoFrames( page );
	const all = await page.evaluate( () => {
		const seen = window as unknown as {
			cbuildRecorded?: Recorded[];
			cbuildTakeShifts?: () => void;
		};
		seen.cbuildTakeShifts?.();
		return seen.cbuildRecorded ?? [];
	} );
	return all.filter(
		( shift ) =>
			( true === which.withInput || ! shift.input ) &&
			shift.at >= ( which.since ?? -Infinity ) &&
			( undefined === which.within ||
				shift.within.includes( which.within ) )
	);
}

/**
 * Whether the engine reports layout shifts: Chromium's does; WebKit's and Firefox's don't, and there `recordShifts`
 * records nothing, so a sum of none would pass a test whatever moved (TJS-7). A caller asks first, and skips, or leaves
 * out its shift line, with that reason. The same on a blank page as on the builder's (D-3775).
 *
 * @param page The page.
 */
export function measuresShifts( page: Page ): Promise< boolean > {
	return page.evaluate(
		() =>
			true ===
			PerformanceObserver.supportedEntryTypes?.includes( 'layout-shift' )
	);
}

/**
 * The shifts' sum, as CLS sums one window.
 *
 * @param shifts The shifts counted.
 */
export function shiftTotal( shifts: Recorded[] ): number {
	return shifts.reduce( ( total, shift ) => total + shift.value, 0 );
}

/**
 * What moved, one line a node, for a failure's message.
 *
 * @param shifts The shifts counted.
 */
export function movedSaid( shifts: Recorded[] ): string {
	return shifts.flatMap( ( shift ) => shift.moved ).join( '\n' );
}

/**
 * In the page: the widths that hold the builder, read on each frame from the first the builder is in until the page
 * is ready, into `window.cbuildWidths`: `.cbuild`'s, its parent's, the body's and the document's, and the document's
 * scroll width. A shift that moves the whole board names the box that moved it (#370: a container 51 px wider than a
 * 320 px screen at first paint). Given to `page.addInitScript()`; it holds all it needs.
 */
export function recordWidths(): void {
	const seen = window as unknown as { cbuildWidths?: number[][] };
	const widths: number[][] = [];
	seen.cbuildWidths = widths;
	const wide = ( element: Element | null | undefined ) =>
		Math.round( element?.getBoundingClientRect().width ?? -1 );
	const frame = ( frames: number ): void => {
		const builder = document.querySelector( '.cbuild' );
		if ( builder ) {
			const root = document.documentElement;
			const row = [
				Math.round( performance.now() ),
				wide( builder ),
				wide( builder.parentElement ),
				wide( document.body ),
				wide( root ),
				root.scrollWidth,
			];
			const last = widths.at( -1 );
			if ( ! last || row.slice( 1 ).join() !== last.slice( 1 ).join() ) {
				widths.push( row );
			}
			if ( builder.hasAttribute( 'data-ready' ) ) {
				return;
			}
		}
		if ( frames < 600 ) {
			requestAnimationFrame( () => frame( frames + 1 ) );
		}
	};
	requestAnimationFrame( () => frame( 0 ) );
}

/**
 * The widths `recordWidths` read, each change once, for a failure's message: "at <ms>: builder, parent, body,
 * document, scroll width".
 *
 * @param page The page, recording (`recordWidths`).
 */
export async function widthsSaid( page: Page ): Promise< string > {
	const widths = await page.evaluate(
		() =>
			( window as unknown as { cbuildWidths?: number[][] } )
				.cbuildWidths ?? []
	);
	return (
		widths
			.map(
				( [ at, ...row ] ) =>
					`at ${ at } ms: builder, parent, body, document, scroll ${ row.join(
						', '
					) }`
			)
			.join( '; ' ) || 'no widths read'
	);
}
