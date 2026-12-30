/**
 * Add artwork to this board, where it stands in for Add to cart (#419, D-4122): on a deck sold only with artwork the
 * page draws no Add to cart, and the start button is its main action, drawn as Add to cart is on the same theme, at rest
 * and under the pointer, with no outline. From 1.15.0 its size, corners and weight too, and under a template whose
 * rules style Add to cart alone, as Kadence Shop Kit's Add to cart block does on the demo (#424).
 */
import { expect, test, type Locator, type Page } from './support/test';
import { id } from './support/builder';
import { withLook } from './support/look';

/** The art-only deck (the fixture's graphic kit sells it only with artwork) and a deck that keeps Add to cart. */
const ALONE = 'builder-test-deck-8-0';
const BESIDE = 'builder-test-deck-8-25';

/**
 * A button as drawn: its colours, and where the page runs script its height, size, weight, padding and corners, which
 * its script takes from Add to cart's (#424); at rest, and under the pointer where the device has one and the page runs
 * script, which turns the theme's transitions off, so each is read as it ends. Without script the look is the same
 * markup's colours, at rest.
 *
 * @param page    The page.
 * @param button  The button.
 * @param pointer Whether to read it under the pointer too.
 * @param shaped  Whether to read its shape too.
 */
const drawn = async (
	page: Page,
	button: Locator,
	pointer: boolean,
	shaped: boolean
): Promise< string[] > => {
	if ( pointer ) {
		await page.addStyleTag( {
			content: '*, *::before, *::after { transition: none !important; }',
		} );
	}
	await expect( button ).toBeVisible();
	const read = () =>
		button.evaluate( ( element, withShape ) => {
			const style = getComputedStyle( element );
			// A border is read where one is drawn: an unseen one's colour is no part of the look.
			const border =
				'none' === style.borderTopStyle ||
				0 === parseFloat( style.borderTopWidth )
					? 'none'
					: `${ style.borderTopWidth } ${ style.borderTopStyle } ${ style.borderTopColor }`;
			const shape = `${ Math.round(
				element.getBoundingClientRect().height
			) } px high, ${ style.fontSize } ${ style.fontWeight }, padding ${
				style.padding
			}, corners ${ style.borderTopLeftRadius }`;
			return `${ style.color } on ${ style.backgroundColor }, ring ${ style.boxShadow }, border ${ border }${
				withShape ? `, ${ shape }` : ''
			}`;
		}, shaped );
	await page.mouse.move( 0, 0 );
	const rest = await read();
	if ( ! pointer ) {
		return [ rest ];
	}
	await button.hover();
	return [ rest, await read() ];
};

test.describe( 'Add artwork to this board, standing in for Add to cart (#419)', () => {
	for ( const look of [
		{ theme: 'kadence' },
		{ theme: 'storefront' },
		{ theme: 'twentytwentyfive' },
		{ theme: 'kadence', template: 'shop-kit' },
	] ) {
		const named = look.template
			? `${ look.theme } under ${ look.template }'s template`
			: look.theme;
		test( `is drawn as Add to cart is on ${ named }, at rest and on hover`, async ( {
			page,
			context,
			javaScriptEnabled,
		}, info ) => {
			await withLook( context, look );
			const pointer =
				javaScriptEnabled && ! info.project.name.includes( 'phone' );

			await page.goto( `/?p=${ id( BESIDE ) }` );
			const theirs = await drawn(
				page,
				page.locator( 'form.cart .single_add_to_cart_button' ),
				pointer,
				javaScriptEnabled
			);

			await page.goto( `/?p=${ id( ALONE ) }` );
			expect(
				// The hidden, inert model the button is drawn from is none (#424).
				await page
					.locator(
						'.single_add_to_cart_button:not(.cbuild-start__model *)'
					)
					.count(),
				'no Add to cart'
			).toBe( 0 );
			const start = page.locator( '.cbuild-start__link' );
			await expect( start ).toHaveClass( /(^|\s)alt(\s|$)/ );
			const ours = await drawn( page, start, pointer, javaScriptEnabled );

			expect(
				ours,
				"Add to cart's words, fill, size, corners, weight and hover"
			).toEqual( theirs );
			expect(
				await start.evaluate( ( link ) =>
					link.classList.contains( 'cbuild-start__link--outline' )
				),
				'no outline'
			).toBe( false );
		} );
	}
} );
