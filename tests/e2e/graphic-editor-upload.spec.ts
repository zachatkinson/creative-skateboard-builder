/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers a graphic: the upload, its refusals, and the plain form without the script.
 */

import path from 'node:path';
import { expect, expectedFailures, test } from './support/test';
import {
	BLACK,
	IMAGE,
	REFUSED,
	axeInView,
	choose,
	choosing,
	clearUploads,
	editorHooks,
	upload,
} from './support/graphic-editor';

clearUploads();

test.describe( 'the graphic editor', () => {
	editorHooks();

	// Spec review B1 (D-2227): the rights line stands beside the upload button, read with the file field.
	test( 'says, before the picker opens, that the image must be yours to print', async ( {
		page,
	} ) => {
		const editor = page.locator( '#cbuild-graphic' );
		const rights = editor.locator( '#cbuild-graphic-rights' );
		await expect( rights ).toHaveText(
			/^(Upload only an image you own or have permission to print\. The shop can refuse any graphic\.|Téléversez seulement une image qui vous appartient ou que vous avez la permission d’imprimer\. La boutique peut refuser n’importe quelle image\.)$/
		);
		await expect( rights ).toBeVisible();
		// With the lead before it, which says the types and the limits (the 1.10.0 audit's UX-15, D-2921): the picked
		// deck's link moves focus to the field, past it.
		const lead = editor.locator( '#cbuild-graphic-lead' );
		await expect( lead ).toBeVisible();
		// Then the least size for a sharp print of the picked deck, 8.0 in by 31.5 in at 200 DPI (#378, D-3824), in the
		// shop's number format.
		const sharp = editor.locator( '#cbuild-graphic-sharp' );
		await expect( sharp ).toHaveText(
			/^(For a sharp print that fills this deck, use an image of at least 1,600 by 6,300 pixels\.|.*1\s600.*6\s300.*)$/
		);
		await expect(
			editor.locator( 'input[type=file]' )
		).toHaveAccessibleDescription(
			`${ await lead.innerText() } ${ await rights.innerText() } ${ await sharp.innerText() }`
		);
	} );

	// #378 (D-3824): the tips are one press away, closed, with and without the script, and fit a 320 px screen.
	test( 'keeps the tips for the best print closed until asked for, at 320 px too', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.setViewportSize( { width: 320, height: 640 } );
		const tips = page.locator( '#cbuild-graphic .cbuild-graphic__tips' );
		await expect( tips ).not.toHaveAttribute( 'open' );
		const first = tips.locator( 'li' ).first();
		await expect( first ).toBeHidden();
		await tips.locator( 'summary' ).click();
		await expect( first ).toBeVisible();
		await expect( tips.locator( 'li' ) ).toHaveCount( 3 );
		const wider = await page.evaluate(
			() =>
				document.documentElement.scrollWidth >
				document.documentElement.clientWidth
		);
		expect( wider, 'no sideways scroll' ).toBe( false );
		if ( false !== javaScriptEnabled ) {
			await axeInView( page, 'the tips, open', '#cbuild-graphic' );
		}
	} );

	// Audit #8 (D-2226): the button goes with the editor, so focus moves to the file field, and it is said once.
	test( 'Remove graphic moves focus to the file field and says so', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The no-js page reloads with the plain form.'
		);
		await upload( page );
		const editor = page.locator( '#cbuild-graphic' );
		await editor
			.getByRole( 'button', {
				name: /^(Remove graphic|Retirer l’image)$/,
			} )
			.click();
		await expect( editor.locator( 'input[type=file]' ) ).toBeFocused();
		await expect( editor.locator( '[aria-live=polite]' ) ).toHaveText(
			/^(Graphic removed from the deck\. You can upload another image\.|Image retirée de la planche\. Vous pouvez en téléverser une autre\.)$/
		);
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeHidden();
	} );

	// The 1.9.0 audit's UX-5 (D-2257) and UX-15: a refused file says why in the editor, with and without the script;
	// without it the page comes back at the editor, its title saying Error first, and axe reads the refusal's state.
	test( 'says why a file is refused, at the editor, with and without the script', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		if ( false !== javaScriptEnabled ) {
			expectedFailures( info, REFUSED );
		}
		const editor = page.locator( '#cbuild-graphic' );
		await choose(
			page,
			path.join( path.dirname( IMAGE ), 'image.gif' ),
			false !== javaScriptEnabled
		);
		const refused = editor.locator( '.cbuild-graphic__refused' );
		await expect( refused ).toBeVisible();
		await expect( refused ).toHaveText( /JPEG or PNG|JPEG ou PNG/ );
		if ( false === javaScriptEnabled ) {
			expect( new URL( page.url() ).hash ).toBe( '#cbuild-graphic' );
			await expect( page ).toHaveTitle( /^(Error|Erreur)\s?: / );
			// axe runs in the page's own script, which this project turns off.
			return;
		}
		await axeInView(
			page,
			'the editor refusing a file',
			'#cbuild-graphic'
		);
	} );

	// #295 (D-2736): the picked deck that takes a graphic links to its upload under the list. From 1.13.0 the editor is
	// on the stage in the step's artwork state alone (#375, D-3880): from the cards the link goes there, followed by the
	// store with focus on the editor (D-3881), and by the browser to the editor without the script.
	test( 'links the picked deck to its upload, under the list, and takes focus there', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		// The cards, which the artwork state puts away (#375, D-3804).
		await page.goto( choosing() );
		const link = page.locator( '.cbuild-card__upload:visible' );
		await expect( link ).toHaveCount( 1 );
		await expect( link ).toHaveText(
			/^(Upload your graphic|Téléverser votre image)$/
		);
		await link.click();
		await expect( page.locator( '.cbuild__stage' ) ).toHaveClass(
			/cbuild__stage--artwork/
		);
		if ( false === javaScriptEnabled ) {
			await expect( page ).toHaveURL( /#cbuild-graphic$/ );
			await expect( page.locator( '#cbuild-graphic' ) ).toBeInViewport();
			return;
		}
		await expect( page ).not.toHaveURL( /_choose/ );
		await expect( page.locator( '#cbuild-graphic' ) ).toBeFocused();
		await expect( page.locator( '#cbuild-graphic' ) ).toBeInViewport();
	} );

	// #298 (WCAG 2.4.11): without the script, on a screen wide enough for the bar to stick under the step, the file
	// field and Upload, each reached by Tab from the control before it, as the browser scrolls it up from below, are
	// clear of the bar.
	test( 'keeps the file field and Upload clear of the bar when Tab reaches them without the script', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false !== javaScriptEnabled, 'The no-js project alone.' );
		// A window shorter than the step, as the demo's 65 decks make it, so the bar sticks at its foot.
		await page.setViewportSize( { width: 1280, height: 560 } );
		const bar = page.locator( '.cbuild-bar' );
		const editor = page.locator( '#cbuild-graphic' );
		for ( const control of [
			editor.locator( '#cbuild-graphic-file' ),
			editor.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } ),
		] ) {
			await page.evaluate( () => window.scrollTo( 0, 0 ) );
			await control.evaluate( ( target ) => {
				const all = Array.from(
					document.querySelectorAll< HTMLElement >(
						'.cbuild :is(a[href], button, input:not([type=hidden]), select, textarea, summary)'
					)
				).filter( ( one ) => one.checkVisibility() );
				all[ all.indexOf( target as HTMLElement ) - 1 ]?.focus( {
					preventScroll: true,
				} );
			} );
			// Its scroll margin is the bar's room, so wherever the step runs on under the bar, as on the demo's 65
			// decks, the browser brings it up clear of it.
			const margin = await control.evaluate( ( target ) =>
				parseFloat( getComputedStyle( target ).scrollMarginBlockEnd )
			);
			expect( margin, 'room for the bar' ).toBeGreaterThanOrEqual(
				( await bar.boundingBox() )?.height ?? Infinity
			);
			await page.keyboard.press( 'Tab' );
			await expect( control ).toBeFocused();
			const box = await control.boundingBox();
			const cover = await bar.boundingBox();
			expect( box ).not.toBeNull();
			expect( cover ).not.toBeNull();
			// From 1.13.0 the editor is in the stage, beside the panel whose foot the bar covers (#375, D-3880): clear of the
			// bar is its foot above the bar's top, or its whole box beside the bar's.
			const beside =
				( box?.x ?? 0 ) + ( box?.width ?? 0 ) <= ( cover?.x ?? 0 ) ||
				( cover?.x ?? 0 ) + ( cover?.width ?? 0 ) <= ( box?.x ?? 0 );
			expect(
				beside ? -Infinity : ( box?.y ?? 0 ) + ( box?.height ?? 0 ),
				"its foot above the bar's top, or beside the bar"
			).toBeLessThanOrEqual( cover?.y ?? 0 );
		}
	} );

	test( 'uploads through the plain form without the script, placed with Fit to deck', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false !== javaScriptEnabled, 'The no-js project alone.' );
		// #301: one name at a time, the one shown.
		const file = page.locator( '#cbuild-graphic-file' );
		await expect( file ).toHaveAccessibleName(
			/^(Your image|Votre image)$/
		);
		await upload( page, false );
		await expect( file ).toHaveAccessibleName(
			/^(Use another image|Utiliser une autre image)$/
		);
		await expect(
			page.locator( '.cbuild-graphic__controls' )
		).toBeHidden();
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__resolution' )
		).not.toBeEmpty();
	} );

	// D-2749 (WCAG 3.2.2 On Input): with the script a file is sent as it is chosen, Upload hidden and focus kept on the
	// field; a refusal is said, describes the field, and the same file chosen again is sent again. Without the script
	// Upload is shown and sends the form.
	test( 'uploads as the file is chosen, focus kept on the field', async ( {
		page,
		javaScriptEnabled,
	}, info ) => {
		const editor = page.locator( '#cbuild-graphic' );
		const send = editor.locator( '.cbuild-graphic__send' );
		if ( false === javaScriptEnabled ) {
			await expect( send ).toBeVisible();
			return;
		}
		await expect( send ).toBeHidden();
		expectedFailures( info, REFUSED );
		const file = editor.locator( '#cbuild-graphic-file' );
		await file.focus();
		const gif = path.join( path.dirname( IMAGE ), 'image.gif' );
		const refusals = () =>
			page.waitForResponse(
				( answer ) =>
					'POST' === answer.request().method() &&
					/\/graphics(\?|$)/.test( answer.url() ) &&
					! answer.ok()
			);
		let refused = refusals();
		await file.setInputFiles( gif );
		await refused;
		const words = editor.locator( '.cbuild-graphic__refused' );
		await expect( words ).toHaveText( /JPEG or PNG|JPEG ou PNG/ );
		await expect( words ).toHaveRole( 'alert' );
		await expect( file ).toHaveAccessibleDescription(
			/JPEG or PNG|JPEG ou PNG/
		);
		await expect( file ).toBeFocused();
		await axeInView(
			page,
			'the editor refusing a chosen file',
			'#cbuild-graphic'
		);
		// The same file again is sent again: the field was emptied after the try.
		refused = refusals();
		await file.setInputFiles( gif );
		await refused;
		await upload( page );
		await expect( file ).toBeFocused();
		await expect( send ).toBeHidden();
		await axeInView(
			page,
			'the editor with a chosen file placed',
			'#cbuild-graphic'
		);
	} );

	// Cowork's 1.10.0 review: a file over the shop's limit is refused before it is sent (#354, D-3272), and a second
	// file chosen while one is on its way is refused in words, the first placed (#350, D-3271).
	test( "a file over the shop's limit is not sent, and a second chosen during an upload is said, not dropped", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The script checks before it sends' );
		const editor = page.locator( '#cbuild-graphic' );
		const file = editor.locator( '#cbuild-graphic-file' );
		const words = editor.locator( '.cbuild-graphic__refused' );
		const posted: string[] = [];
		page.on( 'request', ( request ) => {
			if (
				'POST' === request.method() &&
				/\/graphics(\?|$)/.test( request.url() )
			) {
				posted.push( request.url() );
			}
		} );
		// The test site's limit is the plugin's, 25 MB.
		await file.setInputFiles( {
			name: 'large.png',
			mimeType: 'image/png',
			buffer: Buffer.alloc( 25 * 1024 * 1024 + 1 ),
		} );
		await expect( words ).toHaveText( /over 25 MB|dépasse 25 Mo/ );
		await expect( words ).toHaveRole( 'alert' );
		expect( posted, 'nothing sent' ).toEqual( [] );

		// The first upload held on its way, a second file is chosen.
		let release: () => void = () => undefined;
		const held = new Promise< void >( ( done ) => ( release = done ) );
		await page.route( /\/graphics(\?|$)/, async ( route ) => {
			await held;
			await route.continue();
		} );
		const fitted = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				( answer.request().postData() ?? '' ).includes(
					'"frame":"fit"'
				)
		);
		await file.setInputFiles( IMAGE );
		await expect.poll( () => posted.length ).toBe( 1 );
		await file.setInputFiles( BLACK );
		await expect( words ).toHaveText(
			/Choose another once it is placed|une fois la première placée/
		);
		release();
		await fitted;
		await expect( words ).toBeHidden();
		expect( posted, 'one upload sent' ).toHaveLength( 1 );
		await axeInView(
			page,
			'the editor after a second file was refused',
			'#cbuild-graphic'
		);
	} );
} );
