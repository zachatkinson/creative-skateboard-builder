/**
 * A custom deck bought alone, the builder's side (#374, D-3812 to D-3815): the deck's page's Add artwork to this board
 * opens the deck step alone, in deck-alone mode; once the shopper's graphic is placed, a panel under the editor shows
 * the proof's words, the deck, the confirmation, Add this deck to cart and Build a complete with it, which goes on to the
 * trucks with the art kept, and Back reaches the deck. With and without the script, and in every language the
 * projects run.
 */
import type { Page } from '@playwright/test';
import { builderReady, expect, test } from './support/test';
import {
	axeInView,
	clearUploads,
	fixture,
	upload,
} from './support/graphic-editor';
import { graphicsRemoved } from './support/uploads';
import { png } from './support/png';
import { tab } from './support/keys';
import { php, phpValue } from './support/php';
import { addedToCart } from './support/cart';
import { withLook } from './support/look';

clearUploads();

const DECK = 'builder-test-deck-8-0';

/**
 * The deck's page's Add artwork to this board, a graphic that prints sharp placed, the proof's boxes ticked, and Add
 * this deck to cart pressed, once the page has read what is shown before it.
 *
 * @param page              The page.
 * @param javaScriptEnabled Whether the project runs the script.
 * @param shown             What to read on the builder before the add.
 */
async function addedAlone(
	page: Page,
	javaScriptEnabled: boolean | undefined,
	shown: () => Promise< void > = async () => {}
): Promise< void > {
	await page.goto( `/?p=${ fixture().parts[ DECK ] }` );
	await page.locator( '.cbuild-start__link' ).click();
	await expect( page ).toHaveURL( /cbuild%5B_alone%5D=1/ );
	await builderReady( page );
	// One that prints sharp: the fixtures are too small, and the cart refuses them (D-3300).
	const editor = page.locator( '#cbuild-graphic' );
	// The upload answered, and with the script placed by Fit to deck, before the panel is looked for: the server
	// reads 13 megapixels, longer than an expectation's 5 s on a slow runner, while the editor says it is uploading.
	const answered = page.waitForResponse(
		( answer ) =>
			'POST' === answer.request().method() &&
			( /\/graphics(\?|$)/.test( answer.url() ) ||
				answer.request().isNavigationRequest() )
	);
	const fitted =
		false === javaScriptEnabled
			? null
			: page.waitForResponse(
					( answer ) =>
						answer.url().includes( '/placement' ) &&
						( answer.request().postData() ?? '' ).includes(
							'"frame":"fit"'
						)
				);
	await editor.locator( 'input[type=file]' ).setInputFiles( {
		name: 'sharp.png',
		mimeType: 'image/png',
		buffer: png( 1800, 7200 ),
	} );
	if ( false === javaScriptEnabled ) {
		await editor
			.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
			.click();
	}
	await answered;
	await fitted;
	const form = page.locator( '.cbuild-alone form.cbuild-alone__form' );
	await expect( form ).toBeVisible();
	for ( const check of await form
		.locator( '.cbuild-proof__check:visible input' )
		.all() ) {
		await check.check();
	}
	await shown();
	// The page the add answers with, loaded: the server has added the deck before it answers. The load state alone
	// was the page's own, already loaded, where the engine had not yet begun the form's navigation (WebKit).
	const left = page.url();
	await form.locator( 'button[type="submit"]' ).click();
	await page.waitForURL( ( url ) => url.href !== left );
}

