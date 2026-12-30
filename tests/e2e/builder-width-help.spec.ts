/**
 * Help me pick a width (#381, D-3885 to D-3889), from 1.14.0 in the sizing chart "I don't know" opens (#420, D-4124): a
 * shoe size, a height or "I don't know the size" is a button of the step's form, and the server answers with the width,
 * one line saying why, and where none is in stock the nearest widths that have decks. The kit's decks come in 8″ (6
 * decks) and 8.25″.
 */
import { type Locator, type Page } from '@playwright/test';
import { axe } from './support/axe';
import { overflows } from './support/builder-layout';
import { builderReady, expect, inLocale, test } from './support/test';
import { shelf } from './support/shelf';
import { builderFixture } from './support/fixture';
import { runPhp } from './support/builder';

/**
 * The deck step, with the sizing chart open or not.
 *
 * @param page The page.
 * @param open Whether the chart is open, as "I don't know" opens it (D-4000).
 */
async function deck( page: Page, open = true ) {
	const url = new URL( shelf().page );
	url.searchParams.set( 'cbuild[step]', 'deck' );
	if ( open ) {
		url.searchParams.set( 'cbuild[_fit]', 'open' );
	}
	await page.goto( url.toString() );
	await builderReady( page );
}

/**
 * Each request for the state route's answer with the sizing chart open, as Chromium records it: what asked it (the
 * page's prefetch is `Other`, the store's `Fetch`), whether its cache served it, and whether it has finished.
 *
 * @param page The page, in a context whose requests are not routed.
 */
async function chartAsks(
	page: Page
): Promise<
	Array< { id: string; type: string; cached: boolean; done: boolean } >
> {
	const asked: Array< {
		id: string;
		type: string;
		cached: boolean;
		done: boolean;
	} > = [];
	const one = ( id: string ) => asked.find( ( r ) => r.id === id );
	const cdp = await page.context().newCDPSession( page );
	await cdp.send( 'Network.enable' );
	cdp.on( 'Network.requestWillBeSent', ( event ) => {
		const { url } = event.request;
		if (
			url.includes( '/state?' ) &&
			url.includes( '_fit%5D=open' ) &&
			! one( event.requestId )
		) {
			asked.push( {
				id: event.requestId,
				type: event.type ?? '',
				cached: false,
				done: false,
			} );
		}
	} );
	const served = ( id: string ): void => {
		const request = one( id );
		if ( request ) {
			request.cached = true;
		}
	};
	cdp.on( 'Network.requestServedFromCache', ( event ) =>
		served( event.requestId )
	);
	cdp.on( 'Network.responseReceived', ( event ) => {
		if (
			event.response.fromDiskCache ||
			event.response.fromPrefetchCache
		) {
			served( event.requestId );
		}
	} );
	cdp.on( 'Network.loadingFinished', ( event ) => {
		const request = one( event.requestId );
		if ( request ) {
			request.done = true;
		}
	} );
	return asked;
}

/** The width question's words, in English and in the fr_CA translation. */
const QUESTION =
	/^(What width do you ride\?|Quelle largeur roulez-vous\u00a0\?)$/;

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

/**
 * What the page's live regions hold, as the browser's own accessibility tree exposes them: Chromium's, through the
 * DevTools protocol, where a modal dialog leaves the page outside it out of the tree (RR-J-1). Playwright's own role
 * queries read only the `inert` attribute, not the inertness `showModal()` gives (D-4214).
 *
 * @param page The page, in Chromium.
 */
async function spoken( page: Page ): Promise< string[] > {
	const cdp = await page.context().newCDPSession( page );
	try {
		await cdp.send( 'Accessibility.enable' );
		const { nodes } = await cdp.send( 'Accessibility.getFullAXTree' );
		const said: string[] = [];
		for ( const node of nodes ) {
			if (
				node.ignored ||
				'status' !== node.role?.value ||
				undefined === node.backendDOMNodeId
			) {
				continue;
			}
			const { object } = await cdp.send( 'DOM.resolveNode', {
				backendNodeId: node.backendDOMNodeId,
			} );
			if ( undefined === object.objectId ) {
				continue;
			}
			const { result } = await cdp.send( 'Runtime.callFunctionOn', {
				objectId: object.objectId,
				functionDeclaration: 'function () { return this.textContent; }',
				returnByValue: true,
			} );
			said.push( String( result.value ?? '' ).trim() );
		}
		return said;
	} finally {
		await cdp.detach();
	}
}

