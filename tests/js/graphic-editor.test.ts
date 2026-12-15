/**
 * The editor's chunk (spec: The editor (A2)): a move is drawn at once and sent as numbers once the shopper pauses; the
 * server's answer replaces it and is said politely at most once a second; the upload is placed with Fit to deck; and
 * Remove graphic takes it off. The server decides, so a refusal changes nothing.
 */
import fc from 'fast-check';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	BUSY,
	PAUSE,
	SAYING,
	drag,
	drop,
	frame,
	grab,
	move,
	pictured,
	remove,
	say,
	upload,
} from '../../assets/src/builder/graphic/index';
import { setConfig } from './support/interactivity';
import type { Move } from '../../assets/src/builder/navigate';
import { NAME } from '../../assets/src/builder/name';
import type { Pointer } from '../../assets/src/builder/graphic/index';
import type { State } from '../../assets/src/builder/shape';

/** What the view says where an upload got no answer the script can read. */
const FAILED =
	"Your image didn't reach the shop. Check your connection and that the file is 10 MB or less, then try again.";

/** What the editor says where a placement or Remove graphic got no answer it can read (D-2253). */
const UNSAVED =
	"Your change didn't reach the shop. Check your connection, then try again.";

/** What the editor says while an upload is on its way (D-2254). */
const UPLOADING = 'Uploading your image.';

/** What the editor says of a second file chosen while one is on its way (#350, D-3271). */
const BUSY_WORDS = 'One image is uploading. Choose another once it is placed.';

/** What the editor says of a file over the shop's limit, before it is sent (#354, D-3272). */
const OVER = 'This file is over 10 MB. Save a smaller copy and upload that.';

/** The shop's limit, in bytes. */
const MOST = 10 * 1024 * 1024;

/** What Remove graphic says once (D-2226). */
const REMOVED = 'Graphic removed from the deck. You can upload another image.';

const navigator = vi.hoisted( () => ( { forget: vi.fn(), go: vi.fn() } ) );

vi.mock( '../../assets/src/builder/nav', () => ( { nav: () => navigator } ) );

/** The parts of the view the editor's answers reach besides its own. */
type Shown = {
	picture: {
		board: { layers: { key: string; src: string; inner: string }[] };
	};
};

const ROUTES = {
	upload: 'https://shop.example/wp-json/cbuild/v1/graphics',
	place: 'https://shop.example/wp-json/cbuild/v1/graphics/TOKEN/placement',
	remove: 'https://shop.example/wp-json/cbuild/v1/graphics/placement',
};

/**
 * A placed graphic as the server draws it.
 *
 * @param at    Its placement.
 * @param words Its resolution in words.
 */
function art(
	at = '0,0,215900,0',
	words = '300 DPI at print size. It will print sharp.'
) {
	const [ x = 0, y = 0, width = 0, turn = 0 ] = at.split( ',' ).map( Number );
	return {
		shown: true,
		kit: 7,
		deck: 9,
		token: 'a'.repeat( 32 ),
		src: '',
		at,
		place: {
			x,
			y,
			width,
			height: Math.round( ( width * 9600 ) / 2550 ),
			turn,
		},
		pixels: { width: 2550, height: 9600 },
		dpi: 300,
		band: 'sharp',
		orderable: true,
		resolution: words,
		edges: [] as string[],
		safe: '',
		bare: '',
		// What the server says aloud, its sentences put together in the shopper's language (U-1, D-3545).
		spoken: words,
		box: '-123825 -422275 247650 844550',
		image: { x: 0, y: 0, width: 0, height: 0, transform: '' },
		styles: {
			frame: '',
			outside: '',
			bleed: '',
			art: '',
			cut: '',
			safe: '',
			deck: '',
			shape: '',
			holes: [],
		},
		guides: {
			cut: { x: 0, y: 0, width: 215900, height: 812800, rx: 0 },
			bleed: { x: 0, y: 0, width: 222250, height: 819150, rx: 0 },
			safe: { x: 0, y: 0, width: 203200, height: 800100, rx: 0 },
			holes: [],
		},
	};
}

/**
 * The store's state with the editor's view.
 *
 * @param shown Whether a graphic is placed.
 */
function state( shown = true ): State {
	return {
		graphicSaid: '',
		graphicSending: false,
		view: {
			url: 'https://shop.example/build/?cbuild%5Bdeck%5D=9&cbuild%5Bstep%5D=deck',
			picture: {
				board: {
					layers: [
						{ key: 'deck-1', src: '/deck.webp', inner: '' },
						{ key: 'graphic-1', src: '', inner: '' },
					],
				},
			},
			graphic: {
				shown: true,
				kit: 7,
				deck: 9,
				back: '',
				action: '',
				failed: FAILED,
				unsaved: UNSAVED,
				uploading: UPLOADING,
				busy: BUSY_WORDS,
				most: MOST,
				over: OVER,
				lead: '',
				accept: 'image/jpeg,image/png',
				bleed: '',
				safe: '',
				gone: '',
				removed: REMOVED,
				nonce: 'n0nce',
				said: '',
				sending: '',
				art: { ...art(), shown },
				routes: ROUTES,
			},
		},
	} as unknown as State;
}

/**
 * The editor's view of a state.
 *
 * @param of The state.
 */
function editor( of: State ) {
	return of.view.graphic as NonNullable< State[ 'view' ][ 'graphic' ] >;
}

/**
 * The graphic's layer in the picture of a state.
 *
 * @param of The state.
 */
function layer( of: State ) {
	return ( of.view as unknown as Shown ).picture.board.layers.find(
		( drawn ) => 'graphic-1' === drawn.key
	);
}

/**
 * A route's answer.
 *
 * @param status Its status.
 * @param body   Its body.
 */
function answer( status: number, body: unknown ): Response {
	return new Response( JSON.stringify( body ), { status } );
}

let sent: ReturnType< typeof vi.fn >;

/** Each test's clock starts well past the last thing an earlier test said. */
let clock = 1_000_000;

