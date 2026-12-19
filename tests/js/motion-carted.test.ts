/**
 * The motion module (spec: Milestone 11, the motion; D-256, D-257, D-305): the build that flies to the cart.
 */
import { describe, expect, it } from 'vitest';
import { carted } from '../../assets/src/builder/boxes';
import { Played, animated, settleMotion } from './support/motion';

settleMotion();

describe( 'carted', () => {
	function placed(
		element: Element,
		left: number,
		top: number,
		width: number,
		height: number
	): void {
		element.getBoundingClientRect = () =>
			( { left, top, width, height } ) as DOMRect;
	}

	it( 'shrinks the board toward the Mini-Cart’s button, for 400 ms', () => {
		const played: Played[] = [];
		const board = animated(
			document.body.appendChild( document.createElement( 'div' ) ),
			played
		);
		const cart = document.body.appendChild(
			document.createElement( 'button' )
		);
		cart.className = 'wc-block-mini-cart__button';
		placed( board, 100, 200, 200, 400 );
		placed( cart, 900, 10, 40, 40 );
		carted( board, false );
		expect( played[ 0 ]!.frames ).toEqual( [
			{ opacity: 1, transform: 'none' },
			{ opacity: 0, transform: 'translate(720px, -370px) scale(0.1)' },
		] );
		expect( played[ 0 ]!.options.duration ).toBe( 400 );
		expect( played[ 0 ]!.animation.id ).toBe( 'cbuild-cart' );
	} );

	it( 'fades the board in place with no Mini-Cart, or one not shown, and leaves it where it is calm', () => {
		const played: Played[] = [];
		const board = animated(
			document.body.appendChild( document.createElement( 'div' ) ),
			played
		);
		placed( board, 0, 0, 100, 100 );
		carted( board, false );
		const cart = document.body.appendChild(
			document.createElement( 'button' )
		);
		cart.className = 'wc-block-mini-cart__button';
		placed( cart, 0, 0, 0, 0 );
		carted( board, false );
		expect( played.map( ( { frames } ) => frames ) ).toEqual( [
			[ { opacity: 1 }, { opacity: 0.2 }, { opacity: 1 } ],
			[ { opacity: 1 }, { opacity: 0.2 }, { opacity: 1 } ],
		] );
		carted( board, true );
		carted( null, false );
		expect( played ).toHaveLength( 2 );
	} );
} );
