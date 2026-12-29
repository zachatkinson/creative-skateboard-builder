/**
 * The editor's requests (spec: The editor (A2)): a request the network fails is answered with null, which every caller
 * reads as no answer, and an answer, a refusal as well, is the route's own.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import {
	DECODE,
	STALL,
	asked,
	sent,
	type Graphic,
} from '../../assets/src/builder/graphic/client';
import { setConfig } from './support/interactivity';
import { NAME } from '../../assets/src/builder/name';
import { LIMIT } from '../../assets/src/builder/navigate';

const graphic = { nonce: 'n0nce' } as Graphic;

afterEach( () => {
	// The fake clock goes back to the real one after a test, passed or not (TJS-29).
	vi.useRealTimers();
	vi.unstubAllGlobals();
	setConfig( NAME, {} );
} );

describe( 'a request of a graphics route', () => {
	it( 'is null where the network fails, and the route’s answer where it answers', async () => {
		setConfig( NAME, {} );
		vi.stubGlobal(
			'fetch',
			vi.fn().mockRejectedValue( new TypeError( 'Load failed' ) )
		);
		expect( await asked( graphic, '/placement', 'POST', '{}' ) ).toBeNull();
		const refused = new Response( '{}', { status: 403 } );
		vi.stubGlobal( 'fetch', vi.fn().mockResolvedValue( refused ) );
		expect( await asked( graphic, '/placement', 'POST', '{}' ) ).toBe(
			refused
		);
	} );

	// The 1.14.0 rotation's ROT-F-702: a placement or a removal that never answered held the editor's Back, Preview in
	// 3D and Remove, which wait for it, with nothing said. Past LIMIT ms, as the state route's (D-364), it is given up
	// as a lost one: null, the request aborted.
	it( 'gives up a request that has not answered within LIMIT ms, as a lost one', async () => {
		setConfig( NAME, {} );
		vi.useFakeTimers();
		let signal: AbortSignal | undefined;
		vi.stubGlobal(
			'fetch',
			vi.fn( ( _url: string, init: RequestInit ) => {
				signal = init.signal ?? undefined;
				return new Promise< Response >( () => {} );
			} )
		);
		let answer: Response | null | undefined;
		void asked( graphic, '/placement', 'PUT', '{}' ).then( ( got ) => {
			answer = got;
		} );
		await vi.advanceTimersByTimeAsync( LIMIT - 1 );
		expect( answer ).toBeUndefined();
		expect( signal?.aborted ).toBe( false );
		await vi.advanceTimersByTimeAsync( 1 );
		expect( answer ).toBeNull();
		expect( signal?.aborted ).toBe( true );
		vi.useRealTimers();
	} );

	// The timer is cleared once the route answers, so it aborts nothing after.
	it( 'leaves a request that answered in time alone', async () => {
		setConfig( NAME, {} );
		vi.useFakeTimers();
		let signal: AbortSignal | undefined;
		const answered = new Response( '{}' );
		vi.stubGlobal(
			'fetch',
			vi.fn( ( _url: string, init: RequestInit ) => {
				signal = init.signal ?? undefined;
				return Promise.resolve( answered );
			} )
		);
		expect( await asked( graphic, '/placement', 'PUT', '{}' ) ).toBe(
			answered
		);
		await vi.advanceTimersByTimeAsync( LIMIT );
		expect( signal?.aborted ).toBe( false );
		vi.useRealTimers();
	} );

	// W6-22 (D-3920): both ways of asking send the nonce in the header the routes read, GraphicAnswers::nonce().
	it( 'sends the editor’s nonce in the routes’ header, by fetch and by an upload alike', async () => {
		setConfig( NAME, {} );
		const fetched = vi.fn().mockResolvedValue( new Response( '{}' ) );
		vi.stubGlobal( 'fetch', fetched );
		await asked( graphic, '/placement', 'POST', '{}' );
		expect( fetched ).toHaveBeenCalledWith(
			'/placement',
			expect.objectContaining( {
				headers: { 'X-CBuild-Nonce': 'n0nce' },
			} )
		);
		const set: Record< string, string > = {};
		class Upload {
			upload = {};
			onerror = () => {};
			open() {}
			setRequestHeader( name: string, value: string ) {
				set[ name ] = value;
			}
			send() {
				this.onerror();
			}
		}
		vi.stubGlobal( 'XMLHttpRequest', Upload );
		await sent( graphic, '/graphics', new FormData(), () => {} );
		expect( set ).toEqual( { 'X-CBuild-Nonce': 'n0nce' } );
	} );

	// The 1.13.0 audit's F8: an upload that stalls is given up as a lost one, so the editor says so and is free again.
	it( 'gives up an upload that sends nothing for STALL ms, and is null as a lost one; each share sent waits again', async () => {
		setConfig( NAME, {} );
		vi.useFakeTimers();
		const made: Stalled[] = [];
		class Stalled {
			upload: {
				onprogress?: ( event: ProgressEvent ) => void;
				onload?: () => void;
			} = {};
			onerror?: () => void;
			onabort?: () => void;
			ontimeout?: () => void;
			onload?: () => void;
			aborted = 0;
			constructor() {
				made.push( this );
			}
			open() {}
			setRequestHeader() {}
			send() {}
			abort() {
				this.aborted++;
				this.onabort?.();
			}
		}
		vi.stubGlobal( 'XMLHttpRequest', Stalled );
		let answer: Response | null | undefined;
		void sent( graphic, '/graphics', new FormData(), () => {} ).then(
			( read ) => ( answer = read )
		);
		const request = made[ 0 ] as Stalled;
		await vi.advanceTimersByTimeAsync( STALL - 1 );
		request.upload.onprogress?.( {
			lengthComputable: true,
			loaded: 1,
			total: 2,
		} as ProgressEvent );
		await vi.advanceTimersByTimeAsync( STALL - 1 );
		expect( answer, 'still sending: a share went' ).toBeUndefined();
		expect( request.aborted ).toBe( 0 );
		await vi.advanceTimersByTimeAsync( 1 );
		expect( request.aborted ).toBe( 1 );
		expect( answer ).toBeNull();
		// The browser's own time limit, should it pass, is a lost one too, and an answer stops the watch.
		void sent( graphic, '/graphics', new FormData(), () => {} ).then(
			( read ) => ( answer = read )
		);
		answer = undefined;
		( made[ 1 ] as Stalled ).ontimeout?.();
		await vi.advanceTimersByTimeAsync( 0 );
		expect( answer ).toBeNull();
		await vi.advanceTimersByTimeAsync( STALL );
		expect( ( made[ 1 ] as Stalled ).aborted, 'lost: no watch left' ).toBe(
			0
		);
		// One that sends nothing at all is given up too.
		answer = undefined;
		void sent( graphic, '/graphics', new FormData(), () => {} ).then(
			( read ) => ( answer = read )
		);
		await vi.advanceTimersByTimeAsync( STALL );
		expect( ( made[ 2 ] as Stalled ).aborted ).toBe( 1 );
		expect( answer ).toBeNull();
		void sent( graphic, '/graphics', new FormData(), () => {} );
		const answered = made[ 3 ] as Stalled & {
			status?: number;
			responseText?: string;
		};
		answered.status = 200;
		answered.responseText = '{}';
		answered.onload?.();
		await vi.advanceTimersByTimeAsync( STALL );
		expect( answered.aborted ).toBe( 0 );
		// The 1.14.0 rotation's ROT-F-707: once the last byte has gone, the server's decode has DECODE ms, not STALL.
		answer = undefined;
		void sent( graphic, '/graphics', new FormData(), () => {} ).then(
			( read ) => ( answer = read )
		);
		const decoding = made[ 4 ] as Stalled;
		decoding.upload.onload?.();
		await vi.advanceTimersByTimeAsync( DECODE - 1 );
		expect( decoding.aborted, 'the server still at work' ).toBe( 0 );
		await vi.advanceTimersByTimeAsync( 1 );
		expect( decoding.aborted ).toBe( 1 );
		expect( answer ).toBeNull();
		vi.useRealTimers();
	} );
} );
