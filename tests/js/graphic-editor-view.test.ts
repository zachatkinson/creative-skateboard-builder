/**
 * The editor's chunk (spec: The editor (A2)): the picture and the 3D view take each placement the server answers (D-2162).
 */
import { navigator } from './support/nav-mock';
import { describe, expect, it, vi } from 'vitest';
import {
	PAUSE,
	frame,
	move,
	pictured,
	remove,
} from '../../assets/src/builder/graphic/index';
import type { Move } from '../../assets/src/builder/navigate';
import {
	Shown,
	answer,
	art,
	layer,
	resetEditor,
	sent,
	state,
} from './support/graphic-editor';

vi.mock( '../../assets/src/builder/nav', async () => {
	const { navigator } = await import( './support/nav-mock' );
	return { nav: () => navigator };
} );

resetEditor();

describe( 'the picture and the 3D view (D-2162)', () => {
	it( 'take each placement the server answers at once, and forget the answer asked ahead', async () => {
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
