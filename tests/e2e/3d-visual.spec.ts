import { readFileSync } from 'node:fs';
import path from 'node:path';
import type { BrowserContext } from '@playwright/test';
import { test, expect, Page, SITE } from './support/test';

/**
 * Milestone 14: the 3D view's canvas at its fixed places, top, underside, three-quarter and the graphic close-up; side
 * on, level with the deck's edge; on the dark scheme; and with a kickflip held in the air. Each is the scene contract's fixture with its graphic and grip,
 * pinned through `cbuild_scene` (tests/e2e/mu-plugins/cbuild-e2e-scene.php). Reduced motion puts the camera there at
 * once. Only `bash tools/visual.sh` runs these, in Playwright's Linux container, where Chromium
 * draws WebGL in software (SwiftShader): the same pixels on every run there, and pictures a Mac's GPU would not match.
 *
 * Tolerance: none, by Playwright's default colour threshold (D-590). SwiftShader in the pinned container draws the same
 * pixels on every run: 30 of 30 runs matched with no tolerance at all. The 1 % this held to until 1.5.0 let a mirrored
 * Top through in 1.4.0 (F43), a nearly symmetric board changing few pixels. A change of Playwright's image, which
 * brings another SwiftShader, remakes the baselines on purpose.
 */
const EXACT = { maxDiffPixels: 0 } as const;

const fixture = () =>
	JSON.parse(
		readFileSync(
			path.join( process.cwd(), 'tmp', 'e2e-builder.json' ),
			'utf8'
		)
	) as { parts: Record< string, number >; three: { page: string } };

/**
 * Wait until the view draws nothing more, read through its probe.
 *
 * @param page The page.
 */
async function still( page: Page ) {
	let last = -2;
	await expect
		.poll(
			async () => {
				const now = await page.evaluate(
					() =>
						(
							window as Window & {
								cbuildProbe?: {
									probe: () => { frames: number };
								};
							}
						 ).cbuildProbe?.probe().frames ?? -1
				);
				const same = now === last && now > 0;
				last = now;
				return same;
			},
			{ intervals: [ 600 ], timeout: 20_000 }
		)
		.toBe( true );
}

/**
 * Open the 3D view on the 3D kit's page, with the probe on and reduced motion, and wait until it is still.
 *
 * @param page    The page.
 * @param context The browser's context.
 * @param scheme  The site's colours, as the e2e theme plugin gives them by cookie.
 * @param scene   The pinned scene, or the same with the wheels' faces from a photo (M15).
 */
async function opened(
	page: Page,
	context: BrowserContext,
	scheme: 'light' | 'dark' = 'light',
	scene: 'pinned' | 'faces' = 'pinned'
) {
	await context.addCookies( [
		{ name: 'cbuild_e2e_scene', value: scene, url: SITE },
		{ name: 'cbuild_e2e_scheme', value: scheme, url: SITE },
	] );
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
	await page.emulateMedia( { reducedMotion: 'reduce', colorScheme: scheme } );
	await page.setViewportSize( { width: 1280, height: 900 } );
	const url = new URL( fixture().three.page );
	for ( const [ slot, sku ] of [
		[ 'deck', 'builder-test-deck-8-0' ],
		[ 'trucks', 'builder-test-trucks-139' ],
		[ 'wheels', 'builder-test-wheels-52' ],
	] as const ) {
		url.searchParams.set(
			`cbuild[${ slot }]`,
			String( fixture().parts[ sku ] )
		);
	}
	url.searchParams.set( 'cbuild[step]', 'wheels' );
	await page.goto( url.toString() );
	await page.getByRole( 'button', { name: 'View in 3D' } ).click();
	await still( page );
}

test( 'the 3D view at its fixed places', async ( { page, context } ) => {
	await opened( page, context );
	const frame = page.locator( '.cbuild-3d__frame' );
	const places = page.getByRole( 'group', { name: 'Views of the board' } );
	for ( const [ name, file ] of [
		[ 'Reset view', 'three-quarter' ],
		[ 'Top', 'top' ],
		[ 'Underside', 'underside' ],
		[ 'Graphic close-up', 'close-up' ],
	] as const ) {
		await places.getByRole( 'button', { name, exact: true } ).click();
		await still( page );
		await expect( frame ).toHaveScreenshot( `3d-${ file }.png`, EXACT );
	}
} );

