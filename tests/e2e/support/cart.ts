/**
 * The cart after an add, for a browser test: the add's own answer waited for, then the cart read once (#224, #225).
 *
 * A fixed wait on the cart failed twice: under load a 5 s poll gave up before the add (#224), and a read of the cart
 * sent beside the add took 10 s to answer (#225). The add-item POST's own 201 says the build is in, for as long as the
 * test runs, and the cart read after it has nothing left to wait for.
 */
import { expect, type Page } from '@playwright/test';

/** The Store API's add-item route, under pretty or plain permalinks. */
const ADD_ITEM = /wc(%2F|\/)store(%2F|\/)v1(%2F|\/)cart(%2F|\/)add-item/;

/**
 * Press what adds the build, wait for the add-item POST's 201, and give the cart's line names after it.
 *
 * @param page  The page.
 * @param press What sends the add: a click on Add to cart.
 * @return The names of the cart's lines, read once the add has answered.
 */
export async function addedToCart(
	page: Page,
	press: () => Promise< unknown >
): Promise< string[] > {
	const added = page.waitForResponse(
		( response ) =>
			ADD_ITEM.test( response.url() ) &&
			'POST' === response.request().method()
	);
	await press();
	expect( ( await added ).status(), 'the add-item answer' ).toBe( 201 );
	const cart =
		( await // The query form answers under plain permalinks too, which another test in the file may have set meanwhile.
		(
			await page.request.get( '/?rest_route=/wc/store/v1/cart' )
		).json() ) as { items: { name: string }[] };
	return cart.items.map( ( item ) => item.name );
}
