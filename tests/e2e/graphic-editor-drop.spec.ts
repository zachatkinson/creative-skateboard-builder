/**
 * The upload's drop zone (#390, D-3826), on the fixture's kit that offers a graphic: a file dropped or pasted goes the way
 * a chosen one does, the zone is highlighted while a file is dragged over it, another kind of file is refused in its
 * words, the file being sent shows its name, thumbnail and progress, and without the script there is no zone.
 */

import { readFileSync } from 'node:fs';
import path from 'node:path';
import type { JSHandle, Page } from '@playwright/test';
import { expect, test } from './support/test';
import {
	IMAGE,
	axeInView,
	clearUploads,
	editorHooks,
} from './support/graphic-editor';

clearUploads();

/**
 * A drag's data holding one file, made in the page, as a shopper's drop carries it.
 *
 * @param page The page.
 * @param file The file on disk.
 * @param type Its type.
 */
function carrying(
	page: Page,
	file: string,
	type: string
): Promise< JSHandle< DataTransfer > > {
	const bytes = [ ...readFileSync( file ) ];
	return page.evaluateHandle(
		( [ given, name, kind ] ) => {
			const data = new DataTransfer();
			data.items.add(
				new File( [ new Uint8Array( given ) ], name, { type: kind } )
			);
			return data;
		},
		[ bytes, path.basename( file ), type ] as const
	);
}

/**
 * The placement Fit to deck asks once the upload is kept: the editor is the new graphic's once it is answered.
 *
 * @param page The page.
 */
function fitted( page: Page ) {
	return page.waitForResponse(
		( answer ) =>
			answer.url().includes( '/placement' ) &&
			( answer.request().postData() ?? '' ).includes( '"frame":"fit"' )
	);
}

