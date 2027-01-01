/**
 * #420 (D-4124): the deck step starts on "What width do you ride?" alone: its widths, All widths and "I don't know",
 * which opens the sizing chart. With the script the chart is a modal dialog: focus stays inside it, Escape closes it
 * and focus comes back to "I don't know", and a width picked from its answer closes it. Without the script the link
 * loads the step with the chart drawn open in place. The shelf kit's decks come in 8″ and 8.25″.
 */
import { type Locator, type Page } from '@playwright/test';
import { axe } from './support/axe';
import { overflows } from './support/builder-layout';
import { isRoute } from './support/builder';
import { builderReady, expect, test } from './support/test';
import { shelf } from './support/shelf';

/** The words the test reads, in English and in the fr_CA translation. */
const WORDS = {
	question: /^(What width do you ride\?|Quelle largeur roulez-vous\u00a0\?)$/,
	unsure: /^(I don't know|Je ne sais pas)$/,
	heading: /^(Help me pick a width|Aidez-moi à choisir une largeur)$/,
	close: /^(Close|Fermer)$/,
};

/**
 * The deck step at its start.
 *
 * @param page The page.
 * @param who  A 1.13.0 link's answer of who the board is for, which is read as none.
 */
async function start( page: Page, who = '' ) {
	const url = new URL( shelf().page );
	if ( '' !== who ) {
		url.searchParams.set( 'cbuild[_for]', who );
	}
	await page.goto( url.toString() );
	await builderReady( page );
}

/**
 * The deck step, reached from another page: the address Back from the step goes to.
 *
 * @param page The page.
 */
async function fromAnotherPage( page: Page ): Promise< string > {
	await page.goto( new URL( '/', shelf().page ).toString() );
	const before = page.url();
	const url = new URL( shelf().page );
	url.searchParams.set( 'cbuild[step]', 'deck' );
	await page.goto( url.toString() );
	await builderReady( page );
	return before;
}

/**
 * "I don't know", among the widths.
 *
 * @param page The page.
 */
const unsure = ( page: Page ): Locator =>
	page.locator( '.cbuild-width__options .cbuild-width__ask a' );

test.describe( 'The deck step starts on the width (#420)', () => {
	test( 'asks the width alone, with I don’t know beside the widths and nothing else', async ( {
		page,
	} ) => {
		await start( page );
		await expect( page.locator( '.cbuild-for' ) ).toHaveCount( 0 );
		await expect( page.locator( '.cbuild-bar__for' ) ).toHaveCount( 0 );
		await expect(
			page.locator( '.cbuild-width > .cbuild-width__legend' )
		).toHaveText( WORDS.question );
		await expect(
			page.locator( '.cbuild-width__option' ).first()
		).toBeVisible();
		await expect( unsure( page ) ).toHaveText( WORDS.unsure );
		await expect( unsure( page ) ).toBeVisible();
		// No table, no shoe or height buttons.
		await expect( page.getByRole( 'table' ) ).toHaveCount( 0 );
		await expect( page.locator( '.cbuild-width__help' ) ).toHaveCount( 0 );
		await expect( page.locator( '.cbuild-width__guide' ) ).toBeHidden();
		expect( await overflows( page ) ).toEqual( [] );
	} );

	test( 'a link that says who the board is for starts the same', async ( {
		page,
	} ) => {
		await start( page, 'gift' );
		await expect(
			page.locator( '.cbuild-width > .cbuild-width__legend' )
		).toHaveText( WORDS.question );
		await expect( page.locator( '.cbuild-width__guide' ) ).toBeHidden();
		await expect(
			page.locator( '.cbuild-guide__summary' )
		).not.toHaveClass( /cbuild-button/ );
	} );

	test( 'I don’t know opens the sizing chart, a modal that keeps focus and closes on Escape', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await start( page );
		const chart = page.locator( 'dialog.cbuild-width__guide' );
		await unsure( page ).focus();
		await unsure( page ).press( 'Enter' );
		await expect( chart ).toBeVisible();
		await expect(
			page.getByRole( 'heading', { name: WORDS.heading } )
		).toBeVisible();
		await expect( chart.getByRole( 'table' ) ).toBeVisible();
		await expect( chart.locator( '.cbuild-width__help' ) ).toHaveCount( 2 );
		await expect(
			chart.getByRole( 'link', { name: WORDS.close } )
		).toBeVisible();
		if ( ! javaScriptEnabled ) {
			// The page the link loads; with the script, the chart's own entry, at the same address (#425, D-4230).
			await expect( page ).toHaveURL( /cbuild(%5B|\[)_fit(%5D|\])=open/ );
			// Without the script it is drawn open in the page, in place, and Close is a link back.
			expect(
				await chart.evaluate( ( node ) =>
					( node as HTMLDialogElement ).matches( ':modal' )
				)
			).toBe( false );
			await chart.getByRole( 'link', { name: WORDS.close } ).click();
			await expect( chart ).toBeHidden();
			await expect( unsure( page ) ).toBeVisible();
			return;
		}
		await expect
			.poll( () =>
				chart.evaluate( ( node ) =>
					( node as HTMLDialogElement ).matches( ':modal' )
				)
			)
			.toBe( true );
		await expect( chart ).toHaveAccessibleName( WORDS.heading );
		await axe(
			page,
			'the open sizing chart',
			'dialog.cbuild-width__guide'
		);
		// Focus stays inside: the page behind is inert, so Tab reaches none of it. Past the chart's last control a
		// browser moves focus out to its own toolbar, where the page has none (body), and on into the chart again.
		const where = () =>
			page.evaluate( () => {
				const { body } = document;
				const now = body.ownerDocument.activeElement;
				if ( null === now || now === body ) {
					return 'none';
				}
				return null === now.closest( 'dialog.cbuild-width__guide' )
					? `outside: ${ now.outerHTML.slice( 0, 80 ) }`
					: 'inside';
			} );
		// Out to the toolbar once, then in again: focus left on body Tab after Tab is no trap (RR-J-8).
		let was = '';
		for ( let at = 0; at < 14; at++ ) {
			await page.keyboard.press( 'Tab' );
			const now = await where();
			expect( [ 'inside', 'none' ], `Tab ${ at + 1 }` ).toContain( now );
			expect(
				'none' === was && 'none' === now,
				`Tab ${ at + 1 }: not on body twice in a row`
			).toBe( false );
			was = now;
		}
		await page.keyboard.press( 'Escape' );
		await expect( chart ).toBeHidden();
		await expect( unsure( page ) ).toBeFocused();
		await expect( page ).not.toHaveURL( /_fit/ );
	} );

	test( 'a width picked from the chart’s answer sets it and closes the chart', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await start( page );
		await unsure( page ).click();
		const chart = page.locator( 'dialog.cbuild-width__guide' );
		await expect( chart ).toBeVisible();
		// 8.5 to 9 rides 8″ to 8.25″, both in stock.
		await chart.locator( 'button[value="shoe-2"]' ).click();
		const answer = chart.locator( '.cbuild-width__said .cbuild-chip' );
		await expect( answer.first() ).toBeVisible();
		if ( javaScriptEnabled ) {
			await expect
				.poll(
					() =>
						chart.evaluate( ( node ) =>
							( node as HTMLDialogElement ).matches( ':modal' )
						),
					'still a modal with its answer'
				)
				.toBe( true );
		}
		// By the keyboard, so focus is read where a keyboard user has it on every engine (#417): on the width chosen, not
		// on "I don't know", which folds away with the question (RR-J-3).
		await answer.first().focus();
		await answer.first().press( 'Enter' );
		await expect( chart ).toBeHidden();
		await expect( page.locator( '.cbuild-width__chosen' ) ).toBeVisible();
		if ( javaScriptEnabled ) {
			await expect(
				page.locator( '.cbuild-width__chosen' ),
				'focus on the width chosen'
			).toBeFocused();
		}
		await expect( page.locator( '.cbuild-width__chosen' ) ).toContainText(
			/8(,|\.)?(25)?″/
		);
		await expect(
			page.locator( '.cbuild-cards > li' ).first()
		).toBeVisible();
	} );

	// #425 (D-4230): opening the chart made an entry at the step's address, and closing it another, so Back after it
	// changed nothing. The chart has its own entry now, which Close and Escape go Back from.
	test( 'has its own entry: Back closes it, Forward opens it again, and one Back after it is closed leaves the step', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'the store’s history alone' );
		const before = await fromAnotherPage( page );
		const chart = page.locator( 'dialog.cbuild-width__guide' );
		const entries = () => page.evaluate( () => window.history.length );
		await unsure( page ).click();
		await expect( chart ).toBeVisible();
		await expect( page ).toHaveURL( /cbuild(%5B|\[)_fit(%5D|\])=open/ );
		const open = await entries();
		await chart.locator( 'button[value="shoe-2"]' ).click();
		await expect(
			chart.locator( '.cbuild-width__said .cbuild-chip' ).first()
		).toBeVisible();
		expect( await entries(), 'a size asked makes no entry' ).toBe( open );
		await page.goBack();
		await expect( chart, 'Back closes it' ).toBeHidden();
		await expect( page ).not.toHaveURL( /_fit/ );
		await page.goForward();
		await expect( chart, 'Forward opens it again' ).toBeVisible();
		await chart.getByRole( 'link', { name: WORDS.close } ).click();
		await expect( chart ).toBeHidden();
		await expect( page ).not.toHaveURL( /_fit/ );
		await expect( unsure( page ) ).toBeFocused();
		await unsure( page ).click();
		await expect( chart ).toBeVisible();
		// The close goes Back to the step, whose view the store asks for again: the test's own Back waits for that
		// answer, as a test that reads the page waits for its answer (D-3206). Made at once, in Firefox and WebKit it
		// left the page on the step (CI run 52647566148).
		const back = page.waitForResponse( ( r ) => isRoute( r.url() ) );
		await page.keyboard.press( 'Escape' );
		await expect( chart ).toBeHidden();
		await expect( page ).not.toHaveURL( /_fit/ );
		await back;
		await page.goBack();
		await expect( page, 'one Back leaves the step' ).toHaveURL( before );
	} );

	// The shopper's side of the test above: a Back pressed while the step's view, asked at the chart's close, is still
	// on its way leaves the step all the same, on every engine (#436).
	test( 'closed, one Back leaves the step before the shop has answered the close', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'the store’s history alone' );
		const before = await fromAnotherPage( page );
		const chart = page.locator( 'dialog.cbuild-width__guide' );
		await unsure( page ).click();
		await expect( chart ).toBeVisible();
		await expect( page ).toHaveURL( /_fit/ );
		// The close's answer is held until the shopper's Back is made.
		const held: Array< () => Promise< void > > = [];
		const asked = new Promise< void >( ( resolve ) => {
			void page.route( isRoute, ( route ) => {
				held.push( () => route.continue().catch( () => undefined ) );
				resolve();
			} );
		} );
		await page.keyboard.press( 'Escape' );
		await expect( chart ).toBeHidden();
		await expect( page ).not.toHaveURL( /_fit/ );
		await asked;
		await page.goBack();
		await expect( page, 'one Back leaves the step' ).toHaveURL( before );
		await Promise.all( held.map( ( release ) => release() ) );
	} );

	// A page drawn with the chart open, as a shared link or a page without the script left it: its close makes no entry
	// with the chart open behind it, even with "I don't know" pressed again before the shop has answered the close.
	test( 'drawn open, is closed for good: one Back after it leaves the step, however soon it is opened again', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'the store’s history alone' );
		const chart = page.locator( 'dialog.cbuild-width__guide' );
		for ( const soon of [ false, true ] ) {
			await page.goto( new URL( '/', shelf().page ).toString() );
			const before = page.url();
			const url = new URL( shelf().page );
			url.searchParams.set( 'cbuild[step]', 'deck' );
			url.searchParams.set( 'cbuild[_fit]', 'open' );
			await page.goto( url.toString() );
			await builderReady( page );
			await expect( chart ).toBeVisible();
			// The close's answer is held until "I don't know" is pressed and the chart closed again, so the race the
			// pass is named for is run on any site, however fast (the 1.15.0 audit's T-1, D-4265). Only the close's:
			// what "I don't know" asks is answered.
			const held: Array< () => Promise< void > > = [];
			const asked = new Promise< void >( ( resolve ) => {
				if ( ! soon ) {
					resolve();
					return;
				}
				void page.route( isRoute, ( route ) => {
					if ( held.length > 0 ) {
						return route.continue().catch( () => undefined );
					}
					held.push( () =>
						route.continue().catch( () => undefined )
					);
					resolve();
				} );
			} );
			await page.keyboard.press( 'Escape' );
			await expect( chart ).toBeHidden();
			if ( soon ) {
				await asked;
				// Before the close's answer is in.
				await unsure( page ).click();
				await expect( chart ).toBeVisible();
				await page.keyboard.press( 'Escape' );
				await expect( chart ).toBeHidden();
				await Promise.all( held.map( ( release ) => release() ) );
				await page.unroute( isRoute );
			}
			await expect( page ).not.toHaveURL( /_fit/ );
			await page.goBack();
			await expect( page, `soon: ${ soon }` ).toHaveURL( before );
		}
	} );
} );

