/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)), on the fixture's kit that offers a graphic: the graphic placed, scaled and turned by its buttons, keys and drag.
 */

import path from 'node:path';
import { drawsWebGL } from './support/webgl';
import { expect, test } from './support/test';
import {
	axeInView,
	choosing,
	clearUploads,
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
		// The cards, with the graphic's deck picked again (#375, D-3804).
		await page.goto( choosing() );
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
} );
