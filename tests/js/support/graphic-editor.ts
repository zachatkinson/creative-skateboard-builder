import { navigator } from './nav-mock';
import { afterEach, beforeEach, vi } from 'vitest';
import { SAYING } from '../../../assets/src/builder/graphic/said';
import { NAME } from '../../../assets/src/builder/name';
import type { State } from '../../../assets/src/builder/shape';
import type * as Chunk from '../../../assets/src/builder/graphic/index';
import type * as ShownModule from '../../../assets/src/builder/graphic/shown';
import type * as Said from '../../../assets/src/builder/graphic/said';
import type * as Interactivity from './interactivity';

/**
 * The editor's modules, imported afresh before each test (F2-22): what one test leaves in them, a placement due, a
 * pointer held or the last time something was said, never reaches the next. The stand-in of
 * `@wordpress/interactivity` comes afresh with them, so a test gives the editor its config through `setConfig()` here.
 */
let fresh: {
	chunk: typeof Chunk;
	shown: typeof ShownModule;
	said: typeof Said;
	interactivity: typeof Interactivity;
};

/* The editor's functions a test calls, each the fresh module's. */
export const upload: typeof Chunk.upload = ( ...args ) =>
	fresh.chunk.upload( ...args );
export const remove: typeof Chunk.remove = ( ...args ) =>
	fresh.chunk.remove( ...args );
export const frame: typeof Chunk.frame = ( ...args ) =>
	fresh.chunk.frame( ...args );
export const move: typeof Chunk.move = ( ...args ) =>
	fresh.chunk.move( ...args );
export const dropped: typeof Chunk.dropped = ( ...args ) =>
	fresh.chunk.dropped( ...args );
export const grab: typeof Chunk.grab = ( ...args ) =>
	fresh.chunk.grab( ...args );
export const drag: typeof Chunk.drag = ( ...args ) =>
	fresh.chunk.drag( ...args );
export const drop: typeof Chunk.drop = ( ...args ) =>
	fresh.chunk.drop( ...args );
export const back: typeof Chunk.back = ( ...args ) =>
	fresh.chunk.back( ...args );
export const done: typeof Chunk.done = ( ...args ) =>
	fresh.chunk.done( ...args );
export const preview: typeof Chunk.preview = ( ...args ) =>
	fresh.chunk.preview( ...args );
export const pictured: typeof ShownModule.pictured = ( ...args ) =>
	fresh.shown.pictured( ...args );
export const again: typeof ShownModule.again = ( ...args ) =>
	fresh.shown.again( ...args );
export const say: typeof Said.say = ( ...args ) => fresh.said.say( ...args );
export const hush: typeof Said.hush = ( ...args ) => fresh.said.hush( ...args );

/**
 * Give the editor its config, as the page does.
 *
 * @param args The store's name and its config.
 */
export const setConfig: typeof Interactivity.setConfig = ( ...args ) =>
	fresh.interactivity.setConfig( ...args );

/** What the view says where an upload got no answer the script can read. */
export const FAILED =
	"Your image didn't reach the shop. Check your connection and that the file is 10 MB or less, then try again.";

/** What the editor says where a placement or Remove graphic got no answer it can read (D-2253). */
export const UNSAVED =
	"Your change didn't reach the shop. Check your connection, then try again.";

/** What the editor says while an upload is on its way (D-2254). */
export const UPLOADING = 'Uploading your image.';

/** What the editor says of a second file chosen while one is on its way (#350, D-3271). */
export const BUSY_WORDS =
	'One image is uploading. Choose another once it is placed.';

/** What the editor says of a file over the shop's limit, before it is sent (#354, D-3272). */
export const OVER =
	'This file is over 10 MB. Save a smaller copy and upload that.';

/** The shop's limit, in bytes. */
export const MOST = 10 * 1024 * 1024;

/** The refusal of a file of another type, and the pattern the share sent is said in (#390). */
export const WRONG =
	"This file isn't a JPEG or PNG image. Save it as one and upload it again.";
export const PERCENT = 'Uploading your image: %s sent.';

/** What Remove graphic says once (D-2226). */
export const REMOVED =
	'Graphic removed from the deck. You can upload another image.';

/** The parts of the view the editor's answers reach besides its own. */
export type Shown = {
	picture: {
		board: { layers: { key: string; src: string; inner: string }[] };
	};
};

/**
 * The editor's routes. The placeholder is not the server's own, so a script that wrote its own copy of it would send
 * the placement to the placeholder's address (FRT-311).
 */
export const ROUTES = {
	upload: 'https://shop.example/wp-json/cbuild/v1/graphics',
	place: 'https://shop.example/wp-json/cbuild/v1/graphics/{graphic}/placement',
	remove: 'https://shop.example/wp-json/cbuild/v1/graphics/placement',
	token: '{graphic}',
};

