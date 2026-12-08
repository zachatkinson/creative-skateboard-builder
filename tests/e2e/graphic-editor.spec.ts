/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers
 * a graphic: the keyboard first, then drag; axe on each of its states; the plain form without the script; the cart
 * held while a graphic is placed; and the page in French and right to left.
 */
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { randomUUID } from 'node:crypto';
import { axe } from './support/axe';
import { wp } from './support/cli';
import { expect, test, Page, SITE } from './support/test';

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

/** The same size, all black, as dark art is (ALL-G-4). */
const BLACK = path.join( path.dirname( IMAGE ), 'black.png' );

/** A file that is no image, which the server refuses. */
const DOCUMENT = path.join( path.dirname( IMAGE ), 'document.pdf' );

/**
 * The kit's page on the deck step, the 8.0 in deck picked, which takes a graphic.
 */
const deckStep = (): string => {
	const { graphic, parts } = fixture();
	const url = new URL( graphic.page );
	url.searchParams.set(
		'cbuild[deck]',
		String( parts[ 'builder-test-deck-8-0' ] )
	);
	url.searchParams.set( 'cbuild[step]', 'deck' );
	return url.toString();
};

/**
 * Upload the fixture's image through the editor's form.
 *
 * @param page     The page.
 * @param scripted Whether the page runs the script, which places the upload by Fit to deck through the route.
 * @param image    The image.
 */
async function upload( page: Page, scripted = true, image = IMAGE ) {
	const editor = page.locator( '#cbuild-graphic' );
	await editor.locator( 'input[type=file]' ).setInputFiles( image );
	// With the script, the upload is placed by Fit to deck: the editor is the new graphic's once that is answered.
	const fitted = scripted
		? page.waitForResponse(
				( answer ) =>
					answer.url().includes( '/placement' ) &&
					( answer.request().postData() ?? '' ).includes(
						'"frame":"fit"'
					)
			)
		: null;
	await editor
		.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
		.click();
	await fitted;
	await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
}

/**
 * The placement the page holds: the deck's art layer's style.
 *
 * @param page The page.
 */
const placed = ( page: Page ) =>
	page.locator( '.cbuild-graphic__art' ).getAttribute( 'style' );

