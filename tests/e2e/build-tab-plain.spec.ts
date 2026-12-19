/**
 * The kit's Build tab (milestone 4), on the admin kit from 1.5.0 (#156, D-609): with no script the tab's form is the page, and a product that is not a kit has no Build fields.
 */
import { test, expect } from './support/test';
import { editProduct } from './support/product-editor';
import { login } from './support/login';
import {
	PANEL,
	edit,
	openBoxes,
	scriptOnly,
	update,
} from './support/build-tab';

openBoxes();

// With no script, WooCommerce's product data box shows no tab, and the Build tab's form is posted as the server drew it:
// the page an Update saves as it stands (D-609; BuildTabFormTest holds what it holds).
test.describe( 'The Build tab with no script', () => {
	test.skip(
		( { javaScriptEnabled } ) => javaScriptEnabled,
		'The page with no script alone'
	);

	test( "the tab's form is the page, and Update saves it as it stands", async ( {
		page,
	} ) => {
		await login( page );
		await edit( page );
		await expect(
			page.locator( `${ PANEL } .cbuild-form__server` )
		).toBeAttached();
		await expect(
			page.locator( `${ PANEL } .cbuild-form__app` )
		).toHaveCount( 0 );
		await expect( page.locator( '#cbuild-kit-slots-1-units' ) ).toHaveValue(
			'2'
		);
		await expect(
			page.locator( '#post [name="cbuild_kit[end]"]' )
		).toHaveCount( 1 );
		// Where the 3D view opens is drawn, hidden, while the kit's board view is the 2D picture (D-660, D-690).
		await expect(
			page.locator( '#cbuild-kit-settings-view_3d_opens' )
		).toBeHidden();
		await expect(
			page.locator( '#cbuild-kit-settings-view_3d_opens' )
		).toHaveValue( 'build' );
		await expect(
			page.locator( '#cbuild-kit-settings-board_view' )
		).toHaveValue( '2d' );
		await update( page );
		await expect( page.locator( '#woocommerce_errors' ) ).toHaveCount( 0 );
		await expect( page.locator( '#cbuild-kit-slots-1-units' ) ).toHaveValue(
			'2'
		);
	} );
} );

test.describe( 'The Build tab', () => {
	scriptOnly();

	test( 'a product that is not a kit has no Build fields in its form', async ( {
		page,
	} ) => {
		await login( page );
		await editProduct( page, 'smoke-test-deck', 'Smoke test deck' );
		await expect( page.locator( `a[href="${ PANEL }"]` ) ).toBeHidden();
		await expect(
			page.locator( '#post [name^="cbuild_kit"]' )
		).toHaveCount( 0 );
	} );
} );
