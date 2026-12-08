/**
 * The room a pick's answer may need, kept from the press until the shopper's next press (#228, D-2213): the picked
 * card's line for its smart swaps, and the step's height where the answer moves the builder on to another step.
 */
import { afterEach, describe, expect, expectTypeOf, it } from 'vitest';
import {
	carry,
	keep,
	reserve,
	roomGone,
} from '../../assets/src/builder/held-room';
import { rooted } from '../../assets/src/builder/root';
import type { Shown } from '../../assets/src/builder/shape';

interface Card {
	value: string;
	hasSwaps?: boolean;
	swapsHeld?: boolean;
}

/**
 * A view of a step with these cards.
 *
 * @param slot  The step's slot.
 * @param cards The cards.
 */
const viewOf = ( slot: string, cards: Card[] ): Shown =>
	( { step: { slot, options: cards } } ) as unknown as Shown;

const cardsOf = ( view: Shown ): Card[] =>
	( view.step as unknown as { options: Card[] } ).options;

afterEach( () => {
	rooted( null );
	document.body.innerHTML = '';
} );

describe( 'the room a pick’s answer may need (#228)', () => {
	it( 'keeps a line on the card picked at the press, and takes the swaps off every other card then', () => {
		const view = viewOf( 'wheels', [
			{ value: '7', hasSwaps: true },
			{ value: '8', hasSwaps: false },
			{ value: '9' },
		] );
		reserve( view, '8' );
		expect( cardsOf( view ) ).toEqual( [
			{ value: '7', hasSwaps: false, swapsHeld: false },
			{ value: '8', hasSwaps: false, swapsHeld: true },
			{ value: '9', hasSwaps: false, swapsHeld: false },
		] );
	} );

	it( 'keeps no line where the slot is left empty, as No risers leaves it', () => {
		const view = viewOf( 'risers', [ { value: '3', hasSwaps: true } ] );
		reserve( view, '0' );
		expect( cardsOf( view ) ).toEqual( [
			{ value: '3', hasSwaps: false, swapsHeld: false },
		] );
	} );

	it( 'keeps no line on the deck step, as a deck is never swapped (#135)', () => {
		const view = viewOf( 'deck', [ { value: '8', hasSwaps: true } ] );
		reserve( view, '8' );
		expect( cardsOf( view ) ).toEqual( [
			{ value: '8', hasSwaps: false, swapsHeld: false },
		] );
	} );

	// The 1.9.0 audit's JS-3 (D-2261): the room's fields are the state route's, typed by its schema, not cast.
	it( 'reads the cards as the state types them', () => {
		type Option = Shown[ 'step' ][ 'options' ][ number ];
		expectTypeOf< Option[ 'swapsHeld' ] >().toEqualTypeOf<
			boolean | undefined
		>();
		// The server sends both on every card (COH-C-1, D-2350); the store alone sets swapsHeld.
		expectTypeOf< Option[ 'hasSwaps' ] >().toEqualTypeOf< boolean >();
		expectTypeOf< Option[ 'value' ] >().toEqualTypeOf< string >();
		// And the room writes them on the view's own cards, as the state has them.
		const view = viewOf( 'deck', [ { value: '8', hasSwaps: true } ] );
		reserve( view, '8' );
		const [ held ] = view.step.options as Option[];
		expect( [ held?.value, held?.hasSwaps, held?.swapsHeld ] ).toEqual( [
			'8',
			false,
			false,
		] );
	} );

	it( 'leaves a view with no cards as it is', () => {
		// The review's step lists none, as the state route gives it (StepView::none(); JS-3, D-2261).
		const view = {
			step: { slot: 'review', options: [] },
		} as unknown as Shown;
		reserve( view, '8' );
		keep( view, view, true );
		roomGone( view );
		expect( view ).toEqual( { step: { slot: 'review', options: [] } } );
	} );

	it( 'keeps the line through an answer that brings no swaps, and lets the answer’s swaps fill it', () => {
		const before = viewOf( 'wheels', [
			{ value: '7', swapsHeld: false },
			{ value: '8', swapsHeld: true },
		] );
		const none = viewOf( 'wheels', [
			{ value: '7', hasSwaps: false },
			{ value: '8', hasSwaps: false },
		] );
		carry( before, none );
		expect( cardsOf( none ) ).toEqual( [
			{ value: '7', hasSwaps: false },
			{ value: '8', hasSwaps: false, swapsHeld: true },
		] );
		const some = viewOf( 'wheels', [ { value: '8', hasSwaps: true } ] );
		carry( before, some );
		expect( cardsOf( some ) ).toEqual( [ { value: '8', hasSwaps: true } ] );
	} );

	it( 'keeps no line on another step’s cards', () => {
		const before = viewOf( 'risers', [ { value: '8', swapsHeld: true } ] );
		const after = viewOf( 'hardware', [ { value: '8', hasSwaps: false } ] );
		carry( before, after );
		expect( cardsOf( after ) ).toEqual( [
			{ value: '8', hasSwaps: false },
		] );
	} );

	it( 'gives the line back at the next press', () => {
		const view = viewOf( 'wheels', [
			{ value: '7' },
			{ value: '8', swapsHeld: true },
		] );
		roomGone( view );
		expect( cardsOf( view ) ).toEqual( [
			{ value: '7' },
			{ value: '8', swapsHeld: false },
		] );
	} );

	it( 'keeps the step at least as tall as it was where a pick’s answer moves on, until the next press', () => {
		document.body.innerHTML =
			'<div class="cbuild"><form class="cbuild-step"></form></div>';
		rooted( document.querySelector< HTMLElement >( '.cbuild' ) );
		const step = document.querySelector< HTMLElement >( '.cbuild-step' )!;
		step.getBoundingClientRect = () => ( { height: 412.5 } ) as DOMRect;
		const view = viewOf( 'hardware', [] );
		keep( view, view, false );
		expect( step.style.minBlockSize, 'no move on' ).toBe( '' );
		keep( view, view, true );
		expect( step.style.minBlockSize ).toBe( '412.5px' );
		roomGone( view );
		expect( step.style.minBlockSize ).toBe( '' );
		// A builder with no step keeps nothing.
		step.remove();
		keep( view, view, true );
		roomGone( view );
	} );
} );
