/**
 * "Not sure? Help me pick a width" (#381, D-3885 to D-3889): a shoe size, a height or "I don't know the size" is a
 * button of the step's form, and the server answers with the width, one line saying why, and where none is in stock
 * the nearest widths that have decks. The kit's decks come in 8″ (6 decks) and 8.25″.
 */
import { type Locator, type Page } from '@playwright/test';
import { axe } from './support/axe';
import { overflows } from './support/builder-layout';
import { builderReady, expect, inLocale, test } from './support/test';
import { shelf } from './support/shelf';

/**
 * The deck step, its question answered.
 *
 * @param page The page.
 * @param who  Who the board is for, as the question's button sends it.
 */
async function deckFor( page: Page, who: string ) {
	const url = new URL( shelf().page );
	url.searchParams.set( 'cbuild[step]', 'deck' );
	url.searchParams.set( 'cbuild[_for]', who );
	await page.goto( url.toString() );
	await builderReady( page );
}

/**
 * Presses a button of the help, by what it sends.
 *
 * @param page  The page.
 * @param value What the button sends as `cbuild[_fit]`.
 */
async function press( page: Page, value: string ) {
	await page
		.locator( `.cbuild-width__guide button[value="${ value }"]` )
		.click();
}

/**
 * Follows a control by the keyboard: focus on it, then Enter, as a shopper who reached it by Tab does. Where focus
 * goes after a press is a keyboard user's outcome: a pointer's press focuses no button or link in Safari on macOS, so
 * a test that clicked and then read focus failed on the Mac's WebKit and passed on Linux's (#417).
 *
 * @param control The button or link.
 */
async function enter( control: Locator ) {
	await control.focus();
	await control.press( 'Enter' );
}

test.describe( 'Help me pick a width (#381)', () => {
	test( 'opens for a first board, and a shoe size is answered with the width and why, said and focused', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		await deckFor( page, 'first' );
		const guide = page.locator( '.cbuild-width__guide' );
		await expect( guide ).toHaveAttribute( 'open', '' );
		await expect( guide.locator( '.cbuild-width__help' ) ).toHaveCount( 2 );
		await expect(
			guide.locator( '.cbuild-width__help' ).nth( 1 ).locator( 'button' ),
			'the four rows of the height chart'
		).toHaveCount( 4 );
		await expect( guide.locator( '.cbuild-width__said' ) ).toBeHidden();

		// 8.5 to 9 rides 8″ to 8.25″: both are in stock, the narrower as near the middle. Pressed by the keyboard, so
		// focus is read where a keyboard user has it on every engine (#417).
		await enter( guide.locator( 'button[value="shoe-2"]' ) );
		const why = guide.locator( '.cbuild-width__why' );
		await expect( why ).toBeVisible();
		await expect( why ).toContainText(
			inLocale( info.project.name, '8″' )
		);
		await expect(
			guide.locator( 'button[value="shoe-2"]' )
		).toHaveAttribute( 'aria-pressed', 'true' );
		if ( javaScriptEnabled ) {
			// The press stays on the step: focus stays on the button, and the region says the answer (D-3889).
			await expect(
				guide.locator( 'button[value="shoe-2"]' )
			).toBeFocused();
			await expect( page.locator( '.cbuild__status' ) ).toHaveText(
				( await why.textContent() ) ?? 'none'
			);
			await expect( page, 'the answer is not the build' ).not.toHaveURL(
				/_fit/
			);
		} else {
			// A new page: focus lands on the answer.
			await expect( why ).toBeFocused();
		}
		// axe runs as a script in the page.
		if ( info.project.name !== 'no-js' ) {
			await axe( page, 'the width help', '.cbuild-width__guide' );
		}

		// The suggested width is the question's own button.
		await guide
			.locator( '.cbuild-width__said .cbuild-width__option' )
			.click();
		await expect( page ).toHaveURL( /cbuild%5B_width%5D=8in/ );
		await expect( page.locator( '.cbuild-width__chosen' ) ).toContainText(
			inLocale( info.project.name, '8″' )
		);
	} );

	test( 'a height with no deck in stock names the nearest width that has, with its count', async ( {
		page,
	}, info ) => {
		await deckFor( page, 'gift' );
		// The M23 walkthrough's W7 (D-4036): the question is the rider's, so a gift's asks what width they ride.
		await expect(
			page.locator( '.cbuild-width > .cbuild-width__legend' )
		).toHaveText(
			/^(What width do they ride\?|Quelle largeur cette personne roule-t-elle\u00a0\?)$/
		);
		// 5′3″ and under rides 7″ to 7.75″, which the kit has none of.
		await press( page, 'height-0' );
		const said = page.locator( '.cbuild-width__said' );
		await expect( said.locator( '.cbuild-width__why' ) ).toContainText(
			inLocale( info.project.name, '7.75″' )
		);
		const nearest = said.locator( '.cbuild-width__option' );
		await expect( nearest, 'only wider: nothing narrower' ).toHaveCount(
			1
		);
		await expect( nearest ).toContainText( '6' );
		await expect( nearest ).toContainText(
			inLocale( info.project.name, '8″' )
		);
	} );

	test( 'I don’t know the size names the kit’s most common width, 8.25″ unless the shop sets another', async ( {
		page,
	}, info ) => {
		await deckFor( page, 'first' );
		await press( page, 'common' );
		await expect(
			page.locator( '.cbuild-width__said .cbuild-width__option' )
		).toContainText( inLocale( info.project.name, '8.25″' ) );
	} );

	test( 'is a closed link for a skater and after Skip, drawn only once followed (D-4000)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		for ( const who of [ 'skate', 'skip' ] ) {
			await deckFor( page, who );
			const guide = page.locator( '.cbuild-width__guide' );
			const ask = page.locator( '.cbuild-width__ask a' );
			await expect( guide, who ).toBeHidden();
			await expect( ask, who ).toBeVisible();
			await expect(
				guide.locator( '.cbuild-width__help' ),
				`${ who }: none of the help drawn`
			).toHaveCount( 0 );
		}
		// A mark on the page, which a page load would lose.
		await page.evaluate( () => {
			document.documentElement.dataset.cbuildKept = '1';
		} );
		// By the keyboard, whose focus the guide takes from the link on every engine (#417).
		await enter( page.locator( '.cbuild-width__ask a' ) );
		const guide = page.locator( '.cbuild-width__guide' );
		await expect( guide ).toHaveAttribute( 'open', '' );
		await expect( guide.locator( '.cbuild-width__help' ) ).toHaveCount( 2 );
		await expect( page.locator( '.cbuild-width__ask' ) ).toBeHidden();
		if ( javaScriptEnabled ) {
			// Followed in place: the store's answer, no page load.
			await expect( page.locator( 'html' ) ).toHaveAttribute(
				'data-cbuild-kept',
				'1'
			);
			await expect(
				guide.locator( 'summary' ),
				'focus on the guide the link gave way to'
			).toBeFocused();
		}
		// A press from the guide opened so is answered as from one open for a first board.
		await press( page, 'common' );
		await expect(
			page.locator( '.cbuild-width__said .cbuild-width__option' ).first()
		).toBeVisible();
	} );

	test( 'fits 320 px with an answer and the nearest widths shown', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 700 } );
		await deckFor( page, 'first' );
		await press( page, 'height-0' );
		await expect(
			page.locator( '.cbuild-width__said .cbuild-width__option' )
		).toHaveCount( 1 );
		expect( await overflows( page ) ).toEqual( [] );
	} );
} );
