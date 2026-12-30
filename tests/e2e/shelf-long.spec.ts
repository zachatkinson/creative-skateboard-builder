/**
 * The shelf of cards a step lists: a long step, with and without the script.
 */
import type { APIResponse, Route } from '@playwright/test';
import { test, expect, Page, inLocale } from './support/test';
import { axe } from './support/axe';
import { stateAnswered, STATE } from './support/state';
import { at, cards } from './support/shelf';
import { uncovered } from './support/covers';

const field = ( page: Page, name: string ): string | null =>
	new URL( page.url() ).searchParams.get( `cbuild[${ name }]` );

test.describe( 'A long step', () => {
	test( 'lists 30 decks at a time, and Show 30 more adds the rest with focus on the first new one', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( at() );
		await expect( cards( page ) ).toHaveCount( 30 );
		await expect(
			page.locator( '.cbuild-step__more .cbuild-step__count' )
		).toHaveText( /30\D+46/ );
		// Said once, at the foot beside Show more (the auditor's M10 minor 20).
		await expect(
			page.locator( '.cbuild-step__count:visible' )
		).toHaveCount( 1 );
		// axe runs as a script in the page, so not in the no-js project.
		if ( javaScriptEnabled ) {
			// Stacked, the bar sticks at the window's foot, and a control the load leaves under its edge is brought clear, as a
			// shopper scrolls to it; one the bar covers wherever the page stands still fails (D-527, D-4249).
			await uncovered( page );
			await axe( page, 'a long step', '.cbuild' );
		}
		await page.locator( '.cbuild-step__show' ).click();
		await expect( cards( page ) ).toHaveCount( 46 );
		await expect( page.locator( '.cbuild-step__show' ) ).toBeHidden();
		if ( javaScriptEnabled ) {
			await expect(
				cards( page ).nth( 30 ).locator( 'input' )
			).toBeFocused();
		}
	} );

	test( 'folds its sold-out decks under Show 3 sold out', async ( {
		page,
	} ) => {
		await page.goto( at() );
		const fold = page.locator( '.cbuild-sold-out' );
		await expect( fold.locator( 'summary' ) ).toHaveText(
			'Show 3 sold out'
		);
		await fold.locator( 'summary' ).click();
		await expect( fold.locator( '.cbuild-cards > li' ) ).toHaveCount( 3 );
	} );

	// The auditor's M10 review, 2: Enter in the search pressed the first width button, 8″, and searched the wrong decks.
	test( 'finds a deck by its name with Enter, and keeps the width', async ( {
		page,
	} ) => {
		await page.goto( at() );
		await page.locator( '#cbuild-search' ).fill( 'Rascals' );
		await page.locator( '#cbuild-search' ).press( 'Enter' );
		await expect( cards( page ) ).toHaveCount( 1 );
		await expect( cards( page ).first() ).toContainText( 'Rascals' );
		await expect.poll( () => field( page, '_width' ) ).toBe( '8.25in' );
		await expect.poll( () => field( page, '_q' ) ).toBe( 'Rascals' );
	} );

	// Spec: Search, when nothing is found. The spec reviewer's M10 finding S-b.
	test( 'says which width a search finds its deck in, and offers Clear search when it finds none', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		// Each press waits for the state route's answer, however long the site takes to give it, then reads what it drew
		// (#279, D-2611): under load the answer came past an expect's 5 s. Without a script the press loads a page.
		const asked = ( press: () => Promise< unknown > ) =>
			javaScriptEnabled ? stateAnswered( page, press ) : press();
		const search = ( query: string ) =>
			asked( async () => {
				await page.locator( '#cbuild-search' ).fill( query );
				await page.locator( '#cbuild-search' ).press( 'Enter' );
			} );
		await page.goto( at() );
		await search( 'Ponies' );
		const found = page.locator( '.cbuild-found' );
		await expect( found.locator( '.cbuild-found__text' ) ).toHaveText(
			inLocale(
				info.project.name,
				'No 8.25″ decks match Ponies. Ponies comes in 8″.'
			)
		);
		await expect( cards( page ) ).toHaveCount( 0 );
		// Nothing listed, so nothing to sort and no "Showing 0 of 0" (Cowork's 1.1.0 review, F26, #124), as served
		// without the script and as the store draws it with.
		await expect( page.locator( '.cbuild-sort' ) ).toBeHidden();
		await expect( page.locator( '.cbuild-step__count' ) ).toBeHidden();
		if ( javaScriptEnabled ) {
			// As above (D-4249).
			await uncovered( page );
			await axe( page, 'a search that finds nothing here', '.cbuild' );
		}
		await asked( () =>
			found.getByRole( 'button', { name: 'Show 8″ decks' } ).click()
		);
		await expect( cards( page ) ).toHaveCount( 1 );
		await expect( cards( page ).first() ).toContainText( 'Ponies' );
		// Without JavaScript the button's width follows the form's own in the address, and PHP reads the last.
		await expect
			.poll( () =>
				new URL( page.url() ).searchParams
					.getAll( 'cbuild[_width]' )
					.at( -1 )
			)
			.toBe( '8in' );

		await page.goto( at() );
		await search( 'Zebracorn' );
		await expect( found.locator( '.cbuild-found__text' ) ).toContainText(
			'Zebracorn'
		);
		await expect(
			found.getByRole( 'button', { name: 'Show 8″ decks' } )
		).toHaveCount( 0 );
		await expect( page.locator( '.cbuild-sort' ) ).toBeHidden();
		await expect( page.locator( '.cbuild-step__count' ) ).toBeHidden();
		await asked( () =>
			found.getByRole( 'button', { name: 'Clear search' } ).click()
		);
		await expect( cards( page ) ).toHaveCount( 30 );
		// Listed again, Sort and the count are back.
		await expect( page.locator( '.cbuild-sort' ) ).toBeVisible();
		await expect(
			page.locator( '.cbuild-step__more .cbuild-step__count' )
		).toHaveText( /30\D+46/ );
		await expect( page.locator( '#cbuild-search' ) ).toHaveValue( '' );
		// Without JavaScript the box's own text goes too, before the button's empty one, which PHP reads last.
		await expect
			.poll( () =>
				new URL( page.url() ).searchParams
					.getAll( 'cbuild[_q]' )
					.at( -1 )
			)
			.toBeFalsy();
	} );

	// Spec: Pages ("The build link's `_shown` keeps the count, so a reload or Back shows the same list") and Search.
	// The spec reviewer's M10 finding S-c.
	test( 'keeps a search, and a list grown by Show 30 more, through a reload, Back and Forward', async ( {
		page,
	} ) => {
		await page.goto( at() );
		await page.locator( '.cbuild-step__show' ).click();
		await expect( cards( page ) ).toHaveCount( 46 );
		await expect.poll( () => field( page, '_shown' ) ).not.toBeNull();
		await page.reload();
		await expect( cards( page ) ).toHaveCount( 46 );

		await page.locator( '#cbuild-search' ).fill( 'Rascals' );
		await page.locator( '#cbuild-search' ).press( 'Enter' );
		await expect( cards( page ) ).toHaveCount( 1 );
		await expect.poll( () => field( page, '_q' ) ).toBe( 'Rascals' );
		await page.reload();
		await expect( cards( page ) ).toHaveCount( 1 );
		await expect( page.locator( '#cbuild-search' ) ).toHaveValue(
			'Rascals'
		);

		// The entry Back reaches belongs to the page before the reload, so the browser loads it anew. Until then the
		// page in hand can answer the popstate itself, and in WebKit a Forward pressed before the new page was in was
		// lost (CI run 44746354681, webkit-desktop): Forward waits for the new page, settled.
		await page.evaluate( () => {
			document.documentElement.dataset.before = 'back';
		} );
		await page.goBack();
		await expect
			.poll( () =>
				page
					.evaluate( () => document.documentElement.dataset.before )
					.catch( () => 'loading' )
			)
			.toBeUndefined();
		await page.waitForLoadState( 'load' );
		await expect
			.poll( () => decodeURIComponent( page.url() ) )
			.toContain( 'cbuild[_shown]' );
		await expect( cards( page ) ).toHaveCount( 46 );
		await expect( page.locator( '#cbuild-search' ) ).toHaveValue( '' );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await page.goForward();
		await expect( cards( page ) ).toHaveCount( 1 );
		await expect( page.locator( '#cbuild-search' ) ).toHaveValue(
			'Rascals'
		);
	} );

	test( 'narrows by a brand, and a reload, and Back from the next step, keep it', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( at() );
		const alder = page.locator( '.cbuild-chips__chip', {
			hasText: 'Alder',
		} );
		// On a phone, with the script, the chips wait behind Filters (spec: Phone): once the store has folded them.
		const filters = page.locator( '.cbuild-chips__toggle' );
		if ( javaScriptEnabled ) {
			await expect( page.locator( '.cbuild-chips' ) ).toHaveClass(
				/cbuild-chips--folded/
			);
		}
		if ( await filters.isVisible() ) {
			await filters.click();
		}
		// And the row laid out, so "N more" is where it stays before it is read once below (TJS-28). Folded behind
		// Filters on a phone the row has no width and is laid out only once Filters has opened it (D-3806).
		if ( javaScriptEnabled ) {
			await expect(
				page.locator( '.cbuild-chips__options--laying' )
			).toHaveCount( 0 );
		}
		// On a desktop, a brand past the row waits behind "N more brands", which opens it in place (#98).
		const more = page.locator( '.cbuild-chips__more' ).first();
		if (
			( await more.isVisible() ) &&
			'false' === ( await more.getAttribute( 'aria-expanded' ) ) &&
			! ( await alder.isVisible() )
		) {
			await more.click();
		}
		// Named with what its number counts (the 1.8.0 release audit's UX-9, D-2058). In French in french.spec.ts.
		await expect( alder.locator( 'input' ) ).toHaveAccessibleName(
			'Alder, 12 parts'
		);
		// By the keyboard: Safari gives a checkbox no focus when it is clicked or tapped, so only a key shows that focus
		// stays on the control used.
		await alder.locator( 'input' ).focus();
		await page.keyboard.press( 'Space' );
		if ( ! javaScriptEnabled ) {
			// Named apart from Sort's, in the same form (the 1.6.0 audit's S11-13).
			await page
				.getByRole( 'button', { name: 'Apply filters', exact: true } )
				.click();
		}
		await expect( cards( page ) ).toHaveCount( 11 );
		await expect(
			page
				.locator( '.cbuild-card__brand' )
				.filter( { hasNotText: 'Alder' } )
		).toHaveCount( 0 );
		if ( javaScriptEnabled ) {
			await expect( alder.locator( 'input' ) ).toBeFocused();
		}
		await page.reload();
		await expect( cards( page ) ).toHaveCount( 11 );
		await expect( alder.locator( 'input' ) ).toBeChecked();
		// Coming back to the step keeps its filters (spec: Pages; D-265): on to the trucks, then Back and Forward.
		await cards( page ).first().locator( 'input' ).check();
		if ( javaScriptEnabled ) {
			await expect.poll( () => field( page, 'deck' ) ).not.toBeNull();
		}
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect.poll( () => field( page, 'step' ) ).toBe( 'trucks' );
		// The address changes when the next page commits, before it has loaded. Without the script that is a new page,
		// and Back sent in that moment found no page to go back from (CI run 44838722384, no-js: "Not attached to an
		// active page"; #91). With the script the step is the same page, already loaded.
		await page.waitForLoadState( 'load' );
		await page.goBack();
		await expect( cards( page ) ).toHaveCount( 11 );
		await expect( alder.locator( 'input' ) ).toBeChecked();
		await page.goForward();
		await expect.poll( () => field( page, 'step' ) ).toBe( 'trucks' );
	} );

	test( 'sorts by price, highest first', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( at() );
		await page
			.locator( '.cbuild-sort__select' )
			.selectOption( 'price-desc' );
		if ( ! javaScriptEnabled ) {
			await page
				.getByRole( 'button', { name: 'Apply sort', exact: true } )
				.click();
		}
		// Deck 46 is the dearest in stock at 8.25″: 96.00.
		await expect(
			cards( page ).first().locator( '.cbuild-card__price' )
		).toContainText( '96' );
		await expect.poll( () => field( page, '_sort' ) ).toBe( 'price-desc' );
	} );
} );

