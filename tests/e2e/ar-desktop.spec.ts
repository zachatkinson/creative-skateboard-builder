/**
 * See it at real size (milestone 16): the button in the open 3D view, on a device whose own test says it can. Here: the QR code a desktop offers in place of AR, and its review link.
 */
import { startFromStreet } from './support/builder';
import { editKitSettingsCode } from './support/kit-settings';
import { axe } from './support/axe';
import { paintContrast } from './support/contrast';
import { php, phpValue } from './support/php';
import { expect, test, Locator } from './support/test';
import { fixture } from './support/three-d';
import { drawsWebGL } from './support/webgl';
import { arAnswered, askedAboutAr } from './support/xr';
import { button, open, scriptOnly } from './support/ar';

/**
 * The PHP that sets the site's permalinks, as `wp rewrite structure` does, and drops the rules so the next request
 * makes them again. Not flushed here: this request's post types were registered under the old structure, so its
 * flush would leave WooCommerce's product rules out, and every product page would answer 404.
 *
 * @param structure The structure: empty for plain permalinks.
 */
const permalinks = ( structure: string ): string =>
	`global $wp_rewrite; $wp_rewrite->set_permalink_structure( ${ phpValue(
		structure
	) } ); delete_option( 'rewrite_rules' );`;

test.describe( 'See it at real size (milestone 16)', () => {
	scriptOnly();

	// Where the device says no: a phone keeps the button's place unseen; a desktop, where a mouse points, offers the
	// build's link as a QR code (D-1046). Neither loads AR's code.
	test( 'loads no AR code where the device says no, and on a desktop offers the link as a QR code', async ( {
		page,
		context,
		browserName,
	} ) => {
		const asked: string[] = [];
		page.on( 'request', ( request ) => {
			if ( /build\/builder\/ar\.js/.test( request.url() ) ) {
				asked.push( request.url() );
			}
		} );
		await askedAboutAr( page );
		await open( page, fixture().three.page );
		await expect( page.locator( '.cbuild-3d__ar' ) ).toHaveCount( 1 );
		const fine = await page.evaluate(
			() => window.matchMedia( '(pointer: fine)' ).matches
		);
		if ( ! fine ) {
			// Once the device's no is read, not after a second (T-4, D-3590): hidden and nothing asked are then answers.
			await arAnswered( page );
			await expect( button( page ) ).toBeHidden();
			expect( asked ).toEqual( [] );
			// No dialog, so none of its styles (F2-4, D-3979).
			await expect( page.locator( 'link[data-cbuild-qr]' ) ).toHaveCount(
				0
			);
			return;
		}
		await expect( button( page ) ).toBeVisible();
		await expect( page.locator( '.cbuild-3d__ar-note' ) ).toContainText(
			'Shows a code to open this build on your phone.',
			{ useInnerText: true }
		);
		await expect( page.locator( '.cbuild-3d__ar-note' ) ).not.toContainText(
			'Opens your camera',
			{ useInnerText: true }
		);
		await button( page ).click();
		const dialog = page.getByRole( 'dialog', {
			name: 'See it at real size on your phone',
		} );
		await expect( dialog ).toBeVisible();
		await expect(
			dialog.getByRole( 'img', {
				name: "A QR code for this build's link",
			} )
		).toHaveAttribute( 'src', /^data:image\/svg\+xml;base64,/ );
		// Its styles are a stylesheet of their own, out of the builder's blocking one, linked once by the 3D view's chunk
		// (F2-4, D-3979): the code is drawn square-edged, as only they say.
		await expect( page.locator( 'link[data-cbuild-qr]' ) ).toHaveCount( 1 );
		await expect(
			dialog.getByRole( 'img', {
				name: "A QR code for this build's link",
			} )
		).toHaveCSS( 'image-rendering', 'pixelated' );
		await expect(
			dialog.getByRole( 'textbox', { name: 'Link to this build' } )
		).toHaveValue( /cbuild/ );
		// Its border, all that bounds it on the dialog's clear ground, 3:1 or more (WCAG 1.4.11; ROT-F-704, RR-J-5).
		expect(
			await paintContrast(
				dialog.getByRole( 'textbox', { name: 'Link to this build' } ),
				{ part: 'border', from: 'parent' }
			),
			"the QR code's link field's border against the dialog"
		).toBeGreaterThanOrEqual( 3 );
		await axe( page, 'The QR dialog', '.cbuild-3d__qr' );
		// Copy link says so inside the dialog: the modal makes the builder's own status inert (the review's A4).
		if ( 'chromium' === browserName ) {
			await context.grantPermissions( [
				'clipboard-read',
				'clipboard-write',
			] );
		}
		await dialog.getByRole( 'button', { name: 'Copy link' } ).click();
		await expect( dialog.getByRole( 'status' ) ).toHaveText(
			'Link copied.'
		);
		await dialog.getByRole( 'button', { name: 'Close' } ).click();
		await expect( dialog ).toBeHidden();
		await expect( button( page ) ).toBeFocused();
		expect( asked ).toEqual( [] );
	} );

	// F1 (#211, D-1850): before the build is ready the code carries the step shown, so the phone opens the build as it
	// stands, never the review's error ("Fix these before going on").
	test( 'with a deck alone, the QR code opens the build on its trucks, with no error', async ( {
		page,
	} ) => {
		const at = new URL( fixture().three.page );
		at.searchParams.set(
			'cbuild[deck]',
			String( fixture().parts[ 'builder-test-deck-8-0' ] )
		);
		at.searchParams.set( 'cbuild[step]', 'trucks' );
		// Asked before the page opens: the engine's WebGL 2 and the device's pointer are the same on a blank page
		// (D-3775).
		test.skip(
			! ( await drawsWebGL( page ) ) ||
				! ( await page.evaluate(
					() => window.matchMedia( '(pointer: fine)' ).matches
				) ),
			'The QR code is a desktop’s, in the 3D view.'
		);
		await page.goto( at.toString() );
		await page.getByRole( 'button', { name: 'View in 3D' } ).click();
		await button( page ).click();
		const link = await page
			.getByRole( 'dialog', {
				name: 'See it at real size on your phone',
			} )
			.getByRole( 'textbox', { name: 'Link to this build' } )
			.inputValue();
		expect( new URL( link ).searchParams.get( 'cbuild[step]' ) ).toBe(
			'trucks'
		);
		await page.goto( link );
		await expect(
			page.getByRole( 'heading', { name: /^Step \d+ of \d+:/, level: 2 } )
		).toHaveText( /Trucks|trucks/ );
		await expect( page ).not.toHaveTitle( /^Error/ );
		await expect( page.locator( '.cbuild-errors' ) ).toBeHidden();
	} );

	// F6 (#216, M18.md:94, D-2010): an address reads left to right, so in a right-to-left page the review's link and the
	// QR dialog's are laid out left to right, and each shows its start.
	test( 'in a right-to-left page the review’s link and the QR dialog’s read left to right', async ( {
		page,
	}, info ) => {
		test.skip( 'rtl' !== info.project.name, 'The rtl project alone.' );
		const direction = ( field: Locator ) =>
			field.evaluate(
				( element ) => getComputedStyle( element ).direction
			);
		await page.goto( fixture().page );
		await startFromStreet( page ).click();
		const review = page
			.locator( '.cbuild-review' )
			.getByLabel( 'Link to this build' );
		await expect( review ).toBeVisible();
		expect(
			await page.evaluate(
				() => getComputedStyle( document.body ).direction
			)
		).toBe( 'rtl' );
		expect( await direction( review ) ).toBe( 'ltr' );

		await open( page, fixture().three.page );
		await button( page ).click();
		const qr = page
			.getByRole( 'dialog', {
				name: 'See it at real size on your phone',
			} )
			.getByRole( 'textbox', { name: 'Link to this build' } );
		await expect( qr ).toBeVisible();
		expect( await direction( qr ) ).toBe( 'ltr' );
	} );

	// S5-6: with Link to this build off, the code sends the builder page's own address. On plain permalinks that is its
	// query, `?page_id=N`, which the browser's origin and path alone lost: the phone opened the shop's front page.
	test( 'on plain permalinks, with no build link, the QR code opens the builder page itself', async ( {
		page,
	} ) => {
		// Asked of the page before the site is changed: a phone, with no mouse, offers no QR code.
		test.skip(
			! ( await page.evaluate(
				() => window.matchMedia( '(pointer: fine)' ).matches
			) ),
			'The QR code is a desktop’s.'
		);
		const { kit } = fixture().three;
		// One call sets the test up and one puts it back, as each costs a WP-CLI start (D-3762, D-3775): the page's ID,
		// the permalinks and the kit's settings as they were, then Link to this build off and plain permalinks.
		const was = JSON.parse(
			php(
				`$s = wc_get_product( ${ kit } )->documents()['_cbuild_settings'] ?? array(); $was = array( 'id' => (string) get_page_by_path( 'three-test-page' )?->ID, 'structure' => (string) get_option( 'permalink_structure' ), 'settings' => $s ); ${ editKitSettingsCode(
					kit,
					"$d['build_link'] = false;"
				) } ${ permalinks( '' ) } echo wp_json_encode( $was );`
			)
		) as {
			id: string;
			structure: string;
			settings: Record< string, unknown >;
		};
		try {
			const origin = new URL( fixture().three.page ).origin;
			const id = was.id;
			await open( page, `${ origin }/?page_id=${ id }` );
			await button( page ).click();
			const dialog = page.getByRole( 'dialog', {
				name: 'See it at real size on your phone',
			} );
			// The words say the phone opens the builder, not this build (F3, D-1851).
			await expect(
				dialog.getByRole( 'textbox', { name: 'Link to the builder' } )
			).toHaveValue( `${ origin }/?page_id=${ id }` );
			await expect( dialog ).toContainText(
				'Scan with your phone to open the builder there, then build your board to see it at real size.'
			);
			await expect(
				dialog.getByRole( 'img', {
					name: "A QR code for the builder's link",
				} )
			).toBeVisible();
		} finally {
			php(
				`${ permalinks( was.structure ) } ${ editKitSettingsCode(
					kit,
					`$d = ${ phpValue( was.settings ) };`
				) }`
			);
		}
	} );
} );
