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
			// The hidden, inert model the button is drawn from is none (#424).
			await page
				.locator(
					'.single_add_to_cart_button:not(.cbuild-start__model *)'
				)
				.count(),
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
		// The upload open, in view and focused on arrival (#373), with and without the script: the page's autofocus,
		// on an address with no fragment, which a browser would read in its place (D-3813).
		expect( new URL( page.url() ).hash ).toBe( '' );
		const upload = page.locator( '#cbuild-graphic-file' );
		await expect( upload ).toBeFocused();
		await expect( upload ).toBeInViewport();
		expect(
			await upload.evaluate( ( field ) => {
				const box = field.getBoundingClientRect();
				const seen = field.ownerDocument.elementFromPoint(
					box.left + box.width / 2,
					box.top + box.height / 2
				);
				return (
					null !== seen &&
					( seen === field || field.contains( seen ) )
				);
			} ),
			'nothing sticky covers it'
		).toBe( true );
		// Stacked, the stage in the artwork state is the page's first block at its full height (D-3880). In deck-alone
		// mode, whose Next is named for the artwork state's key, it was the band that sticks, its overflow hidden, and the
		// editor cut off at a third of the screen where no one could scroll to it (CI run 51071670521; #399, D-4063).
		expect(
			await page
				.locator( '.cbuild__stage' )
				.evaluate( ( stage ) =>
					'hidden' === getComputedStyle( stage ).overflowY
						? stage.scrollHeight - stage.clientHeight
						: 0
				),
			'nothing of the editor cut off where the stage does not scroll'
		).toBeLessThanOrEqual( 1 );
	} );

	test( 'the review names the artwork as missing, linked to the deck step, and holds Add to cart', async ( {
		page,
	} ) => {
		await page.goto( at( 'review' ) );
		const errors = page.locator( '.cbuild-errors' );
		await expect( errors ).toBeVisible();
		const missing = errors.locator( 'a' ).last();
		// Named in the review's words, not only linked (TJS-26).
		await expect( missing ).toHaveText( 'Add your artwork' );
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