/**
 * #429 (D-4242): on a phone the deck step's first screen shows its question. The builder is placed where the demo's
 * theme puts it, under a 126 px header, as Cowork measured. From 1.16.0 down to an iPhone SE's 375 by 548 in Safari
 * too, the question and its first row of widths, in English, the plugin's French and right to left (#444, D-4291):
 * until a part is picked the stage takes no room, and the step's lead is under the widths.
 */
test.describe( 'A phone’s first screen holds the deck step’s question (#429)', () => {
	const screens = [
		{ width: 390, height: 664 },
		{ width: 375, height: 548 },
	];
	const reads = [
		'.cbuild-width > .cbuild-width__legend',
		'.cbuild-width__option >> nth=0',
	];
	for ( const language of [
		'English',
		'French',
		'right to left',
	] as const ) {
		for ( const { width, height } of screens ) {
			test( `at ${ width } by ${ height }, in ${ language }`, async ( {
				page,
			} ) => {
				// The plugin's own French too, whose longer words wrap first (W2 of the 1.15.0 walkthrough, D-4250).
				if ( 'French' === language ) {
					await page.setExtraHTTPHeaders( {
						'x-cbuild-e2e-locale': 'fr_CA',
						'x-cbuild-e2e-translated': '1',
					} );
				}
				if ( 'right to left' === language ) {
					await page.setExtraHTTPHeaders( {
						'x-cbuild-e2e-locale': 'he_IL',
					} );
				}
				await page.setViewportSize( { width, height } );
				await start( page );
				await page.evaluate( () => {
					const builder = document.querySelector( '.cbuild' );
					window.scrollBy(
						0,
						( builder?.getBoundingClientRect().top ?? 0 ) - 126
					);
				} );
				const box = async ( selector: string ) => {
					const found = await page.locator( selector ).boundingBox();
					expect( found, selector ).not.toBeNull();
					return found ?? { y: 0, height: 0 };
				};
				const bar = await box( '.cbuild-bar' );
				for ( const question of reads ) {
					const read = await box( question );
					expect(
						read.y + read.height,
						`${ question } above the bar`
					).toBeLessThanOrEqual( Math.min( bar.y, height ) );
				}
				// No stage, and no side to see, on a board that is not there yet.
				const stage = page.locator( '.cbuild__stage' );
				await expect(
					stage.locator( '.cbuild-picture__empty' )
				).toBeHidden();
				await expect(
					stage.locator( '.cbuild-picture__side' )
				).toBeHidden();
				expect(
					await stage.evaluate(
						( shown ) => shown.getBoundingClientRect().height
					),
					'the stage takes no room'
				).toBe( 0 );
				// The lead under the widths.
				expect(
					( await box( '.cbuild-step__lead' ) ).y
				).toBeGreaterThan(
					( await box( '.cbuild-width__option >> nth=0' ) ).y
				);
			} );
		}
	}
} );
