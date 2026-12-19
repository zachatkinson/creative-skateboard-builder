import { expect, type Locator, type Page } from '@playwright/test';
import { answered } from '../test';

/**
 * A fixed set's row moved by its own arrow button, which it shows in place of a menu (Should 2, D-1063). At a phone's
 * width DataViews puts every action of a row in its menu, the arrows with them. The Build tab and the Builder
 * settings each moved their rows so.
 *
 * @param page   The page.
 * @param scope  What holds the list: the page, or the kit's tab.
 * @param list   The list's group name.
 * @param first  The row's first cell.
 * @param action The arrow's words, as "Move up".
 */
export async function moveRow(
	page: Page,
	scope: Page | Locator,
	list: string,
	first: string,
	action: string
) {
	const row = scope
		.getByRole( 'group', { name: list } )
		.getByRole( 'row' )
		.filter( {
			has: page.getByRole( 'cell', { name: first, exact: true } ),
		} );
	const menu = row.getByRole( 'button', { name: `Actions for ${ first }` } );
	if ( ( page.viewportSize()?.width ?? 0 ) < 768 ) {
		await menu.click();
		await page.getByRole( 'menuitem', { name: action } ).click();
		return;
	}
	await expect(
		menu,
		'a fixed set has no menu: its moves are its buttons'
	).toHaveCount( 0 );
	// Each arrow names its row, so the tab's buttons tell the rows apart (S9-7).
	await expect(
		page.getByRole( 'button', {
			name: `${ action } ${ first }`,
			exact: true,
		} )
	).toHaveCount( 1 );
	await row
		.getByRole( 'button', { name: `${ action } ${ first }`, exact: true } )
		.click();
}

/**
 * Each row's first cell, in order, for a list by its label (the 1.12.0 release audit's T-7, D-3731: the Build tab and
 * the Builder settings each wrote the chain).
 *
 * @param page  The page.
 * @param scope What holds the list: the page, or the kit's tab.
 * @param list  The list's group name.
 */
export function firstCells( page: Page, scope: Page | Locator, list: string ) {
	return scope
		.getByRole( 'group', { name: list } )
		.getByRole( 'row' )
		.filter( { has: page.getByRole( 'cell' ) } )
		.locator( 'td:first-of-type' );
}

/**
 * Press a button of the admin page by its exact name and wait for the page that answers (TEST-4, D-3001).
 *
 * @param page   The page.
 * @param button The button's name.
 */
export async function submit( page: Page, button: string ) {
	await answered( page, () =>
		page.getByRole( 'button', { name: button, exact: true } ).click()
	);
}
