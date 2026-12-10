import type { Locator } from '@playwright/test';

/**
 * Resolves once none of the element's own animations and transitions is still running, a transition that starts as
 * another ends waited for too (#309, D-2791). A cancelled one is done, and one that never ends, as a spinner's, is
 * left out, so the wait has an end. It is self-contained, as `Locator.evaluate` sends it to the page as text.
 *
 * @param element The element whose style is read next.
 */
export async function animationsFinished( element: Element ): Promise< void > {
	for (;;) {
		const running = element
			.getAnimations()
			.filter(
				( one ) =>
					'finished' !== one.playState &&
					'idle' !== one.playState &&
					Number.isFinite(
						one.effect?.getComputedTiming().endTime ?? 0
					)
			);
		if ( 0 === running.length ) {
			return;
		}
		await Promise.all(
			running.map( ( one ) => one.finished.catch( () => undefined ) )
		);
	}
}

/**
 * Waits in the page for the element's transitions to finish, before a test reads a colour or a size they move.
 *
 * @param locator The element.
 */
export async function transitionsFinished( locator: Locator ): Promise< void > {
	await locator.evaluate( animationsFinished );
}
