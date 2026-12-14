/**
 * A product's editor in wp-admin, as the Part specs panel's specs drive it: the product found by its SKU, its tabs, the
 * admin kit's cards opened from the keyboard, and Update (D-3516).
 */
import { expect, answered, Page } from './test';

// The product is found by its SKU, which the fixture sets; its ID differs from site to site.
export async function edit( page: Page, sku: string, name: string ) {
	await page.goto( `/wp-admin/edit.php?post_type=product&s=${ sku }` );
	await page
		.locator( '#the-list' )
		.getByRole( 'link', { name, exact: true } )
		.first()
		.click();
	await expect( page.locator( '#woocommerce-product-data' ) ).toBeVisible();
}

// The page that answers the save is waited for (TEST-4, D-3001): after a test's first Update the address already says
// `message=`, so a wait for it was over at once.
export async function update( page: Page ) {
	await answered( page, () => page.locator( '#publish' ).click() );
}

// WooCommerce binds its tabs when its script has run, which at phone width can be after the first click.
export async function tab( page: Page, target: string ) {
	await expect( async () => {
		await page.locator( `a[href="${ target }"]` ).click();
		await expect( page.locator( target ) ).toBeVisible( {
			timeout: 2000,
		} );
	} ).toPass();
}

// DataForm's drawing of a region's forms, once the kit has mounted there.
export function kit( page: Page, region: string ) {
	return page.locator( `${ region } .cbuild-form__app` );
}

// A card of the kit is opened from the keyboard by its heading's button, where it is shut.
export async function open( page: Page, region: string, card: string ) {
	const button = kit( page, region )
		.getByRole( 'button', { name: card, exact: true } )
		.first();
	if ( ( await button.getAttribute( 'aria-expanded' ) ) === 'false' ) {
		await button.focus();
		await page.keyboard.press( 'Enter' );
	}
	await expect( button ).toHaveAttribute( 'aria-expanded', 'true' );
}
