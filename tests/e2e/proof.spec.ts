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
import { tab } from './support/keys';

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
	// Each press sends its placement once the editor's pause has passed, so each waits for its own answer before the
	// next: none is left in flight for the reload to cut off, which WebKit logs as an error (CI run 49295406512).
	for ( let press = 0; press < 4; press++ ) {
		const kept = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				'PUT' === answer.request().method()
		);
		await left.click();
		expect( ( await kept ).status(), `press ${ press + 1 } kept` ).toBe(
			200
		);
	}
}

/**
 * A whole build on the 8.0 in deck with a tall graphic, 1300 by 5000, which may be ordered fitted to the deck: about 160
 * DPI, so from 1.11.0 in the soft band, and confirmed with all three boxes at the review (#323, D-3171), then added to
 * the cart from there.
 *
 * @param page The page.
 */
async function graphicInCart( page: Page ) {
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
	await expect( boxes ).toHaveCount( 3 );
	await boxes.nth( 0 ).check();
	await boxes.nth( 1 ).check();
	await boxes.nth( 2 ).check();
	await addedToCart( page, () =>
		page
			.locator( '.cbuild' )
			.getByRole( 'button', {
				name: /^(Add to cart|Ajouter au panier)$/,
			} )
			.click()
	);
}

interface Thumb {
	width: number;
	height: number;
	cell: number;
	fit: string;
}

/**
 * Each image of a build's lines the selector finds, once all are loaded and the art is drawn: its box, the width its
 * cell gives it, inside the cell's padding and its indent, and how the art is fitted in it.
 *
 * @param page     The page.
 * @param selector The images.
 */
async function thumbs( page: Page, selector: string ): Promise< Thumb[] > {
	await page.waitForFunction(
		( images ) =>
			[
				...document.querySelectorAll< HTMLImageElement >( images ),
			].every( ( image ) => image.complete && image.naturalWidth > 0 ),
		selector
	);
	return page.locator( selector ).evaluateAll( ( images ) =>
		images.map( ( image ) => {
			const box = image.getBoundingClientRect();
			const cell = image.closest(
				'.wc-block-cart-item__image, .wc-block-components-order-summary-item__image'
			);
			const style = cell ? getComputedStyle( cell ) : null;
			return {
				width: box.width,
				height: box.height,
				cell:
					( cell?.clientWidth ?? 0 ) -
					parseFloat( style?.paddingLeft ?? '0' ) -
					parseFloat( style?.paddingRight ?? '0' ),
				fit: getComputedStyle( image ).objectFit,
			};
		} )
	);
}

/**
 * The images of a build's lines are square boxes, the art contained in each, no wider than its cell gives it.
 *
 * @param drawn Each image, as `thumbs()` measures it.
 * @param where The theme and the block, for the failure's message.
 */
function square( drawn: Thumb[], where: string ) {
	expect(
		drawn.length,
		`${ where }: the kit's line and its parts' `
	).toBeGreaterThanOrEqual( 2 );
	for ( const thumb of drawn ) {
		const said = `${ where }: ${ JSON.stringify( thumb ) }`;
		expect( thumb.width, said ).toBeGreaterThan( 30 );
		expect(
			Math.abs( thumb.height - thumb.width ),
			said
		).toBeLessThanOrEqual( 1 );
		expect( thumb.width, said ).toBeLessThanOrEqual( thumb.cell + 1 );
		expect( thumb.fit, said ).toBe( 'contain' );
	}
}

// The hour's upload counts start empty in each project's run of the file, and no graphic an earlier run left counts
// against the site's limit (ALL-M-6, D-3005), as graphic-editor.spec.ts starts.
test.beforeAll( () => uploadsCleared() );