test.describe( 'Help me pick a width (#381)', () => {
	test( 'a shoe size is answered with the width and why, said and focused', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		await deck( page );
		// Asked one way from 1.14.0, whoever the board is for (#420, D-4124).
		await expect(
			page.locator( '.cbuild-width > .cbuild-width__legend' )
		).toHaveText( QUESTION );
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
			// The address is the chart's own, open, and holds nothing of what was asked (#425, D-4230).
			await expect( page, 'the answer is not the build' ).toHaveURL(
				/cbuild(%5B|\[)_fit(%5D|\])=open$/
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

	// RR-J-1 (D-4214): the chart is a modal, which makes the builder's status, outside it, inert, so a screen reader would
	// hear nothing of the answer. The chart has its own status, bound to the same words while it is open.
	test( 'the answer is said inside the chart, where the modal leaves a screen reader', async ( {
		page,
		javaScriptEnabled,
		browserName,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'without the script the chart is no modal, and the answer is a new page'
		);
		await deck( page );
		const guide = page.locator( '.cbuild-width__guide' );
		await expect( guide ).toHaveJSProperty( 'open', true );
		expect(
			await guide.evaluate( ( dialog ) => dialog.matches( ':modal' ) ),
			'the chart is a modal'
		).toBe( true );
		await enter( guide.locator( 'button[value="shoe-2"]' ) );
		const why = guide.locator( '.cbuild-width__why' );
		await expect( why ).toBeVisible();
		const answer = ( ( await why.textContent() ) ?? '' ).trim();
		expect( answer ).not.toBe( '' );
		await expect(
			guide.locator( '[role="status"]' ),
			'a status inside the modal says the answer'
		).toHaveText( answer );
		if ( 'chromium' === browserName ) {
			// Once: the chart's, as the page's own is out of the tree while the chart is a modal.
			await expect
				.poll(
					async () =>
						( await spoken( page ) ).filter(
							( said ) => said === answer
						).length,
					{
						message:
							'the accessibility tree holds one status saying the answer',
					}
				)
				.toBe( 1 );
		}
		// Closed, the chart's status is gone with it, so the page's alone says what comes next.
		await page.keyboard.press( 'Escape' );
		await expect( guide ).toBeHidden();
		await expect( guide.locator( '[role="status"]' ) ).toBeHidden();
		await expect(
			guide.locator( '[role="status"]' ),
			'and says nothing, so no second copy sits in the page'
		).toHaveText( '' );
	} );

	test( 'a height with no deck in stock names the nearest width that has, with its count', async ( {
		page,
	}, info ) => {
		await deck( page );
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
		await deck( page );
		await press( page, 'common' );
		await expect(
			page.locator( '.cbuild-width__said .cbuild-width__option' )
		).toContainText( inLocale( info.project.name, '8.25″' ) );
	} );

	test( 'is a closed link at the start, drawn only once followed (D-4000)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await deck( page, false );
		const closed = page.locator( '.cbuild-width__guide' );
		await expect( closed ).toBeHidden();
		await expect( page.locator( '.cbuild-width__ask a' ) ).toBeVisible();
		await expect(
			closed.locator( '.cbuild-width__help' ),
			'none of the help drawn'
		).toHaveCount( 0 );
		// A mark on the page, which a page load would lose.
		await page.evaluate( () => {
			document.documentElement.dataset.cbuildKept = '1';
		} );
		// By the keyboard, whose focus the guide takes from the link on every engine (#417).
		await enter( page.locator( '.cbuild-width__ask a' ) );
		const guide = page.locator( '.cbuild-width__guide' );
		await expect( guide ).toHaveAttribute( 'open', '' );
		await expect( guide.locator( '.cbuild-width__help' ) ).toHaveCount( 2 );
		// From 1.14.0 "I don't know" stays, for focus to come back to (#420, D-4124).
		await expect( page.locator( '.cbuild-width__ask' ) ).toBeAttached();
		if ( javaScriptEnabled ) {
			// Followed in place: the store's answer, no page load.
			await expect( page.locator( 'html' ) ).toHaveAttribute(
				'data-cbuild-kept',
				'1'
			);
			// The chart is a modal, which takes focus into itself (#420).
			await expect(
				guide.locator( '.cbuild-width__close' ),
				'focus in the chart the link opened'
			).toBeFocused();
		}
		// A press from the chart opened so is answered.
		await press( page, 'common' );
		await expect(
			page.locator( '.cbuild-width__said .cbuild-width__option' ).first()
		).toBeVisible();
	} );

	// #426: on a phone the answer landed below the chart's fold, and nothing in view changed but the chip pressed.
	test( 'brings the answer and its widths into view in the chart on a phone, as at 320 px with the text at 200 %', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		// Without the script the answer is a page of its own, which focuses it, and so shows it.
		test.skip( ! javaScriptEnabled, 'the store’s scroll' );
		for ( const [ width, height, zoom ] of [
			[ 375, 667, '' ],
			[ 320, 700, '200%' ],
		] as const ) {
			await page.setViewportSize( { width, height } );
			await deck( page );
			if ( '' !== zoom ) {
				await page.addStyleTag( {
					content: `html { font-size: ${ zoom } }`,
				} );
			}
			await press( page, 'shoe-2' );
			const said = page.locator( '.cbuild-width__said' );
			await expect(
				said.locator( '.cbuild-chip' ).first()
			).toBeVisible();
			await expect(
				said.locator( '.cbuild-width__why' ),
				`${ width } px`
			).toBeInViewport();
			await expect(
				said.locator( '.cbuild-chip' ).first(),
				`${ width } px`
			).toBeInViewport();
		}
	} );

	// #434 (D-4231): the chart was asked for at every open. The page asks for it ahead, and the browser keeps it.
	test( 'is asked for ahead and kept: no open of the chart waits on the shop', async ( {
		browser,
		browserName,
		javaScriptEnabled,
		viewport,
	} ) => {
		test.skip(
			'chromium' !== browserName || ! javaScriptEnabled,
			'Chromium’s own record of what its cache served'
		);
		// The first page asks for the chart ahead; the second, drawn with it open, asks nothing ahead, so its first open
		// asks the shop and the next is the browser's to answer, by what the shop's answer allows.
		for ( const [ ahead, first ] of [
			[ true, true ],
			[ false, false ],
		] as const ) {
			// A context of its own, each: the test's own routes every request through the test, and Playwright turns the
			// browser's cache off for a routed context, so nothing would be kept.
			const context = await browser.newContext( { viewport } );
			const page = await context.newPage();
			const asked = await chartAsks( page );
			await deck( page, ! ahead );
			const guide = page.locator( 'dialog.cbuild-width__guide' );
			if ( ahead ) {
				await expect
					.poll(
						() => asked.filter( ( r ) => r.done ).length,
						'asked ahead'
					)
					.toBe( 1 );
				expect( asked[ 0 ]!.cached, 'from the shop' ).toBe( false );
			} else {
				await expect( guide ).toBeVisible();
				await page.keyboard.press( 'Escape' );
				await expect( guide ).toBeHidden();
				// Closed on the page's own entry, the step's address with the chart closed is a new one, made once the
				// shop has answered.
				await expect( page ).not.toHaveURL( /_fit/ );
			}
			for ( const [ open, cached ] of [
				[ 1, first ],
				[ 2, true ],
			] as const ) {
				await page.locator( '.cbuild-width__ask a' ).click();
				await expect( guide ).toBeVisible();
				const store = asked.filter( ( r ) => 'Fetch' === r.type );
				expect( store, `open ${ open }: the store’s ask` ).toHaveLength(
					open
				);
				expect(
					store[ open - 1 ]!.cached,
					`${ ahead ? 'asked ahead' : 'drawn open' }, open ${ open }: from the cache`
				).toBe( cached );
				await page.keyboard.press( 'Escape' );
				await expect( guide ).toBeHidden();
			}
			await context.close();
		}
	} );

	// W3 of the 1.15.0 walkthrough (D-4251): one group's chips touched the next group's, where a group's own rows are
	// apart by its gap. Each group, and each group's heading, is as far from what comes before it.
	test( 'keeps each group of chips as far from the one before as its own rows are', async ( {
		page,
	} ) => {
		await deck( page );
		const spaces = await page
			.locator( '.cbuild-width__guide' )
			.evaluate( ( chart ) => {
				const gap = parseFloat(
					getComputedStyle(
						chart.querySelector( '.cbuild-width__fits' ) as Element
					).rowGap
				);
				return [
					...chart.querySelectorAll(
						':scope > .cbuild-width__help, :scope > .cbuild-width__fits'
					),
				].map( ( group ) => {
					let before = group.previousElementSibling;
					while (
						before &&
						0 === before.getBoundingClientRect().height
					) {
						before = before.previousElementSibling;
					}
					return {
						group: group.textContent?.replace( /\s+/g, ' ' ).trim(),
						apart:
							group.getBoundingClientRect().top -
								( before?.getBoundingClientRect().bottom ??
									0 ) >=
							gap - 0.5,
					};
				} );
			} );
		expect( spaces.length ).toBeGreaterThan( 2 );
		expect( spaces.filter( ( space ) => ! space.apart ) ).toEqual( [] );
	} );

	test( 'fits 320 px with an answer and the nearest widths shown', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 700 } );
		await deck( page );
		await press( page, 'height-0' );
		await expect(
			page.locator( '.cbuild-width__said .cbuild-width__option' )
		).toHaveCount( 1 );
		expect( await overflows( page ) ).toEqual( [] );
	} );
} );

