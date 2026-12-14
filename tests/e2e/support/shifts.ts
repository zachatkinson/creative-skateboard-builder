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
	new PerformanceObserver( ( list ) => {
		for ( const entry of list.getEntries() as unknown as {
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
	} ).observe( { type: 'layout-shift', buffered: true } );
}

/**
 * The shifts recorded that a test counts, once the page has drawn two more frames for the observer to report.
 *
 * @param page  The page, recording (`recordShifts`).
 * @param which Which shifts count: none within 500 ms of an input unless said.
 */
export async function shiftsOf(
	page: Page,
	which: Counted = {}
): Promise< Recorded[] > {
	await page.evaluate(
		() =>
			new Promise( ( done ) =>
				requestAnimationFrame( () => requestAnimationFrame( done ) )
			)
	);
	const all = await page.evaluate(
		() =>
			( window as unknown as { cbuildRecorded?: Recorded[] } )
				.cbuildRecorded ?? []
	);
	return all.filter(
		( shift ) =>
			( true === which.withInput || ! shift.input ) &&
			shift.at >= ( which.since ?? -Infinity ) &&
			( undefined === which.within ||
				shift.within.includes( which.within ) )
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