test.describe( 'the proof at the review', () => {
	test.afterEach( () => graphicsRemoved() );

	test( 'shows the graphic as it prints, with its notes and both confirmations, which pass axe and take the keyboard', async ( {
		page,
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
		// WebKit on macOS moves to a checkbox by Tab only with Option held, as Safari does (D-3202).
		await tab( page );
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
		await graphicInCart( page );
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

	// The 1.10.0 walkthrough's third pass (D-3160): the Cart block drew the graphic, 1300 by 5000, as tall as the art,
	// the kit line's image 80 by 308 on Storefront and Twenty Twenty-Five and 70 by 267 on Kadence, each row about 300
	// px tall, and the Checkout block's summary 48 by 185. Each image of a build's line keeps a square box, the art
	// contained in it, inside its cell, on each theme.
	test( 'the Cart and Checkout blocks draw the graphic in a square thumbnail on each theme', async ( {
		page,
		context,
		baseURL,
		javaScriptEnabled,
	} ) => {
		test.skip( ! javaScriptEnabled, 'The Cart block needs its script.' );
		await graphicInCart( page );
		const graphic = /graphics(\/|%2F)[0-9a-f]{32}/;
		for ( const theme of [ 'twentytwentyfive', 'kadence', 'storefront' ] ) {
			await context.addCookies( [
				{ name: 'cbuild_e2e_theme', value: theme, url: baseURL ?? '' },
			] );
			await page.goto( '/cart/' );
			// WooCommerce 11.2's blocks can draw a line twice while they settle, so the first is read; square() below
			// still measures every image on a build's lines (D-3162).
			const kit = page
				.locator( '.wc-block-cart-items__row.cbuild-kit img' )
				.first();
			await expect( kit ).toHaveAttribute( 'src', graphic );
			square(
				await thumbs(
					page,
					'.wc-block-cart-items__row:is(.cbuild-kit, .cbuild-part) .wc-block-cart-item__image img'
				),
				`${ theme }, the Cart block`
			);
			await page.goto( '/checkout/' );
			// Where the summary is folded, on a narrow screen, it is opened.
			const folded = page.locator(
				'.wc-block-components-checkout-order-summary__title[aria-expanded="false"]'
			);
			if ( await folded.isVisible() ) {
				await folded.click();
			}
			const line = page
				.locator(
					'.wc-block-components-order-summary-item.cbuild-kit img'
				)
				.first();
			await expect( line ).toBeVisible();
			await expect( line ).toHaveAttribute( 'src', graphic );
			square(
				await thumbs(
					page,
					'.wc-block-components-order-summary-item:is(.cbuild-kit, .cbuild-part) .wc-block-components-order-summary-item__image img'
				),
				`${ theme }, the Checkout block's summary`
			);
		}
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
		await graphicInCart( page );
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
	// #323 (D-3171, D-3182): from the shop's floor to 199 DPI the graphic may be ordered once the shopper confirms, in a
	// third box, that it may print a little soft. The box is shown only then, a field of the form the browser asks for
	// before it sends, with the script and without it; the server checks it too (GraphicCheckoutTest).
	test( 'asks for a third confirmation where the graphic may print a little soft, and adds the build once it is ticked', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( at( 'deck' ) );
		const editor = page.locator( '#cbuild-graphic' );
		await editor.locator( 'input[type=file]' ).setInputFiles( {
			name: 'deck.png',
			mimeType: 'image/png',
			buffer: png( 1300, 5000 ),
		} );
		if ( false === javaScriptEnabled ) {
			await editor
				.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
				.click();
		}
		await expect(
			editor.locator( '.cbuild-graphic__resolution' )
		).toHaveAttribute( 'data-band', 'soft' );
		await expect(
			editor.locator( '.cbuild-graphic__resolution' )
		).toHaveText(
			// As uploaded it is at Fit to deck, which makes it no sharper: Smaller alone (D-3297).
			/^(It may print a little soft: \d+ DPI at print size\. Smaller makes it sharper, or you can order it as it is\.|L’impression pourrait être un peu floue\s:\s\d+\sPPP à la taille d’impression\. Plus petit la rend plus nette, ou vous pouvez la commander telle quelle\.)$/
		);
		await page.goto( at( 'review' ) );
		const boxes = page
			.locator( '.cbuild-proof__confirm' )
			.getByRole( 'checkbox' );
		await expect( boxes ).toHaveCount( 3 );
		const third = page.locator( '.cbuild-proof__check' ).nth( 2 );
		await expect( third ).toHaveText(
			/^\s*(I have seen that this image may print a little soft, and I want it printed as it is\.|J’ai vu que cette image pourrait s’imprimer un peu floue, et je veux qu’elle soit imprimée telle quelle\.)$/
		);
		await expect( boxes.nth( 2 ) ).toHaveAttribute(
			'name',
			'cbuild[soft]'
		);
		await expect( boxes.nth( 2 ) ).toHaveAttribute( 'required', '' );
		await expect( boxes.nth( 2 ) ).toBeEnabled();
		if ( ! javaScriptEnabled ) {
			return;
		}
		await boxes.nth( 0 ).check();
		await boxes.nth( 1 ).check();
		const add = page.locator( '.cbuild' ).getByRole( 'button', {
			name: /^(Add to cart|Ajouter au panier)$/,
		} );
		await add.click();
		await expect(
			boxes.nth( 2 ),
			'the browser asks for the third before it sends'
		).toBeFocused();
		await boxes.nth( 2 ).check();
		expect( await addedToCart( page, () => add.click() ) ).not.toHaveLength(
			0
		);
		await page.goto( '/cart/' );
		const kit = page.locator( '.wc-block-cart-items__row.cbuild-kit' );
		await kit.locator( '.wc-block-cart-item__remove-link' ).click();
		await expect( kit ).toHaveCount( 0 );
	} );

	// The pre-audit walkthrough's defect 7 (D-3300): under the shop's floor the cart refuses the graphic. 1.10.0 and
	// 1.11.0's lanes let Add to cart send it, the Store API answered 400, the page came back and nothing was said. The
	// review now says why in its error summary, linked to the deck step, and holds Add to cart, with the script and
	// without it.
	test( 'says at the review why a graphic under the floor cannot go to the cart, and holds Add to cart', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( at( 'deck' ) );
		const editor = page.locator( '#cbuild-graphic' );
		await editor.locator( 'input[type=file]' ).setInputFiles( {
			name: 'small.png',
			mimeType: 'image/png',
			buffer: png( 300, 1200 ),
		} );
		if ( false === javaScriptEnabled ) {
			await editor
				.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
				.click();
		}
		await expect(
			editor.locator( '.cbuild-graphic__resolution' )
		).toHaveAttribute( 'data-band', 'low' );
		await page.goto( at( 'review' ) );
		const errors = page.locator( '.cbuild-errors' );
		await expect( errors ).toBeVisible();
		const why = errors.getByRole( 'link', {
			name: /^(Your graphic is too low in resolution to print at this size\.|La résolution de votre image est trop basse) /,
		} );
		await expect( why ).toHaveAttribute(
			'href',
			/step%5D=deck|step\]=deck/
		);
		// The review's own and the bar's, whichever the width shows.
		await expect(
			page.locator( '.cbuild-review__form button[type=submit]' )
		).toBeDisabled();
		await expect(
			page.locator( '.cbuild-bar__next[form="cbuild-review-form"]' )
		).toBeDisabled();
		await expect( page ).toHaveTitle( /^(Error|Erreur)/ );
		if ( false !== javaScriptEnabled ) {
			await axe(
				page,
				'the review held for a graphic under the floor',
				'.cbuild'
			);
		}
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
		// One that prints sharp: under the floor, Add to cart is held, and never sent to be refused (D-3300).
		await editor.locator( 'input[type=file]' ).setInputFiles( {
			name: 'sharp.png',
			mimeType: 'image/png',
			buffer: png( 1800, 7200 ),
		} );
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

const GRAPHIC_ORDER =
	'eval-file wp-content/plugins/creative-skateboard-builder/tests/e2e/fixtures/graphic-order.php';

/**
 * An order with a graphic waiting for staff, made by the fixture: its ID and its deck's.
 */
function graphicOrder(): [ number, number ] {
	const [ order = 0, deck = 0 ] = wp( GRAPHIC_ORDER )
		.split( ' ' )
		.map( Number );
	expect( order ).toBeGreaterThan( 0 );
	return [ order, deck ];
}

/**
 * The order's screen, signed in as the administrator.
 *
 * @param page  The page.
 * @param order The order's ID.
 */
async function onOrder( page: Page, order: number ): Promise< void > {
	await login( page );
	await page.goto(
		`/wp-admin/admin.php?page=wc-orders&action=edit&id=${ order }`
	);
}

test.describe( 'the approval on the order', () => {
	test.skip(
		( { javaScriptEnabled } ) => ! javaScriptEnabled,
		'An admin screen, and axe runs in the page.'
	);

	test( 'shows the proof to staff and approves it, passing axe', async ( {
		page,
	}, info ) => {
		const [ order, deck ] = graphicOrder();
		// The order, its deck and its graphic go once they are read, however the test ends (ALL-M-9, D-3006).
		try {
			await onOrder( page, order );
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
			wp( `${ GRAPHIC_ORDER } gone ${ order } ${ deck }` );
		}
	} );

	// The 1.10.0 audit's TEST-11 (D-3281): staff's refusal, driven by keyboard as the approval is by pointer. A reason is
	// chosen, the refusal sent, and the notice that comes back takes focus and says it; the box after passes axe.
	test( 'refuses the graphic with a reason by keyboard, its notice in focus, passing axe', async ( {
		page,
	} ) => {
		const [ order, deck ] = graphicOrder();
		try {
			await onOrder( page, order );
			const box = page.locator( '#cbuild-graphic-review' );
			const reason = box.getByRole( 'combobox', {
				name: /Reason to refuse|Raison du refus/,
			} );
			await reason.focus();
			await reason.selectOption( { index: 1 } );
			expect( await reason.inputValue() ).not.toBe( '' );
			const refuse = box.getByRole( 'button', {
				name: /^(Refuse|Refuser)\b.*\S$/,
			} );
			await refuse.focus();
			await Promise.all( [
				page.waitForURL( /cbuild_graphic_said=refuse/, {
					waitUntil: 'load',
				} ),
				page.keyboard.press( 'Enter' ),
			] );
			const said = page.locator( '#cbuild-graphic-said' );
			await expect( said ).toContainText( /^\s*(Refused|Refusée)/ );
			await expect( said ).toBeFocused();
			await expect(
				page
					.locator( '#cbuild-graphic-review' )
					.getByRole( 'button', { name: /^(Refuse|Refuser)\b/ } )
			).toHaveCount( 0 );
			await axe(
				page,
				'the Your own graphic box, refused',
				'#cbuild-graphic-review'
			);
		} finally {
			wp( `${ GRAPHIC_ORDER } gone ${ order } ${ deck }` );
		}
	} );
} );
