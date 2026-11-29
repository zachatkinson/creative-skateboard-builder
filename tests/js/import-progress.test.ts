/**
 * The import screen's progress (D-631): while an import runs, the bar and its sentence are read again from the page
 * every few seconds, and the page is loaded again once the import has ended.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { EVERY, follow } from '../../assets/src/admin/progress';

const running = ( done: number, rows: number ) =>
	`<progress id="cbuild-progress" max="${ rows }" value="${ done }"></progress><p id="cbuild-progress-said">${ done } of ${ rows } rows done.</p>`;

describe( 'a running import', () => {
	beforeEach( () => {
		vi.useFakeTimers();
		document.body.innerHTML = running( 0, 300 );
	} );

	afterEach( () => {
		vi.useRealTimers();
		document.body.innerHTML = '';
	} );

	it( 'moves its bar and its sentence as the server says, asking for the page without its notice', async () => {
		const asked: string[] = [];
		const reload = vi.fn();
		const stop = follow(
			document,
			async ( url ) => {
				asked.push( url );
				return running( 100, 300 );
			},
			reload
		);
		expect( asked ).toEqual( [] );
		await vi.advanceTimersByTimeAsync( EVERY );
		expect( asked ).toHaveLength( 1 );
		expect( new URL( asked[ 0 ] ?? '' ).searchParams.has( 'notice' ) ).toBe(
			false
		);
		expect(
			document
				.getElementById( 'cbuild-progress' )
				?.getAttribute( 'value' )
		).toBe( '100' );
		expect(
			document.getElementById( 'cbuild-progress-said' )?.textContent
		).toBe( '100 of 300 rows done.' );
		expect( reload ).not.toHaveBeenCalled();
		stop();
		await vi.advanceTimersByTimeAsync( EVERY * 3 );
		expect( asked ).toHaveLength( 1 );
	} );

	it( 'loads the page again once the import has ended, and asks no more', async () => {
		const ask = vi.fn( async () => '<h2>The last import</h2>' );
		const reload = vi.fn();
		follow( document, ask, reload );
		await vi.advanceTimersByTimeAsync( EVERY * 3 );
		expect( reload ).toHaveBeenCalledOnce();
		expect( ask ).toHaveBeenCalledOnce();
	} );

	it( 'asks again after a request that failed', async () => {
		const ask = vi
			.fn()
			.mockRejectedValueOnce( new Error( 'offline' ) )
			.mockResolvedValue( running( 300, 300 ) );
		follow( document, ask, vi.fn() );
		await vi.advanceTimersByTimeAsync( EVERY * 2 );
		expect( ask ).toHaveBeenCalledTimes( 2 );
		expect(
			document
				.getElementById( 'cbuild-progress' )
				?.getAttribute( 'value' )
		).toBe( '300' );
	} );
} );

describe( 'a page with no import running', () => {
	it( 'asks nothing', async () => {
		vi.useFakeTimers();
		document.body.innerHTML = '<h2>Import</h2>';
		const ask = vi.fn( async () => '' );
		follow( document, ask, vi.fn() )();
		await vi.advanceTimersByTimeAsync( EVERY * 2 );
		expect( ask ).not.toHaveBeenCalled();
		vi.useRealTimers();
	} );
} );
