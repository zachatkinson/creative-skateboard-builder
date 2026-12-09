/**
 * Site Health's check of the key shoppers' graphics are named by (A4's lane audit, F2, D-2705): where the folder's mark
 * is another key's, the check is critical, its words and its action read by keyboard and screen reader, passing axe
 * (A4's item 4, D-2713).
 */
import { axe } from './support/axe';
import { wp } from './support/cli';
import { login } from './support/login';
import { expect, test } from './support/test';

const FIXTURE =
	'eval-file wp-content/plugins/creative-skateboard-builder/tests/e2e/fixtures/name-key-mark.php';

test.describe( 'the key check in Site Health', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		'Site Health draws its results with its script, and axe runs in the page.'
	);

	test( 'says a changed key is critical, with what to do, passing axe', async ( {
		page,
	} ) => {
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
			await result.focus();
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
		} finally {
			wp( `${ FIXTURE } back ${ kept }` );
		}
	} );
} );
