/**
 * The review's headings (#413): the step's visible h2 says "Check your build", and nothing in the review says it again,
 * with the script and without it. The review with the proof is read in proof.spec.ts.
 */
import { fullBuild } from './support/builds';
import { headingOutline } from './support/axe';
import { heading, linkTo } from './support/builder';
import { builderReady, expect, test } from './support/test';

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