beforeEach( () => {
	vi.useFakeTimers();
	clock += 10 * SAYING;
	vi.setSystemTime( clock );
	sent = vi.fn();
	vi.stubGlobal( 'fetch', sent );
	navigator.forget.mockClear();
	navigator.go.mockClear();
} );

afterEach( () => {
	vi.useRealTimers();
	vi.unstubAllGlobals();
	vi.restoreAllMocks();
	// A test's config goes back after it, passed or not (ALL-L4-1).
	setConfig( NAME, {} );
} );

describe( 'a move', () => {
	it( 'is drawn at once and sent as numbers once the shopper pauses', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art( '0,-3175,215900,0' ) ) );
		move( shop, 'up' );
		expect( editor( shop ).art.at ).toBe( '0,-3175,215900,0' );
		expect( editor( shop ).art.styles.art ).toBe(
			'--cbuild-layer-x:1.4286%;--cbuild-layer-y:0%;--cbuild-layer-width:97.1429%;--cbuild-layer-height:99.2248%;rotate:0deg'
		);
		expect( editor( shop ).art.styles.outside ).toBe(
			'--cbuild-layer-x:6.4103%;--cbuild-layer-y:1.5038%;--cbuild-layer-width:87.1795%;--cbuild-layer-height:96.2406%;rotate:0deg'
		);
		move( shop, 'right90' );
		expect( editor( shop ).art.at ).toBe( '0,-3175,215900,90' );
		expect( sent ).not.toHaveBeenCalled();
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		const [ url, init ] = sent.mock.calls[ 0 ] as [ string, RequestInit ];
		expect( url ).toBe(
			`https://shop.example/wp-json/cbuild/v1/graphics/${ 'a'.repeat( 32 ) }/placement`
		);
		expect( init.method ).toBe( 'PUT' );
		expect( init.credentials ).toBe( 'same-origin' );
		expect( init.headers ).toEqual( {
			'Content-Type': 'application/json',
			'X-CBuild-Nonce': 'n0nce',
		} );
		expect( JSON.parse( String( init.body ) ) ).toEqual( {
			kit: 7,
			deck: 9,
			at: '0,-3175,215900,90',
		} );
		// The server's answer replaces what was drawn: it decides.
		expect( editor( shop ).art.at ).toBe( '0,-3175,215900,0' );
	} );

	it( 'sends a framing alone, the move before it dropped', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art() ) );
		move( shop, 'left' );
		await frame( shop, 'reset' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		expect(
			JSON.parse( String( sent.mock.calls[ 0 ]?.[ 1 ]?.body ) )
		).toEqual( {
			kit: 7,
			deck: 9,
			frame: 'reset',
		} );
	} );

	it( 'sends nothing where the editor is gone before the pause ends', async () => {
		const shop = state();
		move( shop, 'left' );
		( shop.view as { graphic?: unknown } ).graphic = undefined;
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).not.toHaveBeenCalled();
	} );

	it( 'keeps a move made while an earlier answer was on its way, and sends it (D-2159)', async () => {
		const shop = state();
		let arrive: ( answered: Response ) => void = () => undefined;
		sent.mockReturnValueOnce(
			new Promise< Response >( ( resolve ) => {
				arrive = resolve;
			} )
		);
		const fitting = frame( shop, 'fit' );
		move( shop, 'right90' );
		arrive( answer( 200, art() ) );
		await fitting;
		expect( editor( shop ).art.at ).toBe( '0,0,215900,90' );
		sent.mockResolvedValueOnce( answer( 200, art( '0,0,215900,90' ) ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect(
			JSON.parse( String( sent.mock.calls[ 1 ]?.[ 1 ]?.body ) )
		).toEqual( { kit: 7, deck: 9, at: '0,0,215900,90' } );
		expect( editor( shop ).art.at ).toBe( '0,0,215900,90' );
	} );

	it( 'does nothing with no graphic placed, or no editor', async () => {
		const shop = state( false );
		move( shop, 'up' );
		expect( editor( shop ).art.at ).toBe( '0,0,215900,0' );
		const bare = { view: {} } as unknown as State;
		move( bare, 'up' );
		await frame( bare, 'fit' );
		await remove( bare );
		const filed = document.createElement( 'form' );
		filed.innerHTML = '<input type="file">';
		Object.defineProperty( filed.querySelector( 'input' ), 'files', {
			value: [ new File( [ 'x' ], 'a.png' ) ],
		} );
		await upload( bare, filed );
		grab( bare, { id: 9, x: 0, y: 0, across: 100 } );
		drag( bare, { id: 9, x: 5, y: 5, across: 100 } );
		drop( bare, { id: 9, x: 5, y: 5, across: 100 } );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).not.toHaveBeenCalled();
	} );

	// The 1.9.0 audit's UX-3 (D-2253): a placement refused or lost says why, in the server's words or the view's, and
	// the graphic goes back to where the server last kept it.
	it( 'says why the server refused a placement, or that it was lost, and draws the last one kept', async () => {
		const shop = state();
		sent.mockResolvedValueOnce(
			answer( 403, {
				code: 'cbuild_graphic_nonce',
				message: 'This page has been open too long.',
			} )
		);
		move( shop, 'up' );
		expect( editor( shop ).art.at ).not.toBe( '0,0,215900,0' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( editor( shop ).art.at ).toBe( '0,0,215900,0' );
		expect( editor( shop ).art.place ).toEqual( art().place );
		expect( editor( shop ).said ).toBe(
			'This page has been open too long.'
		);
		sent.mockRejectedValueOnce( new TypeError( 'offline' ) );
		await frame( shop, 'fill' );
		expect( editor( shop ).art.at ).toBe( '0,0,215900,0' );
		expect( editor( shop ).said, 'the network failed' ).toBe( UNSAVED );
		sent.mockResolvedValueOnce(
			new Response( '<html>502</html>', { status: 502 } )
		);
		await frame( shop, 'fit' );
		expect( editor( shop ).said, 'no answer it can read' ).toBe( UNSAVED );
		// Kept, the words go.
		sent.mockResolvedValueOnce( answer( 200, art( '0,-3175,215900,0' ) ) );
		await frame( shop, 'fit' );
		expect( editor( shop ).said ).toBe( '' );
		expect( editor( shop ).art.at ).toBe( '0,-3175,215900,0' );
	} );

	it( 'keeps a move made since a refused placement was sent, and sends it', async () => {
		const shop = state();
		let answered: ( value: Response ) => void = () => undefined;
		sent.mockReturnValueOnce(
			new Promise< Response >( ( done ) => ( answered = done ) )
		);
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		move( shop, 'left' );
		const moved = editor( shop ).art.at;
		answered( answer( 429, { message: 'Too many.' } ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( editor( shop ).art.at, 'the move made since stays' ).toBe(
			moved
		);
		expect( editor( shop ).said ).toBe( '' );
	} );
} );

describe( 'a signed-in shopper', () => {
	it( "is sent as themselves, with the page's REST nonce on every route (D-2158)", async () => {
		setConfig( NAME, { rest: 'r3st' } );
		const shop = state();
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		sent.mockResolvedValueOnce( new Response( null, { status: 204 } ) );
		await remove( shop );
		for ( const [ , init ] of sent.mock.calls as [
			string,
			RequestInit,
		][] ) {
			expect( init.headers ).toMatchObject( {
				'X-CBuild-Nonce': 'n0nce',
				'X-WP-Nonce': 'r3st',
			} );
		}
	} );
} );

describe( 'what the editor says', () => {
	it( 'says the resolution alone where the graphic is inside the safe area', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( shop.graphicSaid ).toBe(
			'300 DPI at print size. It will print sharp.'
		);
	} );

	it( "says the server's sentences as it sends them, not joined by the script (U-1, D-3545)", async () => {
		const shop = state();
		// A language may put two sentences together with another space, or none: the server's pattern decides.
		sent.mockResolvedValue(
			answer( 200, {
				...art( '0,0,203200,0', 'Première phrase.' ),
				safe: 'Deuxième phrase.',
				bare: 'Troisième phrase.',
				spoken: 'Première phrase.\u00a0Deuxième phrase.\u00a0Troisième phrase.',
			} )
		);
		await frame( shop, 'fit' );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( shop.graphicSaid ).toBe(
			'Première phrase.\u00a0Deuxième phrase.\u00a0Troisième phrase.'
		);
	} );

	it( 'says the edges the graphic leaves blank after the safe area (#343, D-3181)', async () => {
		const shop = state();
		sent.mockResolvedValue(
			answer( 200, {
				...art( '0,0,203200,0' ),
				safe: 'Part of your graphic is outside the safe area at the nose.',
				bare: 'Your graphic leaves the tail blank. Fill to edges covers the whole deck.',
				// As ArtView puts the three together (D-3545): the script says it, and joins nothing itself.
				spoken: '300 DPI at print size. It will print sharp. Part of your graphic is outside the safe area at the nose. Your graphic leaves the tail blank. Fill to edges covers the whole deck.',
			} )
		);
		await frame( shop, 'fit' );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( shop.graphicSaid ).toBe(
			'300 DPI at print size. It will print sharp. Part of your graphic is outside the safe area at the nose. Your graphic leaves the tail blank. Fill to edges covers the whole deck.'
		);
	} );

	it( 'says the resolution and the safe area, at most once a second, the last of them', async () => {
		const shop = state();
		sent.mockResolvedValue(
			answer( 200, {
				...art(
					'0,0,222250,0',
					'296 DPI at print size. It may print soft.'
				),
				safe: 'Part of your graphic is outside the safe area at the nose.',
				spoken: '296 DPI at print size. It may print soft. Part of your graphic is outside the safe area at the nose.',
			} )
		);
		await frame( shop, 'fill' );
		expect(
			JSON.parse( String( sent.mock.calls[ 0 ]?.[ 1 ]?.body ) )
		).toEqual( {
			kit: 7,
			deck: 9,
			frame: 'fill',
		} );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( shop.graphicSaid ).toBe(
			'296 DPI at print size. It may print soft. Part of your graphic is outside the safe area at the nose.'
		);
		let sets = 0;
		let value = shop.graphicSaid;
		Object.defineProperty( shop, 'graphicSaid', {
			get: () => value,
			set: ( words: string ) => {
				sets++;
				value = words;
			},
		} );
		say( shop, 'one' );
		say( shop, 'two' );
		await vi.advanceTimersByTimeAsync( SAYING - 1 );
		expect( shop.graphicSaid ).toContain( '296 DPI' );
		await vi.advanceTimersByTimeAsync( 1 );
		expect( shop.graphicSaid ).toBe( 'two' );
		expect( sets, 'said once, not once for each' ).toBe( 1 );
	} );
} );

describe( 'the upload', () => {
	/**
	 * The upload's form, holding a file or none.
	 *
	 * @param file The file, or null.
	 */
	function form( file: File | null ): HTMLFormElement {
		document.body.innerHTML =
			'<form><input type="file" name="cbuild_graphic_file" required></form>';
		const sentForm = document.querySelector( 'form' ) as HTMLFormElement;
		const input = sentForm.querySelector( 'input' ) as HTMLInputElement;
		Object.defineProperty( input, 'files', {
			value: null === file ? [] : [ file ],
		} );
		return sentForm;
	}

	it( 'sends the file, then places it with Fit to deck', async () => {
		const shop = state( false );
		editor( shop ).said = 'An earlier refusal.';
		sent.mockResolvedValueOnce(
			answer( 201, { token: 'b'.repeat( 32 ) } )
		).mockResolvedValueOnce(
			answer( 200, { ...art(), token: 'b'.repeat( 32 ) } )
		);
		const file = new File( [ 'png' ], 'deck.png', { type: 'image/png' } );
		await upload( shop, form( file ) );
		const [ url, init ] = sent.mock.calls[ 0 ] as [ string, RequestInit ];
		expect( url ).toBe( ROUTES.upload );
		expect( init.method ).toBe( 'POST' );
		expect( ( init.body as FormData ).get( 'graphic' ) ).toBe( file );
		expect( ( init.body as FormData ).get( 'kit' ) ).toBe( '7' );
		expect( init.headers ).toEqual( { 'X-CBuild-Nonce': 'n0nce' } );
		expect( sent.mock.calls[ 1 ]?.[ 0 ] ).toBe(
			ROUTES.place.replace( 'TOKEN', 'b'.repeat( 32 ) )
		);
		expect(
			JSON.parse( String( sent.mock.calls[ 1 ]?.[ 1 ]?.body ) )
		).toEqual( {
			kit: 7,
			deck: 9,
			frame: 'fit',
		} );
		expect( editor( shop ).art.shown ).toBe( true );
		expect( editor( shop ).said ).toBe( '' );
	} );

	it( 'empties the form once placed', async () => {
		const shop = state( false );
		sent.mockResolvedValueOnce(
			answer( 201, { token: 'b'.repeat( 32 ) } )
		).mockResolvedValueOnce( answer( 200, art() ) );
		const sentForm = form( new File( [ 'png' ], 'deck.png' ) );
		const emptied = vi.spyOn( sentForm, 'reset' );
		await upload( shop, sentForm );
		expect( emptied ).toHaveBeenCalled();
	} );

	it( 'places nothing for an answer with no token, or none at all', async () => {
		const shop = state( false );
		sent.mockResolvedValueOnce( answer( 201, { message: 'odd' } ) );
		await upload( shop, form( new File( [ 'x' ], 'a.png' ) ) );
		expect( editor( shop ).said ).toBe( 'odd' );
		sent.mockRejectedValueOnce( new TypeError( 'offline' ) );
		await upload( shop, form( new File( [ 'x' ], 'a.png' ) ) );
		expect( editor( shop ).said, 'the network failed' ).toBe( FAILED );
		editor( shop ).said = '';
		sent.mockResolvedValueOnce(
			new Response( 'not json', { status: 201 } )
		);
		await upload( shop, form( new File( [ 'x' ], 'a.png' ) ) );
		expect( editor( shop ).said, 'no answer it can read' ).toBe( FAILED );
		sent.mockResolvedValueOnce( answer( 201, {} ) );
		await upload( shop, form( new File( [ 'x' ], 'a.png' ) ) );
		expect( editor( shop ).said, 'an answer with no token' ).toBe( FAILED );
		expect( sent ).toHaveBeenCalledTimes( 4 );
	} );

	it( "says why an upload is refused, in the server's words", async () => {
		const shop = state( false );
		sent.mockResolvedValueOnce(
			answer( 413, {
				code: 'cbuild_graphic_bytes',
				message: 'That file is too large.',
			} )
		);
		await upload( shop, form( new File( [ 'x' ], 'big.png' ) ) );
		expect( editor( shop ).said ).toBe( 'That file is too large.' );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		// A web server over its own size limit answers 413 in its own page, which the script can't read (D-2222).
		sent.mockResolvedValueOnce(
			new Response( '<html>413 Request Entity Too Large</html>', {
				status: 413,
			} )
		);
		await upload( shop, form( new File( [ 'x' ], 'big.png' ) ) );
		expect( editor( shop ).said ).toBe( FAILED );
	} );

	// ALL-G-3 (D-2428): the refusal, drawn above the form, pushed the Upload button that kept focus under the phone's
	// bar on Storefront (WCAG 2.4.11, 2.5.8). Once it is drawn the control in focus is brought clear, by the page's
	// scroll padding, which holds the bar's height.
	it( 'brings the control in focus clear once a refusal is drawn, and only one in the form', async () => {
		const shop = state( false );
		const sentForm = form( new File( [ 'x' ], 'big.png' ) );
		const send = document.createElement( 'button' );
		sentForm.append( send );
		const outside = document.createElement( 'button' );
		document.body.append( sentForm, outside );
		const frames: FrameRequestCallback[] = [];
		vi.stubGlobal(
			'requestAnimationFrame',
			( drawn: FrameRequestCallback ) => frames.push( drawn )
		);
		const draw = () =>
			frames.splice( 0 ).forEach( ( drawn ) => drawn( 0 ) );
		const brought = vi.fn();
		send.scrollIntoView = brought;
		outside.scrollIntoView = brought;
		send.focus();
		sent.mockResolvedValueOnce(
			answer( 413, { message: 'That file is too large.' } )
		);
		await upload( shop, sentForm );
		expect(
			brought,
			'not before the refusal is drawn'
		).not.toHaveBeenCalled();
		draw();
		expect( brought ).toHaveBeenCalledTimes( 1 );
		expect( brought ).toHaveBeenCalledWith( { block: 'nearest' } );
		outside.focus();
		sent.mockResolvedValueOnce(
			answer( 413, { message: 'That file is too large.' } )
		);
		await upload( shop, sentForm );
		draw();
		expect( brought, 'focus outside the form' ).toHaveBeenCalledTimes( 1 );
		sentForm.remove();
		outside.remove();
	} );

	// The 1.9.0 audit's UX-4 (D-2254): an upload on its way is busy and, past a moment, says so; a second press of
	// Upload while it is on its way sends nothing.
	it( 'is busy while on its way, says so past a moment, and sends one file at a time', async () => {
		const shop = state( false );
		let answered: ( value: Response ) => void = () => undefined;
		sent.mockReturnValueOnce(
			new Promise< Response >( ( done ) => ( answered = done ) )
		).mockResolvedValueOnce( answer( 200, art() ) );
		const sentForm = form( new File( [ 'png' ], 'deck.png' ) );
		const first = upload( shop, sentForm );
		expect( shop.graphicSending ).toBe( true );
		await vi.advanceTimersByTimeAsync( BUSY - 1 );
		expect( editor( shop ).sending ).toBe( '' );
		await vi.advanceTimersByTimeAsync( 1 );
		expect( editor( shop ).sending ).toBe( UPLOADING );
		expect( shop.graphicSaid ).toBe( UPLOADING );
		await upload( shop, sentForm );
		expect( sent, 'a second press sends nothing' ).toHaveBeenCalledTimes(
			1
		);
		answered( answer( 201, { token: 'b'.repeat( 32 ) } ) );
		await first;
		expect( shop.graphicSending ).toBe( false );
		expect( editor( shop ).sending ).toBe( '' );
		expect( sent ).toHaveBeenCalledTimes( 2 );
		// A quick one says nothing, and a refused one is no longer busy.
		sent.mockResolvedValueOnce( answer( 413, { message: 'Too large.' } ) );
		await upload( shop, sentForm );
		await vi.advanceTimersByTimeAsync( BUSY );
		expect( editor( shop ).sending ).toBe( '' );
		expect( shop.graphicSending ).toBe( false );
	} );

	// Cowork's 1.10.0 review, #350 (D-3271): since 1.10.0 a file uploads as it is chosen (D-2749), so a second press is
	// a second file chosen, which went unsent and unsaid.
	it( 'refuses a second file chosen while one is on its way, in plain words, and places the first', async () => {
		const shop = state( false );
		let answered: ( value: Response ) => void = () => undefined;
		sent.mockReturnValueOnce(
			new Promise< Response >( ( done ) => ( answered = done ) )
		).mockResolvedValueOnce( answer( 200, art() ) );
		const first = upload( shop, form( new File( [ 'png' ], 'deck.png' ) ) );
		await upload( shop, form( new File( [ 'png' ], 'other.png' ) ) );
		expect( sent, 'the second is not sent' ).toHaveBeenCalledTimes( 1 );
		expect( editor( shop ).said, 'and is said' ).toBe( BUSY_WORDS );
		answered( answer( 201, { token: 'b'.repeat( 32 ) } ) );
		await first;
		expect( editor( shop ).art.shown ).toBe( true );
		expect( editor( shop ).said, 'gone once the first is placed' ).toBe(
			''
		);
	} );

	// Cowork's 1.10.0 review, #354 (D-3272): a file over the shop's limit was sent whole before the server refused it.
	it( "refuses a file over the shop's limit before sending it, in the server's words", async () => {
		const shop = state( false );
		const over = new File( [ 'x' ], 'big.png' );
		Object.defineProperty( over, 'size', { value: MOST + 1 } );
		const overForm = form( over );
		const control = document.createElement( 'button' );
		overForm.append( control );
		document.body.append( overForm );
		const brought = vi.fn();
		control.scrollIntoView = brought;
		control.focus();
		vi.stubGlobal(
			'requestAnimationFrame',
			( drawn: FrameRequestCallback ) => drawn( 0 )
		);
		await upload( shop, overForm );
		expect( sent ).not.toHaveBeenCalled();
		expect( editor( shop ).said ).toBe( OVER );
		expect( shop.graphicSending ).toBe( false );
		// The refusal is drawn above the form as the server's is, so the control in focus is brought clear (D-2428).
		expect(
			brought,
			'the control in focus is brought clear'
		).toHaveBeenCalledWith( { block: 'nearest' } );
		overForm.remove();
		const most = new File( [ 'x' ], 'most.png' );
		Object.defineProperty( most, 'size', { value: MOST } );
		sent.mockResolvedValueOnce(
			answer( 201, { token: 'b'.repeat( 32 ) } )
		).mockResolvedValueOnce( answer( 200, art() ) );
		await upload( shop, form( most ) );
		expect( sent, 'one at the limit is sent' ).toHaveBeenCalledTimes( 2 );
		expect( editor( shop ).said ).toBe( '' );
	} );

	// #302: once a slow upload's answer comes, "Uploading your image." goes from the polite status, so the next one is
	// said again; words said since are left.
	it( 'empties the status it filled once the answer comes, so the next upload is said again', async () => {
		const shop = state( false );
		let answered: ( value: Response ) => void = () => undefined;
		sent.mockReturnValueOnce(
			new Promise< Response >( ( done ) => ( answered = done ) )
		);
		const refused = upload(
			shop,
			form( new File( [ 'gif' ], 'deck.gif' ) )
		);
		await vi.advanceTimersByTimeAsync( BUSY );
		expect( shop.graphicSaid ).toBe( UPLOADING );
		answered( answer( 415, { message: 'Not a JPEG or PNG.' } ) );
		await refused;
		expect( shop.graphicSaid, "the refusal is the alert's" ).toBe( '' );
		sent.mockReturnValueOnce(
			new Promise< Response >( ( done ) => ( answered = done ) )
		);
		const next = upload( shop, form( new File( [ 'png' ], 'deck.png' ) ) );
		shop.graphicSaid = 'said since';
		answered( answer( 415, { message: 'Not a JPEG or PNG.' } ) );
		await next;
		expect( shop.graphicSaid, 'words said since are left' ).toBe(
			'said since'
		);
	} );

	// The refusal above the form is for the file before: it goes as the next one is sent, not once its answer comes.
	it( 'takes down an earlier refusal as soon as the next file is sent', async () => {
		const shop = state( false );
		editor( shop ).said = 'Too large.';
		let answered: ( value: Response ) => void = () => undefined;
		sent.mockReturnValueOnce(
			new Promise< Response >( ( done ) => ( answered = done ) )
		);
		const first = upload( shop, form( new File( [ 'png' ], 'deck.png' ) ) );
		expect( editor( shop ).said, 'while the file is on its way' ).toBe(
			''
		);
		answered( answer( 413, { message: 'Still too large.' } ) );
		await first;
		expect( editor( shop ).said ).toBe( 'Still too large.' );
	} );

	it( 'asks for a file where none is chosen', async () => {
		const shop = state( false );
		const empty = form( null );
		const asked = vi.spyOn( empty, 'reportValidity' );
		await upload( shop, empty );
		expect( asked ).toHaveBeenCalled();
		const unpicked = document.createElement( 'form' );
		unpicked.innerHTML = '<input type="file">';
		Object.defineProperty( unpicked.querySelector( 'input' ), 'files', {
			value: null,
		} );
		const askedAgain = vi.spyOn( unpicked, 'reportValidity' );
		await upload( shop, unpicked );
		expect( askedAgain ).toHaveBeenCalled();
		const bare = document.createElement( 'form' );
		const askedBare = vi.spyOn( bare, 'reportValidity' );
		await upload( shop, bare );
		expect( askedBare ).toHaveBeenCalled();
		expect( sent ).not.toHaveBeenCalled();
	} );
} );

describe( 'Remove graphic', () => {
	it( 'takes the graphic off the deck, focuses the file field and says so once', async () => {
		const shop = state();
		shop.graphicSaid = 'something';
		// What an earlier refusal said goes with the graphic (D-2253).
		editor( shop ).said = 'Your graphic could not be saved.';
		const field = document.createElement( 'input' );
		field.type = 'file';
		document.body.append( field );
		sent.mockResolvedValueOnce( new Response( null, { status: 204 } ) );
		await remove( shop, field );
		expect( editor( shop ).said ).toBe( '' );
		const [ url, init ] = sent.mock.calls[ 0 ] as [ string, RequestInit ];
		expect( url ).toBe( ROUTES.remove );
		expect( init.method ).toBe( 'DELETE' );
		expect( init.headers ).toEqual( {
			'Content-Type': 'application/json',
			'X-CBuild-Nonce': 'n0nce',
		} );
		expect( JSON.parse( String( init.body ) ) ).toEqual( { kit: 7 } );
		expect( editor( shop ).art.shown ).toBe( false );
		expect(
			field.ownerDocument.activeElement,
			'focus to the file field (D-2226)'
		).toBe( field );
		await vi.advanceTimersByTimeAsync( SAYING );
		expect( shop.graphicSaid ).toBe( REMOVED );
		field.remove();
	} );

	// The 1.9.0 audit's UX-3 (D-2253).
	it( "leaves it where the server refuses, or the network fails, and says why in the server's words or the view's", async () => {
		const shop = state();
		const field = document.createElement( 'input' );
		document.body.append( field );
		sent.mockResolvedValueOnce(
			answer( 403, { message: 'This page has been open too long.' } )
		);
		await remove( shop, field );
		expect( editor( shop ).art.shown ).toBe( true );
		expect( editor( shop ).said ).toBe(
			'This page has been open too long.'
		);
		sent.mockRejectedValueOnce( new TypeError( 'offline' ) );
		await remove( shop );
		expect( editor( shop ).art.shown ).toBe( true );
		expect( editor( shop ).said ).toBe( UNSAVED );
		expect( field.ownerDocument.activeElement ).not.toBe( field );
		await vi.advanceTimersByTimeAsync( SAYING );
		expect( shop.graphicSaid ).toBe( '' );
		field.remove();
	} );
} );

describe( 'drag and pinch', () => {
	/**
	 * A pointer on the deck, drawn 247.65 px across, so a pixel is 1,000 µm.
	 *
	 * @param id The pointer.
	 * @param x  Across.
	 * @param y  Down.
	 */
	function pointer( id: number, x: number, y: number ): Pointer {
		return { id, x, y, across: 247.65 };
	}

	it( 'drags the graphic with one pointer and sends it once lifted', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art( '10000,-20000,215900,0' ) ) );
		grab( shop, pointer( 1, 100, 100 ) );
		drag( shop, pointer( 1, 110, 80 ) );
		expect( editor( shop ).art.at ).toBe( '10000,-20000,215900,0' );
		drag( shop, pointer( 2, 0, 0 ) );
		expect( editor( shop ).art.at ).toBe( '10000,-20000,215900,0' );
		drop( shop, pointer( 1, 110, 80 ) );
		drop( shop, pointer( 1, 110, 80 ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		drag( shop, pointer( 1, 200, 200 ) );
		expect( editor( shop ).art.at ).toBe( '10000,-20000,215900,0' );
	} );

	it( 'scales the graphic with the spread of two pointers, its middle kept', () => {
		const shop = state();
		grab( shop, pointer( 1, 100, 100 ) );
		grab( shop, pointer( 2, 200, 100 ) );
		drag( shop, pointer( 2, 300, 100 ) );
		expect( editor( shop ).art.at ).toBe( '0,0,431800,0' );
		drag( shop, pointer( 1, 0, 100 ) );
		expect( editor( shop ).art.at ).toBe( '0,0,647700,0' );
		drop( shop, pointer( 2, 300, 100 ) );
		// The pointer left drags on from where it is now, not from where the pinch began.
		drag( shop, pointer( 1, 1, 100 ) );
		expect( editor( shop ).art.at ).toBe( '1000,0,647700,0' );
		drop( shop, pointer( 1, 1, 100 ) );
	} );

	it( 'leaves a pointer alone where the editor is gone', () => {
		const shop = state();
		const bare = { view: {} } as unknown as State;
		grab( shop, pointer( 7, 0, 0 ) );
		expect( () => drag( bare, pointer( 7, 5, 5 ) ) ).not.toThrow();
		expect( () => drop( bare, pointer( 7, 5, 5 ) ) ).not.toThrow();
		drop( shop, pointer( 7, 5, 5 ) );
	} );

	it( 'does not scale where the deck is not drawn', () => {
		const shop = state();
		grab( shop, { id: 5, x: 0, y: 0, across: 0 } );
		drag( shop, { id: 5, x: 40, y: 40, across: 0 } );
		expect( editor( shop ).art.at ).toBe( '0,0,215900,0' );
		drop( shop, { id: 5, x: 40, y: 40, across: 0 } );
	} );

	it( 'takes no pointer while nothing is placed', () => {
		const shop = state( false );
		grab( shop, pointer( 1, 0, 0 ) );
		drag( shop, pointer( 1, 50, 50 ) );
		expect( editor( shop ).art.at ).toBe( '0,0,215900,0' );
	} );
} );