// #414 (D-4092): a width with no deck in stock, reached by a link, gets the width help's answer for an empty width, from
// the same server code: the nearest widths that have decks, with their counts, as the width question's buttons. The
// kit of many widths has 8″ and 8.125″, six decks each; the test adds a sold-out deck at 8.06″ between them, its own for
// each project, as the projects run side by side.
test( 'a width with no deck in stock, reached by a link, offers the nearest widths that have decks (#414)', async ( {
	page,
}, info ) => {
	const sku = `nearest-test-deck-${ info.project.name }`;
	const gone = `$i = wc_get_product_id_by_sku( '${ sku }' ); if ( $i ) { wc_get_product( $i )->delete( true ); }`;
	runPhp(
		`${ gone } $p = new WC_Product_Simple(); $p->set_name( 'Nearest test deck' ); $p->set_sku( '${ sku }' ); $p->set_regular_price( '60' ); $p->set_status( 'publish' ); $p->set_stock_status( 'outofstock' ); $p->set_category_ids( array( get_term_by( 'slug', 'widths-test-deck', 'product_cat' )->term_id ) ); $p->update_meta_data( '_cbuild_specs', array( 'deck_width' => '8.0600', 'deck_length' => '32.0000', 'hole_pattern' => 'new_school' ) ); $cbuild_index( $p );`
	);
	try {
		const url = new URL( builderFixture().widths.page );
		url.searchParams.set( 'cbuild[step]', 'deck' );
		url.searchParams.set( 'cbuild[_width]', '8.06in' );
		await page.goto( url.toString() );
		await builderReady( page );
		await expect( page.locator( '.cbuild-step__empty' ) ).toContainText(
			inLocale( info.project.name, '8.06″' )
		);
		const nearest = page.locator( '.cbuild-step__nearest' );
		await expect( nearest ).toBeVisible();
		const widths = nearest.locator( '.cbuild-width__option' );
		await expect( widths ).toHaveCount( 2 );
		await expect( widths.nth( 0 ) ).toHaveAttribute( 'value', '8in' );
		await expect( widths.nth( 1 ) ).toHaveAttribute( 'value', '8.125in' );
		await expect( widths.nth( 1 ) ).toContainText( '6' );
		// A button of the step's form, as the width help's are: it lists that width's decks.
		await widths.nth( 1 ).click();
		await expect( page ).toHaveURL( /cbuild%5B_width%5D=8\.125in/ );
		await expect( page.locator( '.cbuild-width__chosen' ) ).toContainText(
			inLocale( info.project.name, '8.125″' )
		);
		await expect( nearest ).toBeHidden();
	} finally {
		runPhp( gone );
	}
} );
