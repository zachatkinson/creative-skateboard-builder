/**
 * The proof of the shopper's own graphic and its confirmations at the review, and staff's approval on the order (spec:
 * Your own graphic (Module A), Proof, rights, approval and the print file (A3); D-2203, D-2204, D-2206): axe on each,
 * the confirmations by keyboard, and a picture of each for the milestone's review, at the project's width.
 */
import { mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { crc32, deflateSync } from 'node:zlib';
import { axe } from './support/axe';
import { addedToCart } from './support/cart';
import { expectGuidesShow, guideTones } from './support/guides';
import { wp } from './support/cli';
import { login } from './support/login';
import { expect, test, Page } from './support/test';
import { graphicsRemoved, uploadsCleared } from './support/uploads';

interface Fixture {
	parts: Record< string, number >;
	graphic: { kit: number; page: string };
}

const fixture = (): Fixture =>
	JSON.parse(
		readFileSync(
			path.join( process.cwd(), 'tmp', 'e2e-builder.json' ),
			'utf8'
		)
	);

const IMAGE = path.join(
	process.cwd(),
	'tests',
	'Fixtures',
	'graphics',
	'plain.png'
);

const SHOTS = path.join( process.cwd(), 'tmp', 'a3-shots' );

/**
 * A plain RGB PNG of the size given, made here: the fixtures are too small to print on a deck, which the cart refuses.
 *
 * @param width  Its width in pixels.
 * @param height Its height in pixels.
 */
const png = ( width: number, height: number ): Buffer => {
	const chunk = ( type: string, data: Buffer ): Buffer => {
		const length = Buffer.alloc( 4 );
		length.writeUInt32BE( data.length );
		const sum = Buffer.alloc( 4 );
		sum.writeUInt32BE(
			crc32( Buffer.concat( [ Buffer.from( type ), data ] ) )
		);
		return Buffer.concat( [ length, Buffer.from( type ), data, sum ] );
	};
	const header = Buffer.alloc( 13 );
	header.writeUInt32BE( width, 0 );
	header.writeUInt32BE( height, 4 );
	header[ 8 ] = 8;
	header[ 9 ] = 2;
	const row = Buffer.alloc( 1 + width * 3 );
	for ( let x = 0; x < width; x++ ) {
		row.set( [ 30, 90, 200 ], 1 + x * 3 );
	}
	return Buffer.concat( [
		Buffer.from( [ 137, 80, 78, 71, 13, 10, 26, 10 ] ),
		chunk( 'IHDR', header ),
		chunk(
			'IDAT',
			deflateSync( Buffer.concat( Array( height ).fill( row ) ) )
		),
		chunk( 'IEND', Buffer.alloc( 0 ) ),
	] );
};

/**
 * The kit's page at a step, a whole build picked on the 8.0 in deck, which takes a graphic, so the review shows.
 *
 * @param step The step.
 * @param deck The deck's SKU: the 8.0 in deck, drawn by its layer, or the 8.25 in deck, whose photo is the picture.
 */
const at = ( step: string, deck = 'builder-test-deck-8-0' ): string => {
	const { graphic, parts } = fixture();
	const url = new URL( graphic.page );
	for ( const [ slot, sku ] of Object.entries( {
		deck,
		trucks: 'builder-test-trucks-139',
		wheels: 'builder-test-wheels-52',
		bearings: 'builder-test-bearings',
		hardware: 'builder-test-bolts-1',
		grip: 'builder-test-grip',
	} ) ) {
		url.searchParams.set( `cbuild[${ slot }]`, String( parts[ sku ] ) );
	}
	url.searchParams.set( 'cbuild[step]', step );
	return url.toString();
};

/**
 * A picture of the page for the review, named by what it shows and the project.
 *
 * @param page    The page.
 * @param name    What it shows.
 * @param project The project's name.
 */
async function shot( page: Page, name: string, project: string ) {
	mkdirSync( SHOTS, { recursive: true } );
	await page.screenshot( {
		path: path.join( SHOTS, `${ name }-${ project }.png` ),
		fullPage: false,
	} );
}

/**
 * The test image uploaded in the editor, and with the script placed left of the deck's middle, off centre, as the
 * right-to-left checks need (the audit's UX-3 and ALL-H-1, D-2827, D-2828).
 *
 * @param page              The page, at the deck step.
 * @param javaScriptEnabled Whether the page has its script.
 */
async function placedLeft( page: Page, javaScriptEnabled: boolean ) {
	const editor = page.locator( '#cbuild-graphic' );
	await editor.locator( 'input[type=file]' ).setInputFiles( IMAGE );
	// With the script the file is sent as it is chosen (D-2749); without it Upload sends the form.
	if ( false === javaScriptEnabled ) {
		await editor
			.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
			.click();
	}
	await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
	if ( ! javaScriptEnabled ) {
		return;
	}
	const left = editor.getByRole( 'button', {
		name: /^(Move graphic left|Déplacer l’image à gauche)$/,
	} );
	for ( let press = 0; press < 3; press++ ) {
		await left.click();
	}
	const kept = page.waitForResponse(
		( answer ) =>
			answer.url().includes( '/placement' ) &&
			'PUT' === answer.request().method()
	);
	await left.click();
	expect( ( await kept ).status() ).toBe( 200 );
	await page.waitForLoadState( 'networkidle' );
}

// The hour's upload counts start empty in each project's run of the file, and no graphic an earlier run left counts
// against the site's limit (ALL-M-6, D-3005), as graphic-editor.spec.ts starts.
test.beforeAll( () => uploadsCleared() );

test.describe( 'the proof at the review', () => {
	test.afterEach( () => graphicsRemoved() );

	test( 'shows the graphic as it prints, with its notes and both confirmations, which pass axe and take the keyboard', async ( {
		page,
		browserName,
		javaScriptEnabled,
	}, info ) => {
		await page.goto( at( 'deck' ) );
		// The audit's UX-3 (D-2827): placed left of the deck's middle, the proof draws it there on a right-to-left
		// page too, as the editor does: the proof is a picture of the deck, never mirrored (D-203).
		await placedLeft( page, javaScriptEnabled );
		await page.goto( at( 'review' ) );
		const proof = page.locator( '.cbuild-proof' );
		await expect( proof ).toBeVisible();
		await expect( proof.locator( '.cbuild-proof__art' ) ).toHaveAttribute(
			'src',
			/\/graphics\/[0-9a-f]{32}/
		);
		if ( javaScriptEnabled ) {
			const sides = await proof.evaluate( ( shown ) => {
				const box = ( selector: string ) =>
					shown.querySelector( selector )?.getBoundingClientRect();
				const art = box( '.cbuild-proof__art' );
				const deck = box( '.cbuild-proof__deck' );
				return {
					art: ( art?.left ?? 0 ) + ( art?.width ?? 0 ) / 2,
					deck: ( deck?.left ?? 0 ) + ( deck?.width ?? 0 ) / 2,
				};
			} );
			expect(
				sides.art,
				"the graphic left of the deck's middle, as placed"
			).toBeLessThan( sides.deck );
		}
		await expect( proof.locator( '.cbuild-proof__deck' ) ).toHaveClass(
			/cbuild-proof--wood/
		);
		await expect( proof.locator( '.cbuild-proof__returns' ) ).toHaveText(
			/can't be returned|ne peut pas être retournée/
		);
		await proof.scrollIntoViewIfNeeded();
		await shot( page, 'proof', info.project.name );
		const confirm = page.locator( '.cbuild-proof__confirm' );
		await expect( confirm ).toBeVisible();
		const boxes = confirm.getByRole( 'checkbox' );
		await expect( boxes ).toHaveCount( 2 );
		await expect( boxes.nth( 0 ) ).toHaveAttribute(
			'name',
			'cbuild[proof]'
		);
		await expect( boxes.nth( 1 ) ).toHaveAttribute(
			'name',
			'cbuild[rights]'
		);
		await boxes.nth( 0 ).focus();
		await page.keyboard.press( 'Space' );
		// WebKit on macOS moves to a checkbox by Tab only with Option held, as Safari does.
		await page.keyboard.press(
			'webkit' === browserName ? 'Alt+Tab' : 'Tab'
		);
		await page.keyboard.press( 'Space' );
		await expect( boxes.nth( 0 ) ).toBeChecked();
		await expect( boxes.nth( 1 ) ).toBeChecked();
		await confirm.scrollIntoViewIfNeeded();
		await shot( page, 'confirmations', info.project.name );
		// axe runs in the page, which the no-js project gives no script.
		if ( javaScriptEnabled ) {
			await axe( page, 'the review with the proof', '.cbuild' );
		}
	} );

	// #288 and the walkthrough's D-1 (D-2815): once confirmed, the Cart block's kit line and deck line show the graphic,
	// never the stock deck or the placeholder.
	test( 'the cart shows the graphic on the kit line and the deck line', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The Cart block needs its script.' );
		await page.goto( at( 'deck' ) );
		const editor = page.locator( '#cbuild-graphic' );
		// Sharp enough to order fitted to the 8.0 in deck: over 150 DPI.
		await editor.locator( 'input[type=file]' ).setInputFiles( {
			name: 'deck.png',
			mimeType: 'image/png',
			buffer: png( 1300, 5000 ),
		} );
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
		await page.goto( at( 'review' ) );
		const boxes = page
			.locator( '.cbuild-proof__confirm' )
			.getByRole( 'checkbox' );
		await boxes.nth( 0 ).check();
		await boxes.nth( 1 ).check();
		await addedToCart( page, () =>
			page
				.locator( '.cbuild' )
				.getByRole( 'button', {
					name: /^(Add to cart|Ajouter au panier)$/,
				} )
				.click()
		);
		await page.goto( '/cart/' );
		const graphic = /graphics(\/|%2F)[0-9a-f]{32}/;
		const kit = page.locator( '.wc-block-cart-items__row.cbuild-kit' );
		await expect( kit.locator( 'img' ) ).toHaveAttribute( 'src', graphic );
		await expect(
			page
				.locator( '.wc-block-cart-items__row.cbuild-part' )
				.first()
				.locator( 'img' )
		).toHaveAttribute( 'src', graphic );
		// The deck's line says the days the graphic adds, after the returns notice, as the proof did (ALL-S-1,
		// D-2904).
		await expect(
			page.locator( '.wc-block-cart-items__row.cbuild-part' ).first()
		).toContainText(
			/Your own graphic adds \d+ days|Votre propre image ajoute \d+ jours/
		);
		await kit.locator( '.wc-block-cart-item__remove-link' ).click();
		await expect( kit ).toHaveCount( 0 );
	} );

	// The walkthrough's D-1 to D-3 (D-2815, D-2817, D-2818), through the classic checkout: the order received page
	// shows the graphic and its deck line says it, and the order's Build box tells the workshop the deck is custom
	// printed and where its review stands.
	test( 'the order shows the graphic, its deck line says it, and the Build box says the deck is custom printed', async ( {
		page,
		context,
		baseURL,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'The add from the review needs the script, as the cart test above.'
		);
		await context.addCookies( [
			{
				name: 'cbuild_e2e_classic',
				value: '1',
				url: baseURL || 'http://localhost:8898',
			},
		] );
		await page.goto( at( 'deck' ) );
		const editor = page.locator( '#cbuild-graphic' );
		await editor.locator( 'input[type=file]' ).setInputFiles( {
			name: 'deck.png',
			mimeType: 'image/png',
			buffer: png( 1300, 5000 ),
		} );
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
		await page.goto( at( 'review' ) );
		const boxes = page
			.locator( '.cbuild-proof__confirm' )
			.getByRole( 'checkbox' );
		await boxes.nth( 0 ).check();
		await boxes.nth( 1 ).check();
		await addedToCart( page, () =>
			page
				.locator( '.cbuild' )
				.getByRole( 'button', {
					name: /^(Add to cart|Ajouter au panier)$/,
				} )
				.click()
		);
		const redrawn = page.waitForResponse( /wc-ajax=update_order_review/ );
		await page.goto( '/cart-test-classic-checkout/' );
		await redrawn;
		await expect(
			page.locator( '.woocommerce-checkout .blockUI' )
		).toHaveCount( 0 );
		for ( const [ field, value ] of Object.entries( {
			billing_first_name: 'Sam',
			billing_last_name: 'Shopper',
			billing_address_1: '1 Test Street',
			billing_city: 'Testville',
			billing_postcode: '90210',
			billing_phone: '5550100',
			billing_email: 'shopper+1@example.com',
		} ) ) {
			await page.locator( `#${ field }` ).fill( value );
		}
		await page.locator( '#payment_method_cheque' ).check( { force: true } );
		await page.locator( '#place_order' ).click();
		await page.waitForURL( /order-received/ );
		const order = page.locator( '.woocommerce-table--order-details' );
		await expect(
			order.locator( 'img.cbuild-email-graphic' )
		).toHaveAttribute( 'src', /graphics(\/|%2F)[0-9a-f]{32}/ );
		// The walkthrough's N1 (D-3131): the theme's `img{height:auto}` drew the 1300 by 5000 graphic as tall as it is,
		// about 300 by 1150, not in the 300 px box it is given.
		const graphic = order.locator( 'img.cbuild-email-graphic' );
		await expect
			.poll( () =>
				graphic.evaluate(
					( image: HTMLImageElement ) =>
						image.complete && image.naturalWidth > 0
				)
			)
			.toBe( true );
		const drawn = await graphic.boundingBox();
		expect( drawn?.height ?? 0, 'the graphic is drawn' ).toBeGreaterThan(
			0
		);
		expect(
			Math.max( drawn?.width ?? 0, drawn?.height ?? 0 ),
			`the order's graphic drawn ${ drawn?.width } by ${ drawn?.height } in a 300 px box`
		).toBeLessThanOrEqual( 300.5 );
		await expect( order ).toContainText(
			/(Your own graphic|Votre propre image)\s*:/
		);
		await expect( order ).toContainText(
			/A one-off deck can’t be returned|A one-off deck can't be returned|Une planche unique/
		);
		const id = Number( /order-received\/(\d+)/.exec( page.url() )?.[ 1 ] );
		expect( id ).toBeGreaterThan( 0 );
		await login( page );
		await page.goto(
			`/wp-admin/admin.php?page=wc-orders&action=edit&id=${ id }`
		);
		const build = page.locator( '.cbuild-order' );
		await expect( build.locator( '.cbuild-order__custom' ) ).toContainText(
			/custom printed|imprimée sur mesure/
		);
		await expect(
			build.locator( 'img.cbuild-order__graphic-image' )
		).toHaveAttribute( 'src', /graphics(\/|%2F)[0-9a-f]{32}/ );
		await axe( page, 'the Build box with a graphic', '.cbuild-order' );
	} );
	// The walkthrough's D-11 (D-2823): Add to cart with a confirmation unticked, the browser brings the first box into
	// view to say it is required; its words wrap below it, and focus is never under the bar (#298), so the whole
	// confirmation, words and all, ends above the bar's top, with the script and without it.
	test( 'keeps an unticked confirmation and its words clear of the bar as Add to cart is refused', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( at( 'deck' ) );
		const editor = page.locator( '#cbuild-graphic' );
		await editor.locator( 'input[type=file]' ).setInputFiles( IMAGE );
		if ( false === javaScriptEnabled ) {
			await editor
				.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
				.click();
		}
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
		await page.goto( at( 'review' ) );
		const first = page.locator( '.cbuild-proof__check' ).first();
		await expect( first ).toBeVisible();
		await page.evaluate( () => window.scrollTo( 0, 0 ) );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', {
				name: /^(Add to cart|Ajouter au panier)$/,
			} )
			.click();
		await expect( first.getByRole( 'checkbox' ) ).toBeFocused();
		const bar = page.locator( '.cbuild-bar' );
		await expect
			.poll(
				async () => {
					const words = await first.boundingBox();
					const top = await bar.boundingBox();
					return (
						( words?.y ?? 0 ) + ( words?.height ?? 0 ) <=
						( top?.y ?? 0 )
					);
				},
				{ message: "the first confirmation's foot above the bar's top" }
			)
			.toBe( true );
		const words = await first.boundingBox();
		expect(
			words?.y ?? -1,
			'its top on the screen'
		).toBeGreaterThanOrEqual( 0 );
	} );
} );

