import type { Page } from '@playwright/test';

/**
 * Forgets the view of a screen's table that the admin kit keeps for the user in core's preferences (D-630), so the
 * table opens as the server asks, whatever an earlier test left. Call it on a page that loads core's data store.
 *
 * @param page   The page.
 * @param screen The screen's scope, as `Table::kept()` names it.
 */
export async function forgetView( page: Page, screen: string ) {
	type Preferences = {
		wp?: {
			data: {
				dispatch: ( store: string ) => {
					set: ( s: string, n: string, v: unknown ) => void;
				};
			};
		};
	};
	const saved = page.waitForResponse(
		( response ) =>
			response.url().includes( 'users%2Fme' ) ||
			response.url().includes( 'users/me' )
	);
	await page.evaluate(
		( scope ) =>
			( window as unknown as Preferences ).wp?.data
				.dispatch( 'core/preferences' )
				.set( scope, 'view', undefined ),
		`creative-skateboard-builder/${ screen }`
	);
	await saved;
}