test.describe( 'A deck bought alone (#374)', () => {
	test.afterEach( () => graphicsRemoved() );

	test( 'the deck page opens the deck step alone, and its art offers the deck or a complete', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		const scripted = false !== javaScriptEnabled;
		await page.goto( `/?p=${ fixture().parts[ DECK ] }` );
		await page.locator( '.cbuild-start__link' ).click();
		await expect( page ).toHaveURL( /cbuild%5B_alone%5D=1/ );
		// The editor takes a file once the builder is live: WebKit hydrates after its first paint.
		await builderReady( page );
		// The deck step alone: the rail stops at the deck, and neither Next goes on.
		await expect( page.locator( '.cbuild-progress__step' ) ).toHaveCount(
			1
		);
		// Both of the bar's Next, the step's and the review's, so the loop below has them to read (the 1.15.0 audit's
		// T-4): with none it would pass on nothing.
		await expect( page.locator( '.cbuild-bar__next' ) ).toHaveCount( 2 );
		for ( const next of await page.locator( '.cbuild-bar__next' ).all() ) {
			await expect( next ).toBeHidden();
		}
		const panel = page.locator( '.cbuild-alone' );
		await expect( panel ).toBeHidden();

		await upload( page, scripted );
		await expect( panel ).toBeVisible();
		await expect( page ).toHaveURL( /cbuild%5B_alone%5D=1/ );
		// Focus on the panel's heading as it appears: by the editor's script, or the page's autofocus without it.
		await expect( panel.locator( '#cbuild-alone-heading' ) ).toBeFocused();
		// #442 (D-4272): the editor's deck is the proof here, white showing the wood as the shop prints it, and the panel
		// keeps the proof's words without a second deck.
		await expect( panel.locator( '.cbuild-proof__deck' ) ).toHaveCount( 0 );
		await expect(
			page.locator( '.cbuild-graphic__editor .cbuild-graphic__deck' )
		).toHaveClass( /cbuild-proof--wood/ );
		await expect( page.locator( '.cbuild-graphic__faint' ) ).toBeVisible();
		await expect( panel.locator( '.cbuild-proof__returns' ) ).toHaveText(
			/can't be returned|ne peut pas être retournée/
		);
		await expect( panel.locator( '.cbuild-alone__deck' ) ).toHaveText(
			/\S+ .*\d/
		);
		// The M23 walkthrough's W2 (D-4033): the bar's total is the deck's own, as the panel prices it and the add adds
		// it, not the build's with the kit's assembly.
		const price =
			( await panel
				.locator( '.cbuild-alone__deck > span' )
				.nth( 1 )
				.textContent() ) ?? '';
		expect( price ).toMatch( /\d/ );
		await expect(
			page.locator( '.cbuild-bar__amount > :first-child' )
		).toHaveText( price );
		const form = panel.locator( 'form.cbuild-alone__form' );
		expect(
			new URL(
				( await form.getAttribute( 'action' ) ) ?? ''
			).searchParams.get( 'p' ) ?? ( await form.getAttribute( 'action' ) )
		).toBeTruthy();
		await expect( form.locator( 'input[name="add-to-cart"]' ) ).toHaveValue(
			String( fixture().parts[ DECK ] )
		);
		await expect( form.locator( 'input[name="quantity"]' ) ).toHaveValue(
			'1'
		);
		await expect(
			form.locator( 'input[name="cbuild[alone]"]' )
		).toHaveValue( String( fixture().graphic.kit ) );
		// One box, its field the review's (#442, D-4270).
		await expect( form.getByRole( 'checkbox' ) ).toHaveCount( 1 );
		await expect( form.getByRole( 'checkbox' ) ).toHaveAttribute(
			'name',
			'cbuild[proof]'
		);
		const add = form.locator( 'button[type="submit"]' );
		await expect( add ).toBeVisible();
		await expect( add ).toHaveAccessibleName( /\S/ );
		const complete = panel.locator( '.cbuild-alone__complete' );
		await expect( complete ).toBeVisible();
		await expect( complete ).toHaveAccessibleName( /\S/ );
		if ( scripted ) {
			await axeInView( page, 'the deck-alone choice', '.cbuild-alone' );
		}
		// Both reached by keyboard: the add after its confirmations, then the complete.
		await add.focus();
		// Tab as the engine moves through links too: Safari's Option-Tab.
		await tab( page );
		await expect( complete ).toBeFocused();

		// Build a complete with it: the trucks, out of the mode, the art kept.
		await complete.click();
		await expect( page ).toHaveURL( /cbuild%5Bstep%5D=trucks/ );
		expect( page.url() ).not.toContain( '_alone' );
		await expect(
			page.locator( '.cbuild-progress__step' )
		).not.toHaveCount( 1 );
		await expect( panel ).toBeHidden();
		// Back to the deck: its editor with the art.
		await page
			.locator( '.cbuild-step__back:visible, .cbuild-bar__back:visible' )
			.first()
			.click();
		await expect( page ).toHaveURL( /cbuild%5Bstep%5D=deck/ );
		await expect(
			page.locator( '#cbuild-graphic .cbuild-graphic__editor' )
		).toBeVisible();
		await expect( panel ).toBeHidden();
	} );

	// The M23 walkthrough: at 390 by 844 the heading was given focus 834 to 854 px down, under the phone bar, and once
	// scrolled to, under the stage that sticks on top (WCAG 2.4.11, 2.4.3).
	for ( const size of [
		{ width: 390, height: 844 },
		{ width: 1280, height: 800 },
	] ) {
		test( `at ${ size.width } px the heading given focus after the upload is in view, clear of the bar and the stage`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await page.setViewportSize( size );
			await page.goto( `/?p=${ fixture().parts[ DECK ] }` );
			await page.locator( '.cbuild-start__link' ).click();
			await expect( page ).toHaveURL( /cbuild%5B_alone%5D=1/ );
			await builderReady( page );
			await upload( page, false !== javaScriptEnabled );
			const heading = page.locator( '#cbuild-alone-heading' );
			await expect( heading ).toBeFocused();
			await expect
				.poll( () =>
					heading.evaluate( ( focused ) => {
						const box = focused.getBoundingClientRect();
						if (
							box.top < 0 ||
							box.left < 0 ||
							box.bottom > innerHeight ||
							box.right > innerWidth
						) {
							return `off the screen: ${ Math.round(
								box.top
							) } to ${ Math.round( box.bottom ) } of ${ innerHeight }`;
						}
						// Each corner, a pixel in: the heading itself, not the bar or the stage over it.
						const corners: Array< [ number, number ] > = [
							[ box.left + 1, box.top + 1 ],
							[ box.right - 1, box.top + 1 ],
							[ box.left + 1, box.bottom - 1 ],
							[ box.right - 1, box.bottom - 1 ],
						];
						const over = corners
							.map( ( [ x, y ] ) =>
								document.elementFromPoint( x, y )
							)
							.find( ( at ) => ! at || ! focused.contains( at ) );
						return undefined === over
							? 'clear'
							: `under ${ over?.className ?? 'nothing' }`;
					} )
				)
				.toBe( 'clear' );
		} );
	}

	test( 'Add this deck to cart puts the one deck with its artwork in the cart (D-3810)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await addedAlone( page, javaScriptEnabled );
		const cart = ( await (
			await page.request.get( '/?rest_route=/wc/store/v1/cart' )
		).json() ) as { items: Array< { id: number; quantity: number } > };
		expect(
			cart.items.map( ( item ) => [ item.id, item.quantity ] )
		).toEqual( [ [ fixture().parts[ DECK ], 1 ] ] );
	} );

	// #401: on a shop whose build discount prices a part below its own price, as the demo's does, the panel, the bar
	// and the summary said the deck as a part of the complete while the cart charged its own price, and the picked
	// card said Included. Each says what the cart charges.
	test( 'with a build discount, the panel, the bar and the picked card say the price the cart charges (#401)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		const was = php(
			"echo wp_json_encode( get_option( 'cbuild_settings', null ) );"
		);
		php(
			"$s = get_option( 'cbuild_settings', array() ); $s = is_array( $s ) ? $s : array(); $s['build_discount'] = '10'; update_option( 'cbuild_settings', $s );"
		);
		try {
			const digits = ( text: string | null ): string =>
				( text ?? '' ).replace( /\D/g, '' );
			let price = '';
			await addedAlone( page, javaScriptEnabled, async () => {
				const panel = page.locator( '.cbuild-alone' );
				price =
					( await panel
						.locator( '.cbuild-alone__deck > span' )
						.nth( 1 )
						.textContent() ) ?? '';
				await expect(
					page.locator( '.cbuild-bar__amount > :first-child' )
				).toHaveText( price );
				const card = page.locator( '.cbuild-cards > li:visible' );
				await expect( card ).toHaveCount( 1 );
				await expect(
					card.locator( '.cbuild-card__price' )
				).toHaveText( price );
				await expect(
					card.locator( '.cbuild-card__delta' )
				).toBeHidden();
			} );
			const cart = ( await (
				await page.request.get( '/?rest_route=/wc/store/v1/cart' )
			).json() ) as {
				items: Array< { id: number; prices: { price: string } } >;
			};
			expect(
				cart.items.map( ( item ) => [ item.id, item.prices.price ] )
			).toEqual( [ [ fixture().parts[ DECK ], digits( price ) ] ] );
		} finally {
			php(
				`$was = json_decode( ${ phpValue(
					was
				) }, true ); null === $was ? delete_option( 'cbuild_settings' ) : update_option( 'cbuild_settings', $was );`
			);
		}
	} );

	// #415 (D-4077): a complete added with the graphic of a deck bought alone takes that deck's line over (D-3810), and
	// nothing said so: the shopper could think the deck lost, or charged twice. With the script the builder's status
	// says it as the add is done; without, the plain form's add says it in the cart's notices. #432 (D-4238): with the
	// script it is said there alone, never again on the next page that prints the shop's notices, wherever that is.
	test( 'a complete built with the deck bought alone says the deck is now part of it, where it is added (#415, #432)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		// The plugin's French where the project asks for it (french.spec.ts, D-234), its English otherwise.
		const taken =
			/The deck already in your cart is now part of this build\.|La planche déjà dans votre panier fait maintenant partie de ce montage\./;
		await addedAlone( page, javaScriptEnabled );
		const { graphic, parts } = fixture();
		const review = new URL( graphic.page );
		for ( const [ slot, sku ] of Object.entries( {
			deck: DECK,
			trucks: 'builder-test-trucks-139',
			wheels: 'builder-test-wheels-52',
			bearings: 'builder-test-bearings',
			hardware: 'builder-test-bolts-1',
			grip: 'builder-test-grip',
		} ) ) {
			review.searchParams.set(
				`cbuild[${ slot }]`,
				String( parts[ sku ] )
			);
		}
		review.searchParams.set( 'cbuild[step]', 'review' );
		await page.goto( review.toString() );
		for ( const box of await page
			.locator( '.cbuild-proof__confirm' )
			.getByRole( 'checkbox' )
			.all() ) {
			await box.check();
		}
		const add = page.locator( '.cbuild' ).getByRole( 'button', {
			name: /^(Add to cart|Ajouter au panier)$/,
		} );
		if ( false === javaScriptEnabled ) {
			// The form posts to the page it is on: its answer, loaded, is the page the add answers with.
			const answered = page.waitForResponse(
				( answer ) =>
					'POST' === answer.request().method() &&
					answer.request().isNavigationRequest()
			);
			await add.click();
			await answered;
			await page.waitForLoadState();
		} else {
			await addedToCart( page, () => add.click() );
			await expect(
				page.locator( '.cbuild-review__added' ),
				"the builder's status"
			).toContainText( taken );
			// The next page is another product's, on a theme that prints the shop's notices on every page (Kadence's,
			// the demo's): it says nothing of a deck it is not about, nor does the cart after it.
			await withLook( page.context(), { theme: 'kadence' } );
			await page.goto( `/?p=${ parts[ 'builder-test-grip' ] }` );
			await expect( page.locator( 'body.theme-kadence' ) ).toHaveCount(
				1
			);
			await expect(
				page.locator( '.woocommerce-notices-wrapper' ).first(),
				"the product page prints the shop's notices"
			).toBeAttached();
			await expect(
				page.getByText( taken ),
				'nothing said on the next page'
			).toHaveCount( 0 );
			await page.goto( '/cart/' );
			await expect( page.getByText( taken ) ).toHaveCount( 0 );
		}
		if ( false === javaScriptEnabled ) {
			// WooCommerce's information notice, a status message (WCAG 4.1.3), once, in the classic cart.
			await page.goto( '/cart-test-classic-cart/' );
			await expect(
				page.getByRole( 'status' ).filter( { hasText: taken } ),
				"among the cart's notices"
			).toHaveCount( 1 );
			await expect(
				page.getByRole( 'status' ).filter( { hasText: taken } )
			).toBeVisible();
		}
		const cart = ( await (
			await page.request.get( '/?rest_route=/wc/store/v1/cart' )
		).json() ) as { items: Array< { id: number } > };
		expect(
			cart.items.filter( ( item ) => item.id === parts[ DECK ] ),
			"one deck, the build's"
		).toHaveLength( 1 );
	} );

	test( 'opened any other way, the deck step goes on as before', async ( {
		page,
	} ) => {
		const url = new URL( fixture().graphic.page );
		url.searchParams.set(
			'cbuild[deck]',
			String( fixture().parts[ DECK ] )
		);
		url.searchParams.set( 'cbuild[step]', 'deck' );
		await page.goto( url.toString() );
		await expect(
			page.locator( '.cbuild-progress__step' )
		).not.toHaveCount( 1 );
		await expect( page.locator( '.cbuild-bar__next:visible' ) ).toHaveCount(
			1
		);
		await expect( page.locator( '.cbuild-alone' ) ).toBeHidden();
	} );
} );
