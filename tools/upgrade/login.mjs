/**
 * Logs the update run's browser in as the site's admin, for the upload and the admin screens (D-3120).
 *
 * WordPress refuses a login from a client that did not take its test cookie, which the form's own page sets, so the
 * form is filled on its page. The page's `wp_attempt_focus()` focuses the username and selects its text 200 ms
 * after it runs (wp-login.php:1619 to 1636 in WordPress 7.2). On a loaded machine that fired while the password was
 * being typed, so the password replaced the username and the password stayed empty: the login never went through
 * (1.10.0's landing, 13 December 2026). So the fields are filled only once that focus has landed. A site whose
 * filter turns the script off focuses nothing, so the wait ends after a few seconds either way.
 *
 * @param {import('playwright').Page} page The page to log in on.
 */
export async function logIn( page ) {
	await page.goto( '/wp-login.php' );
	await page
		.waitForFunction(
			() =>
				[ 'user_login', 'user_pass' ].includes(
					document.activeElement?.id ?? ''
				),
			undefined,
			{ timeout: 5_000 }
		)
		.catch( () => undefined );
	await page.fill( '#user_login', process.env.WP_ADMIN_USER || 'admin' );
	await page.fill( '#user_pass', process.env.WP_ADMIN_PASS || 'password' );
	await Promise.all( [
		page.waitForURL( /wp-admin/ ),
		page.click( '#wp-submit' ),
	] );
}