/**
 * A placed graphic as the server draws it.
 *
 * @param at    Its placement.
 * @param words Its resolution in words.
 */
export function art(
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
export function state( shown = true ): State {
	return {
		graphicSaid: '',
		graphicSending: false,
		graphicPreview: false,
		three: { open: false },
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
				wrong: WRONG,
				percent: PERCENT,
				chosen: '',
				thumb: '',
				progress: 0,
				dragged: false,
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
export function editor( of: State ) {
	return of.view.graphic as NonNullable< State[ 'view' ][ 'graphic' ] >;
}

/**
 * The graphic's layer in the picture of a state.
 *
 * @param of The state.
 */
export function layer( of: State ) {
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
export function answer( status: number, body: unknown ): Response {
	return new Response( JSON.stringify( body ), { status } );
}

/** The plugin's code for a refusal at each status, as its routes answer (GraphicAnswers, LimitAnswer; TJS-18). */
const REFUSED = {
	403: 'cbuild_graphic_nonce',
	413: 'cbuild_graphic_bytes',
	415: 'cbuild_graphic_type',
	422: 'cbuild_graphic_unreadable',
	429: 'cbuild_rate_limited',
	500: 'cbuild_graphic_unavailable',
} as const;

/**
 * A graphics route's refusal, with the code the server gives at that status.
 *
 * @param status  Its status.
 * @param message The plugin's words.
 * @param more    Any other field of the body.
 */
export function refused(
	status: keyof typeof REFUSED,
	message: string,
	more: Record< string, unknown > = {}
): Response {
	return answer( status, { ...more, code: REFUSED[ status ], message } );
}

export let sent: ReturnType< typeof vi.fn >;

/** The shares the stand-in request tells as it sends an upload, 0 to 1 (#390). */
export const shares: number[] = [];

/** How long the stand-in request waits before it tells each share, in milliseconds (#390). */
export const pace = { ms: 0 };

/**
 * A stand-in for the upload's request (#390, D-3826): it hands what it is asked to `sent`, as `fetch` is, so a test
 * reads an upload's address, method, headers and body as it reads any other ask, and tells the shares in `shares`
 * before the answer comes.
 */
class Request {
	upload: { onprogress: ( ( event: ProgressEvent ) => void ) | null } = {
		onprogress: null,
	};
	onload: ( () => void ) | null = null;
	onerror: ( () => void ) | null = null;
	onabort: ( () => void ) | null = null;
	status = 0;
	responseText = '';
	private method = '';
	private url = '';
	private headers: Record< string, string > = {};

	open( method: string, url: string ): void {
		this.method = method;
		this.url = url;
	}

	setRequestHeader( name: string, value: string ): void {
		this.headers[ name ] = value;
	}

	send( body: FormData ): void {
		Promise.resolve(
			( sent as unknown as typeof fetch )( this.url, {
				method: this.method,
				body,
				headers: this.headers,
			} )
		).then(
			async ( response: Response | null | undefined ) => {
				if ( ! response ) {
					this.onerror?.();
					return;
				}
				// What was sent is told as the answer comes, so a test holds the answer to tell it past a moment.
				for ( const share of shares ) {
					if ( pace.ms > 0 ) {
						await new Promise( ( told ) =>
							setTimeout( told, pace.ms )
						);
					}
					this.upload.onprogress?.( {
						lengthComputable: share >= 0,
						loaded: Math.max( 0, share ) * 100,
						total: 100,
					} as ProgressEvent );
				}
				this.status = response.status;
				this.responseText = await response.text();
				this.onload?.();
			},
			() => this.onerror?.()
		);
	}
}

/** Each test's clock starts well past the last thing an earlier test said. */
export let clock = 1_000_000;

export function resetEditor(): void {
	beforeEach( async () => {
		vi.resetModules();
		const [ chunk, shown, said, interactivity ] = await Promise.all( [
			import( '../../../assets/src/builder/graphic/index' ),
			import( '../../../assets/src/builder/graphic/shown' ),
			import( '../../../assets/src/builder/graphic/said' ),
			import( './interactivity' ),
		] );
		fresh = { chunk, shown, said, interactivity };
		vi.useFakeTimers();
		clock += 10 * SAYING;
		vi.setSystemTime( clock );
		sent = vi.fn();
		vi.stubGlobal( 'fetch', sent );
		vi.stubGlobal( 'XMLHttpRequest', Request );
		shares.length = 0;
		pace.ms = 0;
		navigator.forget.mockClear();
		navigator.go.mockClear();
		navigator.drop.mockClear();
	} );

	afterEach( () => {
		vi.useRealTimers();
		vi.unstubAllGlobals();
		vi.restoreAllMocks();
		// A test's config goes back after it, passed or not (ALL-L4-1).
		setConfig( NAME, {} );
	} );
}
