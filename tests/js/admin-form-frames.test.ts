/**
 * A look on each frame until done (the 1.13.0 release audit's ADM-25, D-3899): the refused fields' controls and a
 * field reached from a link both wait for DataForm through it.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { readFileSync } from 'node:fs';
import { afterFrames, untilFrames } from '../../assets/src/admin/form/frames';

afterEach( () => {
	vi.unstubAllGlobals();
} );

function frames() {
	const queued: FrameRequestCallback[] = [];
	vi.stubGlobal( 'requestAnimationFrame', ( call: FrameRequestCallback ) => {
		queued.push( call );
		return queued.length;
	} );
	return () => {
		let ran = 0;
		while ( queued.length ) {
			queued.shift()!( 0 );
			ran += 1;
		}
		return ran;
	};
}

describe( 'untilFrames', () => {
	it( 'looks now, then once a frame, the last look told it is the last', () => {
		const run = frames();
		const looks: boolean[] = [];
		untilFrames( ( last ) => {
			looks.push( last );
			return false;
		}, 3 );
		expect( looks ).toEqual( [ false ] );
		expect( run() ).toBe( 3 );
		expect( looks ).toEqual( [ false, false, false, true ] );
	} );

	it( 'stops at the look that is done', () => {
		const run = frames();
		let count = 0;
		untilFrames( () => ( count += 1 ) === 2, 10 );
		expect( run() ).toBe( 1 );
		expect( count ).toBe( 2 );
	} );

	it( 'looks once, as the last, with no frames to wait', () => {
		const run = frames();
		const looks: boolean[] = [];
		untilFrames( ( last ) => {
			looks.push( last );
			return false;
		}, 0 );
		expect( run() ).toBe( 0 );
		expect( looks ).toEqual( [ true ] );
	} );

	it( 'is the one countdown the admin writes', () => {
		for ( const file of [
			'form/draw.ts',
			'form/reach.ts',
			'part-link.ts',
		] ) {
			const code = readFileSync(
				`${ __dirname }/../../assets/src/admin/${ file }`,
				'utf8'
			);
			expect( code ).toContain( 'untilFrames(' );
			expect( code ).not.toMatch( /left\s*-\s*1/ );
		}
	} );

	// F4-4 (D-3937): a wait of a few frames, written once.
	it( 'runs after the frames given, and no sooner', () => {
		const run = frames();
		const done = vi.fn();
		afterFrames( 2, done );
		expect( done ).not.toHaveBeenCalled();
		expect( run() ).toBe( 2 );
		expect( done ).toHaveBeenCalledOnce();
		const own = vi.fn( ( next: () => void ) => next() );
		const once = vi.fn();
		afterFrames( 1, once, own );
		expect( own ).toHaveBeenCalledOnce();
		expect( once ).toHaveBeenCalledOnce();
	} );

	it( 'is the one wait of frames the admin writes', () => {
		for ( const file of [
			'part-kit.ts',
			'form/list-state.ts',
			'form/list-actions.ts',
		] ) {
			const code = readFileSync(
				`${ __dirname }/../../assets/src/admin/${ file }`,
				'utf8'
			);
			expect( code ).toContain( 'afterFrames(' );
			expect( code ).not.toMatch(
				/requestAnimationFrame\(\s*\(\)\s*=>\s*\n?\s*requestAnimationFrame/
			);
		}
	} );

	// F4-5 (D-3937): the controls a link lands on, listed once.
	it( 'lists the controls a link lands on once', () => {
		for ( const file of [
			'build-link.ts',
			'form/reach.ts',
			'part-link.ts',
		] ) {
			const code = readFileSync(
				`${ __dirname }/../../assets/src/admin/${ file }`,
				'utf8'
			);
			expect( code ).toMatch(
				/import \{ CONTROLS \} from '\.\/(form\/)?controls'/
			);
			expect( code ).not.toContain( 'input:not([type="hidden"])' );
		}
	} );
} );
