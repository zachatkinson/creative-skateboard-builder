/**
 * The builder's store (D-148), private and locked.
 * What a press foretells (F20, D-355, D-356), of a pick: what its answer will show made at the pick, and the
 * lit Next asked ahead once a pick's answer is shown.
 */
import { describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import {
	START,
	NEXT,
	actions,
	answer,
	fetched,
	route,
	settle,
	state,
} from './support/store';
import { builder } from './support/foretell';
import { WAIT } from '../../assets/src/builder/navigate';

// Cowork's review of 1.1.0, F20 (#118; D-355, D-356): on a real host the route answers past the 500 ms CLS leaves out
// after a press, so what the store knows a press brings is made at the press, and the step's lit Next is asked ahead.
describe( 'what a press foretells', () => {
	it( 'makes at a pick what its answer will show: no ready builds, no deck line, a line kept for each price, none recommended', () => {
		const { root, radio } = builder();
		state.view = {
			...START,
			presets: { shown: true },
			bar: { next: { ready: false, missing: '' }, started: false },
			step: {
				slot: 'deck',
				hasLead: true,
				compact: true,
				options: [
					{ value: '11', hasDelta: false, recommended: true },
					{ value: '12', hasDelta: false, recommended: false },
					null,
				],
			},
		};
		route.reply = () => new Promise< Response >( () => undefined );
		actions.pick( { target: radio } as unknown as Event );
		const step = state.view.step as {
			hasLead: boolean;
			options: ( { hasDelta: boolean; recommended: boolean } | null )[];
		};
		expect(
			( state.view as { presets: { shown: boolean } } ).presets.shown
		).toBe( false );
		expect( step.hasLead ).toBe( false );
		// No card has swaps, and as a deck is never swapped none keeps a line for them (#228, D-2213); a deck's
		// compact card keeps no room for its change either (D-2616).
		expect( step.options ).toEqual( [
			{
				value: '11',
				hasDelta: true,
				recommended: false,
				checked: false,
				hasSwaps: false,
				swapsHeld: false,
				hasUpload: false,
				uploadHeld: false,
				deltaHeld: false,
			},
			{
				value: '12',
				hasDelta: true,
				recommended: false,
				checked: true,
				hasSwaps: false,
				swapsHeld: false,
				hasUpload: false,
				uploadHeld: false,
				deltaHeld: false,
			},
			null,
		] );
		expect( root.hasAttribute( 'data-picked' ) ).toBe( true );
		// The build has a part: the bar keeps the estimate's line for the answer (F24; D-374).
		expect(
			( state.view as { bar: { started: boolean } } ).bar.started
		).toBe( true );
	} );

	it( 'keeps a later step’s line, and at No risers no prices and the recommendation, and asks nothing of a view with no ready builds', () => {
		const { radio } = builder();
		state.view = {
			...START,
			step: {
				slot: 'risers',
				hasLead: true,
				options: [
					{ value: '40', hasDelta: true, recommended: true },
					{ value: '39', hasDelta: true, recommended: false },
				],
			},
		};
		route.reply = () => new Promise< Response >( () => undefined );
		const risers = structuredClone( state.view );
		radio.value = '40';
		actions.pick( { target: radio } as unknown as Event );
		expect(
			( state.view.step as { hasLead: boolean } ).hasLead,
			'the lead is the deck step’s alone'
		).toBe( true );
		state.view = risers;
		radio.value = '0';
		expect( () =>
			actions.pick( { target: radio } as unknown as Event )
		).not.toThrow();
		const step = state.view.step as {
			hasLead: boolean;
			options: { hasDelta: boolean; recommended: boolean }[];
		};
		expect( step.hasLead ).toBe( true );
		expect(
			step.options.map( ( option ) => [
				option.hasDelta,
				option.recommended,
			] )
		).toEqual( [
			[ false, true ],
			[ false, false ],
		] );

		state.view = {
			...START,
			step: { slot: 'deck', hasLead: true },
		};
		actions.pick( { target: radio } as unknown as Event );
		expect(
			( state.view.step as { hasLead: boolean } ).hasLead,
			'No risers is no deck'
		).toBe( true );
	} );

	const READY = {
		...NEXT,
		url: window.location.origin + '/?picked',
		step: { slot: 'deck' },
		bar: {
			next: {
				ready: true,
				onStep: true,
				name: 'cbuild[step]',
				value: 'trucks',
			},
		},
	};

	// #228 (D-2213): an answer past the 500 ms CLS leaves out after the press moved the cards under the picked one by its
	// swaps' line, and the page under the builder where it moved on to the next step.
	it( 'keeps the picked card’s swaps line, and the step’s height where a pick’s answer moves on, until the next press', async () => {
		const { root, sheet, radio } = builder();
		sheet.getBoundingClientRect = () => ( { height: 300 } ) as DOMRect;
		const cards = ( swaps: boolean ) => ( {
			...START,
			step: {
				slot: 'wheels',
				options: [
					{ value: '11', hasSwaps: swaps },
					{ value: '12', hasSwaps: false },
				],
			},
		} );
		const options = () =>
			(
				state.view.step as {
					options: { hasSwaps?: boolean; swapsHeld?: boolean }[];
				}
			 ).options.map( ( { hasSwaps, swapsHeld } ) => [
				hasSwaps,
				swapsHeld,
			] );
		state.view = cards( true );
		radio.checked = true;
		route.reply = () => answer( cards( false ) );
		actions.pick( { target: radio } as unknown as Event );
		expect( options(), 'at the press' ).toEqual( [
			[ false, false ],
			[ false, true ],
		] );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( options(), 'its answer, with no swaps' ).toEqual( [
			[ false, undefined ],
			[ false, true ],
		] );
		expect( sheet.style.minBlockSize, 'the same step' ).toBe( '' );
		// Not at the pointer's press: the page would move under it, and its click land elsewhere (#228, D-2213).
		root.dispatchEvent( new Event( 'pointerdown' ) );
		expect( options(), 'a pointer pressed' ).toEqual( [
			[ false, undefined ],
			[ false, true ],
		] );
		root.dispatchEvent( new MouseEvent( 'click' ) );
		expect( options(), 'the next press' ).toEqual( [
			[ false, undefined ],
			[ false, false ],
		] );

		route.reply = () => answer( NEXT );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.view ).toEqual( NEXT );
		expect( sheet.style.minBlockSize ).toBe( '300px' );
		root.dispatchEvent( new KeyboardEvent( 'keydown' ) );
		expect( sheet.style.minBlockSize ).toBe( '' );

		// A move that is no pick's keeps no height.
		state.view = cards( false );
		route.reply = () => answer( NEXT );
		actions.submit(
			new SubmitEvent( 'submit', { cancelable: true } ) as never
		);
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.view, 'Next’s answer shown' ).toEqual( NEXT );
		expect( sheet.style.minBlockSize ).toBe( '' );
	} );

	it( 'asks ahead for the lit Next once a pick’s answer is shown, and shows its answer at the press of Next', async () => {
		const { radio, next } = builder();
		radio.checked = true;
		route.reply = () => answer( READY );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.view ).toEqual( READY );
		expect( fetched ).toHaveLength( 1 );
		vi.advanceTimersToNextFrame();
		expect( fetched, 'Next asked ahead' ).toHaveLength( 2 );
		expect( fetched[ 1 ]!.searchParams.get( 'cbuild[step]' ) ).toBe(
			'trucks'
		);
		expect( fetched[ 1 ]!.searchParams.get( 'cbuild[deck]' ) ).toBe( '12' );
		route.reply = () => answer( NEXT );
		await settle();
		expect( state.view, 'nothing shown for it' ).toEqual( READY );

		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		await settle();
		expect( fetched, 'nothing asked again' ).toHaveLength( 2 );
		expect( state.view.url ).toBe( READY.url );
	} );

	// #228 (D-2213): Next's answer asked ahead was shown with the pick's mark still on it, so the step kept the pick's
	// step's height; the next press gave it back, the page shrank under the pointer, and the press missed its card.
	it( 'keeps no step height for Next’s answer asked ahead once a pick’s answer is shown', async () => {
		const { sheet, radio, next } = builder();
		sheet.getBoundingClientRect = () => ( { height: 300 } ) as DOMRect;
		radio.checked = true;
		route.reply = () => answer( READY );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.view ).toEqual( READY );
		route.reply = () => answer( NEXT );
		vi.advanceTimersToNextFrame();
		await settle();
		expect( fetched, 'Next asked ahead' ).toHaveLength( 2 );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		await settle();
		expect( fetched, 'nothing asked again' ).toHaveLength( 2 );
		expect( state.view, 'Next’s answer shown' ).toEqual( NEXT );
		expect( sheet.style.minBlockSize ).toBe( '' );
	} );

	it( 'keeps no step height for Next pressed while a pick still waits for its answer', async () => {
		const { sheet, radio, next } = builder();
		sheet.getBoundingClientRect = () => ( { height: 300 } ) as DOMRect;
		radio.checked = true;
		route.reply = () => answer( NEXT );
		actions.pick( { target: radio } as unknown as Event );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.view, 'Next’s answer shown' ).toEqual( NEXT );
		expect( sheet.style.minBlockSize ).toBe( '' );
	} );

	it( 'asks nothing ahead for a Next not lit, not the step’s, on the change panel, with no form or no such button, or after a search', async () => {
		const cases: Array< [ string, () => void ] > = [
			[ 'not lit', () => ( READY_OF().bar.next.ready = false ) ],
			[ 'the review’s', () => ( READY_OF().bar.next.onStep = false ) ],
			[ 'the change panel', () => ( READY_OF().isChanges = true ) ],
			[
				'another button',
				() => ( READY_OF().bar.next.value = 'wheels' ),
			],
			[
				'another name',
				() => ( READY_OF().bar.next.name = 'cbuild[x]' ),
			],
			[
				'no bar',
				() => ( ( READY_OF() as { bar?: unknown } ).bar = undefined ),
			],
			[
				'no form',
				() =>
					document
						.querySelector( 'form' )!
						.classList.remove( 'cbuild-step' ),
			],
			[
				'no bar button',
				() =>
					document
						.querySelector( '.cbuild-bar__next' )!
						.classList.remove( 'cbuild-bar__next' ),
			],
		];
		let shown = structuredClone( READY ) as typeof READY & {
			isChanges: boolean;
		};
		function READY_OF(): typeof shown {
			return shown;
		}
		for ( const [ what, make ] of cases ) {
			const { radio } = builder();
			fetched.length = 0;
			shown = structuredClone( READY ) as typeof shown;
			make();
			route.reply = () => answer( shown );
			actions.pick( { target: radio } as unknown as Event );
			vi.advanceTimersByTime( WAIT );
			await settle();
			vi.advanceTimersToNextFrame();
			expect( [ what, fetched.length ] ).toEqual( [ what, 1 ] );
		}

		const { sheet } = builder();
		fetched.length = 0;
		route.reply = () => answer( READY );
		const box = document.createElement( 'input' );
		box.type = 'search';
		box.name = 'cbuild[_q]';
		sheet.append( box );
		actions.narrow( { target: box } as unknown as Event );
		await settle();
		vi.advanceTimersToNextFrame();
		expect( fetched, 'a search asks nothing ahead' ).toHaveLength( 1 );
	} );

	it( 'asks ahead again after a link, Back or a form sent, once a search went before', async () => {
		for ( const move of [ 'follow', 'back', 'submit' ] as const ) {
			const { sheet } = builder();
			fetched.length = 0;
			route.reply = () => answer( READY );
			const box = document.createElement( 'input' );
			box.type = 'search';
			box.name = 'cbuild[_q]';
			sheet.append( box );
			actions.narrow( { target: box } as unknown as Event );
			await settle();
			vi.advanceTimersToNextFrame();
			expect( fetched ).toHaveLength( 1 );
			if ( 'follow' === move ) {
				const link = document.createElement( 'a' );
				link.href =
					window.location.origin + '/?page_id=25&cbuild%5Bdeck%5D=12';
				document.querySelector( '.cbuild' )!.append( link );
				setElement( link );
				actions.follow(
					new MouseEvent( 'click', { cancelable: true, button: 0 } )
				);
			} else if ( 'back' === move ) {
				actions.back();
			} else {
				actions.submit(
					new SubmitEvent( 'submit', { cancelable: true } )
				);
			}
			await settle();
			vi.advanceTimersToNextFrame();
			expect( [ move, fetched.length ] ).toEqual( [ move, 3 ] );
		}
	} );
} );
