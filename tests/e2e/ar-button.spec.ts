/**
 * See it at real size (milestone 16): the button in the open 3D view, on a device whose own test says it can. Here: when the button shows, hides and sits in view, and the requests it makes.
 */
import { withLook } from './support/look';
import { shiftsOf, movedSaid, recordShifts } from './support/shifts';
import type { BrowserContextOptions } from '@playwright/test';
import { probing, still } from './support/probe';
import { expect, expectedWarnings, test } from './support/test';
import { build, fixture } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import {
	button,
	madeModels,
	offered,
	open,
	quickLooks,
	requested,
	same,
	scriptOnly,
	seen,
} from './support/ar';

// Without a script the 3D view never opens, so See it at real size is never shown (M16.md:202): the server prints its
// block, unseen, with no button a shopper can reach.
test( 'See it at real size is not shown without a script', async ( {
	page,
	javaScriptEnabled,
} ) => {
	test.skip( false !== javaScriptEnabled, 'The no-js project alone.' );
	await page.goto( build( fixture().three.page ) );
	await expect( button( page ) ).toBeHidden();
	await expect( page.locator( '.cbuild-3d__ar-overlay' ) ).toBeHidden();
	await expect( page.locator( '.cbuild-3d__ar-failed' ) ).toBeHidden();
} );