test.describe( 'A long step, with JavaScript', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			"The search as one types, and the route, are the script's."
		);
	} );

	// The auditor's M10 review, 19: an answer that came back while the shopper typed on put the box back to the letters
	// it was asked with. The answer to "R" is held until "a" is typed, then let through inside the search's 150 ms wait,
	// before "Ra" is asked. The request is held as soon as it is asked, and its answer waited for on its own: held only
	// once the server had answered, a server slower than the poll's 5 s under load looked like no search asked (#145).
	test( 'keeps every letter typed when an answer comes back mid-word', async ( {
		page,
	} ) => {
		await page.goto( at() );
		let held:
			{ route: Route; response: Promise< APIResponse > } | undefined;
		let holding = true;
		await page.route( STATE, async ( route ) => {
			if ( ! holding ) {
				await route.continue();
				return;
			}
			held = { route, response: route.fetch() };
		} );
		const search = page.locator( '#cbuild-search' );
		await search.press( 'R' );
		await expect
			.poll( () => held, 'the search for "R" asked' )
			.toBeDefined();
		// The answer to "R" in hand before "a" is typed, however long the server takes.
		const response = await held!.response;
		await search.press( 'a' );
		holding = false;
		const answered = page.waitForResponse( STATE );
		await held!.route.fulfill( { response } );
		await answered;
		await page.evaluate(
			() =>
				new Promise( ( done ) =>
					requestAnimationFrame( () => done( null ) )
				)
		);
		await expect( search, 'the answer to "R" kept "Ra"' ).toHaveValue(
			'Ra'
		);
		await search.pressSequentially( 'scals', { delay: 200 } );
		await expect( cards( page ) ).toHaveCount( 1 );
		await expect( search ).toHaveValue( 'Rascals' );
	} );

	test( 'keeps the step and says when to try again past the rate limit', async ( {
		page,
	} ) => {
		await page.goto( at() );
		await expect( cards( page ) ).toHaveCount( 30 );
		await page.route( STATE, ( route ) =>
			route.fulfill( {
				status: 429,
				contentType: 'application/json',
				body: JSON.stringify( {
					code: 'cbuild_rate_limited',
					message: 'Too many requests. Try again in 20 seconds.',
				} ),
			} )
		);
		await page.locator( '#cbuild-search' ).fill( 'Rascals' );
		await expect( page.locator( '.cbuild__limited' ) ).toHaveText(
			'Too many requests. Try again in 20 seconds.'
		);
		await expect( cards( page ) ).toHaveCount( 30 );
	} );
} );
