/**
 * The motion module (spec: Milestone 11, the motion; D-256, D-257, D-305): the board's moments: what is built, outlined and removed.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { build, outline } from '../../assets/src/builder/board-moments';
import { close, measured } from '../../assets/src/builder/boxes';
import { cut } from '../../assets/src/builder/cut';
import { FADE } from '../../assets/src/builder/motion';
import { Played, animated, keysOf, settleMotion } from './support/motion';

settleMotion();

describe( 'build', () => {
	it( 'plays each cue on the layer drawn in its place, past the template', () => {
		const played: Played[] = [];
		const board = document.createElement( 'div' );
		board.innerHTML =
			'<template></template><picture></picture><picture></picture><picture></picture>';
		const deck: Played[] = [];
		[ ...board.querySelectorAll( 'picture' ) ].forEach( ( layer, at ) =>
			animated( layer, 0 === at ? deck : played )
		);
		const after = [
			{ key: 'deck-1' },
			{ key: 'trucks-1' },
			{ key: 'trucks-2' },
		];
		build( board, [ { key: 'deck-1' } ], after, false );
		expect( played.map( ( { animation } ) => animation.id ) ).toEqual( [
			'cbuild-trucks',
			'cbuild-trucks',
		] );
		expect( played.map( ( { options } ) => options.delay ) ).toEqual( [
			0, 60,
		] );
		expect( deck, 'the deck drawn first, unchanged' ).toEqual( [] );
	} );

	it( 'fades them where it is calm, and passes over a layer that is not drawn or a board that is none', () => {
		const played: Played[] = [];
		const board = document.createElement( 'div' );
		board.innerHTML = '<picture></picture>';
		animated( board.querySelector( 'picture' )!, played );
		build( board, [], [ { key: 'deck-1' }, { key: 'trucks-1' } ], true );
		expect( played ).toHaveLength( 1 );
		expect( played[ 0 ]!.frames ).toEqual( [
			{ opacity: 0 },
			{ opacity: 1 },
		] );
		expect( () =>
			build( null, [], [ { key: 'deck-1' } ], false )
		).not.toThrow();
	} );
} );

describe( 'outline', () => {
	/**
	 * A board of drawn layers past its template, each noting what it plays.
	 *
	 * @param many   How many layers.
	 * @param played Where each call is noted.
	 */
	const drawnBoard = ( many: number, played: Played[] ) => {
		const board = document.createElement( 'div' );
		board.innerHTML =
			'<template></template>' + '<picture></picture>'.repeat( many );
		const layers = [ ...board.querySelectorAll( 'picture' ) ].map(
			( layer ) => animated( layer, played )
		);
		return { board, layers };
	};

	afterEach( () => {
		vi.useRealTimers();
	} );

	it( 'outlines each part new to the board or swapped for 600 ms, on its layer’s ::after, by transform and opacity alone', () => {
		const played: Played[] = [];
		const { board, layers } = drawnBoard( 4, played );
		// The builder's easing, as _tokens.scss sets it on the builder (the 1.15.0 audit's F-1).
		board.style.setProperty(
			'--cbuild-ease',
			'cubic-bezier(0.2, 0, 0, 1)'
		);
		document.body.append( board );
		outline(
			board,
			[
				{ key: 'deck-1', src: 'deck.png' },
				{ key: 'wheels-1', src: 'a.png' },
			],
			[
				{ key: 'deck-1', src: 'deck.png' },
				{ key: 'wheels-1', src: 'b.png' },
				{ key: 'trucks-1' },
				{ key: 'trucks-2' },
			],
			false
		);
		expect( played ).toHaveLength( 3 );
		expect( played.map( ( { animation } ) => animation.id ) ).toEqual( [
			'cbuild-outline',
			'cbuild-outline',
			'cbuild-outline',
		] );
		for ( const { frames, options } of played ) {
			expect( options ).toEqual( {
				duration: 600,
				delay: 0,
				easing: 'cubic-bezier(0.2, 0, 0, 1)',
				fill: 'backwards',
				pseudoElement: '::after',
			} );
			expect(
				keysOf( frames ).filter( ( key ) => 'offset' !== key )
			).toEqual( [ 'opacity', 'transform' ] );
			// Drawn in from just inside the part's box, so it never reaches past it, held, and gone at the end.
			expect( frames[ 0 ] ).toEqual( {
				opacity: 0,
				transform: 'scale(0.94)',
			} );
			expect( frames.map( ( frame ) => frame.opacity ) ).toEqual( [
				0, 1, 1, 0,
			] );
			expect( frames.map( ( frame ) => frame.offset ) ).toEqual( [
				undefined,
				0.25,
				0.7,
				undefined,
			] );
			expect( frames.map( ( frame ) => frame.transform ) ).toEqual( [
				'scale(0.94)',
				'none',
				'none',
				'none',
			] );
		}
		expect(
			layers.map( ( layer ) => layer.hasAttribute( 'data-outlined' ) )
		).toEqual( [ false, false, false, false ] );
	} );

	it( 'where it is calm, shows the outline at once, then fades it out in 150 ms with no movement, 600 ms in all', () => {
		vi.useFakeTimers();
		const played: Played[] = [];
		const { board, layers } = drawnBoard( 2, played );
		outline(
			board,
			[ { key: 'deck-1' } ],
			[ { key: 'deck-1' }, { key: 'trucks-1' } ],
			true
		);
		expect( played, 'nothing moves' ).toEqual( [] );
		expect( layers[ 1 ]!.getAttribute( 'data-outlined' ) ).toBe( '' );
		expect( layers[ 0 ]!.hasAttribute( 'data-outlined' ) ).toBe( false );
		vi.advanceTimersByTime( 449 );
		expect( layers[ 1 ]!.hasAttribute( 'data-outlined' ) ).toBe( true );
		expect( played ).toEqual( [] );
		vi.advanceTimersByTime( 1 );
		expect( layers[ 1 ]!.hasAttribute( 'data-outlined' ) ).toBe( false );
		expect( played ).toHaveLength( 1 );
		expect( played[ 0 ]!.frames ).toEqual( [
			{ opacity: 1 },
			{ opacity: 0 },
		] );
		expect( played[ 0 ]!.options ).toEqual( {
			duration: FADE,
			delay: 0,
			easing: 'linear',
			fill: 'backwards',
			pseudoElement: '::after',
		} );
		expect( played[ 0 ]!.animation.id ).toBe( 'cbuild-outline' );
	} );

	it( 'where it is calm, a second pick before the fade holds the outline 600 ms from then, and fades it once', () => {
		vi.useFakeTimers();
		const played: Played[] = [];
		const { board, layers } = drawnBoard( 1, played );
		outline( board, [], [ { key: 'deck-1', src: 'a.png' } ], true );
		vi.advanceTimersByTime( 300 );
		outline(
			board,
			[ { key: 'deck-1', src: 'a.png' } ],
			[ { key: 'deck-1', src: 'b.png' } ],
			true
		);
		vi.advanceTimersByTime( 300 );
		expect( layers[ 0 ]!.hasAttribute( 'data-outlined' ) ).toBe( true );
		expect( played ).toEqual( [] );
		vi.advanceTimersByTime( 150 );
		expect( layers[ 0 ]!.hasAttribute( 'data-outlined' ) ).toBe( false );
		vi.advanceTimersByTime( 1000 );
		expect( played ).toHaveLength( 1 );
	} );

	it( 'is cut short with every moment: the calm outline goes at once, and fades nothing after', () => {
		vi.useFakeTimers();
		const played: Played[] = [];
		const { board, layers } = drawnBoard( 1, played );
		outline( board, [], [ { key: 'deck-1' } ], true );
		cut();
		expect( layers[ 0 ]!.hasAttribute( 'data-outlined' ) ).toBe( false );
		vi.advanceTimersByTime( 1000 );
		expect( played ).toEqual( [] );
		outline( board, [], [ { key: 'deck-1' } ], false );
		cut();
		expect( played[ 0 ]!.animation.finish ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'outlines nothing on an unchanged board, a layer not drawn, a board that is none, or where the browser animates nothing', () => {
		vi.useFakeTimers();
		const played: Played[] = [];
		const { board, layers } = drawnBoard( 1, played );
		outline(
			board,
			[ { key: 'deck-1', src: 'a.png' } ],
			[ { key: 'deck-1', src: 'a.png' } ],
			false
		);
		outline(
			board,
			[ { key: 'deck-1' } ],
			[ { key: 'deck-1' }, { key: 'trucks-1' } ],
			false
		);
		outline(
			board,
			[ { key: 'deck-1' } ],
			[ { key: 'deck-1' }, { key: 'trucks-1' } ],
			true
		);
		expect( played ).toEqual( [] );
		expect( layers[ 0 ]!.hasAttribute( 'data-outlined' ) ).toBe( false );
		expect( () =>
			outline( null, [], [ { key: 'deck-1' } ], true )
		).not.toThrow();
		const still = document.createElement( 'div' );
		still.innerHTML = '<picture></picture>';
		Object.defineProperty( still.firstElementChild!, 'animate', {
			value: undefined,
		} );
		outline( still, [], [ { key: 'deck-1' } ], true );
		outline( still, [], [ { key: 'deck-1' } ], false );
		expect( still.firstElementChild!.hasAttribute( 'data-outlined' ) ).toBe(
			false
		);
	} );
} );

