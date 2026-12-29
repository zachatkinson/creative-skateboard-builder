/**
 * The review's headings (#413): the step's visible h2 says "Check your build", and nothing in the review says it again,
 * with the script and without it. The review with the proof is read in proof.spec.ts.
 */
import { fullBuild } from './support/builds';
import { headingOutline } from './support/axe';
import { heading, linkTo } from './support/builder';
import { builderReady, expect, test } from './support/test';
import { paintContrast } from './support/contrast';
import { withLook } from './support/look';
import { login } from './support/login';

test( 'the review has one heading that says Check your build, in order with the rest', async ( {
	page,
	javaScriptEnabled,
} ) => {
	await page.goto( linkTo( { ...fullBuild(), step: 'review' } ) );
	if ( javaScriptEnabled ) {
		await builderReady( page );
	}
	await expect( heading( page ) ).toContainText(
		/Check your build|Vérifiez votre montage/
	);
	await headingOutline( page, 'the review', '.cbuild', javaScriptEnabled );
} );

// The 1.14.0 rotation's ROT-F-704: the share link's and the save name's fields, and the QR code's link, are drawn with
// a border alone on a clear ground, which is what tells the field from the page: it was the line's colour, 28 % of the
// text, about 2:1. A field's boundary needs 3:1 against the ground beside it (WCAG 1.4.11).
for ( const scheme of [ 'light', 'dark' ] as const ) {
	test( `the review's fields are bounded by 3:1 or more on Twenty Twenty-Five, ${ scheme }`, async ( {
		page,
		context,
		javaScriptEnabled,
	} ) => {
		await withLook( context, { theme: 'twentytwentyfive', scheme } );
		// Signed in, so Save build and its name are drawn (RR-J-5); the QR code's link is read in ar-desktop.spec.ts.
		await login( page );
		await page.goto( linkTo( { ...fullBuild(), step: 'review' } ) );
		if ( javaScriptEnabled ) {
			await builderReady( page );
		}
		for ( const [ selector, named ] of [
			[ '#cbuild-share-link', 'the share link' ],
			[ '#cbuild-save-name', 'the save name' ],
		] as const ) {
			const field = page.locator( selector );
			await expect( field ).toBeVisible();
			expect(
				await paintContrast( field, {
					part: 'border',
					from: 'parent',
				} ),
				`${ named } field's border against the review`
			).toBeGreaterThanOrEqual( 3 );
		}
	} );
}
