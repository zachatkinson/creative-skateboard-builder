/**
 * Site Health's check of the key shoppers' graphics are named by (A4's lane audit, F2, D-2705): where the folder's mark
 * is another key's, the check is critical, its words and its action read by keyboard and screen reader, passing axe
 * (A4's item 4, D-2713), and staff use the site's key from it by keyboard (D-2715).
 */
import { axe } from './support/axe';
import { wp } from './support/cli';
import { login } from './support/login';
import { answered, expect, test } from './support/test';

const FIXTURE =
	'eval-file wp-content/plugins/creative-skateboard-builder/tests/e2e/fixtures/name-key-mark.php';

test.describe( 'the key check in Site Health', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		'Site Health draws its results with its script, and axe runs in the page.'
	);

	test( "says a changed key is critical, with what to do, passing axe, and uses the site's key", async ( {
		page,
		browserName,
	} ) => {
		// Safari's Tab reaches text fields alone, buttons and links with Option-Tab, and Playwright's WebKit on macOS
		// keeps that default (D-408): Site Health has no text field, so each Tab took focus out of the page (D-3090).
		const tab = 'webkit' === browserName ? 'Alt+Tab' : 'Tab';
		// Another key's mark in the folder, and the one there put back after.
		const kept = wp( `${ FIXTURE } other` ).trim();
		try {
			await login( page );
			await page.goto( '/wp-admin/site-health.php' );
			const result = page.locator(
				'[aria-controls="health-check-accordion-block-cbuild_graphic_name_key"]'
			);
			await expect( result ).toBeVisible();
			await expect(
				page.locator( '#health-check-issues-critical' )
			).toContainText(
				/The key shoppers' graphics are named by is missing or has changed|La clé qui nomme les images des clients manque ou a changé/
			);
			// By the keyboard alone: Tab (Option-Tab in WebKit) until the result's button has focus, as a keyboard user reaches it.
			for (
				let presses = 0;
				presses < 200 &&
				! ( await result.evaluate(
					( button ) => button === button.ownerDocument.activeElement
				) );
				presses++
			) {
				await page.keyboard.press( tab );
			}
			await expect( result ).toBeFocused();
			await page.keyboard.press( 'Enter' );
			await expect( result ).toHaveAttribute( 'aria-expanded', 'true' );
			await expect(
				page.locator(
					'#health-check-accordion-block-cbuild_graphic_name_key'
				)
			).toContainText( 'cbuild_graphic_name_key' );
			await axe(
				page,
				'Site Health with the key check critical',
				'#health-check-issues-critical'
			);
			// "Use this site's key" (D-2715), the next stop by Tab, sends staff back to Site Health with the check passed.
			const use = page.getByRole( 'button', {
				name: /Use this site's key|Utiliser la clé de ce site/,
			} );
			await page.keyboard.press( tab );
			await expect( use ).toBeFocused();
			// The page that answers the press is waited for (TEST-4, D-3001): the address was Site Health's before
			// the press, so a wait for it was over at once. Then the check among the passed tests, which Site Health's
			// script lists with the rest (ALL-M-10): a critical list not yet drawn names no check either.
			await answered( page, () => page.keyboard.press( 'Enter' ) );
			await expect( page ).toHaveURL( /site-health\.php$/ );
			await expect(
				page.locator(
					'#health-check-issues-good [aria-controls="health-check-accordion-block-cbuild_graphic_name_key"]'
				)
			).toBeAttached();
			await expect(
				page.locator( '#health-check-issues-critical' )
			).not.toContainText(
				/The key shoppers' graphics are named by is missing or has changed|La clé qui nomme les images des clients manque ou a changé/
			);
		} finally {
			wp( `${ FIXTURE } back ${ kept }` );
		}
	} );
} );
