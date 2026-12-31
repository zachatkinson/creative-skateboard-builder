/**
 * A press timed as the browser measures an interaction (Event Timing): from the input to the next paint, with the
 * pointer already in the page, as a shopper's is, and each interaction read once (#437, D-4236).
 */
import type { Page } from '@playwright/test';

/**
 * Put the pointer in the page, at its corner, and let two frames pass. The page's first pointer input held Chromium's
 * next frame 33 to 44 ms with nothing on the page's thread, at any CPU rate, and that frame was a timed press's paint
 * (#437, D-4236). Outside the builder, so a press still moves the pointer into the builder and onto what it presses,
 * and their hover is timed with it.
 *
 * @param page The page.
 */
export async function pointerIn( page: Page ): Promise< void > {
	await page.mouse.move( 1, 1 );
	await page.evaluate(
		() =>
			new Promise( ( done ) =>
				requestAnimationFrame( () => requestAnimationFrame( done ) )
			)
	);
}

/**
 * Start reading the page's interactions over 16 ms, the shortest Event Timing reports. A click's pointerdown,
 * pointerup and click each carry the interaction's ID and its whole duration, so each interaction is kept once, by
 * its ID, at the longest of its entries.
 *
 * @param page The page.
 */
export async function watchInteractions( page: Page ): Promise< void > {
	await page.evaluate( () => {
		const seen = window as unknown as {
			cbuildInteractions: Map< number, number >;
		};
		seen.cbuildInteractions = new Map();
		new PerformanceObserver( ( list ) => {
			for ( const entry of list.getEntries() as PerformanceEventTiming[] ) {
				if ( entry.interactionId ) {
					seen.cbuildInteractions.set(
						entry.interactionId,
						Math.max(
							entry.duration,
							seen.cbuildInteractions.get(
								entry.interactionId
							) ?? 0
						)
					);
				}
			}
		} ).observe( {
			type: 'event',
			durationThreshold: 16,
			buffered: true,
		} as PerformanceObserverInit );
	} );
}

/**
 * Each interaction's duration since watchInteractions(), in ms, in the order they came.
 *
 * @param page The page.
 */
export async function interactionsOf( page: Page ): Promise< number[] > {
	return page.evaluate( () => [
		...(
			window as unknown as {
				cbuildInteractions: Map< number, number >;
			}
		 ).cbuildInteractions.values(),
	] );
}
