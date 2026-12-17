/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers
 * a graphic: the keyboard first, then drag; axe on each of its states; the plain form without the script; the cart
 * held while a graphic is placed; and the page in French and right to left.
 */
import { builderFixture } from './support/fixture';
import { withLook } from './support/look';
import { expectGuidesShow, guideTones } from './support/guides';
import { groundOf, luminance, over, ratio } from './support/contrast';
import path from 'node:path';
import { randomUUID } from 'node:crypto';
import { axe } from './support/axe';
import { wp } from './support/cli';
import { uncovered } from './support/covers';
import { signedIn } from './support/login';
import { drawsWebGL } from './support/webgl';
import { probe, probing, still } from './support/probe';
import { graphicsRemoved, uploadsCleared } from './support/uploads';
import { expect, expectedFailures, test, Page } from './support/test';
import { smallTargets } from './support/targets';

const fixture = builderFixture;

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
 * The upload route's refusal of a file it does not take, which a test causes on purpose: the suites' net lets it
 * through where the test declares it (D-3430).
 */
const REFUSED = { url: /\/wp-json\/cbuild\/v1\/graphics$/, status: 415 };

/** A tall image, 30 by 110: turned 90°, it is wider than the deck. */
const TALL = path.join(
	process.cwd(),
	'tests',
	'Fixtures',
	'graphics',
	'tall.png'
);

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
 * @param image    The image's file.
 */
async function upload( page: Page, scripted = true, image = IMAGE ) {
	const editor = page.locator( '#cbuild-graphic' );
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
	await choose( page, image, scripted );
	await fitted;
	await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
}

/**
 * Turn the placed graphic right by 90° with the editor's button, and wait for the server to keep the move.
 *
 * @param page The page.
 */
async function turnRight( page: Page ) {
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
}

/**
 * The deck step on a theme, the fixture's image uploaded if none is, and filled to the edges (#321, D-2946; the
 * walkthrough's N3, D-3130). Kadence and Storefront size every image, `img{height:auto;max-width:100%}`.
 *
 * @param page  The page.
 * @param theme The theme, by the `cbuild_e2e_theme` cookie.
 */
async function filledOn( page: Page, theme: string ) {
	await withLook( page.context(), { theme } );
	await page.goto( deckStep() );
	if (
		! ( await page
			.locator( '.cbuild-graphic .cbuild-graphic__deck' )
			.isVisible() )
	) {
		await upload( page );
	}
	await page
		.getByRole( 'button', {
			name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
		} )
		.click();
}

interface Placed {
	name: string;
	width: number;
	height: number;
	left: number;
	top: number;
	given: { width: number; height: number; left: number; top: number };
}

/**
 * Each image the selector finds, as laid out, against the box its percentages are of, its parent's, in the used sizes
 * the browser lays out, which are fractional: a rounded box's width times a share past 1 would be off by more than a
 * pixel.
 *
 * @param page     The page.
 * @param selector The images.
 */
const drawnBoxes = ( page: Page, selector: string ): Promise< Placed[] > =>
	page.evaluate(
		( images ) =>
			[ ...document.querySelectorAll< HTMLElement >( images ) ].map(
				( image ) => {
					const used = getComputedStyle( image );
					const box = getComputedStyle( image.parentElement! );
					const share = ( name: string ) =>
						parseFloat( image.style.getPropertyValue( name ) ) /
						100;
					const wide = parseFloat( box.width );
					const tall = parseFloat( box.height );
					return {
						name: image.className,
						width: parseFloat( used.width ),
						height: parseFloat( used.height ),
						left: parseFloat( used.left ),
						top: parseFloat( used.top ),
						given: {
							width: wide * share( '--cbuild-layer-width' ),
							height: tall * share( '--cbuild-layer-height' ),
							left: wide * share( '--cbuild-layer-x' ),
							top: tall * share( '--cbuild-layer-y' ),
						},
					};
				}
			),
		selector
	);

/**
 * Each image drawn at the size and place it is given, within 1.5 px.
 *
 * @param drawn The images, as `drawnBoxes()` read them.
 */
function drawnAsGiven( drawn: Placed[] ) {
	for ( const image of drawn ) {
		for ( const side of [ 'width', 'height', 'left', 'top' ] as const ) {
			expect(
				Math.abs( image[ side ] - image.given[ side ] ),
				`${ image.name }'s ${ side }: ${ image[ side ] } drawn, ${ image.given[ side ] } given`
			).toBeLessThanOrEqual( 1.5 );
		}
	}
}

/**
 * Choose a file in the editor: with the script it is sent as it is chosen (D-2749); without it, Upload sends the form.
 *
 * @param page     The page.
 * @param image    The file.
 * @param scripted Whether the page runs the script.
 */
async function choose( page: Page, image: string, scripted: boolean ) {
	const editor = page.locator( '#cbuild-graphic' );
	await editor.locator( 'input[type=file]' ).setInputFiles( image );
	if ( ! scripted ) {
		await editor
			.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
			.click();
	}
}