test.describe( 'See it at real size (milestone 16)', () => {
	scriptOnly();

	test( 'is not on the page where the kit turns it off', async ( {
		page,
	} ) => {
		await quickLooks( page );
		await open( page, fixture().three.quiet );
		await expect( page.locator( '.cbuild-3d__ar' ) ).toHaveCount( 0 );
	} );

	test( 'says so, and shows no button, where its code does not load', async ( {
		page,
	}, info ) => {
		// The suite's net holds the warning to have come (D-3430).
		expectedWarnings( info, /See it at real size failed \(quick-look\)\./ );
		await quickLooks( page );
		await page.route( '**/build/builder/ar.js*', ( route ) =>
			route.abort()
		);
		await open( page, fixture().three.page );
		await expect( page.locator( '.cbuild-3d__ar-failed' ) ).toHaveText(
			"The board can't be shown at real size on this device."
		);
		await expect( button( page ) ).toBeHidden();
		await expect( page.locator( '.cbuild__status' ) ).toHaveText(
			"The board can't be shown at real size on this device."
		);
	} );

	// The options audit's N2 (D-1045): a canvas a plugin veils would be handed to Quick Look sharp.
	test( 'stays unseen while a plugin veils the canvas', async ( {
		page,
		context,
	} ) => {
		await withLook( context, {
			veil: String( fixture().parts[ 'builder-test-deck-8-0' ] ),
		} );
		await quickLooks( page );
		await open( page, fixture().three.page );
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toHaveClass(
			/is-flagged/
		);
		// The model is made however long the device takes (#276, D-2612), and made once: an expect's 5 s ran past
		// on CI's oldest leg (run 50571423547) and at two workers (D-3788), as the button's own waits did before
		// madeModels() (D-3002).
		await madeModels( page, 1 );
		expect( ( await seen( page ) ).made ).toBe( 1 );
		await expect( button( page ) ).toBeHidden();
	} );

	test( 'hides with the view when it closes', async ( { page } ) => {
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await expect( button( page ) ).toBeHidden();
	} );

	// The plan's tests (M16.md:118-121, 209-215), the milestone 16 review's S14.
	// The plan's layout risk (M16.md:118): the button's place is held unseen until the model is made, so its showing
	// moves nothing. Chromium reports layout shifts; a shift within half a second of the shopper's input is the press's
	// own and left out, as Cumulative Layout Shift leaves it out.
	test( 'moves nothing on the page as it shows', async ( { page } ) => {
		await page.addInitScript( recordShifts, [ '.cbuild' ] );
		await quickLooks( page );
		// Asked before the page opens: what the engine reports is the same on a blank page (D-3775).
		test.skip(
			! ( await page.evaluate( () =>
				PerformanceObserver.supportedEntryTypes?.includes(
					'layout-shift'
				)
			) ),
			'Only Chromium reports layout shifts.'
		);
		await page.goto( build( fixture().three.page ) );
		await page.evaluate( () => document.fonts.ready );
		const at = await page.evaluate( () => performance.now() );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		// The button shows once its model is made, on the page's main thread, which a loaded machine slows past an
		// expect's 5 s (#310, D-2784, as D-2612 found for the banner's test): wait for the model, then look.
		await offered( page );
		// The shifts CLS counts, from the press on (support/shifts.ts, D-3434), read two frames after the button showed,
		// with any the engine has not yet reported (SR-3, D-3589).
		const moved = await shiftsOf( page, { since: at } );
		expect(
			moved.map( ( shift ) => shift.value ),
			movedSaid( moved )
		).toEqual( [] );
	} );

	test( 'hides with the view where the view falls back to the board', async ( {
		page,
	}, info ) => {
		// The suite's net holds the warning to have come (D-3430).
		expectedWarnings( info, /The 3D view stopped \(lost\)\./ );
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		await page.evaluate( () =>
			document
				.querySelector< HTMLCanvasElement >( '.cbuild-3d__canvas' )
				?.getContext( 'webgl2' )
				?.getExtension( 'WEBGL_lose_context' )
				?.loseContext()
		);
		await expect( page.locator( '.cbuild-3d__failed' ) ).toBeVisible();
		await expect( button( page ) ).toBeHidden();
		await expect( page.locator( '.cbuild-3d__ar-failed' ) ).toBeHidden();
	} );

	test( 'has a target of 44 px or more on a phone', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.endsWith( '-phone' ),
			'The phone projects measure the targets.'
		);
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		const box = await button( page ).boundingBox();
		expect( box?.height ).toBeGreaterThanOrEqual( 44 );
		expect( box?.width ).toBeGreaterThanOrEqual( 44 );
	} );

	// F5 (#215, D-1855): on a phone the button sat after the view's rows of buttons, some 200 px under the phone bar
	// with the whole board in sight. It is just under the canvas, before the rows, so the board in sight above the bar
	// brings the button with it. (The test page's long heading puts the canvas's end at the bar's top as it loads on a
	// 664 px screen, so the board is first brought to the screen's top, as a shopper scrolls to it.)
	test( 'is in sight above the phone bar with the board on a phone, just under the canvas, before the rows', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.endsWith( '-phone' ),
			'The phone projects hold the phone bar.'
		);
		await quickLooks( page );
		await open( page, fixture().three.page );
		await offered( page );
		const canvas = page.locator( '.cbuild-3d__canvas' );
		await canvas.evaluate( ( element ) =>
			window.scrollBy( 0, element.getBoundingClientRect().top )
		);
		const shown = await button( page ).boundingBox();
		const board = await canvas.boundingBox();
		const rows = await page
			.getByRole( 'group', { name: 'Views of the board' } )
			.boundingBox();
		const bar = await page.locator( '.cbuild-bar' ).boundingBox();
		expect( shown!.y ).toBeGreaterThanOrEqual( board!.y + board!.height );
		expect( shown!.y + shown!.height ).toBeLessThanOrEqual( rows!.y );
		expect( shown!.y + shown!.height ).toBeLessThanOrEqual(
			bar ? bar.y : page.viewportSize()!.height
		);
		await expect( button( page ) ).toBeInViewport();
	} );

	// F5 (D-1855, D-2004): with the button under the canvas, a desktop's stage 720 px high ran the canvas's frame over
	// it, and the press went to the canvas; in French, whose longer labels wrap into more rows, it did again under a
	// lower floor. The frame is its row and no more, in any language and at any text size: it ends at or above the
	// first of the camera's rows, and the point at the button's centre is the button's. Asked in the plugin's French
	// (the rtl project keeps its own locale and direction), then again with a theme's text a quarter larger.
	test( 'on a desktop 720 px high, in French or at a larger text size, the canvas runs over nothing under it, and the button takes its press', async ( {
		page,
	}, info ) => {
		test.skip(
			( page.viewportSize()?.width ?? 0 ) < 1024,
			'The desktop widths hold the stage beside the panel.'
		);
		await page.setViewportSize( { width: 1280, height: 720 } );
		await page.setExtraHTTPHeaders(
			'rtl' === info.project.name
				? { 'x-cbuild-e2e-translated': '1' }
				: {
						'x-cbuild-e2e-locale': 'fr_CA',
						'x-cbuild-e2e-translated': '1',
					}
		);
		// Asked before the page opens: the engine's WebGL 2 is the same on a blank page, and a browser with none
		// skips without loading it (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here; the 3D fallback tests cover it.'
		);
		await page.goto( build( fixture().three.page ) );
		await page.locator( '.cbuild-3d__open' ).click();
		const ar = page.locator( '.cbuild-3d__ar-button' );
		await expect( ar ).toBeVisible();
		for ( const size of [ '', '125%' ] ) {
			await page.evaluate( ( fontSize ) => {
				document.documentElement.style.fontSize = fontSize;
			}, size );
			await ar.scrollIntoViewIfNeeded();
			const measured = await page.evaluate( () => {
				const box = ( selector: string ) =>
					document.querySelector( selector )!.getBoundingClientRect();
				const pressed = box( '.cbuild-3d__ar-button' );
				const hit = document.elementFromPoint(
					pressed.left + pressed.width / 2,
					pressed.top + pressed.height / 2
				);
				return {
					frame: box( '.cbuild-3d__frame' ).bottom,
					canvas: box( '.cbuild-3d__canvas' ).bottom,
					row: box( '.cbuild-3d__ar' ).top,
					hit: hit?.closest( '.cbuild-3d__ar-button' )
						? 'the button'
						: ( hit?.className ?? 'nothing' ),
				};
			} );
			const at = size || 'the theme’s own size';
			expect(
				measured.frame,
				`the frame over the camera’s first row, text at ${ at }`
			).toBeLessThanOrEqual( measured.row + 0.5 );
			expect(
				measured.canvas,
				`the canvas past its frame, text at ${ at }`
			).toBeLessThanOrEqual( measured.frame + 0.5 );
			expect(
				measured.hit,
				`what the button’s centre is, text at ${ at }`
			).toBe( 'the button' );
			await ar.click( { trial: true, timeout: 5000 } );
		}
	} );

	// The privacy risk's check (M16.md, Privacy): opening AR sends nothing anywhere a page without it doesn't, but its
	// own script, and never the model; the USDZ is a blob: in the page's memory.
	test( 'makes the same requests with Quick Look as without, but its own chunk', async ( {
		browser,
	}, info ) => {
		const use = info.project.use as BrowserContextOptions;
		const without = await requested( browser, use, async ( page ) => {
			await probing( page );
			await open( page, fixture().three.page );
			// Every request the view makes is made once it is still: its textures in, the room lit (TEST-3, D-3201).
			await still( page );
		} );
		const withAr = await requested( browser, use, async ( page ) => {
			await probing( page );
			await quickLooks( page );
			await open( page, fixture().three.page );
			await offered( page );
			await button( page ).click();
			expect( ( await seen( page ) ).clicked ).toBe( 1 );
		} );
		same( without, withAr );
	} );
} );
