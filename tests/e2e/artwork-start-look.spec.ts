/**
 * Add artwork to this board, where it stands in for Add to cart (#419, D-4122): on a deck sold only with artwork the
 * page draws no Add to cart, and the start button is its main action, drawn as Add to cart is on the same theme, at rest
 * and under the pointer, with no outline.
 */
import { expect, test, type Locator, type Page } from './support/test';
import { id } from './support/builder';
import { withLook } from './support/look';

/** The art-only deck (the fixture's graphic kit sells it only with artwork) and a deck that keeps Add to cart. */
const ALONE = 'builder-test-deck-8-0';
const BESIDE = 'builder-test-deck-8-25';

/**
 * A button's colours as drawn: at rest, and under the pointer where the device has one and the page runs script, which
 * turns the theme's transitions off, so each is read as it ends. Without script the look is the same markup's, at rest.
 *
 * @param page    The page.
 * @param button  The button.
 * @param pointer Whether to read it under the pointer too.
 */
const colours = async (
	page: Page,
	button: Locator,
	pointer: boolean
): Promise< string[] > => {
	if ( pointer ) {
		await page.addStyleTag( {
			content: '*, *::before, *::after { transition: none !important; }',
		} );
	}
	await expect( button ).toBeVisible();
	const read = () =>
		button.evaluate( ( element ) => {
			const style = getComputedStyle( element );
			// A border is read where one is drawn: an unseen one's colour is no part of the look.
			const border =
				'none' === style.borderTopStyle ||
				0 === parseFloat( style.borderTopWidth )
					? 'none'
					: `${ style.borderTopWidth } ${ style.borderTopStyle } ${ style.borderTopColor }`;
			return `${ style.color } on ${ style.backgroundColor }, ring ${ style.boxShadow }, border ${ border }`;
		} );
	await page.mouse.move( 0, 0 );
	const rest = await read();
	if ( ! pointer ) {
		return [ rest ];
	}
	await button.hover();
	return [ rest, await read() ];
};

test.describe( 'Add artwork to this board, standing in for Add to cart (#419)', () => {
	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		test( `is drawn as Add to cart is on ${ theme }, at rest and on hover`, async ( {
			page,
			context,
			javaScriptEnabled,
		}, info ) => {
			await withLook( context, { theme } );
			const pointer =
				javaScriptEnabled && ! info.project.name.includes( 'phone' );

			await page.goto( `/?p=${ id( BESIDE ) }` );
			const theirs = await colours(
				page,
				page.locator( 'form.cart .single_add_to_cart_button' ),
				pointer
			);

			await page.goto( `/?p=${ id( ALONE ) }` );
			expect(
				await page.locator( '.single_add_to_cart_button' ).count(),
				'no Add to cart'
			).toBe( 0 );
			const start = page.locator( '.cbuild-start__link' );
			await expect( start ).toHaveClass( /(^|\s)alt(\s|$)/ );
			const ours = await colours( page, start, pointer );

			expect( ours, "Add to cart's words, fill and hover" ).toEqual(
				theirs
			);
			expect(
				await start.evaluate( ( link ) =>
					link.classList.contains( 'cbuild-start__link--outline' )
				),
				'no outline'
			).toBe( false );
		} );
	}
} );
