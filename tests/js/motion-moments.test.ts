/**
 * The motion module (spec: Milestone 11, the motion; D-256, D-257, D-305): whether a moment moves, fades or changes at once, and cuts it short.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	STAGGER,
	cues,
	framesFor,
	side,
	type Layer,
} from '../../assets/src/builder/board-moments';
import { cut } from '../../assets/src/builder/cut';
import {
	FADE,
	TIMES,
	calm,
	cross,
	play,
} from '../../assets/src/builder/motion';
import {
	Played,
	animated,
	keysOf,
	reduced,
	settleMotion,
} from './support/motion';

settleMotion();

describe( 'the moments, from the spec’s table', () => {
	it( 'has each moment’s time', () => {
		expect( TIMES ).toEqual( {
			deck: 280,
			trucks: 240,
			wheels: 220,
			swapped: 200,
			removed: 180,
			grip: 300,
			turn: 400,
			total: 300,
			cart: 400,
			outline: 600,
		} );
		expect( FADE ).toBe( 150 );
		expect( STAGGER ).toEqual( { trucks: 60, wheels: 40 } );
	} );
} );

describe( 'calm', () => {
	it( 'fades under reduced motion or on subtle, and moves otherwise', () => {
		const root = document.createElement( 'div' );
		expect( calm( root ) ).toBe( false );
		expect( calm( null ) ).toBe( false );
		root.classList.add( 'cbuild--subtle' );
		expect( calm( root ), 'subtle' ).toBe( true );
		root.classList.remove( 'cbuild--subtle' );
		reduced( true );
		expect( calm( root ), 'reduced motion' ).toBe( true );
		expect( calm( null ) ).toBe( true );
	} );

	it( 'moves where the browser cannot say what the shopper asks', () => {
		vi.stubGlobal( 'matchMedia', undefined );
		expect( calm( document.createElement( 'div' ) ) ).toBe( false );
	} );
} );

describe( 'play', () => {
	it( 'moves an element by its frames, for the moment’s time, after its delay, and names it', () => {
		const played: Played[] = [];
		const element = animated( document.createElement( 'span' ), played );
		const frames = [
			{ opacity: 0, transform: 'translateY(-4%)' },
			{ opacity: 1, transform: 'none' },
		];
		// The builder's easing, as _tokens.scss sets it on the builder (the 1.15.0 audit's F-1).
		element.style.setProperty(
			'--cbuild-ease',
			'cubic-bezier(0.2, 0, 0, 1)'
		);
		document.body.append( element );
		const animation = play( element, 'trucks', frames, false, 60 );
		expect( played[ 0 ]!.frames ).toBe( frames );
		expect( played[ 0 ]!.options ).toEqual( {
			duration: 240,
			delay: 60,
			easing: 'cubic-bezier(0.2, 0, 0, 1)',
			fill: 'backwards',
		} );
		expect( animation?.id ).toBe( 'cbuild-trucks' );
	} );

	// The 1.15.0 audit's F-1: the curve is the public --cbuild-ease's, so a theme's sets the board's moves too.
	it( 'eases by the theme’s --cbuild-ease where it sets one, and evenly with none', () => {
		const played: Played[] = [];
		const theme = document.createElement( 'div' );
		const element = animated( document.createElement( 'span' ), played );
		theme.append( element );
		document.body.append( theme );
		theme.style.setProperty( '--cbuild-ease', 'ease-in-out' );
		play( element, 'trucks', [], false );
		expect( played[ 0 ]!.options.easing ).toBe( 'ease-in-out' );
		theme.style.removeProperty( '--cbuild-ease' );
		play( element, 'trucks', [], false );
		expect( played[ 1 ]!.options.easing, 'with none' ).toBe( 'linear' );
	} );

	it( 'fades in, or out, in 150 ms with no delay where it is calm, and an only-moving moment changes at once', () => {
		const played: Played[] = [];
		const element = animated( document.createElement( 'span' ), played );
		play(
			element,
			'turn',
			[ { transform: 'scaleX(0.1)' }, { transform: 'none' } ],
			true,
			60
		);
		expect( played[ 0 ]!.frames ).toEqual( [
			{ opacity: 0 },
			{ opacity: 1 },
		] );
		expect( played[ 0 ]!.options ).toEqual( {
			duration: FADE,
			delay: 0,
			easing: 'linear',
			fill: 'backwards',
		} );
		play( element, 'swapped', [], true, 0, 'out' );
		expect( played[ 1 ]!.frames ).toEqual( [
			{ opacity: 1 },
			{ opacity: 0 },
		] );
		expect(
			play( element, 'removed', [], true, 0, 'none' )
		).toBeUndefined();
		expect( played ).toHaveLength( 2 );
		expect(
			play(
				element,
				'removed',
				[ { transform: 'none' } ],
				false,
				0,
				'none'
			)
		).toBeDefined();
	} );

	it( 'changes at once where the browser animates nothing', () => {
		const element = document.createElement( 'span' );
		Object.defineProperty( element, 'animate', { value: undefined } );
		expect( play( element, 'deck', [], false ) ).toBeUndefined();
	} );

	it( 'plays on a pseudo-element where one is named, and on the element itself otherwise', () => {
		const played: Played[] = [];
		const element = animated( document.createElement( 'span' ), played );
		play( element, 'outline', [], false, 0, 'none', '::after' );
		play( element, 'outline', [], true, 0, 'out', '::after' );
		play( element, 'deck', [], false );
		expect(
			played.map( ( { options } ) => options.pseudoElement )
		).toEqual( [ '::after', '::after', undefined ] );
		expect( 'pseudoElement' in played[ 2 ]!.options ).toBe( false );
	} );
} );

describe( 'cut', () => {
	it( 'finishes every running moment, once, and skips the view transition', async () => {
		const played: Played[] = [];
		const element = animated( document.createElement( 'span' ), played );
		play( element, 'deck', [], false );
		play( element, 'grip', [], false );
		const skip = vi.fn();
		Object.defineProperty( document, 'startViewTransition', {
			value: ( update: () => void ) => {
				update();
				return {
					finished: new Promise( () => undefined ),
					skipTransition: skip,
				};
			},
			configurable: true,
		} );
		cross( () => undefined, true, false );
		cut();
		expect(
			played.map(
				( { animation } ) => animation.finish.mock.calls.length
			)
		).toEqual( [ 1, 1 ] );
		expect( skip ).toHaveBeenCalledTimes( 1 );
		cut();
		expect( played[ 0 ]!.animation.finish ).toHaveBeenCalledTimes( 1 );
		expect( skip ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'leaves a moment that has finished alone', async () => {
		const played: Played[] = [];
		const element = animated( document.createElement( 'span' ), played );
		play( element, 'deck', [], false );
		played[ 0 ]!.animation.finish();
		await played[ 0 ]!.animation.finished;
		await Promise.resolve();
		cut();
		expect( played[ 0 ]!.animation.finish ).toHaveBeenCalledTimes( 1 );
	} );
} );

describe( 'cues', () => {
	const deck = { key: 'deck-1', src: 'deck.png' };
	const trucks = [
		{ key: 'trucks-1', src: 't.png' },
		{ key: 'trucks-2', src: 't.png' },
	];
	const wheels = [ 1, 2, 3, 4 ].map( ( n ) => ( {
		key: `wheels-${ n }`,
		src: 'w.png',
	} ) );
	const odd = { key: 'de-1ck', src: 'a.png' };
	const grip = { key: 'grip-1', src: 'g.png' };
	const grip12 = { key: 'grip-12', src: 'g.png' };
	const other = { key: 'deck-1', src: 'other.png' };
	const hardware = { key: 'hardware-1', src: 'h.png' };

	it( 'names a layer’s slot by its key with the number at its end alone taken off', () => {
		expect( cues( [], [ odd ] ) ).toEqual( [
			{ moment: 'swapped', index: 0, delay: 0, layer: odd },
		] );
	} );

	it( 'settles a deck picked onto an empty stage', () => {
		expect( cues( [], [ deck ] ) ).toEqual( [
			{ moment: 'deck', index: 0, delay: 0, layer: deck },
		] );
	} );

	it( 'slides each truck in 60 ms after the one before, and each wheel 40 ms', () => {
		expect( cues( [ deck ], [ deck, ...trucks ] ) ).toEqual( [
			{ moment: 'trucks', index: 1, delay: 0, layer: trucks[ 0 ] },
			{ moment: 'trucks', index: 2, delay: 60, layer: trucks[ 1 ] },
		] );
		expect(
			cues( [ deck, ...trucks ], [ deck, ...trucks, ...wheels ] ).map(
				( cue ) => cue.delay
			)
		).toEqual( [ 0, 40, 80, 120 ] );
	} );

	it( 'lays the grip on the top, and swaps a part whose picture changed', () => {
		expect( cues( [ deck ], [ deck, grip ] ) ).toEqual( [
			{ moment: 'grip', index: 1, delay: 0, layer: grip },
		] );
		// A layer's number of two digits names its slot as one does (#176).
		expect( cues( [ deck ], [ deck, grip12 ] ) ).toEqual( [
			{ moment: 'grip', index: 1, delay: 0, layer: grip12 },
		] );
		expect( cues( [ deck, ...trucks ], [ other, ...trucks ] ) ).toEqual( [
			{ moment: 'swapped', index: 0, delay: 0, layer: other },
		] );
	} );

	it( 'settles a part of a slot with no moment of its own as a swap, and leaves an unchanged board still', () => {
		expect( cues( [ deck ], [ deck, hardware ] ) ).toEqual( [
			{ moment: 'swapped', index: 1, delay: 0, layer: hardware },
		] );
		expect( cues( [ deck, ...trucks ], [ deck, ...trucks ] ) ).toEqual(
			[]
		);
		expect(
			cues( [ deck, ...trucks ], [ deck ] ),
			'a part removed is closed over by the photos'
		).toEqual( [] );
	} );
} );

describe( 'frames', () => {
	const cue = (
		moment: 'deck' | 'trucks' | 'wheels' | 'grip' | 'swapped',
		layer: Layer
	) => ( { moment, index: 0, delay: 0, layer } );

	it( 'moves transform and opacity alone, ending where the part is drawn', () => {
		for ( const moment of [
			'deck',
			'trucks',
			'wheels',
			'swapped',
		] as const ) {
			const shown = framesFor( cue( moment, { key: 'x-1' } ) );
			expect( keysOf( shown ) ).toEqual( [ 'opacity', 'transform' ] );
			expect( shown[ 0 ]!.opacity ).toBe( 0 );
			expect( shown.at( -1 ) ).toEqual( {
				opacity: 1,
				transform: 'none',
			} );
		}
		expect( framesFor( cue( 'grip', { key: 'grip-1' } ) ) ).toEqual( [
			{ transform: 'scaleY(0)' },
			{ transform: 'none' },
		] );
	} );

	it( 'settles the deck from just above, the trucks onto their holes, and a swap where the old part was', () => {
		expect(
			framesFor( cue( 'deck', { key: 'deck-1' } ) )[ 0 ]!.transform
		).toBe( 'translateY(-4%) scale(1.03)' );
		expect(
			framesFor( cue( 'trucks', { key: 'trucks-1' } ) )[ 0 ]!.transform
		).toBe( 'translateY(-40%)' );
		expect(
			framesFor( cue( 'swapped', { key: 'deck-1' } ) )[ 0 ]!.transform
		).toBe( 'translateY(-8%)' );
	} );

	it( 'slides each wheel in from its own side, turning a quarter', () => {
		const left = {
			key: 'wheels-1',
			style: '--cbuild-layer-x:4.5%;--cbuild-layer-y:10%',
		};
		const right = {
			key: 'wheels-2',
			style: '--cbuild-layer-y:10%;--cbuild-layer-x:80%',
		};
		expect( framesFor( cue( 'wheels', left ) )[ 0 ]!.transform ).toBe(
			'translateX(-60%) rotate(-90deg)'
		);
		expect( framesFor( cue( 'wheels', right ) )[ 0 ]!.transform ).toBe(
			'translateX(60%) rotate(-90deg)'
		);
	} );

	it( 'reads a layer’s side from its place across the board', () => {
		expect( side( { key: 'a', style: '--cbuild-layer-x:50%' } ) ).toBe( 1 );
		expect( side( { key: 'a', style: '--cbuild-layer-x:49.99%' } ) ).toBe(
			-1
		);
		expect( side( { key: 'a', style: '--cbuild-layer-x:-5%' } ) ).toBe(
			-1
		);
		expect( side( { key: 'a' } ) ).toBe( -1 );
	} );
} );
