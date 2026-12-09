import type { Page } from '@playwright/test';

/**
 * How fast the machine a browser test runs on is, against the Mac its time budget was measured on (#268, D-2489), as
 * `Tests\Support\RunnerSpeed` does for the server's benchmarks (D-171). On a shared runner the budget is scaled by how
 * much slower than the Mac the runner's browser does a fixed piece of work of the pick's kind: a fragment of cards
 * built, styled, laid out, picked and laid out again. On the Mac, and wherever `CBUILD_BENCHMARK_SHARED` is not 1, the budget
 * is held as it is.
 *
 * The scale never goes below 1, so a fast runner holds the budget itself, and never above MOST, so a runner slow past
 * that, or code slow past it, still fails.
 */

/**
 * The work's median, in milliseconds, in Chromium on the Mac the 100 ms pick was measured on (lane 1, 9 December
 * 2026; five runs, 14.8 to 15.2 ms, D-2489).
 */
export const REFERENCE = 14.9;

/**
 * The most the budget is scaled by: 100 ms is held to 150 ms at most, still under the 200 ms Interaction to Next
 * Paint calls good, on a CPU already slowed four times, so a pick that slows by half on a slow runner still fails
 * (D-2489).
 */
export const MOST = 1.5;

/**
 * How many times the work is timed, after WARM runs that warm it.
 */
export const ROUNDS = 21;
export const WARM = 2;

/**
 * Whether the run says it is on a shared runner, as CI's browser jobs do.
 *
 * @param env The environment, the process's by default.
 */
export function shared( env: NodeJS.ProcessEnv = process.env ): boolean {
	return '1' === env.CBUILD_BENCHMARK_SHARED;
}

/**
 * The middle of the timings, the warm-up runs left out.
 *
 * @param times Each run's time, in milliseconds, the warm-up runs first.
 */
export function median( times: readonly number[] ): number {
	const timed = times.slice( WARM ).sort( ( a, b ) => a - b );
	const middle = timed[ Math.floor( timed.length / 2 ) ];
	if ( undefined === middle ) {
		throw new Error( 'The runner was not timed.' );
	}
	return middle;
}

/**
 * How much slower than the Mac the runner is, between 1 and MOST.
 *
 * @param took The work's median here, in milliseconds.
 */
export function scale( took: number ): number {
	return Math.min( MOST, Math.max( 1, took / REFERENCE ) );
}

/**
 * What a runner's timing gives a budget: the scale and the limit, and a line that says both.
 */
export type Held = { took: number; scale: number; limit: number; line: string };

/**
 * The time a test is held to: the budget, scaled on a shared runner alone.
 *
 * @param budget   The budget, in milliseconds, as the Quality bar sets it.
 * @param took     The work's median here, in milliseconds.
 * @param isShared Whether this is a shared runner.
 */
export function held( budget: number, took: number, isShared: boolean ): Held {
	const by = isShared ? scale( took ) : 1;
	const limit = budget * by;
	return {
		took,
		scale: by,
		limit,
		line: `the fixed work ${ took.toFixed( 2 ) } ms here, ${ REFERENCE.toFixed(
			2
		) } ms on the Mac, scale ${ by.toFixed( 2 ) }; the ${ budget } ms budget held to ${ limit.toFixed(
			1
		) } ms${ isShared ? '' : ' (not a shared runner, so not scaled)' }`,
	};
}

/**
 * Times the fixed work in the page, WARM + ROUNDS times, and returns the median. Call it with the CPU throttle off.
 *
 * @param page The test's page, loaded.
 */
export async function timeRunner( page: Page ): Promise< number > {
	return median(
		await page.evaluate( ( runs ) => {
			const times: number[] = [];
			for ( let run = 0; run < runs; run++ ) {
				const start = performance.now();
				// 20 passes over a list of 24 cards, each built, styled, laid out, picked and laid out again: the kind
				// of work one pick of a part is, without the network or the store.
				for ( let pass = 0; pass < 20; pass++ ) {
					const host = document.createElement( 'div' );
					host.style.cssText =
						'position:absolute;inset-inline-start:-9999px;inline-size:720px;display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px;font:16px/1.4 sans-serif';
					for ( let card = 0; card < 24; card++ ) {
						const label = document.createElement( 'label' );
						label.style.cssText =
							'display:flex;flex-direction:column;padding:12px;border:1px solid #888;border-radius:8px';
						const input = document.createElement( 'input' );
						input.type = 'radio';
						input.name = `runner-speed-${ pass }`;
						const name = document.createElement( 'span' );
						name.textContent = `Part ${ card } with a name that wraps`;
						const price = document.createElement( 'span' );
						price.textContent = `$${ 40 + card }.00`;
						label.append( input, name, price );
						host.append( label );
					}
					document.body.append( host );
					void host.offsetHeight;
					const pick = host.children[ pass % 24 ] as HTMLElement;
					pick.style.outline = '3px solid #000';
					pick.style.fontWeight = '700';
					void host.getBoundingClientRect().height;
					host.remove();
				}
				times.push( performance.now() - start );
			}
			return times;
		}, WARM + ROUNDS )
	);
}
