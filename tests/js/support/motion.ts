import { afterEach, beforeEach, vi } from 'vitest';
import { cut } from '../../../assets/src/builder/cut';

export type Played = {
	frames: Keyframe[];
	options: KeyframeAnimationOptions;
	animation: Animation & { finish: ReturnType< typeof vi.fn > };
};

/**
 * Give an element an `animate()` that notes what it was asked, as jsdom has none.
 *
 * @param element The element.
 * @param played  Where each call is noted.
 */
export function animated< T extends Element >(
	element: T,
	played: Played[]
): T {
	element.animate = ( keyframes, options ) => {
		let settle: () => void = () => undefined;
		const finished = new Promise< Animation >( ( done ) => {
			settle = () => done( animation );
		} );
		const animation = {
			id: '',
			finished,
			finish: vi.fn( () => settle() ),
		} as unknown as Played[ 'animation' ];
		played.push( {
			frames: keyframes as Keyframe[],
			options: options as KeyframeAnimationOptions,
			animation,
		} );
		return animation;
	};
	return element;
}

/**
 * Every key a moment's frames move.
 *
 * @param keyframes The frames.
 */
export function keysOf( keyframes: Keyframe[] ): string[] {
	return [
		...new Set( keyframes.flatMap( ( frame ) => Object.keys( frame ) ) ),
	];
}

export function reduced( on: boolean ): void {
	vi.stubGlobal( 'matchMedia', ( query: string ) => ( {
		matches: on && '(prefers-reduced-motion: reduce)' === query,
	} ) );
}

export function settleMotion(): void {
	beforeEach( () => {
		reduced( false );
	} );

	afterEach( () => {
		cut();
		vi.unstubAllGlobals();
		document.documentElement.className = '';
		document.body.innerHTML = '';
		Object.defineProperty( document, 'startViewTransition', {
			value: undefined,
			configurable: true,
		} );
	} );
}
