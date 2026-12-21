/**
 * A look on each frame until done (the 1.13.0 release audit's ADM-25, D-3899): the refused fields' controls and a
 * field reached from a link both wait for DataForm through it.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { readFileSync } from 'node:fs';
import { untilFrames } from '../../assets/src/admin/form/frames';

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

	it( 'is the one countdown the kit writes', () => {
		for ( const file of [ 'draw.ts', 'reach.ts' ] ) {
			const code = readFileSync(
				`${ __dirname }/../../assets/src/admin/form/${ file }`,
				'utf8'
			);
			expect( code ).toContain( 'untilFrames(' );
			expect( code ).not.toMatch( /left\s*-\s*1/ );
		}
	} );
} );