test.describe( 'the graphic editor', () => {
	test.beforeEach( async ( { page } ) => {
		await page.goto( deckStep() );
	} );

	test.afterEach( async ( { page } ) => {
		const remove = page.getByRole( 'button', {
			name: /^(Remove graphic|Retirer le graphique)$/,
		} );
		if ( await remove.isVisible() ) {
			await remove.click();
		}
	} );

	test( 'places, scales and turns the graphic by its buttons and keys, the server keeping each', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script; the no-js test covers the form.'
		);
		await axe( page, 'the editor before an upload', '#cbuild-graphic' );
		await upload( page );
		await axe(
			page,
			'the editor with a graphic placed',
			'#cbuild-graphic'
		);
		// The control rows stand apart, as the editor's other pieces do.
		const rows = page.locator( '.cbuild-graphic__row' );
		const above = await rows.nth( 0 ).boundingBox();
		const below = await rows.nth( 1 ).boundingBox();
		expect(
			( below?.y ?? 0 ) - ( ( above?.y ?? 0 ) + ( above?.height ?? 0 ) )
		).toBeGreaterThanOrEqual( 4 );
		const first = await placed( page );
		const kept = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				'PUT' === answer.request().method()
		);
		const up = page.getByRole( 'button', {
			name: /^(Move up|Déplacer vers le haut)$/,
		} );
		await up.click();
		// WebKit leaves a clicked button unfocused, as Safari does; a keyboard user is on one by Tab.
		await up.focus();
		await page.keyboard.press( 'ArrowLeft' );
		await page.keyboard.press( ']' );
		expect( ( await kept ).status() ).toBe( 200 );
		await expect.poll( () => placed( page ) ).not.toBe( first );
		await expect( page.locator( '.cbuild-graphic__art' ) ).toHaveAttribute(
			'style',
			/rotate: ?1deg/
		);
		// What the server kept is drawn again on the next page.
		await page.reload();
		await expect( page.locator( '.cbuild-graphic__art' ) ).toHaveAttribute(
			'style',
			/rotate: ?1deg/
		);
		await page
			.getByRole( 'button', {
				name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
			} )
			.click();
		// Fill keeps the turn and covers the bleed: wider than the deck.
		await expect( page.locator( '.cbuild-graphic__art' ) ).toHaveAttribute(
			'style',
			/--cbuild-layer-width: ?[1-9]\d{2,}(\.\d+)?%.*rotate: ?1deg/
		);
		// A 40 by 30 image, far under 150 DPI at print size: it can't be ordered.
		await expect(
			page.locator( '.cbuild-graphic__resolution' )
		).toHaveAttribute( 'data-band', 'low' );
		await page
			.getByRole( 'button', { name: /^(Reset|Réinitialiser)$/ } )
			.click();
		await expect( page.locator( '.cbuild-graphic__art' ) ).toHaveAttribute(
			'style',
			/rotate: ?0deg/
		);
		// Reset was scrolled into view to be clicked, which can leave the top row under the stage that sticks on a
		// phone. Focus moved there is kept clear of the stage by the page's scroll padding (WCAG 2.4.11, D-2239).
		const down = page.getByRole( 'button', {
			name: /^(Move down|Déplacer vers le bas)$/,
		} );
		await down.focus();
		const clear = await down.evaluate( ( button ) => {
			const stage = document
				.querySelector( '.cbuild__stage' )
				?.getBoundingClientRect();
			const sticks =
				'sticky' ===
				getComputedStyle(
					document.querySelector( '.cbuild__stage' ) as Element
				).position;
			return (
				! sticks ||
				button.getBoundingClientRect().top >= ( stage?.bottom ?? 0 )
			);
		} );
		expect( clear, 'Move down, focused, clear of the stage' ).toBe( true );
		// axe reads the editor from its head, as a shopper sees it scrolled to, clear of the stage by the scroll padding
		// (D-288, D-382): not where the test's last click left the page.
		await page
			.locator( '#cbuild-graphic' )
			.evaluate( ( editor ) =>
				editor.scrollIntoView( { block: 'start' } )
			);
		await axe(
			page,
			'the editor with the graphic filled',
			'#cbuild-graphic'
		);
	} );

	test( 'drags the graphic with a pointer, after the keys', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false === javaScriptEnabled, 'Drag needs the script.' );
		await upload( page );
		const first = await placed( page );
		const deck = page.locator( '.cbuild-graphic__deck' );
		await deck.scrollIntoViewIfNeeded();
		const box = await deck.boundingBox();
		expect( box ).not.toBeNull();
		if ( null === box ) {
			return;
		}
		const middle = { x: box.x + box.width / 2, y: box.y + box.height / 2 };
		const kept = page.waitForResponse( ( answer ) =>
			answer.url().includes( '/placement' )
		);
		await page.mouse.move( middle.x, middle.y );
		await page.mouse.down();
		await page.mouse.move( middle.x + 20, middle.y + 30, { steps: 4 } );
		await page.mouse.up();
		expect( ( await kept ).status() ).toBe( 200 );
		await expect.poll( () => placed( page ) ).not.toBe( first );
	} );

	test( "draws the graphic over the picture's deck and on the 3D deck's underside, as each placement is kept (D-2162)", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script; the no-js test covers the form.'
		);
		const layer = page.locator(
			'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--graphic'
		);
		// The layer waits over the deck's, hidden, with no image until one is placed.
		await expect( layer ).toHaveCount( 1 );
		await expect( layer ).toBeHidden();
		await upload( page );
		// Placed, it shows at once: over the deck's layer, cut by the deck's outline.
		await expect( layer ).toBeVisible();
		await expect(
			page.locator(
				'.cbuild-board__layer--deck + .cbuild-board__layer--graphic'
			)
		).toHaveCount( 1 );
		await expect( layer ).toHaveAttribute(
			'style',
			/--cbuild-mask: ?url\(/
		);
		const image = layer.locator( 'img' );
		await expect( image ).toHaveAttribute(
			'src',
			/\/graphics\/[0-9a-f]{32}/
		);
		await expect( image ).toHaveAttribute( 'style', /rotate: ?0deg/ );
		await expect
			.poll( () =>
				image.evaluate(
					( drawn ) => ( drawn as HTMLImageElement ).naturalWidth
				)
			)
			.toBeGreaterThan( 0 );
		// Each placement the server keeps moves it at once, with no new page.
		const kept = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				( answer.request().postData() ?? '' ).includes( ',90"' )
		);
		await page
			.getByRole( 'button', {
				name: /^(Turn right 90°|Tourner à droite de 90°)$/,
			} )
			.click();
		expect( ( await kept ).status() ).toBe( 200 );
		await expect( image ).toHaveAttribute( 'style', /rotate: ?90deg/ );
		// And on the next step, where the 3D deck's underside takes it too.
		const trucks = new URL( page.url() );
		trucks.searchParams.set( 'cbuild[step]', 'trucks' );
		await page.goto( trucks.toString() );
		await expect( layer.locator( 'img' ) ).toHaveAttribute(
			'style',
			/rotate: ?90deg/
		);
		const deck = await page.evaluate( () => {
			const data = document.getElementById(
				'wp-script-module-data-@wordpress/interactivity'
			)?.textContent;
			const state = JSON.parse( data ?? '{}' ).state?.[
				'creative-skateboard-builder'
			];
			return state?.view?.scene?.deck;
		} );
		expect( deck.art ).toMatchObject( { turn: 90 } );
		expect( deck.texture.bottom ).toMatch( /\/graphics\/[0-9a-f]{32}/ );
		// Taken off, it goes.
		await page.goto( deckStep() );
		await page
			.getByRole( 'button', {
				name: /^(Remove graphic|Retirer le graphique)$/,
			} )
			.click();
		await expect( layer ).toBeHidden();
	} );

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
		await page.goto( '/wp-login.php' );
		await page.locator( '#user_login' ).fill( user );
		await page.locator( '#user_pass' ).fill( pass );
		await page.locator( '#wp-submit' ).click();
		await page.waitForURL(
			( url ) => ! url.pathname.endsWith( 'wp-login.php' )
		);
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
		await expect( page.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-graphic__art' ) ).toHaveAttribute(
			'style',
			/rotate: ?90deg/
		);
	} );

	test( 'refuses Add to cart in words while a graphic is placed', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The no-js test sends the form.'
		);
		await upload( page );
		await expect( page.locator( '#cbuild-graphic' ) ).toContainText(
			/can't take orders for your own graphic yet|ne peut pas encore/
		);
	} );

	// ALL-G-3 (D-2412): the refusal and the low resolution's words were in the colour of what is wrong, about 3.3:1 on a
	// dark theme. They are the text's colour, with a stripe in that colour at their start.
	for ( const theme of [ 'storefront', 'kadence' ] ) {
		test( `passes axe on ${ theme }, dark, with a resolution too low to print and with a refusal`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		} ) => {
			test.skip(
				false === javaScriptEnabled,
				"axe runs as a script in the page; the colours are the stylesheet's."
			);
			const url = baseURL || SITE;
			await context.addCookies( [
				{ name: 'cbuild_e2e_theme', value: theme, url },
				{ name: 'cbuild_e2e_scheme', value: 'dark', url },
			] );
			await page.goto( deckStep() );
			await upload( page );
			const editor = page.locator( '#cbuild-graphic' );
			await expect(
				editor.locator( '.cbuild-graphic__resolution' )
			).toHaveAttribute( 'data-band', 'low' );
			await editor.evaluate( ( element ) =>
				element.scrollIntoView( { block: 'start' } )
			);
			await axe(
				page,
				`the editor's low resolution on ${ theme }, dark`,
				'#cbuild-graphic'
			);
			await editor
				.locator( 'input[type=file]' )
				.setInputFiles( DOCUMENT );
			await editor
				.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
				.click();
			await expect(
				editor.locator( '.cbuild-graphic__refused' )
			).toBeVisible();
			await axe(
				page,
				`the editor's refusal on ${ theme }, dark`,
				'#cbuild-graphic'
			);
		} );
	}

	// ALL-G-4 (D-2413): the guides were one 2 px line in the text's colour, over the shopper's own art, so a dark
	// graphic on a dark theme hid them. Each is a dark line and a light one beside it, in its own style, as the focus
	// ring is (D-229): on any art one of the two stands out by 3:1 or better.
	test( 'draws each guide in two tones, in its own line style, so it shows on black art', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The editor is drawn by the script.'
		);
		await upload( page, true, BLACK );
		await page
			.getByRole( 'button', {
				name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
			} )
			.click();
		const guides = await page
			.locator( '.cbuild-graphic__guide' )
			.evaluateAll( ( found ) => {
				const luminance = ( colour: string ) => {
					const scale = colour.startsWith( 'color(' ) ? 1 : 255;
					const [ r, g, b ] = ( colour.match( /[\d.]+/g ) ?? [] )
						.slice( 0, 3 )
						.map( ( part ) => {
							const c = Number( part ) / scale;
							return c <= 0.04045
								? c / 12.92
								: ( ( c + 0.055 ) / 1.055 ) ** 2.4;
						} );
					return (
						0.2126 * ( r ?? 0 ) +
						0.7152 * ( g ?? 0 ) +
						0.0722 * ( b ?? 0 )
					);
				};
				const ratio = ( a: number, b: number ) =>
					( Math.max( a, b ) + 0.05 ) / ( Math.min( a, b ) + 0.05 );
				return found.map( ( guide ) => {
					const own = getComputedStyle( guide );
					const tones = [ own.borderTopColor, own.outlineColor ].map(
						luminance
					);
					return {
						guide: guide.className,
						// On the black art, and on white, the better of the two tones.
						black: Math.max(
							...tones.map( ( t ) => ratio( t, 0 ) )
						),
						white: Math.max(
							...tones.map( ( t ) => ratio( t, 1 ) )
						),
						same: own.outlineStyle === own.borderTopStyle,
						wide: parseFloat( own.outlineWidth ) >= 2,
					};
				} );
			} );
		expect( guides.length ).toBeGreaterThanOrEqual( 3 );
		for ( const one of guides ) {
			expect(
				one.black,
				`${ one.guide } on black`
			).toBeGreaterThanOrEqual( 3 );
			expect(
				one.white,
				`${ one.guide } on white`
			).toBeGreaterThanOrEqual( 3 );
			expect( one.same, `${ one.guide }: one line style` ).toBe( true );
			expect( one.wide, `${ one.guide }: its light line drawn` ).toBe(
				true
			);
		}
	} );

	// Spec review B1 (D-2227): the rights line stands beside the upload button, read with the file field.
	// Spec (configurator): "Targets: 44 px on a phone"; A11Y.md says each state is opened in a test, and the sweep in
	// builder.spec.ts never opened the editor, whose kit's switch is off there (the 1.9.0 audit's ALL-H5-3).
	test( 'gives every control of the editor a target of at least 44 CSS pixels on a phone', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			( page.viewportSize()?.width ?? 1280 ) >= 640,
			"A phone's targets; a desktop's are 24 px."
		);
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script; the no-js test covers the form.'
		);
		const small = () =>
			page.locator( '#cbuild-graphic' ).evaluate( ( editor ) => {
				const found: string[] = [];
				for ( const node of editor.querySelectorAll< HTMLElement >(
					'button, input:not([type="hidden"]), select, summary, a'
				) ) {
					const box = node.getBoundingClientRect();
					if (
						box.width > 0 &&
						( box.width < 44 || box.height < 44 )
					) {
						found.push(
							`${ node.className || node.tagName } ${ Math.round( box.width ) }x${ Math.round( box.height ) }`
						);
					}
				}
				return found;
			} );
		expect( await small(), 'the editor before an upload' ).toEqual( [] );
		await upload( page );
		expect( await small(), 'the editor with a graphic placed' ).toEqual(
			[]
		);
	} );

	test( 'says, before the picker opens, that the image must be yours to print', async ( {
		page,
	} ) => {
		const editor = page.locator( '#cbuild-graphic' );
		const rights = editor.locator( '#cbuild-graphic-rights' );
		await expect( rights ).toHaveText(
			/^(Upload only an image you own or have permission to print\. The shop can refuse any graphic\.|Téléversez seulement une image qui vous appartient ou que vous avez la permission d’imprimer\. La boutique peut refuser n’importe quelle image\.)$/
		);
		await expect( rights ).toBeVisible();
		await expect(
			editor.locator( 'input[type=file]' )
		).toHaveAccessibleDescription( await rights.innerText() );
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
				name: /^(Remove graphic|Retirer le graphique)$/,
			} )
			.click();
		await expect( editor.locator( 'input[type=file]' ) ).toBeFocused();
		await expect( editor.locator( '[aria-live=polite]' ) ).toHaveText(
			/^(Graphic removed from the deck\. You can upload another image\.|Graphique retiré de la planche\. Vous pouvez téléverser une autre image\.)$/
		);
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeHidden();
	} );

	test( 'uploads through the plain form without the script, placed with Fit to deck', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false !== javaScriptEnabled, 'The no-js project alone.' );
		await upload( page, false );
		await expect(
			page.locator( '.cbuild-graphic__controls' )
		).toBeHidden();
		await expect(
			page.locator( '.cbuild-graphic__resolution' )
		).not.toBeEmpty();
	} );
} );
