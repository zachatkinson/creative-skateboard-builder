/**
 * The kit's own settings on the builder: the ready builds' picks and ratings on the cards (#137).
 */
import { axe } from './support/axe';
import { test, expect, Page } from './support/test';
import { id, linkTo, choose, cardSwitches } from './support/builder';

/**
 * Issue #137 (D-392): a part a ready build picks says so on its card, and a part with reviews shows its stars and,
 * in words a screen reader says with the card, its rating and count. The fixture's 139 trucks are Street's and rated 5
 * and 4; its 52 mm wheels are Street's, unrated; its 54 mm wheels are no ready build's, rated 3. Cruiser holds a sold
 * out wheel, so it is no tile, and no card names it: Street's bearings, Cruiser's too, say Street alone.
 */
test.describe( "Ready builds' picks and ratings on the cards (#137)", () => {
	const wheels = () =>
		linkTo( {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			step: 'wheels',
		} );
	const card = ( page: Page, name: RegExp ) =>
		page
			.locator( '.cbuild-step .cbuild-cards > li' )
			.filter( { has: page.getByRole( 'radio', { name } ) } );

	// The average in the language's decimal separator: a comma in fr-ca's site, French with its words in English (D-435).
	const half = () => ( 'fr-ca' === test.info().project.name ? '4,5' : '4.5' );

	test( 'says which ready build picks a part, and its rating, in words beside the stars', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		const rated = card( page, /^Choose Builder test trucks 139/ );
		await expect( rated.locator( '.cbuild-card__picked' ) ).toHaveText(
			'Picked for Street'
		);
		await expect( rated.locator( '.cbuild-card__rated' ) ).toHaveText(
			`${ half() } out of 5, 2 reviews`
		);
		// One star and the short score are seen, and stand for the sentence, which is said (D-393): the rating beside
		// the price, read after it, and the pick after the fit.
		const star = rated.locator( '.cbuild-card__star' );
		await expect( star ).toBeVisible();
		await expect( star ).toHaveAttribute( 'aria-hidden', 'true' );
		const score = rated.locator( '.cbuild-card__score' );
		await expect( score ).toHaveText( `${ half() } (2)` );
		await expect( score ).toBeVisible();
		await expect( score ).toHaveAttribute( 'aria-hidden', 'true' );
		await expect( rated.getByRole( 'radio' ) ).toHaveAccessibleDescription(
			new RegExp( `${ half() } out of 5, 2 reviews.*Picked for Street` )
		);
		await expect(
			rated.getByRole( 'radio' ),
			'the short score is not said'
		).not.toHaveAccessibleDescription( /\(2\)/ );
		// Measured from the boxes Playwright reads, so the page needs no script of its own.
		const starBox = await star.boundingBox();
		const scoreBox = await score.boundingBox();
		const rtl =
			'rtl' === ( await page.locator( 'html' ).getAttribute( 'dir' ) );
		const shown = {
			width: starBox?.width ?? 0,
			height: starBox?.height ?? 0,
			// Before it in the line's own direction: left of it, or right of it in a right-to-left page.
			before:
				!! starBox &&
				!! scoreBox &&
				( rtl
					? starBox.x >= scoreBox.x + scoreBox.width - 1
					: starBox.x + starBox.width <= scoreBox.x + 1 ),
		};
		expect( shown.width, 'one star' ).toBeCloseTo( shown.height, 0 );
		expect( shown.height, 'drawn' ).toBeGreaterThan( 8 );
		expect( shown.before, 'before the score' ).toBe( true );

		await page.goto( wheels() );
		const picked = card( page, /^Choose Builder test wheels 52/ );
		await expect( picked.locator( '.cbuild-card__picked' ) ).toHaveText(
			'Picked for Street'
		);
		await expect( picked.locator( '.cbuild-card__rating' ) ).toBeHidden();
		const reviewed = card( page, /^Choose Builder test wheels 54/ );
		await expect( reviewed.locator( '.cbuild-card__picked' ) ).toBeHidden();
		await expect( reviewed.locator( '.cbuild-card__rated' ) ).toHaveText(
			'3 out of 5, 1 review'
		);
		await expect( reviewed.locator( '.cbuild-card__score' ) ).toHaveText(
			'3 (1)'
		);
		if ( javaScriptEnabled ) {
			// axe runs its script in the page, which the no-js project cannot.
			await axe(
				page,
				"the wheel step's picks and ratings",
				'.cbuild-step'
			);
			// The store draws them again from the answer, as the server did.
			await choose( page, 'Builder test wheels 54' );
			await expect(
				reviewed.locator( '.cbuild-card__rated' )
			).toHaveText( '3 out of 5, 1 review' );
			await expect( picked.locator( '.cbuild-card__picked' ) ).toHaveText(
				'Picked for Street'
			);
		}

		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				wheels: id( 'builder-test-wheels-52' ),
				step: 'bearings',
			} )
		);
		await expect(
			card( page, /^Choose Builder test bearings/ ).locator(
				'.cbuild-card__picked'
			)
		).toHaveText( 'Picked for Street' );
	} );

	// D-409, the kit's switches: Ready-build picks on cards off, no card says a ready build picks it; Ratings on cards
	// off, no card has a star or a score. Each leaves the other, and the card keeps no room for what it no longer says:
	// it is as tall as the same card with that line hidden by hand.
	test.describe( "with the kit's switches off (D-409)", () => {
		test.afterAll( () => cardSwitches( null, null ) );
		const trucks = () =>
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } );
		// The 139s' card's height, measured in the page, with what is said hidden by hand first.
		const tall = ( page: Page, hide: string ): Promise< number > =>
			card( page, /^Choose Builder test trucks 139/ ).evaluate(
				( item, selector ) => {
					item.querySelectorAll< HTMLElement >( selector ).forEach(
						( shown ) => {
							shown.hidden = true;
						}
					);
					return item.getBoundingClientRect().height;
				},
				hide
			);

		test( 'Ready-build picks on cards off: no card says one, the rating stays, and no line is kept', async ( {
			page,
			javaScriptEnabled,
		} ) => {
			let plain = 0;
			if ( javaScriptEnabled ) {
				cardSwitches( null, null );
				await page.goto( trucks() );
				await expect(
					card( page, /^Choose Builder test trucks 139/ ).locator(
						'.cbuild-card__picked'
					)
				).toHaveText( 'Picked for Street' );
				plain = await tall( page, '.cbuild-card__picked' );
			}
			cardSwitches( false, null );
			for ( const link of [ trucks(), wheels() ] ) {
				await page.goto( link );
				await expect(
					page.locator( '.cbuild-step .cbuild-cards' ).first()
				).toBeVisible();
				await expect(
					page.locator( '.cbuild-card__picked:visible' )
				).toHaveCount( 0 );
				await expect(
					page.locator( '.cbuild-step' )
				).not.toContainText( 'Picked for' );
			}
			await page.goto( trucks() );
			const rated = card( page, /^Choose Builder test trucks 139/ );
			await expect( rated.locator( '.cbuild-card__rated' ) ).toHaveText(
				`${ half() } out of 5, 2 reviews`
			);
			await expect( rated.locator( '.cbuild-card__star' ) ).toBeVisible();
			await expect(
				rated.getByRole( 'radio' )
			).not.toHaveAccessibleDescription( /Picked for/ );
			if ( javaScriptEnabled ) {
				expect(
					await tall( page, '.cbuild-card__nothing' ),
					'no room kept for the line'
				).toBeCloseTo( plain, 0 );
				// The store draws the cards again from the answer, as the server did.
				await choose( page, 'Builder test trucks 139' );
				await expect(
					page.locator( '.cbuild-card__picked:visible' )
				).toHaveCount( 0 );
				await expect(
					rated.locator( '.cbuild-card__rated' )
				).toHaveText( `${ half() } out of 5, 2 reviews` );
			}
		} );

		test( 'Ratings on cards off: no star or score, the pick stays, and no room is kept', async ( {
			page,
			javaScriptEnabled,
		} ) => {
			let plain = 0;
			if ( javaScriptEnabled ) {
				cardSwitches( null, null );
				await page.goto( trucks() );
				await expect(
					card( page, /^Choose Builder test trucks 139/ ).locator(
						'.cbuild-card__score'
					)
				).toHaveText( `${ half() } (2)` );
				plain = await tall( page, '.cbuild-card__rating' );
			}
			cardSwitches( null, false );
			for ( const link of [ trucks(), wheels() ] ) {
				await page.goto( link );
				await expect(
					page.locator( '.cbuild-step .cbuild-cards' ).first()
				).toBeVisible();
				await expect(
					page.locator(
						'.cbuild-card__rating:visible, .cbuild-card__star:visible, .cbuild-card__score:visible'
					)
				).toHaveCount( 0 );
			}
			await page.goto( trucks() );
			const picked = card( page, /^Choose Builder test trucks 139/ );
			await expect( picked.locator( '.cbuild-card__picked' ) ).toHaveText(
				'Picked for Street'
			);
			await expect(
				picked.getByRole( 'radio' )
			).not.toHaveAccessibleDescription( /out of 5/ );
			if ( javaScriptEnabled ) {
				expect(
					await tall( page, '.cbuild-card__nothing' ),
					'no room kept for the rating'
				).toBeCloseTo( plain, 0 );
				await choose( page, 'Builder test trucks 139' );
				await expect(
					page.locator( '.cbuild-card__rating:visible' )
				).toHaveCount( 0 );
				await expect(
					picked.locator( '.cbuild-card__picked' )
				).toHaveText( 'Picked for Street' );
			}
		} );
	} );

	test( "says them in French, its decimal separator the language's", async ( {
		page,
	}, info ) => {
		test.skip( 'fr-ca' !== info.project.name, 'The fr-ca project alone' );
		await page.setExtraHTTPHeaders( {
			'x-cbuild-e2e-locale': 'fr_CA',
			'x-cbuild-e2e-translated': '1',
		} );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		const rated = page
			.locator( '.cbuild-step .cbuild-cards > li' )
			.filter( {
				has: page.getByRole( 'radio', {
					name: /^Choisir Builder test trucks 139/,
				} ),
			} );
		await expect( rated.locator( '.cbuild-card__picked' ) ).toHaveText(
			'Choisi pour Street'
		);
		// The language's decimal separator, a comma in French, as the count is written: a rating is no price, whose
		// separator, a point in the fixture's shop, is the shop's (D-435).
		await expect( rated.locator( '.cbuild-card__rated' ) ).toHaveText(
			'4,5 sur 5, 2 avis'
		);
		await expect( rated.locator( '.cbuild-card__score' ) ).toHaveText(
			'4,5 (2)'
		);
		await axe( page, 'the trucks step in French', '.cbuild-step' );
	} );
} );