/**
 * axe on a region of the editor, each control cut by the sticky bar or stage first brought into view as a shopper
 * scrolls to it (D-527). On a phone the editor is taller than the screen, so its move buttons fell under the bar
 * wherever the upload left the page, and axe counted them too small (D-2475).
 *
 * @param page    The page.
 * @param name    What is being checked, for the message.
 * @param include The CSS selector of the region.
 */
async function axeInView( page: Page, name: string, include: string ) {
	await uncovered( page );
	await axe( page, name, include );
}

/**
 * The placement the page holds: the deck's art layer's style.
 *
 * @param page The page.
 */
const placed = ( page: Page ) =>
	page
		.locator( '.cbuild-graphic .cbuild-graphic__art' )
		.getAttribute( 'style' );

// The hour's upload counts start empty in each project's run of the file, so a lane's projects on one site never meet
// the shop's hourly cap for the suite's pace (D-2260).
test.beforeAll( () => uploadsCleared() );

test.describe( 'the graphic editor', () => {
	test.beforeEach( async ( { page } ) => {
		await page.goto( deckStep() );
	} );

	test.afterEach( () => graphicsRemoved() );

	test( 'places, scales and turns the graphic by its buttons and keys, the server keeping each', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script; the no-js test covers the form.'
		);
		await axeInView(
			page,
			'the editor before an upload',
			'#cbuild-graphic'
		);
		// #301: one name at a time, the one shown.
		const file = page.locator( '#cbuild-graphic-file' );
		await expect( file ).toHaveAccessibleName(
			/^(Your image|Votre image)$/
		);
		await upload( page );
		await expect( file ).toHaveAccessibleName(
			/^(Use another image|Utiliser une autre image)$/
		);
		await axeInView(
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
		// The turn's own request: the editor sends once the shopper pauses (150 ms), so on a slower engine the press of
		// Move graphic up is sent on its own before the keys, and the page reloaded after its answer lost the turn
		// (D-2478).
		const kept = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				'PUT' === answer.request().method() &&
				/,1"/.test( answer.request().postData() ?? '' )
		);
		const up = page.getByRole( 'button', {
			name: /^(Move graphic up|Déplacer l’image vers le haut)$/,
		} );
		await up.click();
		// WebKit leaves a clicked button unfocused, as Safari does; a keyboard user is on one by Tab.
		await up.focus();
		await page.keyboard.press( 'ArrowLeft' );
		await page.keyboard.press( ']' );
		expect( ( await kept ).status() ).toBe( 200 );
		await expect.poll( () => placed( page ) ).not.toBe( first );
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute( 'style', /rotate: ?1deg/ );
		// What the server kept is drawn again on the next page.
		await page.reload();
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute( 'style', /rotate: ?1deg/ );
		await page
			.getByRole( 'button', {
				name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
			} )
			.click();
		// Fill keeps the turn and covers the bleed: wider than the deck.
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute(
			'style',
			/--cbuild-layer-width: ?[1-9]\d{2,}(\.\d+)?%.*rotate: ?1deg/
		);
		// A 40 by 30 image, far under 150 DPI at print size: it can't be ordered.
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__resolution' )
		).toHaveAttribute( 'data-band', 'low' );
		await page
			.getByRole( 'button', { name: /^(Reset|Réinitialiser)$/ } )
			.click();
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute( 'style', /rotate: ?0deg/ );
		// Reset was scrolled into view to be clicked, which can leave the top row under the stage that sticks on a
		// phone. Focus moved there is kept clear of the stage by the page's scroll padding (WCAG 2.4.11, D-2239).
		const down = page.getByRole( 'button', {
			name: /^(Move graphic down|Déplacer l’image vers le bas)$/,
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
		await axeInView(
			page,
			'the editor with the graphic filled',
			'#cbuild-graphic'
		);
	} );

	test( 'keeps a turned graphic inside the deck, the deck beside its controls on one screen, and moves it as the board does on every page (D-4, D-5)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script; the no-js test covers the form.'
		);
		await upload( page, true, TALL );
		const answered = () =>
			page.waitForResponse(
				( answer ) =>
					answer.url().includes( '/placement' ) &&
					'PUT' === answer.request().method()
			);
		let kept = answered();
		await page
			.getByRole( 'button', {
				name: /^(Turn right 90°|Tourner à droite de 90°)$/,
			} )
			.click();
		expect( ( await kept ).status() ).toBe( 200 );
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute( 'style', /rotate: ?90deg/ );
		// What lies past the deck's frame is not drawn: the page never scrolls sideways (WCAG 1.4.10).
		expect(
			await page.evaluate(
				() =>
					document.documentElement.scrollWidth -
					document.documentElement.clientWidth
			),
			'the page scrolls sideways'
		).toBeLessThanOrEqual( 0 );
		// Nor beside the deck: the turned graphic, wider than the deck's frame, is cut at the frame's edges.
		// The 1.10.0 audit's TEST-10 (D-3279): the editor's own deck and ghost, never the proof's copies, and the ghost
		// drawn, where a missing one read as a row at the page's top and passed.
		const editor = page.locator( '#cbuild-graphic' );
		await expect(
			editor.locator( '.cbuild-graphic__outside' ),
			'the ghost of what lies past the frame'
		).toHaveCount( 1 );
		const beside = await editor.evaluate( ( root ) => {
			root.querySelector( '.cbuild-graphic__deck' )?.scrollIntoView( {
				block: 'center',
			} );
			const deck = root
				.querySelector( '.cbuild-graphic__deck' )
				?.getBoundingClientRect();
			const ghost = root
				.querySelector( '.cbuild-graphic__outside' )
				?.getBoundingClientRect();
			if ( ! deck || ! ghost || 0 === ghost.height ) {
				return [ 'no deck or no ghost drawn' ];
			}
			const y = ghost.top + ghost.height / 2;
			return [ deck.left - 4, deck.right + 4 ].map(
				( x ) =>
					!! document
						.elementFromPoint( x, y )
						?.closest( '.cbuild-graphic__deck' )
			);
		} );
		expect( beside, 'the graphic drawn beside the deck' ).toEqual( [
			false,
			false,
		] );
		// Moved left, the graphic is left of the deck's middle, on a right-to-left page too: the editor is a picture of
		// the deck, as the board, the 3D view and the print are, and never mirrored (D-203).
		kept = answered();
		const left = page.getByRole( 'button', {
			name: /^(Move graphic left|Déplacer l’image à gauche)$/,
		} );
		for ( let press = 0; press < 4; press++ ) {
			await left.click();
		}
		expect( ( await kept ).status() ).toBe( 200 );
		const sides = await page.evaluate( () => {
			const middle = ( selector: string ) => {
				const box = document
					.querySelector( selector )
					?.getBoundingClientRect();
				return ( box?.left ?? 0 ) + ( box?.width ?? 0 ) / 2;
			};
			return {
				art: middle( '.cbuild-graphic__art' ),
				deck: middle( '.cbuild-graphic__bleed' ),
			};
		} );
		expect( sides.art, 'the graphic, moved left' ).toBeLessThan(
			sides.deck
		);
		// The deck and its first controls fit together in the room between the stage that sticks on a phone and the
		// bar: each press is seen as it is made.
		const room = await page.evaluate( () => {
			const box = ( selector: string ) =>
				document.querySelector( selector )?.getBoundingClientRect();
			const fixed = ( selector: string ) => {
				const element = document.querySelector( selector );
				return (
					null !== element &&
					'sticky' === getComputedStyle( element ).position
				);
			};
			const deck = box( '.cbuild-graphic__deck' );
			const row = box( '.cbuild-graphic__row' );
			const stage = fixed( '.cbuild__stage' )
				? ( box( '.cbuild__stage' )?.height ?? 0 )
				: 0;
			const bar = fixed( '.cbuild-bar' )
				? ( box( '.cbuild-bar' )?.height ?? 0 )
				: 0;
			const top = Math.min( deck?.top ?? 0, row?.top ?? 0 );
			const bottom = Math.max( deck?.bottom ?? 0, row?.bottom ?? 0 );
			return {
				needed: bottom - top,
				left: window.innerHeight - stage - bar,
			};
		} );
		expect(
			room.needed,
			'the deck and its first controls, together'
		).toBeLessThanOrEqual( room.left );
	} );

	// The 1.9.0 audit's UX-6 (D-2256): with the 3D view open beside the editor, its pan buttons and the editor's move
	// buttons are told apart by their names, so a screen reader's list of buttons holds each once.
	test( "names its move buttons apart from the 3D view's", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The 3D view needs the script.'
		);
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here (D-538, D-2476); the 3D view, and so its pan buttons, never shows.'
		);
		await upload( page );
		const open = page.getByRole( 'button', {
			name: /^(View in 3D|Voir en 3D)$/,
		} );
		if ( await open.isVisible() ) {
			await open.click();
		}
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		// Each move button's name, against every button the builder shows.
		const twice = await page.evaluate( () => {
			const named = ( button: Element ) =>
				button.textContent?.replace( /\s+/g, ' ' ).trim() ?? '';
			const shown = [
				...document.querySelectorAll( '.cbuild button' ),
			].filter( ( button ) => ( button as HTMLElement ).offsetParent );
			return [
				...document.querySelectorAll(
					'.cbuild-graphic__controls button[data-move]'
				),
			]
				.map( named )
				.filter(
					( name ) =>
						shown.filter( ( button ) => named( button ) === name )
							.length > 1
				);
		} );
		expect( twice, 'names two buttons share' ).toEqual( [] );
	} );

	// The 1.9.0 audit's UX-12 (D-2266): one wording of the hint shows, a phone's gestures where the pointer is coarse
	// and the keys where it is fine, as the 3D view's (D-589).
	test( "names a phone's gestures where the pointer is coarse, the keys where it is fine", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script.'
		);
		await upload( page );
		const coarse = await page.evaluate(
			() => matchMedia( '(pointer: coarse)' ).matches
		);
		const hint = page.locator( '#cbuild-graphic-controls' );
		await expect(
			hint.locator( '.cbuild-graphic__hint-touch' ),
			'the touch wording'
		).toBeVisible( { visible: coarse } );
		await expect(
			hint.locator( '.cbuild-graphic__hint-fine' ),
			'the keys’ wording'
		).toBeVisible( { visible: ! coarse } );
		await expect( hint ).toHaveText(
			coarse
				? /Drag it to move it|Faites-la glisser/
				: /Arrow keys|flèches/,
			{ useInnerText: true }
		);
	} );

	// The 1.9.0 audit's D-6 (D-2267): a deck that takes no graphic hides the editor and says the graphic is kept for a
	// deck that takes one; picking that deck again puts it back.
	test( 'says the graphic is kept while the deck picked takes none, and puts it back', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await upload( page, false !== javaScriptEnabled );
		const other = new URL( deckStep() );
		other.searchParams.set(
			'cbuild[deck]',
			String( fixture().parts[ 'builder-test-deck-8-25' ] )
		);
		await page.goto( other.toString() );
		await expect( page.locator( '#cbuild-graphic' ) ).toBeHidden();
		// The 1.9.0 audit's D-16 (D-2267): a card says so where its deck takes a graphic, the 8.25 in decks' none.
		await expect(
			page.locator( '.cbuild-card__graphic:visible' )
		).toHaveCount( 0 );
		await expect( page.locator( '.cbuild-graphic-kept' ) ).toHaveText(
			/Your graphic is kept|Votre image est conservée/
		);
		await page.goto( deckStep() );
		await expect( page.locator( '.cbuild-graphic-kept' ) ).toBeHidden();
		await expect(
			page.locator( '.cbuild-card__graphic:visible' )
		).toHaveText( [
			/^(Takes your own graphic|Accepte votre propre image)$/,
		] );
		await expect(
			page.locator( '#cbuild-graphic .cbuild-graphic__deck' )
		).toBeVisible();
	} );

	test( 'drags the graphic with a pointer, after the keys', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false === javaScriptEnabled, 'Drag needs the script.' );
		await upload( page );
		const first = await placed( page );
		const deck = page.locator( '.cbuild-graphic .cbuild-graphic__deck' );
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

	// #343 (D-3172): a large graphic turned a quarter is dragged so its far end lies over the deck, by a real pointer's
	// press, move and release. 1.10.0 held its middle on the bleed, so the editor followed the drag and jumped back; the
	// server now keeps it where it still covers the deck, and the editor, the picture and the 3D board draw that.
	test( 'keeps a large turned graphic where a drag leaves it covering the deck, with no jump back', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false === javaScriptEnabled, 'Drag needs the script.' );
		await upload( page, true, TALL );
		const turned = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				/,90"/.test( answer.request().postData() ?? '' )
		);
		await page
			.getByRole( 'button', {
				name: /^(Turn right 90°|Tourner à droite de 90°)$/,
			} )
			.click();
		expect( ( await turned ).status() ).toBe( 200 );
		const filled = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				( answer.request().postData() ?? '' ).includes(
					'"frame":"fill"'
				)
		);
		await page
			.getByRole( 'button', {
				name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
			} )
			.click();
		const before = ( await ( await filled ).json() ) as {
			place: { x: number; width: number; turn: number };
		};
		expect( before.place.turn ).toBe( 90 );
		const deck = page.locator( '.cbuild-graphic .cbuild-graphic__deck' );
		await deck.scrollIntoViewIfNeeded();
		const box = await deck.boundingBox();
		expect( box ).not.toBeNull();
		if ( null === box ) {
			return;
		}
		// Across nine tenths of the frame, which is the bleed and half an inch each way: about 210,000 µm, twice the
		// 104,775 the middle's hold allowed on the 8.0 in deck.
		const kept = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				'PUT' === answer.request().method() &&
				( answer.request().postData() ?? '' ).includes( '"at"' )
		);
		const y = box.y + box.height / 2;
		await page.mouse.move( box.x + box.width * 0.05, y );
		await page.mouse.down();
		await page.mouse.move( box.x + box.width * 0.95, y, { steps: 8 } );
		await page.mouse.up();
		const answer = await kept;
		expect( answer.status() ).toBe( 200 );
		const sent = JSON.parse( answer.request().postData() ?? '{}' ) as {
			at: string;
		};
		const after = ( await answer.json() ) as {
			at: string;
			place: { x: number };
			styles: { art: string };
		};
		// Kept as sent, past the middle's old hold: no jump back.
		expect( after.at ).toBe( sent.at );
		expect( after.place.x ).toBeGreaterThan( 150000 );
		// The editor draws what was kept, and stays there: its style as the browser writes it back, spaced.
		const tidy = ( style: string | null ) =>
			( style ?? '' ).replace( /\s+/g, '' ).replace( /;$/, '' );
		await expect
			.poll( async () => tidy( await placed( page ) ) )
			.toBe( after.styles.art );
		// What the server kept is what the next page draws, in the editor and on the 3D board.
		await page.reload();
		const view = await page.evaluate( () => {
			const data = document.getElementById(
				'wp-script-module-data-@wordpress/interactivity'
			)?.textContent;
			return JSON.parse( data ?? '{}' ).state?.[
				'creative-skateboard-builder'
			]?.view;
		} );
		expect( view?.graphic?.art?.at ).toBe( after.at );
		expect( view?.scene?.deck?.art ).toMatchObject( {
			x: after.place.x,
			turn: 90,
		} );
		expect( tidy( await placed( page ) ) ).toBe( after.styles.art );
		// The pre-audit walkthrough's defect 8 (D-3299): then dragged straight down, past where it covers the deck along,
		// by a real pointer's press, move and release. The hold, 104,775 across, was nearer than the covering place, so
		// the server moved it sideways too, an axis the drag didn't touch; now only the axis that broke cover comes back.
		await deck.scrollIntoViewIfNeeded();
		const frame = await deck.boundingBox();
		expect( frame ).not.toBeNull();
		if ( null === frame ) {
			return;
		}
		const down = page.waitForResponse(
			( reply ) =>
				reply.url().includes( '/placement' ) &&
				'PUT' === reply.request().method() &&
				( reply.request().postData() ?? '' ).includes( '"at"' )
		);
		const across = frame.x + frame.width / 2;
		await page.mouse.move( across, frame.y + frame.height * 0.3 );
		await page.mouse.down();
		await page.mouse.move( across, frame.y + frame.height * 0.7, {
			steps: 8,
		} );
		await page.mouse.up();
		const dropped = await down;
		expect( dropped.status() ).toBe( 200 );
		const [ sentX, sentY ] = (
			JSON.parse( dropped.request().postData() ?? '{}' ) as { at: string }
		 ).at.split( ',' );
		expect( Number( sentX ) ).toBe( after.place.x );
		expect( Number( sentY ) ).toBeGreaterThan( 150000 );
		const below = ( await dropped.json() ) as {
			place: { x: number; y: number };
			styles: { art: string };
		};
		expect( below.place.x ).toBe( after.place.x );
		expect( below.place.y ).toBeLessThan( Number( sentY ) );
		await expect
			.poll( async () => tidy( await placed( page ) ) )
			.toBe( below.styles.art );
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
		await turnRight( page );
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
				name: /^(Remove graphic|Retirer l’image)$/,
			} )
			.click();
		await expect( layer ).toBeHidden();
	} );

	// Cowork's 1.11.0 review, #361 (D-3700): on the deck step the 3D board stayed a bare deck while the graphic was
	// uploaded and moved, and took it only on the next step. The store's watch had read none of the scene on the step
	// the view opened on, so the editor's placement, written into the scene, was never drawn there.
	test( 'draws the graphic on the 3D deck on the deck step, as it is uploaded and as it moves (#361)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The 3D view needs the script.'
		);
		test.skip(
			! ( await drawsWebGL( page ) ),
			'This browser has no WebGL 2 here (D-538, D-2476); the 3D view never shows.'
		);
		await probing( page );
		await page.goto( deckStep() );
		const open = page.getByRole( 'button', {
			name: /^(View in 3D|Voir en 3D)$/,
		} );
		if ( await open.isVisible() ) {
			await open.click();
		}
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		await still( page );
		const deck = async () => ( await probe( page ) )?.groups.deck;
		const bare = await deck();
		expect( bare, 'the 3D deck, drawn' ).toBeTruthy();
		await upload( page );
		// The deck is drawn again with the graphic on its underside, on this step, with no new page or view.
		await expect
			.poll( deck, { message: 'the 3D deck, drawn with the graphic' } )
			.not.toBe( bare );
		await still( page );
		const fitted = await deck();
		await turnRight( page );
		// And again as the server keeps a move.
		await expect
			.poll( deck, { message: 'the 3D deck, drawn with the move' } )
			.not.toBe( fitted );
		// Still on the deck step: no next view drew it.
		expect( new URL( page.url() ).searchParams.get( 'cbuild[step]' ) ).toBe(
			'deck'
		);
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

	// The 1.9.0 audit's COH-D-4: a theme's rules for a bare heading's margins and a bare list, after every stylesheet,
	// at a class and an element (the hostile theme fixture, D-416), leave the editor's heading and legend unspaced.
	test( "keeps its heading's margins and its legend against a theme's rules for a bare heading and list", async ( {
		page,
		context,
	} ) => {
		await withLook( context, { hostile: '1' } );
		await page.goto( deckStep() );
		await expect( page.locator( 'body.cbuild-e2e-hostile' ) ).toHaveCount(
			1
		);
		const heading = await page
			.locator( '.cbuild-graphic__heading' )
			.evaluate( ( shown ) => {
				const own = getComputedStyle( shown );
				return [ own.marginTop, own.marginBottom ];
			} );
		expect( heading ).toEqual( [ '0px', '0px' ] );
		const legend = await page
			.locator( '.cbuild-graphic__legend' )
			.evaluate( ( shown ) => {
				const own = getComputedStyle( shown );
				return [
					own.marginTop,
					own.marginBottom,
					own.paddingInlineStart,
					own.marginInlineStart,
					own.listStyleType,
				];
			} );
		expect( legend ).toEqual( [ '0px', '0px', '0px', '0px', 'none' ] );
	} );

	// The walkthrough's D-13 (the 1.9.0 audit, D-2266): on a dark theme the file field's words are the builder's, and
	// its button and Upload are drawn as the editor's controls are, the step's chips.
	test( "draws the file field and Upload as the editor's controls, readable on a dark theme", async ( {
		page,
		context,
	}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			"The styles are the stylesheet's, the same without the script."
		);
		await withLook( context, { theme: 'kadence', scheme: 'demo-dark' } );
		await page.goto( deckStep() );
		const look = ( shown: Element, part: string | null = null ) => {
			const own = getComputedStyle( shown, part );
			return [
				own.color,
				own.backgroundColor,
				own.borderTopLeftRadius,
				own.minHeight,
				own.fontWeight,
			];
		};
		const chip = await page
			.locator( '.cbuild-chip:not([aria-pressed="true"])' )
			.first()
			.evaluate( look );
		const editor = page.locator( '#cbuild-graphic' );
		expect(
			await editor.locator( '.cbuild-graphic__send' ).evaluate( look )
		).toEqual( chip );
		const file = editor.locator( 'input[type=file]' );
		expect(
			await file.evaluate( ( shown, part ) => {
				const own = getComputedStyle( shown, part );
				return [
					own.color,
					own.backgroundColor,
					own.borderTopLeftRadius,
					own.fontWeight,
				];
			}, '::file-selector-button' )
		).toEqual( [ chip[ 0 ], chip[ 1 ], chip[ 2 ], chip[ 4 ] ] );
		expect(
			await file.evaluate( ( shown ) => getComputedStyle( shown ).color ),
			"the field's own words, as the builder's text"
		).toBe( chip[ 0 ] );
		await axeInView(
			page,
			'the upload form on a dark theme',
			'.cbuild-graphic__upload'
		);
	} );

	// The walkthrough's D-15 (the 1.9.0 audit, D-2266): on Kadence at a phone's width the file field's own width,
	// wider than the screen's column, pushed the editor past the sticky stage's edge, so its words showed beside it.
	test( "keeps the editor inside the stage's edges on a narrow phone under Kadence", async ( {
		page,
		context,
		javaScriptEnabled,
	} ) => {
		await withLook( context, { theme: 'kadence' } );
		for ( const width of [ 320, 360 ] ) {
			await page.setViewportSize( { width, height: 800 } );
			await page.goto( deckStep() );
			if (
				! ( await page
					.locator( '.cbuild-graphic .cbuild-graphic__deck' )
					.isVisible() )
			) {
				await upload( page, javaScriptEnabled );
			}
			const past = await page.evaluate( () => {
				const stage = document
					.querySelector( '.cbuild-picture' )
					?.getBoundingClientRect();
				return [ ...document.querySelectorAll( '#cbuild-graphic *' ) ]
					.filter(
						( shown ) =>
							shown.getClientRects().length > 0 &&
							! shown.classList.contains(
								'screen-reader-text'
							) &&
							stage !== undefined &&
							( shown.getBoundingClientRect().right >
								stage.right + 0.5 ||
								shown.getBoundingClientRect().left <
									stage.left - 0.5 )
					)
					.map( ( shown ) => shown.className );
			} );
			expect( past, `at ${ width } px` ).toEqual( [] );
		}
	} );

	// The owner's screenshot of the demo, 12 Dec 2026 (D-2946): Kadence sizes every image, `img{display:block;
	// height:auto;max-width:100%}`, and the sheet's rule for the graphic, in `:where()`, lost to it. A graphic filled
	// to the edges, wider than its box, was drawn as wide as the box and no wider, at the offset of the wider one:
	// small, in the editor's top left corner, while the board beside it showed it whole. The box drawn must be the box
	// the server gave, on a theme that sizes images and on one that doesn't, in the editor and in the proof.
	for ( const theme of [ 'kadence', 'storefront' ] ) {
		test( `draws the graphic at the size and place it is given on ${ theme }, filled to the edges`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				false === javaScriptEnabled,
				'The controls need the script; the no-js test covers the form.'
			);
			await filledOn( page, theme );
			const art = page.locator( '.cbuild-graphic .cbuild-graphic__art' );
			await expect( art ).toHaveAttribute(
				'style',
				/--cbuild-layer-width: ?[1-9]\d{2,}(\.\d+)?%/
			);
			const drawn = await drawnBoxes(
				page,
				'#cbuild-graphic .cbuild-graphic__art, #cbuild-graphic .cbuild-graphic__outside'
			);
			expect( drawn ).toHaveLength( 2 );
			drawnAsGiven( drawn );
		} );

		// The 1.10.0 walkthrough's N3 (D-3130): the board picture beside the editor lost to the same rule. Its graphic
		// layer's image, a share of the deck's box, was drawn no wider than the box and its height dropped, so after Fill
		// to edges it lay outside the box and the deck showed bare wood: on Kadence at 1280 px 161 by 108 at -399 in a
		// box 161 wide. The layer's image must be drawn at the size and place its percentages give against its box.
		test( `draws the board picture's graphic at the size and place it is given on ${ theme }, filled to the edges`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				false === javaScriptEnabled,
				'The controls need the script; the no-js test covers the form.'
			);
			await filledOn( page, theme );
			const selector =
				'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--graphic > img';
			const layer = page.locator( selector );
			// Filled, the graphic is wider than the deck's box: Fit gave it the box's width, 100%, which no rule clamps.
			await expect
				.poll( () =>
					layer.evaluate( ( image: HTMLElement ) =>
						parseFloat(
							image.style.getPropertyValue(
								'--cbuild-layer-width'
							)
						)
					)
				)
				.toBeGreaterThan( 101 );
			await expect( layer ).toBeVisible();
			const drawn = await drawnBoxes( page, selector );
			expect( drawn ).toHaveLength( 1 );
			drawnAsGiven( drawn );
		} );
	}

	// #287: at 390 px, on a deck with no layer image, whose photo takes the board's place, View in 3D's lower edge sat
	// about 7 px over the photo once the panel was scrolled down to the editor under the stage stuck at the top. The
	// button's box and the picture's place, the photo's at its widest or the drawn board's, must not meet, on either
	// deck, before the scroll or after it.
	test( "keeps View in 3D clear of the deck's photo and of the drawn board on a phone, scrolled or not (#287)", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			( page.viewportSize()?.width ?? 1280 ) >= 640,
			"A phone's stacked stage."
		);
		test.skip(
			false === javaScriptEnabled,
			'View in 3D shows once the store runs.'
		);
		const boxes = () =>
			page.evaluate( () =>
				[
					'.cbuild-3d__open',
					'.cbuild__stage :is(.cbuild-picture--hero .cbuild-picture__item:first-child, .cbuild-picture:not(.cbuild-picture--hero) .cbuild-board)',
				].map( ( selector ) => {
					const r = document
						.querySelector( selector )!
						.getBoundingClientRect();
					return [ r.left, r.top, r.right, r.bottom ];
				} )
			);
		const meet = ( [ a, b ]: number[][] ) =>
			a![ 0 ]! < b![ 2 ]! - 0.5 &&
			b![ 0 ]! < a![ 2 ]! - 0.5 &&
			a![ 1 ]! < b![ 3 ]! - 0.5 &&
			b![ 1 ]! < a![ 3 ]! - 0.5;
		const { graphic, parts } = fixture();
		// The 8.25 in deck has no layer image, so its photo is the picture; the 8.0 in deck is drawn.
		for ( const deck of [
			'builder-test-deck-8-25',
			'builder-test-deck-8-0',
		] ) {
			const url = new URL( graphic.page );
			url.searchParams.set( 'cbuild[deck]', String( parts[ deck ] ) );
			url.searchParams.set( 'cbuild[step]', 'deck' );
			for ( const width of [ 320, 390 ] ) {
				await page.setViewportSize( { width, height: 844 } );
				await page.goto( url.toString() );
				await expect(
					page.locator( '.cbuild[data-ready]' )
				).toBeVisible();
				await expect(
					page.locator( '.cbuild-3d__open' )
				).toBeVisible();
				const before = await boxes();
				expect(
					meet( before ),
					`${ deck } at ${ width } px, unscrolled: ${ JSON.stringify( before ) }`
				).toBe( false );
				await page.locator( '.cbuild-bar' ).scrollIntoViewIfNeeded();
				await page.evaluate(
					() =>
						new Promise( ( done ) =>
							requestAnimationFrame( () =>
								requestAnimationFrame( done )
							)
						)
				);
				const after = await boxes();
				expect(
					meet( after ),
					`${ deck } at ${ width } px, scrolled down: ${ JSON.stringify( after ) }`
				).toBe( false );
			}
		}
	} );

	// ALL-G-3 (D-2412): the refusal and the low resolution's words were in the colour of what is wrong, about 3.3:1 on a
	// dark theme. They are the text's colour, with a stripe in that colour at their start.
	for ( const theme of [ 'storefront', 'kadence' ] ) {
		test( `passes axe on ${ theme }, dark, with a resolution too low to print and with a refusal`, async ( {
			page,
			context,
			javaScriptEnabled,
		}, info ) => {
			test.skip(
				false === javaScriptEnabled,
				"axe runs as a script in the page; the colours are the stylesheet's."
			);
			expectedFailures( info, REFUSED );
			await withLook( context, { theme, scheme: 'dark' } );
			await page.goto( deckStep() );
			await upload( page );
			const editor = page.locator( '#cbuild-graphic' );
			await expect(
				editor.locator( '.cbuild-graphic__resolution' )
			).toHaveAttribute( 'data-band', 'low' );
			await editor.evaluate( ( element ) =>
				element.scrollIntoView( { block: 'start' } )
			);
			await axeInView(
				page,
				`the editor's low resolution on ${ theme }, dark`,
				'#cbuild-graphic'
			);
			await choose( page, DOCUMENT, true );
			await expect(
				editor.locator( '.cbuild-graphic__refused' )
			).toBeVisible();
			await axeInView(
				page,
				`the editor's refusal on ${ theme }, dark`,
				'#cbuild-graphic'
			);
		} );
	}

	// #324 (D-3183): the copy of the graphic past the bleed is drawn faint, so the shopper sees what the cut takes off.
	// At 30 % white art faded to about 2.5:1 on the near-black theme the demo's Kadence runs (WCAG 1.4.11 asks 3:1 of
	// what the shopper must see). On each fixture theme, light and dark, the art that stands out on the page, white on
	// a dark one and black on a light one, stands out faded by 3:1 or better, and is still told from the full art beside
	// it by 3:1 or better, so the copy reads as faint. Worked out from the stylesheet's opacity and the page's own
	// background, so no art is needed.
	test( 'draws the copy past the bleed faint, yet seen by 3:1 or better on each theme, light and dark', async ( {
		page,
		context,
	}, info ) => {
		// One run of them on a desktop and one on a phone, as the faint-copy rule's other measures run (ALL-J2-15,
		// D-3436): nine page loads in each of the scripted projects bought nothing more.
		test.skip(
			! [ 'chromium-desktop', 'webkit-phone' ].includes(
				info.project.name
			),
			"The colours are the stylesheet's; one run of them on a desktop and one on a phone is enough."
		);
		const seen: string[] = [];
		for ( const theme of [ 'twentytwentyfive', 'storefront', 'kadence' ] ) {
			for ( const scheme of [ 'light', 'dark', 'demo-dark' ] ) {
				await withLook( context, { theme, scheme } );
				await page.goto( deckStep() );
				// The faded copy's opacity, as each element up from it fades it, and the grounds behind it, laid one
				// over another by their alpha (support/contrast.ts, D-3434).
				const read = await page
					.locator( '.cbuild-graphic__outside' )
					.evaluate( ( outside ) => {
						let opacity = 1;
						const grounds: string[] = [];
						for (
							let at: Element | null = outside;
							at;
							at = at.parentElement
						) {
							const own = getComputedStyle( at );
							opacity *= Number( own.opacity );
							grounds.push( own.backgroundColor );
						}
						return { opacity, grounds };
					} );
				const ground = groundOf( read.grounds );
				const under = luminance( ground );
				// The art that stands out on this page: white on a dark one, black on a light one.
				const tone = under < 0.18 ? 1 : 0;
				const art = { r: tone, g: tone, b: tone, a: 1 };
				const faded = luminance(
					over( { ...art, a: read.opacity }, ground )
				);
				const tones = {
					opacity: read.opacity,
					page: ratio( faded, under ),
					full: ratio( faded, luminance( art ) ),
				};
				const where = `${ theme }, ${ scheme }: ${ JSON.stringify(
					tones
				) }`;
				seen.push( where );
				expect
					.soft( tones.page, `${ where }, on the page` )
					.toBeGreaterThanOrEqual( 3 );
				expect
					.soft( tones.full, `${ where }, from the full art` )
					.toBeGreaterThanOrEqual( 3 );
			}
		}
		await test.info().attach( 'tones', { body: seen.join( '\n' ) } );
	} );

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
			.evaluateAll( guideTones );
		expectGuidesShow( guides );
	} );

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
			smallTargets(
				page.locator( '#cbuild-graphic' ),
				'button, input:not([type="hidden"]), select, summary, a'
			);
		expect( await small(), 'the editor before an upload' ).toEqual( [] );
		await upload( page );
		expect( await small(), 'the editor with a graphic placed' ).toEqual(
			[]
		);
	} );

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
		await expect(
			editor.locator( 'input[type=file]' )
		).toHaveAccessibleDescription(
			`${ await lead.innerText() } ${ await rights.innerText() }`
		);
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

	// #295 (D-2736): the picked deck that takes a graphic links to its upload under the list; with the script the link
	// moves focus to the file field, without it the browser follows it to the editor.
	test( 'links the picked deck to its upload, under the list, and takes focus there', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		const link = page.locator( '.cbuild-card__upload:visible' );
		await expect( link ).toHaveCount( 1 );
		await expect( link ).toHaveText(
			/^(Upload your graphic|Téléverser votre image)$/
		);
		await link.click();
		if ( false === javaScriptEnabled ) {
			await expect( page ).toHaveURL( /#cbuild-graphic$/ );
			await expect( page.locator( '#cbuild-graphic' ) ).toBeInViewport();
			return;
		}
		const file = page.locator( '#cbuild-graphic-file' );
		await expect( file ).toBeFocused();
		await expect( file ).toBeInViewport();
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
			expect(
				( box?.y ?? 0 ) + ( box?.height ?? 0 ),
				"its foot above the bar's top"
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
