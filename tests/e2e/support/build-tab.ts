import { test, expect, Locator, Page } from './test';
import {
	editProduct,
	tab as productTab,
	updateProduct,
} from './product-editor';
import { openProductBoxes } from './cli';

export const PANEL = '#cbuild_build';

// The kit is found by its name, which the fixture sets; a kit has no SKU, and its ID differs from site to site.
export const edit = ( page: Page ) =>
	editProduct( page, 'Build tab test kit', 'Build tab test kit' );

export const update = updateProduct;

// The Build tab, opened as product-editor.ts's tab() opens any of Product data's tabs (#282, D-2454).
export async function tab( page: Page ) {
	await productTab( page, PANEL );
}

export async function type( page: Page, id: string | Locator, text: string ) {
	await ( typeof id === 'string' ? page.locator( id ) : id ).focus();
	await page.keyboard.press( 'ControlOrMeta+a' );
	await page.keyboard.type( text );
}

// DataForm's box, in front of the tab's own form.
export function kit( page: Page ) {
	return page.locator( `${ PANEL } .cbuild-form__app` );
}

// A card, opened by its heading's button where it is shut.
export async function card( page: Page, name: string ) {
	const button = kit( page )
		.getByRole( 'button', { name, exact: false } )
		.first();
	if ( ( await button.getAttribute( 'aria-expanded' ) ) === 'false' ) {
		await button.click();
	}
	await expect( button ).toHaveAttribute( 'aria-expanded', 'true' );
}

// The slots' labels in the order their rows stand in, the new slot's empty one left out.
export async function slots( page: Page ) {
	return (
		await page
			.locator( `${ PANEL } .cbuild-kit-row input[id$="-label"]` )
			.evaluateAll( ( inputs ) =>
				inputs.map( ( input ) => ( input as HTMLInputElement ).value )
			)
	).filter( ( label ) => label !== '' );
}

export function openBoxes(): void {
	// Every box of the product editor open, whatever a test before left (#282, D-2454), and the kit written again as the
	// fixture makes it (ALL-K-3, D-3000): a test that failed between its save and its putting back left its change for
	// every test after it. So a test no longer puts the kit back by saving it again (build-tab-settings.spec.ts's first
	// test holds this), and saves only what it proves.
	test.beforeEach( () => {
		openProductBoxes( 'build-tab-kit' );
	} );
}

export function scriptOnly(): void {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		"WooCommerce's product data box shows its tabs with a script."
	);
}