test.describe( "the graphic on the deck's photo", () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		"The graphic is moved off centre by the editor's buttons."
	);

	const DECK = 'builder-test-deck-8-25';

	test.afterEach( ( { javaScriptEnabled } ) => {
		// A skipped test's hooks still run, and it ticked nothing to untick.
		if ( ! javaScriptEnabled ) {
			return;
		}
		graphicsRemoved();
		wp(
			`post meta delete ${ fixture().parts[ DECK ] } _cbuild_takes_graphic`
		);
	} );

	// The whole pass's ALL-H-1 (D-2828): on a deck with no layer image, whose photo is the picture, the graphic was
	// placed from the photo's left, which the right-to-left stylesheet turned into its right, so it was mirrored
	// against the placement saved. It is placed from its inline start, in a box that is ltr, as every layer is (D-203).
	test( "places the graphic on the deck's photo where it is saved, on a right-to-left page too", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		wp(
			`post meta update ${ fixture().parts[ DECK ] } _cbuild_takes_graphic yes`
		);
		await page.goto( at( 'deck', DECK ) );
		await placedLeft( page, javaScriptEnabled );
		await page.reload();
		const art = page.locator(
			'.cbuild__stage .cbuild-picture--hero .cbuild-picture__art:not([hidden]) > img'
		);
		await expect( art ).toBeVisible();
		const placed = await art.evaluate( ( img ) => {
			const box = img.getBoundingClientRect();
			const frame = img.parentElement!.getBoundingClientRect();
			const own = getComputedStyle( img );
			const x = parseFloat( own.getPropertyValue( '--cbuild-layer-x' ) );
			const width = parseFloat(
				own.getPropertyValue( '--cbuild-layer-width' )
			);
			return {
				from: box.left - frame.left,
				saved: ( x / 100 ) * frame.width,
				middle: x + width / 2,
			};
		} );
		expect( placed.middle, 'off centre, to the left' ).toBeLessThan( 50 );
		expect(
			Math.abs( placed.from - placed.saved ),
			'the left edge where the placement puts it'
		).toBeLessThan( 1 );
	} );
} );

