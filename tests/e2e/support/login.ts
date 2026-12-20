import { readFileSync } from 'node:fs';
import { SITE, siteOf, siteTmp, type Site } from './site';
import type { Page } from '@playwright/test';

/**
 * Where the administrator's session is kept for the run: the cookies of one login to the site, made by the global
 * setup in the site's checkout, one for each of the run's sites (D-3766).
 *
 * @param site The site, this worker's by default.
 */
export const sessionOf = ( site: Site = siteOf() ): string =>
	siteTmp( 'e2e-session.json', site );

/**
 * The cookie that asks for WordPress's development scripts, which a shard's wp-config.php reads where it sets
 * SCRIPT_DEBUG for the admin's pages alone (ci.yml, D-3769). Elsewhere SCRIPT_DEBUG is a constant and no one reads it.
 */
export const SCRIPT_DEBUG_COOKIE = 'e2e_script_debug_for_cbuild';

/**
 * Makes the page's browser the administrator's, with the cookies of the run's one login; shared by every spec that
 * opens the admin. A test that never calls this is a visitor. The administrator also asks for the development scripts,
 * so the admin's React warns as it does in development (D-3430, D-3769).
 *
 * @param page The page.
 */
export async function login( page: Page ) {
	const { cookies } = JSON.parse( readFileSync( sessionOf(), 'utf8' ) );
	await page
		.context()
		.addCookies( [
			...cookies,
			{ name: SCRIPT_DEBUG_COOKIE, value: '1', url: SITE },
		] );
}

/**
 * Signs the page's browser in as a user by wp-login.php's own post, with the context's cookies, and returns where
 * WordPress sent it; shared by the specs whose shopper is signed in. Not by typing into the form: its inline script
 * moves focus to the username and selects it 200 ms after the page loads (wp-login.php, wp_attempt_focus()), so a fill
 * running then typed the password into the username, and the form, its password empty, was never sent (D-2477).
 *
 * @param page The page.
 * @param user The user's login.
 * @param pass The user's password.
 * @param to   Where WordPress sends them once signed in.
 */
export async function signedIn(
	page: Page,
	user: string,
	pass: string,
	to = '/my-account/'
): Promise< string > {
	// WordPress refuses a login from a client that did not take its test cookie, which the form's own page sets.
	await page.request.get( '/wp-login.php' );
	const answer = await page.request.post( '/wp-login.php', {
		form: {
			log: user,
			pwd: pass,
			'wp-submit': 'Log In',
			redirect_to: to,
			testcookie: '1',
		},
	} );
	return answer.url();
}
