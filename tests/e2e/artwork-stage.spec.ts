/**
 * The deck step's artwork state on the stage (#375, Zach's comment of 20 Dec; D-3880, D-3881): the editor in the 3D
 * view's or the board's place, Preview in 3D, the picture back once the state ends, and on a phone the stage the page's
 * first block at its full height.
 */
import { axe } from './support/axe';
import { builderReady, expect, test, Page } from './support/test';
import {
	choosing,
	clearUploads,
	deckStep,
	fixture,
	upload,
} from './support/graphic-editor';
import { graphicsRemoved } from './support/uploads';
import { linkTo } from './support/builder';
import { drawsWebGL } from './support/webgl';

clearUploads();

test.afterEach( () => graphicsRemoved() );

/**
 * The stage, the editor in it and the picture beside it.
 *
 * @param page The page.
 */
function stage( page: Page ) {
	const held = page.locator( '.cbuild__stage' );
	return {
		held,
		editor: held.locator( '> #cbuild-graphic' ),
		picture: held.locator( '> .cbuild-picture' ),
	};
}

test.describe( 'the artwork state on the stage (#375)', () => {
	test( 'draws the editor in the stage in the picture’s place, the picked deck and Next in the panel', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		await page.goto( deckStep() );
		await builderReady( page );
		const { held, editor, picture } = stage( page );
		await expect( held ).toHaveClass( /cbuild__stage--artwork/ );
		await expect( editor ).toBeVisible();
		await expect( picture ).toBeHidden();
		await expect( page.locator( '#cbuild-graphic' ) ).toHaveCount( 1 );
		// The panel keeps the picked deck as the summary, Choose a different deck and the step's Next.
		const panel = page.locator( '.cbuild__panel' );
		await expect(
			panel.locator( '.cbuild-card__choose:visible' )
		).toHaveCount( 1 );
		await expect(
			panel.locator( '.cbuild-cards > li:visible' )
		).toHaveCount( 1 );
		await expect(
			page.locator( '.cbuild-bar__next:visible' )
		).toBeVisible();
		// The list's own controls give way with its cards (#406): no count or Show more under the summary. Show sold out
		// is not read here: every builder-test deck is in stock, so it is hidden whatever the state does (TJS-19);
		// ArtworkStateTest holds that it gives way.
		await expect( panel.locator( '.cbuild-step__more' ) ).toBeHidden();
		// Without the script, the editor's plain form, in the stage.
		if ( false === javaScriptEnabled ) {
			await expect(
				editor.locator( '.cbuild-graphic__upload button[type=submit]' )
			).toBeVisible();
		} else {
			await axe( page, 'the editor on the stage', '.cbuild__stage' );
		}
		// The cards asked for again: the picture holds the stage, the editor gone from it.
		await page.goto( choosing() );
		await builderReady( page );
		await expect( held ).not.toHaveClass( /cbuild__stage--artwork/ );
		await expect( editor ).toBeHidden();
		await expect( picture ).toBeVisible();
		// And the list's count is back with them (#406).
		await expect( panel.locator( '.cbuild-step__count' ) ).toBeVisible();
		info.annotations.push( {
			type: 'stage',
			description: 'the editor in the stage, the picture with the cards',
		} );
	} );

	test( 'focuses the editor at the pick, previews in 3D and gives the stage back at Next', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		test.skip(
			! javaScriptEnabled,
			'Focus and the preview are the script’s.'
		);
		// The deck step at a width, nothing picked: the picture holds the stage, which on a phone takes no room until
		// there is a part to show (#444, D-4291).
		await page.goto(
			linkTo( { _width: '8in', step: 'deck' }, fixture().graphic.page )
		);
		await builderReady( page );
		const { held, editor, picture } = stage( page );
		await expect( picture ).toBeAttached();
		await expect( picture ).toBeVisible( {
			visible: ! info.project.name.endsWith( '-phone' ),
		} );
		const deck = String( fixture().parts[ 'builder-test-deck-8-0' ] );
		// The deck picked: the artwork state begins, and the editor has focus (WCAG 2.4.3).
		await page
			.locator( `.cbuild-card__control[value="${ deck }"]` )
			.check();
		await expect( page.locator( '#cbuild-graphic' ) ).toBeFocused();
		await expect( held ).toHaveClass( /cbuild__stage--artwork/ );
		await expect( editor ).toBeVisible();
		await expect( picture ).toBeHidden();
		await upload( page );
		// Preview in 3D, where the kit shows the 3D view and the browser draws WebGL 2 (D-538): the picture holds the stage until Back to your artwork.
		const preview = editor.locator( '.cbuild-graphic__preview' );
		if ( ( await drawsWebGL( page ) ) && ( await preview.isVisible() ) ) {
			await preview.click();
			await expect( held ).toHaveClass( /cbuild__stage--preview/ );
			await expect( picture ).toBeVisible();
			await expect( editor ).toBeHidden();
			await page.locator( '.cbuild-3d__back' ).click();
			await expect( editor ).toBeVisible();
			await expect( preview ).toBeFocused();
			await preview.click();
			await expect( picture ).toBeVisible();
		}
		// Next, the preview on or not: the next step, the picture back on the stage, the way back to the artwork gone.
		await page.locator( '.cbuild-bar__next:visible' ).click();
		await expect( page ).toHaveURL( /cbuild%5Bstep%5D=trucks/ );
		await expect( page.locator( '.cbuild__heading' ) ).toBeFocused();
		await expect( held ).not.toHaveClass(
			/cbuild__stage--(artwork|preview)/
		);
		await expect( picture ).toBeVisible();
		await expect( editor ).toBeHidden();
		await expect( page.locator( '.cbuild-3d__back' ) ).toBeHidden();
		// Back to the deck: the artwork state again, the editor, not the preview, on the stage.
		await page.goBack();
		await expect( held ).toHaveClass( /cbuild__stage--artwork/ );
		await expect( editor ).toBeVisible();
		await expect( held ).not.toHaveClass( /cbuild__stage--preview/ );
	} );

	test( 'ends the artwork at Choose a different deck, the picture back with the cards', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The no-js test follows the link.' );
		await page.goto( deckStep() );
		await builderReady( page );
		const { held, editor, picture } = stage( page );
		await page.locator( '.cbuild-card__choose:visible' ).click();
		// The cards asked for: the step's form carries the ask (D-3804).
		await expect( page.locator( '[name="cbuild[_choose]"]' ) ).toHaveCount(
			1
		);
		await expect( held ).not.toHaveClass( /cbuild__stage--artwork/ );
		await expect( picture ).toBeVisible();
		await expect( editor ).toBeHidden();
	} );

	// Zach's comment of 20 Dec: stacked, the stage in the artwork state is the page's first block at its full height,
	// not the band that sticks, so the handles have room; the band again once the cards are asked for.
	test( 'gives the editor the stage at the screen’s full height on a phone, the page’s first block', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.endsWith( '-phone' ),
			'The full-height stage is a phone’s.'
		);
		await page.goto( deckStep() );
		await builderReady( page );
		const { held } = stage( page );
		const laid = () =>
			held.evaluate( ( shown ) => {
				const box = shown.getBoundingClientRect();
				const panel = document
					.querySelector( '.cbuild__panel' )!
					.getBoundingClientRect();
				return {
					position: getComputedStyle( shown ).position,
					height: Math.round( box.height ),
					screen: window.innerHeight,
					first: box.bottom <= panel.top + 1,
				};
			} );
		const artwork = await laid();
		expect( artwork.position ).toBe( 'static' );
		expect( artwork.height ).toBeGreaterThanOrEqual( artwork.screen - 1 );
		expect( artwork.first, 'the stage first, the panel under it' ).toBe(
			true
		);
		await page.goto( choosing() );
		await builderReady( page );
		const cards = await laid();
		expect( cards.position ).toBe( 'sticky' );
		expect( cards.height ).toBeLessThan( cards.screen / 2 );
	} );
} );
