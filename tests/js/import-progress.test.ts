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
		expect(
			document.getElementById( 'cbuild-progress' )?.getAttribute( 'max' )
		).toBe( '300' );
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
	it( 'asks nothing, and has nothing to stop', async () => {
		vi.useFakeTimers();
		document.body.innerHTML = '<h2>Import</h2>';
		const ask = vi.fn( async () => '' );
		const stop = follow( document, ask, vi.fn() );
		await vi.advanceTimersByTimeAsync( EVERY * 2 );
		expect( ask ).not.toHaveBeenCalled();
		expect( vi.getTimerCount() ).toBe( 0 );
		expect( stop() ).toBeUndefined();
		vi.useRealTimers();
	} );
} );

describe( 'what the server says of a running import', () => {
	beforeEach( () => {
		vi.useFakeTimers();
		document.body.innerHTML = running( 0, 300 );
	} );

	afterEach( () => {
		vi.useRealTimers();
		document.body.innerHTML = '';
		window.history.replaceState( null, '', '/' );
	} );

	it( 'is asked of the page at its own address, its notice left out', async () => {
		window.history.replaceState(
			null,
			'',
			'/wp-admin/admin.php?page=cbuild-import&notice=started'
		);
		const asked: string[] = [];
		follow(
			document,
			async ( url ) => {
				asked.push( url );
				return running( 1, 300 );
			},
			vi.fn()
		);
		await vi.advanceTimersByTimeAsync( EVERY );
		expect( asked ).toEqual( [
			'http://localhost:3000/wp-admin/admin.php?page=cbuild-import',
		] );
	} );

	it( 'changes nothing once stopped while it was asked', async () => {
		let answer: ( html: string ) => void = () => {};
		const reload = vi.fn();
		const stop = follow(
			document,
			() =>
				new Promise< string >( ( done ) => {
					answer = done;
				} ),
			reload
		);
		await vi.advanceTimersByTimeAsync( EVERY );
		stop();
		answer( running( 200, 300 ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect(
			document
				.getElementById( 'cbuild-progress' )
				?.getAttribute( 'value' )
		).toBe( '0' );
		answer( '<h2>The last import</h2>' );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( reload ).not.toHaveBeenCalled();
	} );

	it( 'has ended where the page has the bar without its sentence, or the sentence without its bar', async () => {
		for ( const html of [
			'<progress id="cbuild-progress" max="3" value="1"></progress>',
			'<p id="cbuild-progress-said">1 of 3 rows done.</p>',
		] ) {
			const reload = vi.fn();
			const ask = vi.fn( async () => html );
			follow( document, ask, reload );
			await vi.advanceTimersByTimeAsync( EVERY * 2 );
			expect( reload ).toHaveBeenCalledOnce();
			expect( ask ).toHaveBeenCalledOnce();
		}
	} );

	it( 'reads a bar with no limit or value as one to do and none done', async () => {
		follow(
			document,
			async () =>
				'<progress id="cbuild-progress"></progress><p id="cbuild-progress-said">Starting.</p>',
			vi.fn()
		);
		await vi.advanceTimersByTimeAsync( EVERY );
		const bar = document.getElementById( 'cbuild-progress' );
		expect( bar?.getAttribute( 'max' ) ).toBe( '1' );
		expect( bar?.getAttribute( 'value' ) ).toBe( '0' );
	} );

	it( 'keeps its sentence where the server says the same', async () => {
		const said = document.getElementById( 'cbuild-progress-said' )!;
		const words = said.firstChild;
		follow( document, async () => running( 0, 300 ), vi.fn() );
		await vi.advanceTimersByTimeAsync( EVERY );
		expect( said.firstChild ).toBe( words );
	} );

	it( 'still says the sentence where the bar has gone from the page, and the bar where the sentence has', async () => {
		follow( document, async () => running( 7, 300 ), vi.fn() );
		document.getElementById( 'cbuild-progress' )!.remove();
		await vi.advanceTimersByTimeAsync( EVERY );
		expect(
			document.getElementById( 'cbuild-progress-said' )?.textContent
		).toBe( '7 of 300 rows done.' );
		document.body.innerHTML = running( 0, 300 );
		follow( document, async () => running( 8, 300 ), vi.fn() );
		document.getElementById( 'cbuild-progress-said' )!.remove();
		await vi.advanceTimersByTimeAsync( EVERY );
		expect(
			document
				.getElementById( 'cbuild-progress' )
				?.getAttribute( 'value' )
		).toBe( '8' );
	} );

	it( "asks with the browser's own fetch, the shop's cookies sent, and loads the page again itself", async () => {
		const fetch = vi.fn( async () => ( {
			text: async () => running( 30, 300 ),
		} ) );
		const reload = vi.fn();
		vi.stubGlobal( 'fetch', fetch );
		vi.stubGlobal( 'location', { href: 'http://localhost:3000/', reload } );
		follow( document );
		await vi.advanceTimersByTimeAsync( EVERY );
		vi.unstubAllGlobals();
		expect( fetch ).toHaveBeenCalledWith( 'http://localhost:3000/', {
			credentials: 'same-origin',
		} );
		expect(
			document
				.getElementById( 'cbuild-progress' )
				?.getAttribute( 'value' )
		).toBe( '30' );
		expect( reload ).not.toHaveBeenCalled();
		fetch.mockResolvedValue( {
			text: async () => '<h2>The last import</h2>',
		} );
		vi.stubGlobal( 'fetch', fetch );
		vi.stubGlobal( 'location', { href: 'http://localhost:3000/', reload } );
		await vi.advanceTimersByTimeAsync( EVERY );
		vi.unstubAllGlobals();
		expect( reload ).toHaveBeenCalledOnce();
	} );
} );
