/**
 * The deck step asks the width first, alone, then shows that width's decks (#381): each width with its count in stock,
 * All widths, and one way past the width, "Search decks", to every width's decks at the search.
 */
import { axe } from './support/axe';
import { overflows } from './support/builder-layout';
import { builderReady, expect, inLocale, test } from './support/test';
import { cards, shelf } from './support/shelf';
import { deckStep } from './support/graphic-editor';
import { holdAnswers } from './support/held';

test.describe( 'The width first, then its decks (#381)', () => {
	test( 'asks the width alone, then lists every width at All widths, the search above the cards', async ( {
		page,
	}, info ) => {
		const project = info.project.name;
		await page.goto( shelf().page );
		await builderReady( page );
		const width = ( text: string ) =>
			page.locator( '.cbuild-width__option', {
				has: page.locator( '.cbuild-chip__text', {
					hasText: new RegExp(
						`^${ inLocale( project, text ).replace( '.', '\\.' ) }$`
					),
				} ),
			} );
		// Stage 1: the widths with their counts, All widths last; no search, brand chips or Sort, which narrow a list.
		await expect( width( '8″' ) ).toContainText( '6 decks' );
		await expect( width( '8.25″' ) ).toContainText( /\d+ decks/ );
		await expect( width( 'All widths' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-search' ) ).toBeHidden();
		await expect( page.locator( '.cbuild-chips' ) ).toBeHidden();
		await expect( cards( page ) ).toHaveCount( 0 );
		// axe runs as a script in the page.
		if ( project !== 'no-js' ) {
			await axe( page, 'the width stage', '.cbuild-width' );
		}

		// The one way past the width: every width's decks, at the search.
		const search = page.getByRole( 'link', { name: 'Search decks' } );
		await expect( page.locator( '.cbuild-width__search' ) ).toContainText(
			'Know the deck you want?'
		);
		await search.click();
		await expect( page ).toHaveURL( /cbuild%5B_width%5D=all/ );
		await expect( page.locator( '.cbuild-width__chosen' ) ).toContainText(
			'All widths'
		);
		await expect( page.locator( '.cbuild-search__input' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-chips' ) ).toBeVisible();
		await expect(
			cards( page ).filter( { hasText: 'Ponies' } ),
			'an 8″ deck among the 8.25″ ones'
		).toHaveCount( 1 );
		expect( await overflows( page ) ).toEqual( [] );
	} );

	test( 'a deck picked from All widths says its width in the summary', async ( {
		page,
	}, info ) => {
		const url = new URL( shelf().page );
		const ponies = shelf().decks[ 51 ] ?? 0;
		url.searchParams.set( 'cbuild[_width]', 'all' );
		url.searchParams.set( 'cbuild[deck]', String( ponies ) );
		url.searchParams.set( 'cbuild[step]', 'deck' );
		await page.goto( url.toString() );
		await builderReady( page );
		await expect( page.locator( '.cbuild-width__chosen' ) ).toContainText(
			inLocale( info.project.name, '8″' )
		);
	} );

	// #380 (D-3803): the question gives way at the press itself, as the answer will have it, not once the builder is
	// busy (an answer slower than SLOW), so the cards under it never move up as a late answer comes.
	test( 'passes who the board is for by at a width’s press, with its answer still to come (#380)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The press is the script’s.' );
		await page.goto( shelf().page );
		await builderReady( page );
		await expect( page.locator( '.cbuild-for' ) ).toBeVisible();
		await holdAnswers( page );
		await page
			.locator( '.cbuild-width .cbuild-width__option' )
			.first()
			.click();
		// Two frames after the press, its answer held: read once, as a retry would wait past the slow mark.
		const shown = await page.evaluate(
			() =>
				new Promise< boolean >( ( done ) =>
					requestAnimationFrame( () =>
						requestAnimationFrame( () =>
							done(
								( document
									.querySelector( '.cbuild-for' )
									?.getClientRects().length ?? 0 ) > 0
							)
						)
					)
				)
		);
		expect( shown, 'the question gone at the press' ).toBe( false );
	} );

	test( 'asks who the board is for above the width, opens the guide for a first board, and Change asks again (#380)', async ( {
		page,
	}, info ) => {
		await page.goto( shelf().page );
		await builderReady( page );
		const question = page.locator( '.cbuild-for' );
		await expect( question.locator( 'button' ) ).toHaveCount( 4 );
		await expect(
			page.locator( '.cbuild-width' ),
			'never a gate: the width is asked under it'
		).toBeVisible();
		// axe runs as a script in the page.
		if ( info.project.name !== 'no-js' ) {
			await axe( page, 'who the board is for', '.cbuild-for' );
		}
		await question.locator( 'button[value="first"]' ).click();
		await expect( page ).toHaveURL( /cbuild%5B_for%5D=first/ );
		await expect( question ).toBeHidden();
		await expect( page.locator( '.cbuild-width__guide' ) ).toHaveAttribute(
			'open',
			''
		);
		const said = page.locator( '.cbuild-bar__for' );
		await expect( said ).toBeVisible();
		// The M23 walkthrough's W8 (D-4035): beside "For: first board · Change", Next broke over two lines at 1280 px.
		for ( const width of [ 1280, 390 ] ) {
			await page.setViewportSize( { width, height: 900 } );
			const next = page.locator( '.cbuild-bar__next:visible' );
			await expect( next ).toHaveCount( 1 );
			expect(
				await next.evaluate( ( button ) => {
					const words = document.createRange();
					words.selectNodeContents( button );
					return new Set(
						[ ...words.getClientRects() ].map( ( line ) =>
							Math.round( line.top )
						)
					).size;
				} ),
				`Next on one line at ${ width } px`
			).toBe( 1 );
		}
		await said.getByRole( 'link' ).click();
		await expect( page ).toHaveURL( /cbuild%5B_for%5D=ask/ );
		await expect( question ).toBeVisible();
		// A width pressed while it asks passes it by, with no answer in the address (D-3803).
		await page
			.locator( '.cbuild-width .cbuild-width__option' )
			.first()
			.click();
		await expect( page ).toHaveURL( /cbuild%5B_width%5D=/ );
		await expect( page ).not.toHaveURL( /_for/ );
		await expect( question ).toBeHidden();
		await expect( said ).toBeHidden();
	} );

	// #381: Change opens the widths again; with a deck picked they first say the deck will be cleared and the later
	// picks checked again for fit, and with none they say nothing more.
	test( 'Change on the width says the deck will be cleared where one is picked, and nothing where none is (#381)', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		const ponies = shelf().decks[ 51 ] ?? 0;
		const clears = page.locator( '.cbuild-width__clears' );
		const change = page.locator( '.cbuild-width__chosen' );

		const url = new URL( shelf().page );
		url.searchParams.set( 'cbuild[_width]', '8in' );
		await page.goto( url.toString() );
		await builderReady( page );
		await change.click();
		await expect(
			page.locator( '.cbuild-width__option' ).first()
		).toBeVisible();
		await expect( clears, 'no deck picked' ).toBeHidden();

		url.searchParams.set( 'cbuild[deck]', String( ponies ) );
		url.searchParams.set( 'cbuild[step]', 'deck' );
		await page.goto( url.toString() );
		await builderReady( page );
		await expect( clears, 'folded with the summary' ).toBeHidden();
		await change.click();
		await expect( clears ).toHaveText(
			/^(A new width clears a deck not made in it, and checks your other parts again\.|Une nouvelle largeur retire une planche qui n’y existe pas et vérifie de nouveau vos autres pièces\.)$/
		);
		await expect(
			page.locator( '.cbuild-width__option' ).first()
		).toBeVisible();

		// The M23 walkthrough's W1 (D-4032): Ponies is made in 8″ alone, so 8.25″ clears it, as the line says, and a
		// reload keeps it cleared. The width's line takes focus from the button, as after any width: pressed from the
		// keyboard, as WebKit gives a clicked button no focus to hand on.
		await page
			.locator( '.cbuild-width__option', {
				hasText: inLocale( info.project.name, '8.25″' ),
			} )
			.focus();
		await page.keyboard.press( 'Enter' );
		// Without the script the address is the form's own, which the server reads the same way again at a reload.
		if ( javaScriptEnabled ) {
			await expect( page ).not.toHaveURL( /cbuild%5Bdeck%5D/ );
		}
		await expect( page ).toHaveURL( /cbuild%5B_width%5D=8\.25in/ );
		await expect(
			page.locator( '.cbuild-card__control:checked' )
		).toHaveCount( 0 );
		// The status region speaks an answer the script shows; a page drawn without it starts with the region empty.
		if ( javaScriptEnabled ) {
			await expect( page.locator( '.cbuild__status' ) ).toContainText(
				/Ponies (is not made in 8[.,]25″, so it is cleared\.|n’existe pas en 8,25″, donc la planche est retirée\.)/
			);
			await expect(
				page.locator( '.cbuild-bar__next' ).first()
			).toHaveAttribute( 'aria-disabled', 'true' );
			await expect( change ).toBeFocused();
		}
		await page.reload();
		await builderReady( page );
		await expect(
			page.locator( '.cbuild-card__control:checked' )
		).toHaveCount( 0 );
	} );

	test( 'keeps a picked deck that takes a graphic as the summary, the rest away, and Choose a different deck brings them back (#375)', async ( {
		page,
	}, info ) => {
		await page.goto( deckStep() );
		await builderReady( page );
		const cardsShown = page.locator( '.cbuild-cards > li:visible' );
		await expect( cardsShown, 'the picked card alone' ).toHaveCount( 1 );
		// The editor holds the stage, so its title names it, not the hidden picture's (F7-11, D-3970).
		await expect( page.locator( '.cbuild__stage' ) ).toHaveAttribute(
			'aria-labelledby',
			'cbuild-graphic-heading'
		);
		await expect(
			cardsShown.locator( '.cbuild-card__control' )
		).toBeChecked();
		const choose = page.locator( '.cbuild-card__choose' );
		await expect( choose ).toBeVisible();
		await expect( choose ).toHaveText(
			/^(Choose a different deck|Choisir une autre planche)$/
		);
		await expect(
			page.locator( '.cbuild-card__upload:not(.cbuild-card__choose)' )
		).toBeHidden();
		await expect( page.locator( '.cbuild-width' ) ).toBeHidden();
		await expect( page.locator( '#cbuild-graphic' ) ).toBeVisible();
		// axe runs as a script in the page.
		if ( info.project.name !== 'no-js' ) {
			await axe( page, 'the artwork state', '.cbuild-cards' );
		}
		await choose.click();
		// The store keeps the address of the build shown, which leaves the request's Choose behind (D-3804).
		if ( info.project.name === 'no-js' ) {
			await expect( page ).toHaveURL( /cbuild%5B_choose%5D=\d+/ );
		} else {
			// The M23 walkthrough's W6 (D-4034): focus on the picked deck's card, not the page's body.
			await expect(
				page.locator( '.cbuild-card__control:checked' )
			).toBeFocused();
		}
		await expect( choose ).toBeHidden();
		await expect(
			page.locator( '.cbuild-width' ),
			'the shelf back'
		).toBeVisible();
		await expect(
			page.locator( '.cbuild-card__upload:not(.cbuild-card__choose)' ),
			'the card as the cards show it'
		).toBeVisible();
		await expect(
			page.locator( '.cbuild-card__control:checked' ),
			'the pick kept'
		).toHaveCount( 1 );
		expect( await overflows( page ) ).toEqual( [] );
	} );

	test( 'fits 320 px with the widths asked', async ( { page } ) => {
		await page.setViewportSize( { width: 320, height: 700 } );
		await page.goto( shelf().page );
		await builderReady( page );
		await expect( page.locator( '.cbuild-width__option' ) ).toHaveCount(
			3
		);
		expect( await overflows( page ) ).toEqual( [] );
	} );
} );
