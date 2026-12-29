/**
 * The import screen's progress (D-631): while an import runs, the bar and its sentence are read again from the page
 * every few seconds, and the page is loaded again once the import has ended.
 */
import fc from 'fast-check';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { EVERY, follow } from '../../assets/src/admin/progress';

const running = ( done: number, rows: number ) =>
	`<progress id="cbuild-progress" max="${ rows }" value="${ done }"></progress><p id="cbuild-progress-said">${ done } of ${ rows } rows done.</p>`;

// A test's fake clock goes back to the real one after it, passed or not (ALL-L4-1).
afterEach( () => {
	vi.useRealTimers();
} );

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

describe( 'an answer that is not the page', () => {
	/**
	 * Follow the import with this fetch for two turns, the page not loaded again after the first.
	 *
	 * @param fetched The fetch the page asks with.
	 * @return The page's reload, to read after.
	 */
	async function askedTwice(
		fetched: ReturnType< typeof vi.fn >
	): Promise< ReturnType< typeof vi.fn > > {
		vi.stubGlobal( 'fetch', fetched );
		const reload = vi.fn();
		follow( document, undefined, reload );
		await vi.advanceTimersByTimeAsync( EVERY );
		expect( reload ).not.toHaveBeenCalled();
		await vi.advanceTimersByTimeAsync( EVERY );
		expect( fetched ).toHaveBeenCalledTimes( 2 );
		return reload;
	}

	beforeEach( () => {
		vi.useFakeTimers();
		document.body.innerHTML = running( 0, 300 );
	} );

	afterEach( () => {
		vi.useRealTimers();
		vi.unstubAllGlobals();
		document.body.innerHTML = '';
	} );

	// ALL-F-1 (D-2422): a 502, 503 or 504 from the host, or a login page, has no bar, and was read as the import's end:
	// the page was loaded again mid-import, where the comment promised a retry.
	it( 'is asked again at the next turn, and does not load the page again', async () => {
		const fetched = vi
			.fn()
			.mockResolvedValueOnce(
				new Response( '<h1>Service unavailable</h1>', { status: 503 } )
			)
			.mockResolvedValue(
				new Response( running( 200, 300 ), { status: 200 } )
			);
		const reload = await askedTwice( fetched );
		expect( fetched ).toHaveBeenLastCalledWith( expect.any( String ), {
			credentials: 'same-origin',
		} );
		expect(
			document
				.getElementById( 'cbuild-progress' )
				?.getAttribute( 'value' )
		).toBe( '200' );
		expect( reload ).not.toHaveBeenCalled();
	} );

	// ALL-F-1's rest (D-2426, D-2640): a lapsed session's ask is sent on to wp-login.php (auth_redirect(),
	// wp-includes/pluggable.php:1345-1348), and fetch follows it to a login page that answers 200 with no bar. It was
	// read as the import's end, and the screen was loaded again onto the login page mid-import.
	it( 'is asked again after a lapsed session sent it on to the login page, and does not load the page again', async () => {
		const login = {
			ok: true,
			status: 200,
			redirected: true,
			url: 'http://localhost:3000/wp-login.php?redirect_to=x&reauth=1',
			text: async () => '<form id="loginform"></form>',
		};
		const fetched = vi
			.fn()
			.mockResolvedValueOnce( login )
			.mockResolvedValue(
				new Response( running( 250, 300 ), { status: 200 } )
			);
		const reload = await askedTwice( fetched );
		expect(
			document
				.getElementById( 'cbuild-progress' )
				?.getAttribute( 'value' )
		).toBe( '250' );
		expect( reload ).not.toHaveBeenCalled();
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

	// F4-7 (D-3939): the next ask waits for the last answer, so a slow answer is never written over a newer one, and
	// a slow host is not sent a pile of asks.
	it( 'asks again only once the last answer is in, so an answer never lands after a newer one', async () => {
		const answers: Array< ( html: string ) => void > = [];
		follow(
			document,
			() =>
				new Promise< string >( ( done ) => {
					answers.push( done );
				} ),
			vi.fn()
		);
		await vi.advanceTimersByTimeAsync( EVERY * 3 );
		expect( answers ).toHaveLength( 1 );
		answers[ 0 ]!( running( 100, 300 ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( answers ).toHaveLength( 1 );
		await vi.advanceTimersByTimeAsync( EVERY );
		expect( answers ).toHaveLength( 2 );
		answers[ 1 ]!( running( 200, 300 ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect(
			document
				.getElementById( 'cbuild-progress' )
				?.getAttribute( 'value' )
		).toBe( '200' );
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
		const first = follow(
			document,
			async () => running( 7, 300 ),
			vi.fn()
		);
		document.getElementById( 'cbuild-progress' )!.remove();
		await vi.advanceTimersByTimeAsync( EVERY );
		expect(
			document.getElementById( 'cbuild-progress-said' )?.textContent
		).toBe( '7 of 300 rows done.' );
		// The first follower stopped, so the second's answer alone moves the bar below, whatever the timers' order
		// (TJS-28).
		first();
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
		// An answer as fetch gives one, ok as a 200 is (ALL-F-1).
		const fetch = vi.fn( async () => ( {
			ok: true,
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
			ok: true,
			text: async () => '<h2>The last import</h2>',
		} );
		vi.stubGlobal( 'fetch', fetch );
		vi.stubGlobal( 'location', { href: 'http://localhost:3000/', reload } );
		await vi.advanceTimersByTimeAsync( EVERY );
		vi.unstubAllGlobals();
		expect( reload ).toHaveBeenCalledOnce();
	} );
} );

// M20 item 4 (D-2120): the page the server answers is read as text the script does not control.
describe( 'any page the server answers', () => {
	/** A page with or without the bar and its sentence, their attributes and words of any text. */
	const page = fc.oneof(
		fc.string(),
		fc
			.record(
				{
					max: fc.option( fc.string(), { nil: undefined } ),
					value: fc.option( fc.string(), { nil: undefined } ),
					said: fc.option( fc.string(), { nil: undefined } ),
					bar: fc.boolean(),
					before: fc.string(),
				},
				{ requiredKeys: [ 'bar', 'before' ] }
			)
			.map(
				( { max, value, said, bar, before } ) =>
					before +
					( bar
						? `<progress id="cbuild-progress"${
								undefined === max ? '' : ` max="${ max }"`
							}${
								undefined === value ? '' : ` value="${ value }"`
							}></progress>`
						: '' ) +
					( undefined === said
						? ''
						: `<p id="cbuild-progress-said">${ said }</p>` )
			)
	);

	it( 'moves the bar where the page has the bar and its sentence, and loads the page again where it has not', async () => {
		vi.useFakeTimers();
		try {
			await fc.assert(
				fc.asyncProperty( page, async ( html ) => {
					document.body.innerHTML = running( 0, 300 );
					const reload = vi.fn();
					const stop = follow( document, async () => html, reload );
					await vi.advanceTimersByTimeAsync( EVERY );
					stop();
					const read = new DOMParser().parseFromString(
						html,
						'text/html'
					);
					const bar = read.getElementById( 'cbuild-progress' );
					const said = read.getElementById( 'cbuild-progress-said' );
					const ended = null === bar || null === said;
					expect( reload ).toHaveBeenCalledTimes( ended ? 1 : 0 );
					// Where it has not ended, the bar and its sentence are the page's; where it has, they stay.
					const here = document.getElementById( 'cbuild-progress' );
					expect( [
						here?.getAttribute( 'max' ),
						here?.getAttribute( 'value' ),
						document.getElementById( 'cbuild-progress-said' )
							?.textContent,
					] ).toEqual(
						ended
							? [ '300', '0', '0 of 300 rows done.' ]
							: [
									bar.getAttribute( 'max' ) ?? '1',
									bar.getAttribute( 'value' ) ?? '0',
									said.textContent,
								]
					);
				} )
			);
		} finally {
			vi.useRealTimers();
			document.body.innerHTML = '';
		}
	} );
} );
