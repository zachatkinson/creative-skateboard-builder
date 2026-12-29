import type { Page } from '@playwright/test';
import { WAIT_POLLING } from './expect';

/**
 * Wait until the stylesheet's own timer for a page whose script never came has run out: its animation named `name`,
 * which ends as the 4 s wait (`$settle`) is up, finished. A fixed 4.5 s stood here (TEST-3, D-3201), which a loaded
 * machine's late first paint could outrun. Only a run with a fill stays in `getAnimations()` once over: the shelf's
 * filters' does, and the graphic editor's too since its run fills both ways (D-4224), though its test still reads the
 * room's heights, what the run is for (ROT-F-705).
 *
 * @param page The page.
 * @param name The animation's name.
 */
export const lifted = ( page: Page, name: string ) =>
	page.waitForFunction(
		( named ) => {
			const runs = document
				.getAnimations()
				.filter(
					( one ) => ( one as CSSAnimation ).animationName === named
				);
			return (
				runs.length > 0 &&
				runs.every( ( one ) => 'finished' === one.playState )
			);
		},
		name,
		{ timeout: 15_000, polling: WAIT_POLLING }
	);
