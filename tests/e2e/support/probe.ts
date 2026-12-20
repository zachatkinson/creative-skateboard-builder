/**
 * The 3D view's probe, for a browser test (M14): what the stage drew and holds, read through `window.cbuildProbe`,
 * which the view sets only where the page's root carries `data-cbuild-probe`.
 *
 * A test waits for the view to be still by the stage's own word (TEST-2, #325, D-3200): its first frame drawn, the
 * room lit, every texture asked for arrived or refused, and no frame owed. It read the frame count twice, 600 ms
 * apart, before, and a texture or the room's light that came later than that, as a loaded machine's did, was read
 * as still and the picture taken without it.
 */
import type { Page } from '@playwright/test';
import { expect } from './expect';

/** What a test reads of the view. */
export interface Probe {
	frames: number;
	geometries: number;
	textures: number;
	groups: Record< string, string >;
	closed: boolean;
	playing: boolean;
	board: number[];
	camera: number[];
	maple: string;
	/** Whether the view draws nothing more as it is. */
	still: boolean;
	/** Whether the canvas is on the screen, as the browser last told the view. */
	seen: boolean;
}

/**
 * Turn the view's probe on, before the page's scripts run.
 *
 * @param page The page.
 */
export async function probing( page: Page ): Promise< void > {
	await page.addInitScript( () => {
		const mark = () =>
			document.documentElement?.setAttribute( 'data-cbuild-probe', '' );
		if ( document.documentElement ) {
			mark();
		} else {
			document.addEventListener( 'readystatechange', mark, {
				once: true,
			} );
		}
	} );
}

/**
 * What the view holds now, or null where no view is open with its probe on.
 *
 * @param page The page.
 */
export const probe = ( page: Page ): Promise< Probe | null > =>
	page.evaluate(
		() =>
			(
				window as Window & { cbuildProbe?: { probe: () => Probe } }
			 ).cbuildProbe?.probe() ?? null
	);

/**
 * The frames the view has drawn, or -1 where no view is open with its probe on.
 *
 * @param page The page.
 */
export const frames = async ( page: Page ): Promise< number > =>
	( await probe( page ) )?.frames ?? -1;

/**
 * Wait until the view draws nothing more, by its probe's word: within the 20 s the frame count's wait had.
 *
 * @param page The page.
 */
export async function still( page: Page ): Promise< void > {
	await expect
		.poll( async () => ( await probe( page ) )?.still, {
			message: 'the 3D view is still: drawn, lit, its textures in',
			timeout: 20_000,
		} )
		.toBe( true );
}

/**
 * Wait until the browser has told the view whether its canvas is on the screen, as `on` says: a frame asked for waits
 * on that word, which comes at the browser's next look, not at the scroll (TEST-3, D-3201).
 *
 * @param page The page.
 * @param on   Whether the canvas is on the screen.
 */
export async function onScreen( page: Page, on: boolean ): Promise< void > {
	await expect
		.poll( async () => ( await probe( page ) )?.seen, {
			message: `the view hears its canvas is ${
				on ? 'on' : 'off'
			} the screen`,
		} )
		.toBe( on );
}
