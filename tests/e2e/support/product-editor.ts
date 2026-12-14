/**
 * WooCommerce's product editor, opened on a product the fixture made and saved by Update. Two specs each held their
 * own, and a third opened it inline (the 1.11.0 audit's ALL-J-4, D-3437).
 */
import { expect, type Page } from '@playwright/test';
import { answered } from './test';

/**
 * Open the editor on a product, found in the products list by a search, as its ID differs from site to site.
 *
 * @param page   The page, signed in.
 * @param search What the list is searched for: the product's SKU, or its name where it has none, as a kit.
 * @param name   The product's name, as its row's link says it.
 */
export async function editProduct(
	page: Page,
	search: string,
	name: string
): Promise< void > {
	await page.goto(
		`/wp-admin/edit.php?post_type=product&s=${ encodeURIComponent(
			search
		) }`
	);
	await page
		.locator( '#the-list' )
		.getByRole( 'link', { name, exact: true } )
		.first()
		.click();
	// The product editor is the heaviest admin page; Firefox on CI's runner took longer than five seconds to show it
	// once (run 43832149023), with the page whole by the failure's snapshot. A page load's wait, not the check's.
	await expect( page.locator( '#woocommerce-product-data' ) ).toBeVisible( {
		timeout: 15_000,
	} );
}

/**
 * Press Update and wait for the page that answers the save (TEST-4, D-3001): after a test's first Update the address
 * already says `message=`, so a wait for it was over at once, and what followed read the page the form was on.
 *
 * @param page The page, in the editor.
 */
export async function updateProduct( page: Page ): Promise< void > {
	await answered( page, () => page.locator( '#publish' ).click() );
}
