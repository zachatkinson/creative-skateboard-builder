import type { Page } from '@playwright/test';

/**
 * Whether the engine draws WebGL 2 here; shared by every spec that opens the 3D view. CI's Linux Firefox has none
 * (#173, D-538, D-2476), so a test that needs the 3D stage says so, and the fallback tests cover that path.
 *
 * @param page The page.
 */
export const drawsWebGL = ( page: Page ): Promise< boolean > =>
	page.evaluate(
		() => null !== document.createElement( 'canvas' ).getContext( 'webgl2' )
	);