describe( 'the picture and the 3D view (D-2162)', () => {
	it( 'take each placement the server answers at once, and forget the answer asked ahead', async () => {
		const shop = state();
		const deck = {
			texture: { top: null, bottom: '' },
			art: { x: 0, y: 0, width: 1, height: 1, turn: 0 },
		};
		( shop.view as { scene?: unknown } ).scene = { deck };
		sent.mockResolvedValue(
			answer( 200, {
				...art( '0,-3175,215900,90' ),
				styles: { ...art().styles, deck: 'rotate:90deg' },
			} )
		);
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( layer( shop )?.inner ).toBe( 'rotate:90deg' );
		expect( deck.art ).toEqual( {
			x: 0,
			y: -3175,
			width: 215900,
			height: 812800,
			turn: 90,
		} );
		expect( navigator.forget ).toHaveBeenCalledTimes( 1 );
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( "take a new graphic into the layer waiting for one, and the 3D deck's underside, with no new view", async () => {
		const shop = state();
		const layers = ( shop.view as unknown as Shown ).picture.board.layers;
		const deck = {
			texture: { top: null, bottom: '/deck.webp' },
			art: null,
		};
		( shop.view as { scene?: unknown } ).scene = { deck };
		sent.mockResolvedValue(
			answer( 200, {
				...art(),
				src: '/graphics/new',
				styles: { ...art().styles, deck: 'rotate:0deg' },
			} )
		);
		await frame( shop, 'fit' );
		expect( layers[ 1 ] ).toEqual( {
			key: 'graphic-1',
			src: '/graphics/new',
			width: 2550,
			height: 9600,
			inner: 'rotate:0deg',
		} );
		expect( deck.texture.bottom ).toBe( '/graphics/new' );
		expect( deck.art ).toEqual( art().place );
		expect( navigator.go ).not.toHaveBeenCalled();
		// A deck the picture draws no layer for, its photo in the board's place, has nothing to take it.
		layers.splice( 1, 1 );
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		expect( layers ).toHaveLength( 1 );
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( "take a new graphic into the deck's photo's place, where the deck is drawn by its photo (D-2250)", async () => {
		const shop = state();
		const items = [
			{ key: 'deck', art: { src: '', shape: '', inner: '' } },
			{ key: 'trucks' },
		];
		( shop.view as { picture?: unknown } ).picture = {
			board: { layers: [] },
			items,
		};
		sent.mockResolvedValue(
			answer( 200, {
				...art(),
				src: '/graphics/new',
				styles: {
					...art().styles,
					deck: 'rotate:0deg',
					shape: 'aspect-ratio:1/4',
				},
			} )
		);
		await frame( shop, 'fit' );
		expect( items ).toEqual( [
			{
				key: 'deck',
				art: {
					src: '/graphics/new',
					shape: 'aspect-ratio:1/4',
					inner: 'rotate:0deg',
				},
			},
			{ key: 'trucks' },
		] );
		expect( navigator.go ).not.toHaveBeenCalled();
		// Items with no photo in the board's place: none takes it, and the rest of the picture is still told.
		const plain = [ { key: 'trucks' } ];
		( shop.view as { picture?: unknown } ).picture = {
			board: { layers: [] },
			items: plain,
			description: '',
			graphic: 'Your own graphic is on the deck.',
		};
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		expect( plain ).toEqual( [ { key: 'trucks' } ] );
		expect(
			( shop.view.picture as { description?: string } ).description
		).toBe( 'Your own graphic is on the deck.' );
	} );

	// The 1.9.0 audit's UX-11 (D-2265): the picture's description, the caption and the canvas's name, says the graphic.
	it( "say the graphic in the picture's description once one is placed", async () => {
		const shop = state();
		const picture = {
			board: { layers: [] },
			description: 'The build so far: Deck: Signal.',
			graphic:
				'The build so far: Deck: Signal. Your own graphic is on the deck.',
		};
		( shop.view as { picture?: unknown } ).picture = picture;
		sent.mockResolvedValue( answer( 200, art() ) );
		await frame( shop, 'fit' );
		expect( picture.description ).toBe(
			'The build so far: Deck: Signal. Your own graphic is on the deck.'
		);
	} );

	it( 'leave a view with no picture, or no board, as it is', () => {
		for ( const picture of [ undefined, {} ] ) {
			const shop = state();
			( shop.view as { picture?: unknown } ).picture = picture;
			pictured( shop, art() as Parameters< typeof pictured >[ 1 ] );
			expect( ( shop.view as { picture?: unknown } ).picture ).toEqual(
				picture
			);
		}
	} );

	it( 'ask for the view again once the graphic is taken off', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, {} ) );
		await remove( shop );
		expect( navigator.forget ).toHaveBeenCalledTimes( 1 );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		const [ again ] = navigator.go.mock.calls[ 0 ] as [ Move ];
		expect( [ ...again.fields ] ).toEqual( [
			[ 'cbuild[deck]', '9' ],
			[ 'cbuild[step]', 'deck' ],
		] );
		expect( again.history ).toBe( 'replace' );
		expect( again.fallback() ).toBeUndefined();
	} );
} );

/**
 * Properties of the routes' answers, as the editor reads them (M20 item 4, D-2120): whatever comes back, any status and
 * any body, the editor says words, keeps a graphic it can draw, and nothing escapes as a throw.
 */
describe( 'any answer from the graphics routes', () => {
	/** A body: JSON of any shape, the shapes the editor looks into with fields of any type, or any text. */
	const body = fc.oneof(
		fc.jsonValue().map( ( value ) => JSON.stringify( value ) ),
		fc
			.record(
				{
					token: fc.jsonValue(),
					message: fc.jsonValue(),
					src: fc.jsonValue(),
					at: fc.jsonValue(),
					pixels: fc.jsonValue(),
					styles: fc.jsonValue(),
				},
				{ requiredKeys: [] }
			)
			.map( ( value ) => JSON.stringify( value ) ),
		// A graphic the editor can draw, whole or with fields of any type in place of its own: without it every
		// generated answer was one the editor refuses (ALL-R-6, D-2964).
		fc
			.record(
				{
					token: fc.jsonValue(),
					at: fc.jsonValue(),
					place: fc.jsonValue(),
					pixels: fc.jsonValue(),
					box: fc.jsonValue(),
					styles: fc.jsonValue(),
					guides: fc.jsonValue(),
				},
				{ requiredKeys: [] }
			)
			.map( ( over ) => JSON.stringify( { ...art(), ...over } ) ),
		fc.string()
	);
	// Any status a Response can carry with a body, the routes' own among them.
	const status = fc.oneof(
		fc.constantFrom( 200, 201, 400, 403, 404, 413, 429, 500 ),
		fc
			.integer( { min: 200, max: 599 } )
			.filter( ( code ) => ! [ 204, 205, 304 ].includes( code ) )
	);

	/**
	 * Whether the editor's graphic is one it can draw: the fields a move and the picture read, of their types.
	 *
	 * @param of The state.
	 */
	function drawable( of: State ): boolean {
		const shown = editor( of ).art as unknown as ReturnType< typeof art >;
		return (
			'string' === typeof shown.src &&
			'string' === typeof shown.at &&
			'string' === typeof shown.box &&
			'number' === typeof shown.pixels?.width &&
			'number' === typeof shown.place?.x &&
			'string' === typeof shown.styles?.deck &&
			'number' === typeof shown.guides?.bleed?.width
		);
	}

	it( 'leaves a placement or a framing with words and a graphic to draw', async () => {
		await fc.assert(
			fc.asyncProperty( status, body, async ( code, text ) => {
				const shop = state();
				sent.mockResolvedValue(
					new Response( text, { status: code } )
				);
				await frame( shop, 'fit' );
				expect( typeof editor( shop ).said ).toBe( 'string' );
				expect( drawable( shop ) ).toBe( true );
			} )
		);
	} );

	it( 'leaves an upload with words, and a token only where the server gave one', async () => {
		await fc.assert(
			fc.asyncProperty( status, body, async ( code, text ) => {
				const shop = state( false );
				const before = editor( shop ).art.token;
				sent.mockResolvedValueOnce(
					new Response( text, { status: code } )
				).mockResolvedValue( answer( 200, art() ) );
				document.body.innerHTML =
					'<form><input type="file" name="cbuild_graphic_file"></form>';
				const sentForm = document.querySelector(
					'form'
				) as HTMLFormElement;
				Object.defineProperty(
					sentForm.querySelector( 'input' ) as HTMLInputElement,
					'files',
					{ value: [ new File( [ 'x' ], 'a.png' ) ] }
				);
				await upload( shop, sentForm );
				expect( typeof editor( shop ).said ).toBe( 'string' );
				expect( typeof editor( shop ).art.token ).toBe( 'string' );
				// A refusal leaves the token as it was.
				expect(
					code < 300 || editor( shop ).art.token === before
				).toBe( true );
				expect( shop.graphicSending ).toBe( false );
			} )
		);
	} );

	// Each field the editor draws from, of the wrong type or missing with what holds it, refuses the answer (D-2644).
	it( 'takes an answer as lost where any field it draws from is not of its type', async () => {
		const wrong: [ string, ( drawn: ReturnType< typeof art > ) => void ][] =
			[
				...( [ 'src', 'at', 'box', 'token' ] as const ).map(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					] => [
						key,
						( drawn ) => {
							( drawn as Record< string, unknown > )[ key ] = 7;
						},
					]
				),
				...( [ 'deck', 'shape' ] as const ).map(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					] => [
						`styles.${ key }`,
						( drawn ) => {
							( drawn.styles as Record< string, unknown > )[
								key
							] = 7;
						},
					]
				),
				...( [ 'x', 'y', 'width', 'height', 'turn' ] as const ).map(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					] => [
						`place.${ key }`,
						( drawn ) => {
							( drawn.place as Record< string, unknown > )[
								key
							] = '7';
						},
					]
				),
				...( [ 'width', 'height' ] as const ).flatMap(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					][] => [
						[
							`pixels.${ key }`,
							( drawn ) => {
								( drawn.pixels as Record< string, unknown > )[
									key
								] = '7';
							},
						],
						[
							`guides.bleed.${ key }`,
							( drawn ) => {
								(
									drawn.guides.bleed as Record<
										string,
										unknown
									>
								 )[ key ] = '7';
							},
						],
					]
				),
				...( [ 'styles', 'place', 'pixels', 'guides' ] as const ).map(
					(
						key
					): [
						string,
						( drawn: ReturnType< typeof art > ) => void,
					] => [
						`${ key } missing`,
						( drawn ) => {
							delete (
								drawn as Partial< Record< string, unknown > >
							 )[ key ];
						},
					]
				),
				[
					'guides.bleed missing',
					( drawn ) => {
						delete (
							drawn.guides as Partial< Record< string, unknown > >
						 ).bleed;
					},
				],
			];
		const refused: string[] = [];
		for ( const [ name, spoil ] of wrong ) {
			const shop = state();
			const before = editor( shop ).art;
			const drawn = art( '0,3175,215900,0' );
			spoil( drawn );
			sent.mockResolvedValue( answer( 200, drawn ) );
			await frame( shop, 'fit' );
			if (
				UNSAVED === editor( shop ).said &&
				before === editor( shop ).art
			) {
				refused.push( name );
			}
		}
		expect( refused ).toEqual( wrong.map( ( [ name ] ) => name ) );
		const said: string[] = [];
		for ( const text of [ 'null', '7', '"art"' ] ) {
			const shop = state();
			sent.mockResolvedValue( new Response( text, { status: 200 } ) );
			await frame( shop, 'fit' );
			said.push( editor( shop ).said );
		}
		expect( said ).toEqual( [ UNSAVED, UNSAVED, UNSAVED ] );
	} );

	it( 'leaves Remove graphic with words, the graphic kept where it was refused', async () => {
		await fc.assert(
			fc.asyncProperty( status, body, async ( code, text ) => {
				const shop = state();
				sent.mockResolvedValue(
					new Response( text, { status: code } )
				);
				await remove( shop );
				expect( typeof editor( shop ).said ).toBe( 'string' );
				expect( editor( shop ).art.shown ).toBe( code >= 300 );
			} )
		);
	} );
} );
