/**
 * The motion module (spec: Milestone 11, the motion; D-256, D-257, D-305): the cross-fade between two views.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { cut } from '../../assets/src/builder/cut';
import { cross } from '../../assets/src/builder/motion';
import { settleMotion } from './support/motion';

// The fake clock goes back to the real one after a test, passed or not (TJS-29).
afterEach( () => {
	vi.useRealTimers();
} );

settleMotion();

describe( 'cross', () => {
	function transitions(): {
		updates: Array< () => unknown >;
		finish: () => void;
	} {
		const updates: Array< () => unknown > = [];
		let finish: () => void = () => undefined;
		Object.defineProperty( document, 'startViewTransition', {
			value: ( update: () => unknown ) => {
				updates.push( update );
				return {
					finished: new Promise< void >( ( done ) => {
						finish = done;
					} ),
					skipTransition: vi.fn(),
				};
			},
			configurable: true,
		} );
		return { updates, finish: () => finish() };
	}

	it( 'crosses a step over the way the shopper is going, by a class on the page’s root', async () => {
		const { updates } = transitions();
		const change = vi.fn();
		cross( change, true, false );
		const page = document.documentElement;
		expect( page.classList.contains( 'cbuild-back' ) ).toBe( false );
		expect( page.classList.contains( 'cbuild-calm' ) ).toBe( false );
		expect( change ).not.toHaveBeenCalled();
		vi.useFakeTimers();
		const drawn = updates[ 0 ]!() as Promise< void >;
		expect( change ).toHaveBeenCalledTimes( 1 );
		vi.runAllTimers();
		await expect( drawn ).resolves.toBeUndefined();
		vi.useRealTimers();
		cross( change, false, true );
		expect( page.classList.contains( 'cbuild-back' ) ).toBe( true );
		expect( page.classList.contains( 'cbuild-calm' ), 'a fade' ).toBe(
			true
		);
	} );

	// The builder's view-transition rules hold only while its own transition runs, so another on the page is left as
	// its author made it (M11 audit, finding 9).
	it( 'marks the page’s root as crossing for the life of its own transition alone', async () => {
		const page = document.documentElement;
		const first = transitions();
		let during: boolean | undefined;
		cross(
			() => {
				during = page.classList.contains( 'cbuild-crossing' );
			},
			true,
			false
		);
		expect( page.classList.contains( 'cbuild-crossing' ) ).toBe( true );
		vi.useFakeTimers();
		const drawn = first.updates[ 0 ]!() as Promise< void >;
		vi.runAllTimers();
		await drawn;
		vi.useRealTimers();
		expect( during, 'while the view changes' ).toBe( true );
		first.finish();
		await Promise.resolve();
		await Promise.resolve();
		expect( page.classList.contains( 'cbuild-crossing' ) ).toBe( false );

		// An older transition that finishes while a newer one runs leaves the mark to the newer.
		const older = transitions();
		cross( () => undefined, true, false );
		const newer = transitions();
		cross( () => undefined, false, false );
		older.finish();
		await Promise.resolve();
		await Promise.resolve();
		expect(
			page.classList.contains( 'cbuild-crossing' ),
			'the newer'
		).toBe( true );
		newer.finish();
		await Promise.resolve();
		await Promise.resolve();
		expect( page.classList.contains( 'cbuild-crossing' ) ).toBe( false );

		// Cut short, the transition still takes its mark away when it ends.
		const skipped = transitions();
		cross( () => undefined, true, false );
		cut();
		skipped.finish();
		await Promise.resolve();
		await Promise.resolve();
		expect( page.classList.contains( 'cbuild-crossing' ), 'cut' ).toBe(
			false
		);
	} );

	it( 'leaves the page’s root unmarked where the browser has no view transitions', () => {
		cross( () => undefined, true, false );
		expect(
			document.documentElement.classList.contains( 'cbuild-crossing' )
		).toBe( false );
	} );

	it( 'changes at once where the browser has no view transitions', () => {
		const change = vi.fn();
		cross( change, true, false );
		expect( change ).toHaveBeenCalledTimes( 1 );
		expect(
			document.documentElement.classList.contains( 'cbuild-back' )
		).toBe( false );
	} );

	it( 'forgets a transition once it has finished, and an older one finishing keeps the newer', async () => {
		const first = transitions();
		cross( () => undefined, true, false );
		const skips: Array< ReturnType< typeof vi.fn > > = [];
		Object.defineProperty( document, 'startViewTransition', {
			value: () => {
				const skipTransition = vi.fn();
				skips.push( skipTransition );
				return {
					finished: new Promise( () => undefined ),
					skipTransition,
				};
			},
			configurable: true,
		} );
		cross( () => undefined, true, false );
		first.finish();
		await Promise.resolve();
		await Promise.resolve();
		cut();
		expect( skips[ 0 ] ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'skips nothing once the transition it started has finished', async () => {
		const skip = vi.fn();
		let finish: () => void = () => undefined;
		Object.defineProperty( document, 'startViewTransition', {
			value: () => ( {
				finished: new Promise< void >( ( done ) => {
					finish = done;
				} ),
				skipTransition: skip,
			} ),
			configurable: true,
		} );
		cross( () => undefined, true, false );
		finish();
		await Promise.resolve();
		await Promise.resolve();
		cut();
		expect( skip ).not.toHaveBeenCalled();
	} );
} );
