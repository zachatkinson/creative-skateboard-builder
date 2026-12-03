/**
 * A deck card's board image (C-25): found in the view's step by the card's radio value, by one function the card's
 * pointer and the press's swap both call.
 */
import { describe, expect, it } from 'vitest';
import { preloadOf, type Preload } from '../../assets/src/builder/board-image';
import type { Shown } from '../../assets/src/builder/shape';

const IMAGE: Preload = {
	shown: true,
	src: 'https://shop.example/deck-12.png',
	avif: '',
	webp: '',
	sizes: '100vw',
};

/**
 * A view whose step lists the options given.
 *
 * @param options The step's options.
 */
function view( options: unknown[] | undefined ): Pick< Shown, 'step' > {
	return { step: { options } } as unknown as Pick< Shown, 'step' >;
}

describe( 'preloadOf', () => {
	it( 'finds the board image of the card whose radio has the value', () => {
		const shown = view( [
			{ id: 11, preload: { ...IMAGE, src: 'other.png' } },
			{ id: 12, preload: IMAGE },
		] );
		expect( preloadOf( shown, '12' ) ).toBe( IMAGE );
	} );

	it( 'finds none for a value no card has, no value, or a step with no list', () => {
		const shown = view( [ { id: 12, preload: IMAGE } ] );
		expect( preloadOf( shown, '13' ) ).toBeUndefined();
		expect( preloadOf( shown, undefined ) ).toBeUndefined();
		expect( preloadOf( view( undefined ), '12' ) ).toBeUndefined();
	} );

	it( 'takes nothing else in the list for a card', () => {
		const shown = view( [ null, 'a word', { id: 12, preload: IMAGE } ] );
		expect( preloadOf( shown, '12' ) ).toBe( IMAGE );
		expect( preloadOf( view( [ null ] ), 'undefined' ) ).toBeUndefined();
	} );
} );
