/**
 * Artwork required (#373, Zach's calls of 20 Dec, D-3808): a deck that takes the shopper's graphic, in a kit that offers
 * one, is sold only with the shopper's artwork. Its page offers Add artwork to this board in place of Add to cart and
 * the quantity, which opens the kit's deck step with the deck picked and its upload in view; at the review a build on
 * it with no graphic names Add your artwork, linked to the deck step, and Add to cart is held. With and without the
 * script, and in every language the projects run.
 */
import { builderFixture } from './support/fixture';
import { expect, test } from './support/test';

const fixture = builderFixture;

const DECK = 'builder-test-deck-8-0';

/**
 * The kit that offers a graphic, a whole build picked on the 8.0 in deck, which takes one, at a step.
 *
 * @param step The step.
 */
const at = ( step: string ): string => {
	const { graphic, parts } = fixture();
	const url = new URL( graphic.page );
	for ( const [ slot, sku ] of Object.entries( {
		deck: DECK,
		trucks: 'builder-test-trucks-139',
		wheels: 'builder-test-wheels-52',
		bearings: 'builder-test-bearings',
		hardware: 'builder-test-bolts-1',
		grip: 'builder-test-grip',
	} ) ) {
		url.searchParams.set( `cbuild[${ slot }]`, String( parts[ sku ] ) );
	}
	url.searchParams.set( 'cbuild[step]', step );
	return url.toString();
};

test.describe( 'Artwork required (#373)', () => {
	test( "the deck's page sells it only with artwork, and its button opens the upload", async ( {
		page,
	} ) => {
		await page.goto( `/?p=${ fixture().parts[ DECK ] }` );
		const start = page.locator( '.cbuild-start__link' );
		await expect( start ).toHaveText( /\S/ );
		expect(
			await page.locator( '.single_add_to_cart_button' ).count(),
			'no Add to cart'
		).toBe( 0 );
		expect(
			await page.locator( 'input[name="quantity"]' ).count(),
			'no quantity'
		).toBe( 0 );
		const href = new URL( ( await start.getAttribute( 'href' ) ) ?? '' );
		expect( href.searchParams.get( 'cbuild[deck]' ) ).toBe(
			String( fixture().parts[ DECK ] )
		);
		// On the deck step of a kit that offers a graphic: only there is the upload.
		await start.click();
		await expect(
			page.locator( '.cbuild-card__upload:visible' ).first()
		).toBeVisible();
	} );

	test( 'the review names the artwork as missing, linked to the deck step, and holds Add to cart', async ( {
		page,
	} ) => {
		await page.goto( at( 'review' ) );
		const errors = page.locator( '.cbuild-errors' );
		await expect( errors ).toBeVisible();
		const missing = errors.locator( 'a' ).last();
		expect(
			new URL(
				( await missing.getAttribute( 'href' ) ) ?? ''
			).searchParams.get( 'cbuild[step]' )
		).toBe( 'deck' );
		await expect(
			page.locator(
				'.cbuild-review button[type="submit"].cbuild-button--primary'
			)
		).toBeDisabled();
	} );
} );