test.describe( 'the upload’s drop zone', () => {
	editorHooks();

	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip(
			false === javaScriptEnabled,
			'the drop zone is the script’s; without it the plain form alone, tested below'
		);
	} );

	test( 'sends a dropped image as a chosen one is sent, and places it', async ( {
		page,
	} ) => {
		const zone = page.locator(
			'#cbuild-graphic form.cbuild-graphic__upload'
		);
		await expect( zone ).toHaveClass( /cbuild-graphic__zone/ );
		await expect( zone.locator( '.cbuild-graphic__drop' ) ).toHaveText(
			/^(Choose a file or drop it here\.|Choisissez un fichier ou déposez-le ici\.)$/
		);
		const sent = page.waitForResponse(
			( answer ) =>
				/\/wp-json\/cbuild\/v1\/graphics$/.test( answer.url() ) &&
				'POST' === answer.request().method()
		);
		const placing = fitted( page );
		const data = await carrying( page, IMAGE, 'image/png' );
		await zone.dispatchEvent( 'dragenter', { dataTransfer: data } );
		await zone.dispatchEvent( 'drop', { dataTransfer: data } );
		expect( ( await sent ).status() ).toBe( 201 );
		await placing;
		await expect(
			page.locator( '#cbuild-graphic .cbuild-graphic__deck' )
		).toBeVisible();
	} );

	test( 'sends a pasted image while the editor shows', async ( { page } ) => {
		const placing = fitted( page );
		const data = await carrying( page, IMAGE, 'image/png' );
		// Pasted where focus is, away from the upload: the page hears it, as a shopper's Ctrl or Cmd+V.
		const heading = page.locator( '#cbuild-graphic-heading' );
		await heading.evaluate( ( element, given ) => {
			const paste = new ClipboardEvent( 'paste', {
				bubbles: true,
				cancelable: true,
				clipboardData: given,
			} );
			// A browser that leaves the data out of a made event, or copies it without its files as Firefox does, is
			// given it, as a shopper's paste carries it.
			if ( paste.clipboardData !== given ) {
				Object.defineProperty( paste, 'clipboardData', {
					value: given,
				} );
			}
			element.dispatchEvent( paste );
		}, data );
		await placing;
		await expect(
			page.locator( '#cbuild-graphic .cbuild-graphic__deck' )
		).toBeVisible();
	} );

	test( 'is highlighted while a file is dragged over it, and not once it leaves', async ( {
		page,
	} ) => {
		const zone = page.locator(
			'#cbuild-graphic form.cbuild-graphic__upload'
		);
		const data = await carrying( page, IMAGE, 'image/png' );
		await zone.dispatchEvent( 'dragenter', { dataTransfer: data } );
		await zone.dispatchEvent( 'dragover', { dataTransfer: data } );
		await expect( zone ).toHaveClass( /cbuild-graphic__over/ );
		const solid = await zone.evaluate(
			( form ) => getComputedStyle( form ).borderTopColor
		);
		await zone.dispatchEvent( 'dragleave', { dataTransfer: data } );
		await expect( zone ).not.toHaveClass( /cbuild-graphic__over/ );
		expect(
			await zone.evaluate(
				( form ) => getComputedStyle( form ).borderTopColor
			),
			'the line goes back to the tile’s'
		).not.toBe( solid );
	} );

	test( 'refuses a dropped PDF in its words, and sends nothing', async ( {
		page,
	} ) => {
		let asked = 0;
		page.on( 'request', ( request ) => {
			if ( /\/wp-json\/cbuild\/v1\/graphics$/.test( request.url() ) ) {
				asked++;
			}
		} );
		const zone = page.locator(
			'#cbuild-graphic form.cbuild-graphic__upload'
		);
		const pdf = await page.evaluateHandle( () => {
			const data = new DataTransfer();
			data.items.add(
				new File( [ '%PDF-1.7' ], 'deck.pdf', {
					type: 'application/pdf',
				} )
			);
			return data;
		} );
		await zone.dispatchEvent( 'drop', { dataTransfer: pdf } );
		await expect( page.locator( '#cbuild-graphic-refused' ) ).toHaveText(
			/^(This file isn't a .+ image\. Save it as one and upload it again\.|Ce fichier n’est pas une image .+\. Enregistrez-le dans ce format et téléversez-le de nouveau\.)$/
		);
		expect( asked ).toBe( 0 );
	} );

	test( 'keeps Choose file working by keyboard inside the zone', async ( {
		page,
	} ) => {
		const field = page.locator( '#cbuild-graphic input[type=file]' );
		await field.focus();
		await expect( field ).toBeFocused();
		const picking = page.waitForEvent( 'filechooser' );
		await page.keyboard.press( 'Space' );
		const chooser = await picking;
		const placing = fitted( page );
		await chooser.setFiles( IMAGE );
		await placing;
		await expect(
			page.locator( '#cbuild-graphic .cbuild-graphic__deck' )
		).toBeVisible();
	} );

	test( 'shows the file’s name and thumbnail at once and the share sent, at 320 px too', async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 320, height: 640 } );
		// The answer held, so what shows while the file is on its way can be read.
		let letGo: () => void = () => undefined;
		const held = new Promise< void >( ( go ) => {
			letGo = go;
		} );
		await page.route(
			/\/wp-json\/cbuild\/v1\/graphics$/,
			async ( route ) => {
				await held;
				await route.continue();
			}
		);
		const placing = fitted( page );
		await page
			.locator( '#cbuild-graphic input[type=file]' )
			.setInputFiles( IMAGE );
		const chosen = page.locator(
			'#cbuild-graphic .cbuild-graphic__chosen'
		);
		await expect( chosen ).toBeVisible();
		await expect( chosen ).toContainText( path.basename( IMAGE ) );
		const thumb = chosen.locator( 'img' );
		await expect( thumb ).toHaveAttribute( 'src', /^blob:/ );
		await expect
			.poll( () =>
				thumb.evaluate(
					( image ) => ( image as HTMLImageElement ).naturalWidth
				)
			)
			.toBeGreaterThan( 0 );
		await expect( chosen.locator( 'progress' ) ).toBeVisible();
		await expect( chosen.locator( 'progress' ) ).toHaveAccessibleName(
			/^(Upload progress|Progression du téléversement)$/
		);
		const wider = await page.evaluate(
			() =>
				document.documentElement.scrollWidth >
				document.documentElement.clientWidth
		);
		expect( wider, 'no sideways scroll' ).toBe( false );
		await axeInView( page, 'the file on its way', '#cbuild-graphic' );
		letGo();
		await placing;
		await expect( chosen ).toBeHidden();
	} );
} );

test.describe( 'the upload without the script', () => {
	editorHooks();

	test( 'is the plain form, with no drop zone', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false !== javaScriptEnabled,
			'the no-js project’s: with the script the zone is tested above'
		);
		const form = page.locator(
			'#cbuild-graphic form.cbuild-graphic__upload'
		);
		await expect( form ).not.toHaveClass( /cbuild-graphic__zone/ );
		await expect( form.locator( '.cbuild-graphic__drop' ) ).toBeHidden();
		await expect( form.locator( '.cbuild-graphic__chosen' ) ).toBeHidden();
		await expect( form.locator( 'input[type=file]' ) ).toBeVisible();
		await expect(
			form.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
		).toBeVisible();
	} );
} );
