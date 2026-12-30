/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers a graphic: the graphic placed, scaled and turned by its buttons, keys and drag.
 */

import path from 'node:path';
import { needsWebGL } from './support/webgl';
import { expect, test, type Page } from './support/test';
import type { Response } from '@playwright/test';
import {
	POSTER,
	adjust,
	axeInView,
	choosing,
	clearUploads,
	handleAt,
	deckStep,
	editorHooks,
	fixture,
	placed,
	upload,
} from './support/graphic-editor';

clearUploads();

/** A tall image, 30 by 110: turned 90°, it is wider than the deck. */
const TALL = path.join(
	process.cwd(),
	'tests',
	'Fixtures',
	'graphics',
	'tall.png'
);

test.describe( 'the graphic editor', () => {
	editorHooks();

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
		// #377 (D-3822): Adjust is closed until asked for, and holds the steppers and fits, one press each.
		await expect(
			page.getByRole( 'button', {
				name: /^(Move graphic up|Déplacer l’image vers le haut)$/,
			} )
		).toBeHidden();
		await adjust( page );
		await axeInView(
			page,
			'the editor with Adjust open',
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
		await adjust( page );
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
		// #377: Reset goes; Turn left 90° and Fit to deck, each one press, bring it back.
		await page
			.getByRole( 'button', {
				name: /^(Fit to deck|Ajuster à la planche)$/,
			} )
			.click();
		await expect(
			page.locator( '.cbuild-graphic .cbuild-graphic__art' )
		).toHaveAttribute(
			'style',
			/--cbuild-layer-width: ?\d{1,2}(\.\d+)?%.*rotate: ?1deg/
		);
		// Fit to deck was scrolled into view to be clicked, which can leave the top row under the stage that sticks on a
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
		await adjust( page );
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

	// The 1.9.0 audit's UX-6 (D-2256): with the 3D view open, its pan buttons and the editor's move buttons are told
	// apart by their names, so a screen reader's list of buttons holds each once. From 1.13.0 the 3D view is on the
	// stage in the editor's place, opened by Preview in 3D (#375, D-3880).
	test( "names its move buttons apart from the 3D view's", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The 3D view needs the script.'
		);
		await needsWebGL(
			page,
			'the 3D view, and so its pan buttons, never shows'
		);
		await upload( page );
		await page
			.getByRole( 'button', {
				name: /^(Preview in 3D|Aperçu en 3D)$/,
			} )
			.click();
		await expect( page.locator( '.cbuild-3d__canvas' ) ).toBeVisible();
		// Each move button's name, against every button the builder shows.
		const twice = await page.evaluate( () => {
			// An icon button's name is its label (#377).
			const named = ( button: Element ) =>
				button.getAttribute( 'aria-label' ) ??
				button.textContent?.replace( /\s+/g, ' ' ).trim() ??
				'';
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
		// Named short, the hint its description, not its name (the 1.13.0 whole read's F7-7).
		const controls = page.locator( '.cbuild-graphic__controls' );
		await expect( controls ).toHaveAccessibleName(
			/^(Place your graphic|Placer votre image)$/
		);
		await expect( controls ).toHaveAccessibleDescription(
			( await hint.innerText() ).trim()
		);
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
				? /Drag your graphic to move it|Faites glisser/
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
		// The cards, with the graphic's deck picked again (#375, D-3804).
		await page.goto( choosing() );
		await expect( page.locator( '.cbuild-graphic-kept' ) ).toBeHidden();
		await expect(
			page.locator( '.cbuild-card__graphic:visible' )
		).toHaveText( [
			/^(Takes your own graphic|Accepte votre propre image)$/,
		] );
		// Its artwork state, the editor on the stage with the graphic back on the deck (D-3880).
		await page.goto( deckStep() );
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
		// The deck's middle in the middle of the screen: on a phone the deck is taller than the screen, and a stroke that
		// starts or ends off it is never the page's.
		await deck.evaluate( ( element ) =>
			element.scrollIntoView( { block: 'center', behavior: 'instant' } )
		);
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

	/** A placement as the route answers it: the middle, the printed size and the turn, and the editor's frame. */
	interface Answered {
		at: string;
		place: {
			x: number;
			y: number;
			width: number;
			height: number;
			turn: number;
		};
		box: string;
		styles: { art: string };
	}

	/**
	 * The placement route's next answer to a placement sent as numbers, not a frame.
	 *
	 * @param page The page.
	 */
	const nextPlaced = ( page: Page ) =>
		page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				'PUT' === answer.request().method() &&
				( answer.request().postData() ?? '' ).includes( '"at"' ) &&
				// A framing is sent from where the editor shows the graphic too (#423): not one of these.
				! ( answer.request().postData() ?? '' ).includes( '"frame"' )
		);

	/**
	 * Press a control a number of times, each press's placement answered before the next: the route's answer to the
	 * last. Presses made faster than the editor's pause would be sent when a slow runner happens to pause between two,
	 * and an answer a later press overtakes is one the page never reads, whose body the test then waits on for good
	 * (fr-ca, CI run 50925174554).
	 *
	 * @param page  The page.
	 * @param times How many presses.
	 * @param press One press.
	 */
	const pressedAnswered = async (
		page: Page,
		times: number,
		press: () => Promise< void >
	): Promise< Answered > => {
		let answer: Response | undefined;
		for ( let pressed = 0; pressed < times; pressed++ ) {
			const kept = nextPlaced( page );
			await press();
			answer = await kept;
		}
		if ( undefined === answer ) {
			throw new Error( 'No press made.' );
		}
		return ( await answer.json() ) as Answered;
	};

	/**
	 * Drag the graphic by a real pointer's press, move and release, from the deck's middle, so its middle moves by the
	 * micrometres asked: in strokes no longer than a third of the deck across, each released, so the pointer stays on
	 * the screen. Gives the route's answer to the last.
	 *
	 * @param page  The page.
	 * @param by    How far, in micrometres, across then along.
	 * @param by.x
	 * @param by.y
	 * @param frame The editor's frame, `left top width length`, in micrometres.
	 */
	async function dragBy(
		page: Page,
		by: { x: number; y: number },
		frame: string
	): Promise< { sent: string; answer: Answered } > {
		const deck = page.locator( '.cbuild-graphic .cbuild-graphic__deck' );
		// The deck's middle in the middle of the screen: on a phone the deck is taller than the screen, and a stroke that
		// starts or ends off it is never the page's.
		await deck.evaluate( ( element ) =>
			element.scrollIntoView( { block: 'center', behavior: 'instant' } )
		);
		const box = await deck.boundingBox();
		if ( null === box ) {
			throw new Error( 'The deck is not drawn.' );
		}
		const scale = box.width / Number( frame.split( ' ' )[ 2 ] );
		const total = { x: by.x * scale, y: by.y * scale };
		const strokes = Math.max(
			1,
			Math.ceil( Math.hypot( total.x, total.y ) / ( box.width / 3 ) )
		);
		let last: Promise< Response > = nextPlaced( page );
		for ( let stroke = 0; stroke < strokes; stroke++ ) {
			last = nextPlaced( page );
			// A press on the deck clear of the corner handles, which scale: on a phone a small graphic's handles cover
			// its middle, and the deck takes a drag anywhere.
			const handles = await page
				.locator( '.cbuild-graphic .cbuild-graphic__handle' )
				.evaluateAll( ( all ) =>
					all.map( ( handle ) => handle.getBoundingClientRect() )
				);
			const middle = [ 0.5, 0.56, 0.44, 0.62, 0.38 ]
				.map( ( down ) => ( {
					x: box.x + box.width / 2,
					y: box.y + box.height * down,
				} ) )
				.find(
					( point ) =>
						! handles.some(
							( handle ) =>
								point.x >= handle.left &&
								point.x <= handle.right &&
								point.y >= handle.top &&
								point.y <= handle.bottom
						)
				);
			if ( undefined === middle ) {
				throw new Error( 'No place on the deck clear of the handles.' );
			}
			await page.mouse.move( middle.x, middle.y );
			await page.mouse.down();
			await page.mouse.move(
				middle.x + total.x / strokes,
				middle.y + total.y / strokes,
				{ steps: 6 }
			);
			await page.mouse.up();
			if ( stroke < strokes - 1 ) {
				expect( ( await last ).status() ).toBe( 200 );
			}
		}
		const answer = await last;
		expect( answer.status() ).toBe( 200 );
		return {
			sent: (
				JSON.parse( answer.request().postData() ?? '{}' ) as {
					at: string;
				}
			 ).at,
			answer: ( await answer.json() ) as Answered,
		};
	}

	/**
	 * Whether a point of the poster, as shares of its own width and height from its top left corner, lies on the deck's
	 * cut line, the 8.0 in by 31.5 in deck's, as placed and turned.
	 *
	 * @param place        The placement.
	 * @param place.x
	 * @param place.y
	 * @param place.width
	 * @param place.height
	 * @param place.turn
	 * @param across       Across the poster, 0 to 1.
	 * @param down         Down it, 0 to 1.
	 */
	function onDeck(
		place: Answered[ 'place' ],
		across: number,
		down: number
	): boolean {
		const u = ( across - 0.5 ) * place.width;
		const v = ( down - 0.5 ) * place.height;
		const angle = ( place.turn * Math.PI ) / 180;
		const x = place.x + u * Math.cos( angle ) - v * Math.sin( angle );
		const y = place.y + u * Math.sin( angle ) + v * Math.cos( angle );
		const rail = 203200 / 2;
		const past = Math.max( 0, Math.abs( y ) - ( 800100 / 2 - rail ) );
		return x ** 2 + past ** 2 <= rail ** 2;
	}

	const tidy = ( style: string | null ) =>
		( style ?? '' ).replace( /\s+/g, '' ).replace( /;$/, '' );

	// #343's case under #377 (Zach, 20 Dec; D-3820): the poster turned a quarter and enlarged by its corner, then dragged
	// by a real pointer so its title band lies on the deck, toward the nose and then toward the tail, its middle far off
	// the deck across. 1.12.0 held the middle on the bleed, or the graphic covering it, so the title never reached the
	// deck and the editor jumped back. The server now keeps any place where the part on the deck reaches the size floor.
	for ( const [ end, along ] of [
		[ 'nose', -250000 ],
		[ 'tail', 250000 ],
	] as const ) {
		test( `keeps a turned, enlarged poster where its title is dragged onto the deck at the ${ end }, with no jump back`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip( false === javaScriptEnabled, 'Drag needs the script.' );
			await upload( page, true, POSTER );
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
			const fitted = ( await ( await turned ).json() ) as Answered;
			// Enlarged by its keys, plus pressed fourteen times on the turn button: about twice the size, its corners past the
			// deck's frame, where Adjust, the keys and a pinch reach (the corner handles' test is the next).
			const turn = page.getByRole( 'button', {
				name: /^(Turn right 90°|Tourner à droite de 90°)$/,
			} );
			await turn.focus();
			const larger = await pressedAnswered( page, 14, () =>
				page.keyboard.press( '+' )
			);
			expect( larger.place.width ).toBeGreaterThan(
				fitted.place.width * 1.3
			);
			expect( larger.place.turn ).toBe( 90 );
			// Turned a quarter, the poster's top is to the right: its title band's middle, 15.5 % down, is 0.345 of its
			// printed height right of its middle. Its middle goes that far left, so the band is on the deck's middle line.
			const target = {
				x: Math.round( -0.345 * larger.place.height ),
				y: along,
			};
			expect( target.x, "past the middle's old hold" ).toBeLessThan(
				-107950
			);
			const { sent, answer } = await dragBy(
				page,
				{ x: target.x - larger.place.x, y: target.y - larger.place.y },
				larger.box
			);
			// Kept as sent: no jump back.
			expect( answer.at ).toBe( sent );
			expect( Math.abs( answer.place.x - target.x ) ).toBeLessThan(
				20000
			);
			expect(
				onDeck( answer.place, 0.5, 0.155 ),
				'the title band on the deck'
			).toBe( true );
			// The editor draws what was kept, and the next page draws it again.
			await expect
				.poll( async () => tidy( await placed( page ) ) )
				.toBe( answer.styles.art );
			await page.reload();
			expect( tidy( await placed( page ) ) ).toBe( answer.styles.art );
		} );
	}

	// #377 (D-3821): the poster's bottom right handle dragged in by a real pointer: smaller, its shape kept, its top left
	// corner where it was; and dragged with Option or Alt held, turned about its middle.
	test( 'scales the graphic by a corner handle about the opposite corner, and turns it with Option or Alt', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false === javaScriptEnabled, 'Handles need the script.' );
		const fitted = page.waitForResponse(
			( answer ) =>
				answer.url().includes( '/placement' ) &&
				( answer.request().postData() ?? '' ).includes(
					'"frame":"fit"'
				)
		);
		await upload( page, true, POSTER );
		const was = ( await ( await fitted ).json() ) as Answered;
		// The deck brought into view once, so no handle measured after moves the page under the ones measured before.
		await page
			.locator( '.cbuild-graphic .cbuild-graphic__deck' )
			.scrollIntoViewIfNeeded();
		const corner = ( name: string ) => handleAt( page, name );
		const from = await corner( 'se' );
		const nw = await corner( 'nw' );
		let kept = nextPlaced( page );
		await page.mouse.move( from.x, from.y );
		await page.mouse.down();
		await page.mouse.move(
			from.x - ( from.x - nw.x ) * 0.3,
			from.y - ( from.y - nw.y ) * 0.3,
			{ steps: 6 }
		);
		await page.mouse.up();
		const smaller = ( await ( await kept ).json() ) as Answered;
		expect( smaller.place.width ).toBeLessThan( was.place.width * 0.85 );
		expect( smaller.place.width / smaller.place.height ).toBeCloseTo(
			was.place.width / was.place.height,
			2
		);
		// The top left corner stays within a pixel or two of where it was.
		const left = ( place: Answered[ 'place' ] ) =>
			place.x - place.width / 2;
		const top = ( place: Answered[ 'place' ] ) =>
			place.y - place.height / 2;
		expect(
			Math.abs( left( smaller.place ) - left( was.place ) )
		).toBeLessThan( 5000 );
		expect(
			Math.abs( top( smaller.place ) - top( was.place ) )
		).toBeLessThan( 5000 );
		// With Alt held, the top right corner taken round clockwise: turned, its size and middle kept.
		const ne = await corner( 'ne' );
		const middle = {
			x: ( ne.x + nw.x ) / 2,
			y: ( ne.y + ( await corner( 'se' ) ).y ) / 2,
		};
		kept = nextPlaced( page );
		await page.keyboard.down( 'Alt' );
		await page.mouse.move( ne.x, ne.y );
		await page.mouse.down();
		await page.mouse.move(
			middle.x + ( middle.y - ne.y ),
			middle.y + ( ne.x - middle.x ),
			{ steps: 8 }
		);
		await page.mouse.up();
		await page.keyboard.up( 'Alt' );
		const turned = ( await ( await kept ).json() ) as Answered;
		expect( turned.place.turn ).toBeGreaterThan( 45 );
		expect( turned.place.turn ).toBeLessThan( 135 );
		expect( turned.place.width ).toBe( smaller.place.width );
	} );

	// The spec review's gap: the resolution line follows a corner drag. The poster made small enough to print sharp,
	// one press of Smaller at a time, then enlarged by its bottom right handle to about twice that: printed larger from
	// the same pixels, its band is no longer sharp.
	test( 'says the print band again once a corner drag enlarges a small graphic', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false === javaScriptEnabled, 'Handles need the script.' );
		await upload( page, true, POSTER );
		const band = page.locator(
			'.cbuild-graphic .cbuild-graphic__resolution'
		);
		const put = () =>
			page.waitForResponse(
				( answer ) =>
					answer.url().includes( '/placement' ) &&
					'PUT' === answer.request().method()
			);
		await adjust( page );
		const smaller = page.getByRole( 'button', {
			name: /^(Smaller|Plus petit)$/,
		} );
		let small = 0;
		// At most as many presses as take a deck's width down to the narrowest the route keeps.
		for (
			let press = 0;
			press < 40 &&
			'sharp' !== ( await band.getAttribute( 'data-band' ) );
			press++
		) {
			const kept = put();
			await smaller.click();
			const answer = await kept;
			expect( answer.status() ).toBe( 200 );
			small = ( ( await answer.json() ) as Answered ).place.width;
		}
		await expect( band ).toHaveAttribute( 'data-band', 'sharp' );
		await page
			.locator( '.cbuild-graphic .cbuild-graphic__deck' )
			.scrollIntoViewIfNeeded();
		const corner = ( name: string ) => handleAt( page, name );
		// Taken by its bottom right handle and drawn out by the graphic's own size, down and to the right: about twice as
		// large. Not by the line from the top left handle's middle: on a graphic this small the 24 px handles, inside the
		// corners, overlap, so the bottom right one's middle lies left of the top left one's, and that line shrinks it.
		const from = await corner( 'se' );
		const frame = await page
			.locator( '.cbuild-graphic .cbuild-graphic__handles' )
			.boundingBox();
		if ( null === frame ) {
			throw new Error( 'No frame drawn.' );
		}
		const kept = nextPlaced( page );
		await page.mouse.move( from.x, from.y );
		await page.mouse.down();
		await page.mouse.move( from.x + frame.width, from.y + frame.height, {
			steps: 6,
		} );
		await page.mouse.up();
		const larger = ( await ( await kept ).json() ) as Answered;
		expect( small, 'made small by Smaller' ).toBeGreaterThan( 0 );
		expect( larger.place.width, 'enlarged' ).toBeGreaterThan( small * 1.5 );
		await expect( band ).not.toHaveAttribute( 'data-band', 'sharp' );
		await expect( band ).toHaveAttribute( 'data-band', /^(soft|low)$/ );
	} );

	test( 'keeps a small logo where it is dragged to the nose', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false === javaScriptEnabled, 'Drag needs the script.' );
		await upload( page );
		// Smaller, one press at a time in Adjust, to about a third of the deck across.
		await adjust( page );
		const smaller = page.getByRole( 'button', {
			name: /^(Smaller|Plus petit)$/,
		} );
		const small = await pressedAnswered( page, 12, () => smaller.click() );
		expect( small.place.width ).toBeLessThan( 120000 );
		// Its top a fifth of its height short of the nose's tip, 400,050 µm from the deck's middle.
		const y = -400050 + small.place.height * 0.7;
		const dragged = await dragBy(
			page,
			{ x: -small.place.x, y: y - small.place.y },
			small.box
		);
		expect( dragged.answer.at ).toBe( dragged.sent );
		expect( dragged.answer.place.y ).toBeLessThan( -300000 );
		expect(
			onDeck( dragged.answer.place, 0.5, 0.1 ),
			'its top on the deck'
		).toBe( true );
	} );

	// #423 (D-4229): Fill to edges recentred the graphic, and the shopper dragged it back. It keeps its place where it
	// still covers: the 40 by 30 image fills by the deck's length, far wider than the deck, and keeps where it was
	// dragged across; along, where it only just covers, it is the deck's middle.
	test( 'keeps the graphic where it was dragged across when it fills to the edges', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip( false === javaScriptEnabled, 'Drag needs the script.' );
		await upload( page );
		const fill = page.getByRole( 'button', {
			name: /^(Fill to edges|Remplir jusqu’aux bords)$/,
		} );
		const filled = () =>
			page.waitForResponse(
				( answer ) =>
					answer.url().includes( '/placement' ) &&
					( answer.request().postData() ?? '' ).includes(
						'"frame":"fill"'
					)
			);
		let answered = filled();
		await fill.click();
		const first = ( await ( await answered ).json() ) as Answered;
		const dragged = await dragBy( page, { x: 100000, y: 0 }, first.box );
		expect( dragged.answer.place.x ).toBeGreaterThan( 50000 );
		answered = filled();
		await fill.click();
		const again = ( await ( await answered ).json() ) as Answered;
		expect( again.place.x, 'kept where it was dragged across' ).toBe(
			dragged.answer.place.x
		);
		expect( again.place.y, 'the middle along' ).toBe( 0 );
		expect( again.place.width, 'filled as before' ).toBe(
			first.place.width
		);
	} );

	// #411 (D-4101): a move, a scale, a turn or a fit changed the graphic with nothing said. Each placed change says where
	// the graphic is now, once, in the polite region: keys held down are one change, said at the pause.
	test( 'says where the graphic is after each move, scale, turn and fit, once each', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false === javaScriptEnabled,
			'The controls need the script.'
		);
		await upload( page );
		const said = page.locator( '#cbuild-graphic [aria-live="polite"]' );
		// Each change of the region's words counted on the region itself.
		await said.evaluate( ( region: HTMLElement ) => {
			region.dataset.changes = '0';
			new MutationObserver( () => {
				region.dataset.changes = String(
					Number( region.dataset.changes ) + 1
				);
			} ).observe( region, {
				childList: true,
				characterData: true,
				subtree: true,
			} );
		} );
		await adjust( page );
		const button = ( name: RegExp ) => page.getByRole( 'button', { name } );
		const right = button(
			/^(Move graphic right|Déplacer l’image à droite)$/
		);
		await right.click();
		await expect( said ).toHaveText(
			/^(Your graphic is \d+\s% of the deck's width, not turned\. It is ⅛″ right of centre\.|Votre image fait \d+\s% de la largeur de la planche, sans rotation\. Elle est à ⅛\spo à droite du centre\.)/
		);
		// Five presses as fast as keys repeat: one placement, said once.
		const before = Number( await said.getAttribute( 'data-changes' ) );
		await right.focus();
		for ( let press = 0; press < 5; press++ ) {
			await page.keyboard.press( 'ArrowRight' );
		}
		await expect( said ).toHaveText(
			/(¾″ right of centre|¾\spo à droite du centre)/
		);
		// Fixed wait: past the editor's pause and its second between sayings, so a second saying would have come.
		await page.waitForTimeout( 1500 );
		expect( Number( await said.getAttribute( 'data-changes' ) ) ).toBe(
			before + 1
		);
		const share = async () =>
			Number(
				/(\d+)\s%/.exec( ( await said.textContent() ) ?? '' )?.[ 1 ]
			);
		const was = await share();
		await button( /^(Larger|Plus grand)$/ ).click();
		await expect.poll( share ).toBeGreaterThan( was );
		await button( /^(Turn right 90°|Tourner à droite de 90°)$/ ).click();
		await expect( said ).toHaveText(
			/(turned 90° clockwise|tournée de 90° dans le sens horaire)/
		);
		await button( /^(Fit to deck|Ajuster à la planche)$/ ).click();
		await expect( said ).toHaveText(
			/(It is centred on the deck\.|Elle est centrée sur la planche\.)/
		);
		// The deck's picture keeps its short name.
		await expect(
			page.locator( '#cbuild-graphic .cbuild-graphic__deck' )
		).not.toHaveAccessibleName( /%/ );
	} );
} );
