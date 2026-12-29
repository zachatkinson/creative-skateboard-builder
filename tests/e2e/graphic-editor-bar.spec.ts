/**
 * The bar and the status region after the shopper's own graphic changes, in a complete's flow (spec: The editor (A2);
 * #405): an upload and a removal leave them as the server draws the build with or without the graphic, the arrival
 * with the graphic's days and no prompt to upload once one is placed.
 */

import { expect, test } from './support/test';
import { pickAnswered, ride } from './support/builder';
import { withLook } from './support/look';
import { clearUploads, fixture, upload } from './support/graphic-editor';
import { graphicsRemoved } from './support/uploads';

clearUploads();

/** What the e2e delivery fixture says of a build with the shopper's graphic on its deck, and without. */
const WITH = 'Arrives Tue, Dec 22';
const WITHOUT = 'Arrives Tue, Dec 1';

/** The status region's prompt to upload, in English or the plugin's French. */
const PROMPT = /upload it under the list of decks|sous la liste des planches/i;

test.describe( 'the bar after the graphic changes', () => {
	test.afterEach( () => graphicsRemoved() );

	// #405: the editor placed the upload and asked for no view, so the bar kept the date without the graphic's days,
	// and the status region kept asking for an upload, until Next or a reload.
	test( 'an upload and a removal leave the bar’s date and the status as the server draws them', async ( {
		page,
		context,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'Without the script each form loads the page the server draws.'
		);
		await withLook( context, { delivery: '1' } );
		const { graphic, parts } = fixture();
		const url = new URL( graphic.page );
		url.searchParams.set( 'cbuild[step]', 'deck' );
		await page.goto( url.toString() );
		const radio = page.locator(
			`input.cbuild-card__control[value="${ parts[ 'builder-test-deck-8-0' ] }"]`
		);
		// The decks are listed once a width is pressed (D-241).
		if ( ! ( await radio.isVisible() ) ) {
			await ride( page, '8″' );
		}
		await pickAnswered( page, radio );
		const arrival = page.locator( '.cbuild-bar__arrival' );
		const status = page.locator( '.cbuild__status' );
		await expect( arrival ).toHaveText( WITHOUT );
		await expect( status ).toHaveText( PROMPT );

		await upload( page );
		await expect( arrival ).toHaveText( WITH );
		await expect( status ).not.toHaveText( PROMPT );
		await expect(
			page.locator(
				'.cbuild-card__upload:not(.cbuild-card__choose):visible'
			)
		).toHaveCount( 0 );
		// As the server draws the page.
		await page.reload();
		await expect( arrival ).toHaveText( WITH );

		await page
			.locator( '#cbuild-graphic' )
			.getByRole( 'button', {
				name: /^(Remove graphic|Retirer l’image)$/,
			} )
			.click();
		await expect( arrival ).toHaveText( WITHOUT );
	} );
} );