describe( 'a part removed', () => {
	function placed( element: Element, left: number, top: number ): void {
		element.getBoundingClientRect = () => ( { left, top } ) as DOMRect;
	}

	it( 'slides each photo still shown from where it was, and leaves one that did not move or left', () => {
		const played: Played[] = [];
		const item = () =>
			animated(
				document.body.appendChild( document.createElement( 'li' ) ),
				played
			);
		const [ moved, still, gone ] = [ item(), item(), item() ];
		placed( moved, 100, 50 );
		placed( still, 10, 10 );
		placed( gone, 20, 20 );
		const was = measured( [ moved, still, gone ] );
		placed( moved, 40, 50.5 );
		placed( still, 10.5, 9.5 );
		gone.remove();
		// Off the page, an element measures as at the page's corner, wherever it was.
		placed( gone, 0, 0 );
		close( was, false );
		expect( played ).toHaveLength( 1 );
		expect( played[ 0 ]!.frames ).toEqual( [
			{ transform: 'translate(60px, -0.5px)' },
			{ transform: 'none' },
		] );
		expect( played[ 0 ]!.options.duration ).toBe( 180 );
		placed( moved, 100, 49 );
		close( was, false );
		expect( played[ 1 ]!.frames[ 0 ] ).toEqual( {
			transform: 'translate(0px, 1px)',
		} );
		placed( moved, 99, 50 );
		close( was, false );
		expect( played[ 2 ]!.frames[ 0 ] ).toEqual( {
			transform: 'translate(1px, 0px)',
		} );
	} );

	it( 'puts the photos in their places at once where it is calm', () => {
		const played: Played[] = [];
		const item = animated(
			document.body.appendChild( document.createElement( 'li' ) ),
			played
		);
		placed( item, 100, 0 );
		const was = measured( [ item ] );
		placed( item, 0, 0 );
		close( was, true );
		expect( played ).toEqual( [] );
	} );
} );