// 1.4.0: side on, the camera level with the deck's edge, so the plies show between the top and the bottom and nothing
// shows through them (D-505). From the top, nine of the keys' tilts of 10 degrees bring the camera down level with the
// point it turns about, 20 mm under the deck's top; the probe holds the board 24 mm lower, so its edge's middle is
// there too, and 330 mm toward the tail, so eight zooms in frame the nose's kick and its tip.
test( 'the 3D view side on, level with the deck’s edge', async ( {
	page,
	context,
} ) => {
	await opened( page, context );
	const frame = page.locator( '.cbuild-3d__frame' );
	await page
		.getByRole( 'group', { name: 'Views of the board' } )
		.getByRole( 'button', { name: 'Top', exact: true } )
		.click();
	await still( page );
	await page.evaluate( () => {
		(
			window as Window & {
				cbuildProbe?: {
					hold: (
						trick: {
							pose: (
								board: {
									position: {
										set: ( ...at: number[] ) => void;
									};
								},
								progress: number
							) => void;
						},
						progress: number
					) => void;
				};
			}
		 ).cbuildProbe!.hold(
			{ pose: ( board ) => board.position.set( -330, 0, -24 ) },
			0
		);
	} );
	await frame.locator( 'canvas' ).focus();
	for ( let at = 0; at < 9; at++ ) {
		await page.keyboard.press( 'ArrowDown' );
	}
	for ( let at = 0; at < 8; at++ ) {
		await page.keyboard.press( '+' );
	}
	await still( page );
	await expect( frame ).toHaveScreenshot( '3d-side.png', EXACT );
} );

// 1.4.0, #171: the Side place, level with the deck's edge and turned a little toward the nose, so both near wheels show
// with the truck and the riser between each and the deck (D-518).
test( 'the 3D view at its Side place', async ( { page, context } ) => {
	await opened( page, context );
	await page
		.getByRole( 'group', { name: 'Views of the board' } )
		.getByRole( 'button', { name: 'Side', exact: true } )
		.click();
	await still( page );
	await expect( page.locator( '.cbuild-3d__frame' ) ).toHaveScreenshot(
		'3d-side-place.png',
		EXACT
	);
} );

// 1.5.0, M15: the wheels' faces from a photo of one wheel, its arrow up on each near wheel, the tread's colour on the
// sides (tests/e2e/fixtures/layers/wheel-face.jpg).
test( 'the wheels’ faces from their photo, at the Side place', async ( {
	page,
	context,
} ) => {
	await opened( page, context, 'light', 'faces' );
	await page
		.getByRole( 'group', { name: 'Views of the board' } )
		.getByRole( 'button', { name: 'Side', exact: true } )
		.click();
	await still( page );
	await expect( page.locator( '.cbuild-3d__frame' ) ).toHaveScreenshot(
		'3d-wheel-faces.png',
		EXACT
	);
} );

// 1.4.0: the view's ground is the builder's (D-500), so on the dark scheme the board is drawn on the dark ground.
test( 'the 3D view on the dark scheme', async ( { page, context } ) => {
	await opened( page, context, 'dark' );
	await expect( page.locator( '.cbuild-3d__frame' ) ).toHaveScreenshot(
		'3d-dark.png',
		EXACT
	);
} );

// 1.4.0: a kickflip held half over, through the probe, at the same moment on every run (D-502).
test( 'a kickflip in the air', async ( { page, context } ) => {
	await opened( page, context );
	await page.evaluate( () => {
		const probed = (
			window as Window & {
				cbuildProbe?: {
					hold: ( trick: unknown, progress: number ) => void;
					tricks: Record< string, unknown >;
				};
			}
		 ).cbuildProbe!;
		probed.hold( probed.tricks.kickflip, 510 / 1200 );
	} );
	await still( page );
	await expect( page.locator( '.cbuild-3d__frame' ) ).toHaveScreenshot(
		'3d-kickflip.png',
		EXACT
	);
} );
