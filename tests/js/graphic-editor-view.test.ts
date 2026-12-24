/**
 * The editor's chunk (spec: The editor (A2)): the picture takes each placement the server answers (D-2162); from 1.13.0
 * the 3D view takes none while the shopper edits, and Preview in 3D and the artwork's end draw the last (#376, D-3825).
 */
import { describe, expect, it, vi } from 'vitest';
import { rise } from '../../assets/src/builder/three-view';
import { navigator } from './support/nav-mock';
import { PAUSE } from '../../assets/src/builder/graphic/moves';

vi.mock( '../../assets/src/builder/three-view', () => ( {
	rise: vi.fn( () => Promise.resolve() ),
} ) );
import type { Move } from '../../assets/src/builder/navigate';
import {
	Shown,
	answer,
	art,
	back,
	done,
	frame,
	layer,
	move,
	pictured,
	preview,
	remove,
	resetEditor,
	sent,
	state,
} from './support/graphic-editor';

resetEditor();

describe( 'the picture and the 3D view (D-2162)', () => {
	it( 'take each placement the server answers at once, the picture alone, and forget the answer asked ahead', async () => {
		const shop = state();
		const deck = {
			texture: { top: null, bottom: '' },
			art: { x: 0, y: 0, width: 1, height: 1, turn: 0 },
		};
		( shop.view as { scene?: unknown } ).scene = { deck };
		sent.mockResolvedValue(
			answer( 200, {
				...art( '0,-3175,215900,90' ),
				styles: { ...art().styles, deck: 'rotate:90deg' },
			} )
		);
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( layer( shop )?.inner ).toBe( 'rotate:90deg' );
		// The 3D deck takes nothing while the shopper edits (#376, D-3825).
		expect( deck.art ).toEqual( {
			x: 0,
			y: 0,
			width: 1,
			height: 1,
			turn: 0,
		} );
		await done( shop );
		expect( deck.art ).toEqual( {
			x: 0,
			y: -3175,
			width: 215900,
			height: 812800,
			turn: 90,
		} );
		expect( navigator.forget ).toHaveBeenCalledTimes( 1 );
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( "take a new graphic into the layer waiting for one, and the 3D deck's underside, with no new view", async () => {
		const shop = state();
		const layers = ( shop.view as unknown as Shown ).picture.board.layers;
		const deck = {
			texture: { top: null, bottom: '/deck.webp' },
			art: null,
		};
		( shop.view as { scene?: unknown } ).scene = { deck };
		sent.mockResolvedValue(
			answer( 200, {
				...art(),
				src: '/graphics/new',
				styles: { ...art().styles, deck: 'rotate:0deg' },
			} )
		);
		await frame( shop, 'fit' );
		expect( layers[ 1 ] ).toEqual( {
			key: 'graphic-1',
			src: '/graphics/new',
			width: 2550,
			height: 9600,
			inner: 'rotate:0deg',
		} );
		expect( deck.texture.bottom ).toBe( '/deck.webp' );
		expect( deck.art ).toBeNull();
		await done( shop );
		expect( deck.texture.bottom ).toBe( '/graphics/new' );
		expect( deck.art ).toEqual( art().place );
		expect( navigator.go ).not.toHaveBeenCalled();
		// A deck the picture draws no layer for, its photo in the board's place, has nothing to take it.
		layers.splice( 1, 1 );
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		expect( layers ).toHaveLength( 1 );
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( "take a new graphic into the deck's photo's place, where the deck is drawn by its photo (D-2250)", async () => {
		const shop = state();
		const items = [
			{ key: 'deck', art: { src: '', shape: '', inner: '' } },
			{ key: 'trucks' },
		];
		( shop.view as { picture?: unknown } ).picture = {
			board: { layers: [] },
			items,
		};
		sent.mockResolvedValue(
			answer( 200, {
				...art(),
				src: '/graphics/new',
				styles: {
					...art().styles,
					deck: 'rotate:0deg',
					shape: 'aspect-ratio:1/4',
				},
			} )
		);
		await frame( shop, 'fit' );
		expect( items ).toEqual( [
			{
				key: 'deck',
				art: {
					src: '/graphics/new',
					shape: 'aspect-ratio:1/4',
					inner: 'rotate:0deg',
				},
			},
			{ key: 'trucks' },
		] );
		expect( navigator.go ).not.toHaveBeenCalled();
		// Items with no photo in the board's place: none takes it, and the rest of the picture is still told.
		const plain = [ { key: 'trucks' } ];
		( shop.view as { picture?: unknown } ).picture = {
			board: { layers: [] },
			items: plain,
			description: '',
			graphic: 'Your own graphic is on the deck.',
		};
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		expect( plain ).toEqual( [ { key: 'trucks' } ] );
		expect(
			( shop.view.picture as { description?: string } ).description
		).toBe( 'Your own graphic is on the deck.' );
	} );

	// The 1.9.0 audit's UX-11 (D-2265): the picture's description, the caption and the canvas's name, says the graphic.
	it( "say the graphic in the picture's description once one is placed", async () => {
		const shop = state();
		const picture = {
			board: { layers: [] },
			description: 'The build so far: Deck: Signal.',
			graphic:
				'The build so far: Deck: Signal. Your own graphic is on the deck.',
		};
		( shop.view as { picture?: unknown } ).picture = picture;
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		expect( picture.description ).toBe(
			'The build so far: Deck: Signal. Your own graphic is on the deck.'
		);
	} );

	it( 'leave a view with no picture, or no board, as it is', () => {
		for ( const picture of [ undefined, {} ] ) {
			const shop = state();
			( shop.view as { picture?: unknown } ).picture = picture;
			pictured( shop, art() as Parameters< typeof pictured >[ 1 ] );
			expect( ( shop.view as { picture?: unknown } ).picture ).toEqual(
				picture
			);
		}
	} );

	it( 'ask for the view again once the graphic is taken off', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, {} ) );
		await remove( shop );
		expect( navigator.forget ).toHaveBeenCalledTimes( 1 );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		const [ again ] = navigator.go.mock.calls[ 0 ] as [ Move ];
		expect( [ ...again.fields ] ).toEqual( [
			[ 'cbuild[deck]', '9' ],
			[ 'cbuild[step]', 'deck' ],
		] );
		expect( again.history ).toBe( 'replace' );
		expect( again.fallback() ).toBeUndefined();
	} );
} );

// #376 (D-3825): the 3D view is drawn once with the kept placement, when asked and at the artwork's end, and right
// after every kind of change, the last winning.
describe( "Preview in 3D and the artwork's end", () => {
	const scened = ( shop: ReturnType< typeof state > ) => {
		const deck = {
			texture: { top: null, bottom: '' },
			art: null as unknown,
		};
		( shop.view as { scene?: unknown } ).scene = { deck };
		return deck;
	};

	it( 'waits for the move on its way, sent at once, and draws its answer, opening the 3D view once', async () => {
		const shop = state();
		const deck = scened( shop );
		sent.mockResolvedValue( answer( 200, art( '0,-3175,215900,0' ) ) );
		move( shop, 'up' );
		expect( sent ).not.toHaveBeenCalled();
		await preview( shop );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		expect( deck.art ).toEqual( {
			x: 0,
			y: -3175,
			width: 215900,
			height: 812800,
			turn: 0,
		} );
		expect( shop.graphicPreview ).toBe( true );
		expect( rise ).toHaveBeenCalledTimes( 1 );
		// Already open, it is not opened again; nothing waits, so nothing more is sent.
		shop.three.open = true;
		await preview( shop );
		expect( rise ).toHaveBeenCalledTimes( 1 );
		expect( sent ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'takes the last of fast changes: a move after a framing on its way wins', async () => {
		const shop = state();
		const deck = scened( shop );
		sent.mockResolvedValueOnce( answer( 200, art( '0,0,215900,0' ) ) );
		sent.mockResolvedValueOnce( answer( 200, art( '0,3175,215900,90' ) ) );
		void frame( shop, 'fit' );
		move( shop, 'down' );
		move( shop, 'right90' );
		await done( shop );
		expect( sent ).toHaveBeenCalledTimes( 2 );
		expect( deck.art ).toMatchObject( { y: 3175, turn: 90 } );
		expect( shop.graphicPreview ).toBe( false );
	} );

	it( 'Back to your artwork ends the preview and puts focus on Preview in 3D', async () => {
		const shop = state();
		scened( shop );
		document.body.innerHTML =
			'<section class="cbuild-graphic" id="cbuild-graphic"><button class="cbuild-graphic__preview">Preview in 3D</button></section>';
		shop.graphicPreview = true;
		await back( shop );
		expect( shop.graphicPreview ).toBe( false );
		const button = document.querySelector( '.cbuild-graphic__preview' );
		expect( button?.ownerDocument.activeElement ).toBe( button );
		document.body.innerHTML = '';
	} );

	it( 'draws nothing where no graphic is placed, or the view has no scene', async () => {
		const shop = state();
		const deck = scened( shop );
		shop.view.graphic!.art.shown = false;
		await done( shop );
		expect( deck.art ).toBeNull();
		( shop.view as { scene?: unknown } ).scene = undefined;
		shop.view.graphic!.art.shown = true;
		await expect( done( shop ) ).resolves.toBeUndefined();
	} );

	it( 'sends nothing again for a placement already sent, a framing, or one sent at once', async () => {
		const shop = state();
		scened( shop );
		sent.mockResolvedValue( answer( 200, art( '0,-3175,215900,0' ) ) );
		// Sent at the pause: the end waits for its answer and sends nothing more.
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		await done( shop );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		// A move, then a framing that drops it: the framing alone.
		move( shop, 'up' );
		await frame( shop, 'fit' );
		await done( shop );
		expect( sent ).toHaveBeenCalledTimes( 2 );
		// Sent at once by the end, not again at the pause.
		move( shop, 'up' );
		await done( shop );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 3 );
	} );

	it( 'leaves an editor gone, or a page without Preview in 3D, as it is', async () => {
		const shop = state();
		const deck = scened( shop );
		( shop.view as { graphic?: unknown } ).graphic = undefined;
		await done( shop );
		expect( deck.art ).toBeNull();
		document.body.innerHTML = '';
		await expect( back( shop ) ).resolves.toBeUndefined();
	} );

	// F2-22: each test has the editor's modules afresh (resetEditor()), so the move this one leaves waiting for the
	// shopper's pause is not the next one's to send.
	it( 'leaves a move waiting for the pause', () => {
		move( state(), 'up' );
		expect( sent ).not.toHaveBeenCalled();
	} );

	it( 'sends nothing at the end where nothing was moved, on a page just loaded', async () => {
		await done( state() );
		expect( sent ).not.toHaveBeenCalled();
	} );
} );
