/**
 * WooCommerce's product editor, opened on a product the fixture made and saved by Update, with its tabs and the admin
 * kit's cards. Two specs each held their own, and a third opened it inline (the 1.11.0 audit's ALL-J-4, D-3437); the
 * Part specs panel's specs drive the tabs and cards (D-3516).
 */
import { expect, type Page } from '@playwright/test';
import { editedId } from './html';
import { twoFrames } from './shifts';
import { answered } from './test';

/**
 * A product's ID, read from the products list searched for it, as its ID differs from site to site: the list's page
 * is asked for and read here, not drawn, and only the editor is opened in the browser (D-3765).
 *
 * @param page   The page, signed in: its cookies ask for the list.
 * @param search What the list is searched for: the product's SKU, or its name where it has none, as a kit.
 * @param name   The product's name, as its row's link says it.
 */
export async function productId(
	page: Page,
	search: string,
	name: string
): Promise< number > {
	const list = await page.request.get(
		`/wp-admin/edit.php?post_type=product&s=${ encodeURIComponent(
			search
		) }`
	);
	expect( list.status(), 'the products list' ).toBe( 200 );
	const id = editedId( await list.text(), name );
	expect( id, `${ name } in the products list` ).toBeGreaterThan( 0 );
	return id;
}

/**
 * Open the editor on a product by its address, its ID found in the products list (productId()).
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
		`/wp-admin/post.php?post=${ await productId(
			page,
			search,
			name
		) }&action=edit`
	);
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

// WooCommerce binds its tabs when its script has run, which at phone width can be after the first click. A click that
// lands on Product data's heading as the page moves shuts the box (#282, D-2454), so the box is opened first, on each
// try, and the link is pressed once it has stopped moving. The Build tab's helper had this guard and this one did not
// (the 1.14.0 audit's TJS-30): both are this one now.
export async function tab( page: Page, target: string ) {
	const toggle = page.locator(
		'#woocommerce-product-data .handle-actions .handlediv'
	);
	const link = page.locator( `a[href="${ target }"]` );
	await page.waitForLoadState( 'load' );
	await expect( async () => {
		if ( 'false' === ( await toggle.getAttribute( 'aria-expanded' ) ) ) {
			await toggle.click();
		}
		await expect( toggle ).toHaveAttribute( 'aria-expanded', 'true', {
			timeout: 2000,
		} );
		const before = await link.boundingBox();
		await twoFrames( page );
		expect( await link.boundingBox() ).toEqual( before );
		await link.click();
		await expect( page.locator( target ) ).toBeVisible( { timeout: 2000 } );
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
