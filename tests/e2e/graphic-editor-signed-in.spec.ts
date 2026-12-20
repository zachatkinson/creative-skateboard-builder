/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers a graphic: a signed-in shopper's graphic, and what is said beside the upload.
 */
import { randomUUID } from 'node:crypto';
import { wp } from './support/cli';
import { signedIn } from './support/login';
import { expect, test } from './support/test';
import {
	clearUploads,
	deckStep,
	editorHooks,
	fixture,
	upload,
} from './support/graphic-editor';

clearUploads();

test.describe( 'the graphic editor', () => {
	editorHooks();

	test( "places a signed-in shopper's graphic as theirs, kept across pages (D-2158)", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			"The routes are the script's; the form is the no-js test's."
		);
		// A customer of this test's own, so no other test's session or graphic is theirs.
		const user = 'e2e-graphic';
		const pass = randomUUID();
		wp(
			`eval '$u = get_user_by( "login", "${ user }" ); if ( ! $u ) { wp_insert_user( array( "user_login" => "${ user }", "user_email" => "shopper+42@example.com", "user_pass" => "${ pass }", "role" => "customer" ) ); } else { wp_set_password( "${ pass }", $u->ID ); }'`
		);
		expect(
			await signedIn( page, user, pass ),
			'the shopper is signed in'
		).toContain( '/my-account/' );
		await page.goto( deckStep() );
		await upload( page );
		// The turn's own request: the upload's Fit to deck may still be on its way.
		const kept = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				'PUT' === answer.request().method() &&
				/,90"/.test( answer.request().postData() ?? '' )
		);
		await page
			.getByRole( 'button', {
				name: /^(Turn right 90°|Tourner à droite de 90°)$/,
			} )
			.click();
		const answer = await kept;
		expect( answer.status() ).toBe( 200 );
		expect( answer.request().headers()[ 'x-wp-nonce' ] ).toMatch(
			/^[0-9a-f]{10}$/
		);
		// The page is drawn for the shopper as they are signed in: the graphic the routes kept is theirs.
		await page.reload();
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__deck' )
		).toBeVisible();
		const art = page.locator( '.cbuild-graphic .cbuild-graphic__art' );
		await expect( art ).toHaveAttribute( 'style', /rotate: ?90deg/ );
		// The release audit's SEC-10 (D-2876): the image's address carries the nonce for reading this graphic, never
		// the REST nonce, and the image loads for the shopper through their cookie.
		const src = await art.getAttribute( 'src' );
		expect( src ).toMatch( /[?&]nonce=[0-9a-f]{10}(&|$)/ );
		expect( src ).not.toContain( '_wpnonce' );
		await expect
			.poll( () =>
				art.evaluate(
					( drawn ) => ( drawn as HTMLImageElement ).naturalWidth
				)
			)
			.toBeGreaterThan( 0 );
	} );

	test( 'says beside the upload whose image may be printed, and that the proof comes at the review', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The no-js test sends the form.'
		);
		await expect( page.locator( '.cbuild-graphic__rights' ) ).toContainText(
			/permission to print|permission de l’imprimer/
		);
		await upload( page );
		// Its words, not only its box (ALL-J2-3): the sentence is asserted nowhere else.
		await expect( page.locator( '.cbuild-graphic__next' ) ).toHaveText(
			/^(You check the proof and confirm it at the review, before you add the build to your cart\.|Vous vérifiez l’épreuve et la confirmez au récapitulatif, avant d’ajouter le montage à votre panier\.)$/
		);
	} );

	// A3 lifts A2's cart hold (D-2156), and the held line goes with it (D-2258, D-2505): with a graphic placed, the
	// editor says nothing of a hold, nor does the review. The proof and its two boxes at a whole build's review are
	// proof.spec.ts's.
	test( 'says no hold while a graphic is placed, in the editor or at the review', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The no-js test sends the form.'
		);
		await upload( page );
		await expect( page.locator( '#cbuild-graphic' ) ).not.toContainText(
			/can't take orders for your own graphic|ne peut pas encore/
		);
		await expect( page.locator( '.cbuild-graphic__held' ) ).toHaveCount(
			0
		);
		// A whole build on the same deck, so the review shows.
		const review = new URL( deckStep() );
		const { parts } = fixture();
		for ( const [ slot, sku ] of Object.entries( {
			trucks: 'builder-test-trucks-139',
			wheels: 'builder-test-wheels-52',
			bearings: 'builder-test-bearings',
			hardware: 'builder-test-bolts-1',
			grip: 'builder-test-grip',
		} ) ) {
			review.searchParams.set(
				`cbuild[${ slot }]`,
				String( parts[ sku ] )
			);
		}
		review.searchParams.set( 'cbuild[step]', 'review' );
		await page.goto( review.toString() );
		await expect( page.locator( '.cbuild-review' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-proof__confirm' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-review__held' ) ).toHaveCount( 0 );
		await expect( page.locator( '.cbuild' ) ).not.toContainText(
			/can't take orders for your own graphic|ne peut pas encore/
		);
	} );
} );