test.describe( 'the approval on the order', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		'An admin screen, and axe runs in the page.'
	);

	test( 'shows the proof to staff and approves it, passing axe', async ( {
		page,
	}, info ) => {
		const ORDER =
			'eval-file wp-content/plugins/creative-skateboard-builder/tests/e2e/fixtures/graphic-order.php';
		const [ order = 0, deck = 0 ] = wp( ORDER ).split( ' ' ).map( Number );
		expect( order ).toBeGreaterThan( 0 );
		// The order, its deck and its graphic go once they are read, however the test ends (ALL-M-9, D-3006).
		try {
			await login( page );
			await page.goto(
				`/wp-admin/admin.php?page=wc-orders&action=edit&id=${ order }`
			);
			const box = page.locator( '#cbuild-graphic-review' );
			await expect( box ).toBeVisible();
			await expect(
				box.locator( '.cbuild-review-graphic__proof' )
			).toBeVisible();
			await expect(
				box.getByRole( 'combobox', {
					name: /Reason to refuse|Raison du refus/,
				} )
			).toBeVisible();
			// The release audit's SEC-10 (D-2876): the proof's image and the original's link carry the nonce for reading
			// this graphic, never the REST nonce, and the image loads for staff through their cookie.
			const art = box.locator( 'img.cbuild-proof__art' );
			const original = box.getByRole( 'link', {
				name: /Open the original|Ouvrir l’original|Ouvrir l'original/,
			} );
			for ( const address of [
				await art.getAttribute( 'src' ),
				await original.getAttribute( 'href' ),
			] ) {
				expect( address ).toMatch( /[?&]nonce=[0-9a-f]{10}(&|$)/ );
				expect( address ).not.toContain( '_wpnonce' );
			}
			await expect
				.poll( () =>
					art.evaluate(
						( drawn ) => ( drawn as HTMLImageElement ).naturalWidth
					)
				)
				.toBeGreaterThan( 0 );
			// Walkthrough D-8 (D-2827): staff's guides are the shopper's, each with its halo (ALL-G-4, D-2413).
			expectGuidesShow(
				await box
					.locator( '.cbuild-graphic__guide' )
					.evaluateAll( guideTones )
			);
			await box.scrollIntoViewIfNeeded();
			await shot( page, 'approval', info.project.name );
			await axe(
				page,
				'the Your own graphic box',
				'#cbuild-graphic-review'
			);
			// Each line's buttons are named with its deck (A4's audit, F11, D-2695). The click posts the form and the
			// order's screen comes back with the notice: the test waits for that page to load, however slowly a runner
			// draws it, not for a fixed time (#311, D-2701).
			await Promise.all( [
				page.waitForURL( /cbuild_graphic_said=approve/, {
					waitUntil: 'load',
				} ),
				box
					.getByRole( 'button', {
						name: /^(Approve for print|Approuver pour l’impression) \S.*$/,
					} )
					.click(),
			] );
			const said = page.locator( '#cbuild-graphic-said' );
			await expect( said ).toContainText(
				/Approved\. The print file is being made|Approuvée\. Le fichier/
			);
			// The notice takes focus, so a screen reader reads how it went.
			await expect( said ).toBeFocused();
			await expect(
				page.locator( '#cbuild-graphic-review' ).getByRole( 'button', {
					name: /^(Make the print file again|Préparer de nouveau le fichier d’impression) \S.*$/,
				} )
			).toBeVisible();
			await shot( page, 'approved', info.project.name );
		} finally {
			wp( `${ ORDER } gone ${ order } ${ deck }` );
		}
	} );
} );
