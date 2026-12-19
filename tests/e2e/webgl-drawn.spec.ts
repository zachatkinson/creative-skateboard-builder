import { build, fixture } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import { expect, test } from './support/test';

/**
 * The projects that must draw WebGL 2. Every 3D, AR and tricks test skips where the engine has none (support/webgl.ts),
 * so a browser that lost it would pass them all by skipping. Chromium has it everywhere the suite runs, in software
 * where there is no GPU (SwiftShader, tools/visual.sh and CI's Linux runners); this fails, not skips, where it has not
 * (the 1.12.0 release audit's T-5, D-3731). WebKit's and Firefox's Linux builds have none (#173, D-538, D-2476), so
 * they are not listed: their legs run the fallback tests.
 */
const MUST_DRAW = [ 'chromium-desktop' ];

test.describe( 'WebGL 2 (the 3D tests skip without it)', () => {
	test( 'the engines that must draw it draw it', async ( { page }, info ) => {
		test.skip(
			! MUST_DRAW.includes( info.project.name ),
			'This project is not one that must draw WebGL 2.'
		);
		await page.goto( build( fixture().three.page ) );
		expect(
			await drawsWebGL( page ),
			`${ info.project.name } has no WebGL 2, so every 3D, AR and tricks test would skip and pass`
		).toBe( true );
	} );
} );
