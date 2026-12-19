/**
 * The store's side of See it at real size (M16): once the 3D view is open, where the kit offers it and the device's
 * own test says Quick Look, AR's chunk is loaded and its model made before the button shows (D-903, D-908, D-1038);
 * the press opens it; the view's close gives everything back; a chunk that fails says so (D-912).
 */
import {
	afterEach,
	beforeEach,
	describe,
	expect,
	it,
	onTestFinished,
	vi,
} from 'vitest';
import { setConfig, setElement, stores } from './support/interactivity';
import { NAME } from '../../assets/src/builder/name';
import { reset } from '../../assets/src/builder/reset';
import '../../assets/src/builder/view';
import { scene } from './support/scene';
import { putBack } from './support/put-back';

const quick = {
	changed: vi.fn(),
	offer: vi.fn(),
	press: vi.fn( () => true ),
	close: vi.fn(),
};

const session = {
	changed: vi.fn(),
	press: vi.fn( () => true ),
	turn: vi.fn(),
	exit: vi.fn(),
	close: vi.fn(),
};

const gl = { name: 'gl' };
const back = vi.fn();

/**
 * Hear `cbuild:ar` on the document, as a shop's analytics would.
 */
function hear(): unknown[] {
	const heard: unknown[] = [];
	// Taken off once the test has finished, so a later test hears only its own (ALL-L5-6).
	const listening = new AbortController();
	onTestFinished( () => listening.abort() );
	document.addEventListener(
		'cbuild:ar',
		( event ) => heard.push( ( event as CustomEvent ).detail ),
		{ signal: listening.signal }
	);
	return heard;
}

const board = { name: 'board' };

/**
 * The page, its review offering Quick Look's banner to add the build to the cart (ALL-L-1).
 */
function bannered(): { action: string; title: string; price: string } {
	page();
	const banner = {
		action: 'Add to cart',
		title: 'Complete',
		price: '$184.00',
	};
	( state.view.review as Record< string, unknown > ).banner = banner;
	return banner;
}

/** Whether the device's pointer is fine, as a mouse is: a desktop's. */
let fine = false;

const drawn = {
	show: vi.fn(),
	look: vi.fn(),
	nudge: vi.fn(),
	play: vi.fn( () => Promise.resolve( true ) ),
	close: vi.fn(),
	board: vi.fn( () => board ),
	lend: vi.fn( () => back ),
	gl,
};

const loaded = vi.hoisted( () => ( { quickLook: vi.fn(), webXr: vi.fn() } ) );

const opened = vi.hoisted( () => ( {
	open: vi.fn(),
	tricks: {},
	ar: vi.fn(),
	source: vi.fn(),
} ) );

const route = vi.hoisted( () => ( { offered: vi.fn() } ) );

const coder = vi.hoisted( () => ( { qr: vi.fn() } ) );

vi.mock( '../../assets/src/builder/three/index', () => opened );
vi.mock( '../../assets/src/builder/ar-offered', () => route );
vi.mock( '../../assets/src/builder/qr', () => coder );

interface Needs {
	anchor: HTMLAnchorElement;
	board: () => unknown;
	offer: { link: string; banner: unknown };
	ready: ( missing: string[] ) => void;
	failed: ( why?: unknown ) => void;
	tapped: () => void;
	stale?: () => void;
}

interface XrNeeds {
	xr: unknown;
	overlay: HTMLElement;
	renderer: unknown;
	board: () => unknown;
	lend: () => () => void;
	ready: ( missing: string[] ) => void;
	opened: () => void;
	said: ( said: 'floor' | 'placed' | null ) => void;
	failed: ( why?: unknown ) => void;
	denied: () => void;
	permissions?: unknown;
	ended: () => void;
}

interface Defined {
	state: {
		view: Record< string, unknown >;
		status: string;
		three: {
			open: boolean;
			loading: boolean;
			failed: boolean;
			playing: boolean;
		};
		ar: {
			ready: boolean;
			plain: boolean;
			failed: boolean;
			busy: boolean;
			desk: boolean;
			denied: boolean;
			copied: string;
			qr: string;
			link: string;
			said: string;
		};
		readonly arShown: boolean;
		readonly arPointing: boolean;
		readonly arPlaced: boolean;
	};
	actions: {
		three: () => Promise< void >;
		ar: () => Promise< void >;
		arCopy: () => Promise< void >;
		arTurnLeft: () => void;
		arTurnRight: () => void;
		arExit: () => void;
		add: ( event: SubmitEvent ) => Promise< void >;
	};
	callbacks: { init: () => void; scene: () => void };
}

const { state, actions, callbacks } = stores.get( NAME )!.definition as Defined;

/**
 * The builder with its 3D view and AR's block, as the server renders them, and the store started on it.
 *
 * @param anchor Whether the page has AR's anchor.
 */
function page( anchor = true ): HTMLAnchorElement | null {
	document.body.innerHTML = `
		<div class="cbuild">
			<p class="cbuild__status"></p>
			<button type="button" class="cbuild-3d__open">View in 3D</button>
			<div class="cbuild-3d__stage">
				<canvas class="cbuild-3d__canvas" tabindex="0"></canvas>
				<div class="cbuild-3d__ar">
					<button type="button" class="cbuild-3d__ar-button">See it at real size</button>
					${ anchor ? '<a class="cbuild-3d__ar-anchor" rel="ar" hidden><img alt=""></a>' : '' }
					<div class="cbuild-3d__ar-overlay"><button type="button">Exit</button></div>
				</div>
				<p class="cbuild-3d__ar-note"><span class="cbuild-3d__ar-denied" hidden> Allow this site to use the camera to see the board at real size, then try again. </span><span class="cbuild-3d__ar-busy" hidden> Getting the board ready. </span></p>
				<p class="cbuild-3d__ar-failed" hidden> The board can't be shown at real size on this device. </p>
			</div>
			<p class="cbuild-3d__failed">The 3D view can't be shown here.</p>
			<form id="cbuild-review-form"></form>
			<dialog class="cbuild-3d__qr"><input class="cbuild-3d__qr-link" readonly></dialog>
		</div>`;
	setElement( document.querySelector< HTMLElement >( '.cbuild__status' ) );
	callbacks.init();
	return document.querySelector( 'a' );
}

/**
 * Let every promise waiting settle.
 */
const settle = async (): Promise< void > => {
	for ( let i = 0; i < 10; i++ ) {
		await Promise.resolve();
	}
};

/**
 * What the store gave Quick Look.
 */
const needs = (): Needs => loaded.quickLook.mock.calls[ 0 ]![ 0 ] as Needs;

/**
 * What the store gave WebXR.
 */
const xrNeeds = (): XrNeeds => loaded.webXr.mock.calls[ 0 ]![ 0 ] as XrNeeds;

beforeEach( () => {
	reset();
	vi.clearAllMocks();
	opened.open.mockImplementation( () => drawn );
	opened.ar.mockResolvedValue( loaded );
	opened.source.mockReturnValue( { url: '', foreign: false } );
	loaded.quickLook.mockReturnValue( quick );
	quick.press.mockReturnValue( true );
	loaded.webXr.mockReturnValue( session );
	route.offered.mockResolvedValue( 'quicklook' );
	state.three = {
		open: false,
		loading: false,
		failed: false,
		playing: false,
	};
	state.ar = {
		ready: false,
		plain: false,
		failed: false,
		busy: false,
		desk: false,
		denied: false,
		copied: '',
		qr: '',
		link: '',
		said: '',
	};
	coder.qr.mockReturnValue( 'data:image/svg+xml;base64,QR' );
	putBack( window, 'matchMedia' );
	putBack( HTMLDialogElement.prototype, 'showModal' );
	window.matchMedia = vi.fn( ( query: string ) => ( {
		matches: '(pointer: fine)' === query && fine,
	} ) ) as never;
	fine = false;
	HTMLDialogElement.prototype.showModal = vi.fn();
	state.status = '';
	( state as unknown as { added: boolean } ).added = false;
	state.view = {
		kit: 77,
		step: { slot: 'deck' },
		picture: { turnable: true, turned: false },
		scene: scene(),
		three: { ar: true },
		review: {
			link: 'https://shop.test/build/?cbuild[deck]=7#x',
			shares: true,
		},
	};
	Element.prototype.scrollIntoView = vi.fn();
} );

afterEach( () => {
	document.body.innerHTML = '';
	vi.restoreAllMocks();
} );

describe( 'See it at real size', () => {
	it( 'asks the device with the template’s anchor once the view is open, and gives Quick Look the view’s board', async () => {
		const anchor = page();
		await actions.three();
		await settle();
		expect( route.offered ).toHaveBeenCalledTimes( 1 );
		expect( route.offered.mock.calls[ 0 ]![ 0 ] ).toBe( window.navigator );
		expect( route.offered.mock.calls[ 0 ]![ 1 ] ).toBe( anchor );
		expect( opened.ar ).toHaveBeenCalledTimes( 1 );
		expect( needs().anchor ).toBe( anchor );
		expect( needs().board() ).toBe( board );
		expect( needs().offer ).toEqual( {
			link: 'https://shop.test/build/?cbuild[deck]=7#x',
			banner: null,
		} );
		// Until the first model is ready, the button stays unseen.
		expect( state.ar.ready ).toBe( false );
		needs().ready( [] );
		expect( state.ar ).toMatchObject( {
			ready: true,
			plain: false,
			failed: false,
		} );
	} );

	it( 'tells Quick Look when the view changes, through the 3D view’s own hook', async () => {
		page();
		await actions.three();
		await settle();
		opened.open.mock.calls[ 0 ]![ 0 ].changed();
		expect( quick.changed ).toHaveBeenCalledTimes( 1 );
	} );

	// WebXR's overlay is WebXR's alone: a page a theme has changed without it still offers Quick Look.
	it( 'offers Quick Look where the page has no WebXR overlay', async () => {
		const anchor = page();
		document.querySelector( '.cbuild-3d__ar-overlay' )!.remove();
		await actions.three();
		await settle();
		expect( opened.ar ).toHaveBeenCalledTimes( 1 );
		expect( needs().anchor ).toBe( anchor );
	} );

	it( 'tells nothing when the view changes before AR is ready', async () => {
		page();
		route.offered.mockResolvedValue( null );
		await actions.three();
		await settle();
		expect( () =>
			opened.open.mock.calls[ 0 ]![ 0 ].changed()
		).not.toThrow();
		expect( quick.changed ).not.toHaveBeenCalled();
	} );

	// F1 (#211, D-1850): a deck alone sends the build at the step shown, as the server wrote AR's link, not the
	// review's, which a phone opened as an error.
	it( 'sends the build as it stands, at the step the server gave AR, not the review’s link', async () => {
		page();
		state.view.review = {
			link: 'https://shop.test/build/?cbuild[deck]=7&cbuild[step]=review',
			arLink: 'https://shop.test/build/?cbuild[deck]=7&cbuild[step]=trucks',
			shares: true,
			page: 'https://shop.test/build/',
		};
		await actions.three();
		await settle();
		expect( needs().offer.link ).toBe(
			'https://shop.test/build/?cbuild[deck]=7&cbuild[step]=trucks'
		);
	} );

	// A page a cache kept from 1.7.0 has no AR link: the review's, as 1.7.0 sent.
	it( 'sends the review’s link where the view has no AR link of its own', async () => {
		page();
		state.view.review = {
			link: 'https://shop.test/build/?cbuild[deck]=7&cbuild[step]=review',
			shares: true,
		};
		await actions.three();
		await settle();
		expect( needs().offer.link ).toBe(
			'https://shop.test/build/?cbuild[deck]=7&cbuild[step]=review'
		);
	} );

	it( 'sends the builder page’s link where the kit offers no shared link (D-902)', async () => {
		page();
		state.view.review = {
			link: 'https://shop.test/build/?cbuild[deck]=7#x',
			shares: false,
			page: 'https://shop.test/build/',
		};
		await actions.three();
		await settle();
		expect( needs().offer.link ).toBe( 'https://shop.test/build/' );
	} );

	// S5-6: on plain permalinks the builder page is its query, which the link's origin and path alone lose.
	it( 'sends the builder page as the server wrote it on plain permalinks, ?page_id=42', async () => {
		page();
		state.view.review = {
			link: 'https://shop.test/?page_id=42&cbuild[deck]=7',
			shares: false,
			page: 'https://shop.test/?page_id=42',
		};
		await actions.three();
		await settle();
		expect( needs().offer.link ).toBe( 'https://shop.test/?page_id=42' );
	} );

	it( 'sends the page’s own address where the view has no review', async () => {
		page();
		delete state.view.review;
		await actions.three();
		await settle();
		expect( needs().offer.link ).toBe( window.location.href );
	} );

	it( 'says the deck is plain only where its texture is missing and its graphic is on another site (D-905)', async () => {
		page();
		const view = scene();
		view.deck.texture = {
			top: null,
			bottom: 'https://cdn.test/graphic.png',
		};
		state.view.scene = view;
		await actions.three();
		await settle();
		opened.source.mockReturnValue( { url: '', foreign: true } );
		needs().ready( [ 'wheels' ] );
		expect( state.ar.plain ).toBe( false );
		needs().ready( [ 'deck' ] );
		expect( state.ar.plain ).toBe( true );
		expect( opened.source ).toHaveBeenLastCalledWith(
			'https://cdn.test/graphic.png',
			window.location.href
		);
		opened.source.mockReturnValue( { url: '', foreign: false } );
		needs().ready( [ 'deck' ] );
		expect( state.ar.plain ).toBe( false );
		opened.source.mockReturnValue( null );
		needs().ready( [ 'deck' ] );
		expect( state.ar.plain ).toBe( false );
	} );

	it( 'reads no graphic where the view has no scene', async () => {
		page();
		await actions.three();
		await settle();
		state.view.scene = null;
		needs().ready( [ 'deck' ] );
		expect( opened.source ).toHaveBeenCalledWith(
			undefined,
			window.location.href
		);
	} );

	it( 'opens what is ready on the press, and a press before it does nothing', async () => {
		page();
		actions.ar();
		expect( quick.press ).not.toHaveBeenCalled();
		await actions.three();
		await settle();
		actions.ar();
		expect( quick.press ).toHaveBeenCalledTimes( 1 );
	} );

	// F2 (#212, D-1852): from a change after a model was made until the next, the button says it is busy and stays.
	it( 'says the button is busy while Quick Look makes the board after a change, and frees it once made', async () => {
		page();
		await actions.three();
		await settle();
		needs().ready( [] );
		expect( state.ar ).toMatchObject( { ready: true, busy: false } );
		needs().stale!();
		expect( state.ar ).toMatchObject( { ready: true, busy: true } );
		expect( state.arShown ).toBe( true );
		needs().ready( [] );
		expect( state.ar.busy ).toBe( false );
		needs().stale!();
		await actions.three();
		expect( state.ar.busy ).toBe( false );
	} );

	// The auditor's minor (D-2011): a press while the board is being made opened nothing and said nothing for up to
	// 10 s. It says so once in the status, and again only once the board has changed again after it was made.
	it( 'says the board is being made, once, when pressed while busy, and opens nothing', async () => {
		page();
		await actions.three();
		await settle();
		needs().ready( [] );
		needs().stale!();
		// Quick Look's own press refuses a stale board (quicklook.ts).
		quick.press.mockReturnValue( false );
		state.status = '';
		await actions.ar();
		expect( state.status ).toBe( 'Getting the board ready.' );
		state.status = 'Something else said.';
		await actions.ar();
		expect( state.status, 'once while busy' ).toBe(
			'Something else said.'
		);
		needs().ready( [] );
		needs().stale!();
		await actions.ar();
		expect( state.status, 'a new wait says it again' ).toBe(
			'Getting the board ready.'
		);
		needs().ready( [] );
		quick.press.mockReturnValue( true );
		state.status = '';
		await actions.ar();
		expect(
			state.status,
			'made: the press opens it, and says nothing of waiting'
		).toBe( '' );
	} );

	it( 'gives everything back and hides the button when the view closes', async () => {
		page();
		await actions.three();
		await settle();
		needs().ready( [ 'deck' ] );
		state.ar.plain = true;
		await actions.three();
		expect( quick.close ).toHaveBeenCalledTimes( 1 );
		expect( state.ar ).toMatchObject( {
			ready: false,
			plain: false,
			failed: false,
		} );
		actions.ar();
		expect( quick.press ).not.toHaveBeenCalled();
		expect( needs().board() ).toBeNull();
	} );

	it( 'hides the button and says so when the model fails (D-912)', async () => {
		page();
		await actions.three();
		await settle();
		needs().ready( [] );
		needs().failed();
		expect( state.ar ).toMatchObject( {
			ready: false,
			plain: false,
			failed: true,
		} );
	} );

	// The milestone 16 review, A3 and A11: the failure line was only seen, its reason dropped, and the focus left on a
	// button that hid.
	it( 'says the failure line through the status, warns why, and takes the focus from the button to the canvas', async () => {
		const warn = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => undefined );
		page();
		await actions.three();
		await settle();
		needs().ready( [] );
		document
			.querySelector< HTMLElement >( '.cbuild-3d__ar-button' )!
			.focus();
		const why = new Error( 'export' );
		needs().failed( why );
		expect( state.status ).toBe(
			"The board can't be shown at real size on this device."
		);
		expect( warn ).toHaveBeenCalledWith(
			'See it at real size failed (quick-look).',
			why
		);
		const canvas = document.querySelector( '.cbuild-3d__canvas' )!;
		expect( canvas.ownerDocument.activeElement ).toBe( canvas );
	} );

	it( 'leaves the focus where it is when it was not in AR’s block', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		page();
		await actions.three();
		await settle();
		const other =
			document.querySelector< HTMLElement >( '.cbuild-3d__open' )!;
		other.focus();
		needs().failed( new Error( 'export' ) );
		expect( other.ownerDocument.activeElement ).toBe( other );
	} );

	it( 'says nothing and moves nothing where the page has no failure line or no canvas', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		page();
		await actions.three();
		await settle();
		document.querySelector( '.cbuild-3d__ar-failed' )!.remove();
		document.querySelector( '.cbuild-3d__canvas' )!.remove();
		const button = document.querySelector< HTMLElement >(
			'.cbuild-3d__ar-button'
		)!;
		button.focus();
		state.status = 'Before.';
		expect( () => needs().failed() ).not.toThrow();
		expect( state.status ).toBe( '' );
		expect( state.ar.failed ).toBe( true );
	} );

	// The milestone 16 review, A10: once failed, a part's change showed the button beside "can't be shown".
	it( 'shows no button while it has failed, and forgets the failure once a model is ready or the view closes', async () => {
		vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
		page();
		await actions.three();
		await settle();
		needs().ready( [] );
		needs().failed();
		expect( state.arShown ).toBe( false );
		state.ar.ready = true;
		expect( state.arShown ).toBe( false );
		needs().ready( [] );
		expect( state.ar ).toMatchObject( { ready: true, failed: false } );
		expect( state.arShown ).toBe( true );
		needs().failed();
		await actions.three();
		expect( state.ar.failed ).toBe( false );
	} );

	it( 'says so, with no button, where AR’s chunk does not load (D-908)', async () => {
		const warn = vi
			.spyOn( console, 'warn' )
			.mockImplementation( () => undefined );
		page();
		const offline = new Error( 'offline' );
		opened.ar.mockRejectedValue( offline );
		await actions.three();
		await settle();
		expect( warn ).toHaveBeenCalledWith(
			'See it at real size failed (quick-look).',
			offline
		);
		expect( state.status ).toBe(
			"The board can't be shown at real size on this device."
		);
		expect( state.ar ).toMatchObject( {
			ready: false,
			plain: false,
			failed: true,
		} );
		expect( loaded.quickLook ).not.toHaveBeenCalled();
	} );

	it( 'loads nothing where the device has no AR', async () => {
		page();
		route.offered.mockResolvedValue( null );
		await actions.three();
		await settle();
		expect( opened.ar ).not.toHaveBeenCalled();
	} );

	it( 'asks nothing where the kit turns it off, or the page has no anchor', async () => {
		page();
		state.view.three = { ar: false };
		await actions.three();
		await settle();
		page( false );
		state.view.three = { ar: true };
		await actions.three();
		await actions.three();
		await settle();
		delete state.view.three;
		await actions.three();
		await actions.three();
		await settle();
		expect( route.offered ).not.toHaveBeenCalled();
	} );

	it( 'loads nothing where the view closed while the device was asked', async () => {
		page();
		let answer: ( value: string ) => void = () => undefined;
		route.offered.mockReturnValue(
			new Promise( ( done ) => {
				answer = done;
			} )
		);
		await actions.three();
		await actions.three();
		answer( 'quicklook' );
		await settle();
		expect( opened.ar ).not.toHaveBeenCalled();
	} );

	it( 'starts nothing where the view closed while the chunk loaded', async () => {
		page();
		let arrive: ( value: unknown ) => void = () => undefined;
		opened.ar.mockReturnValue(
			new Promise( ( done ) => {
				arrive = done;
			} )
		);
		await actions.three();
		await settle();
		await actions.three();
		arrive( loaded );
		await settle();
		expect( loaded.quickLook ).not.toHaveBeenCalled();
	} );

	it( 'offers Quick Look’s banner where the build can go to the cart, and each new view’s offer (D-1044)', async () => {
		const banner = bannered();
		await actions.three();
		await settle();
		expect( needs().offer.banner ).toBe( banner );
		state.view.review = {
			link: 'https://shop.test/b/',
			shares: true,
			banner: null,
		};
		callbacks.scene();
		expect( quick.offer ).toHaveBeenCalledWith( {
			link: 'https://shop.test/b/',
			banner: null,
		} );
	} );

	// F4 (#214, D-1853): once the build is in the cart, the banner's Add to cart would add a second; it goes until the
	// build changes, whose new view brings it back.
	it( 'leaves the banner off once the build is in the cart, until a new view', async () => {
		const banner = bannered();
		( state as unknown as { added: boolean } ).added = true;
		await actions.three();
		await settle();
		expect( needs().offer.banner ).toBeNull();
		callbacks.scene();
		expect( quick.offer ).toHaveBeenLastCalledWith(
			expect.objectContaining( { banner: null } )
		);
		( state as unknown as { added: boolean } ).added = false;
		callbacks.scene();
		expect( quick.offer ).toHaveBeenLastCalledWith(
			expect.objectContaining( { banner } )
		);
	} );

	// TEST-2 (the 1.8.0 release audit): F4 was held only by the browser test; this one adds as the review's form does.
	it( 'offers Quick Look the build again once the add answers, its banner off', async () => {
		const banner = bannered();
		await actions.three();
		await settle();
		expect( needs().offer.banner ).toBe( banner );
		const cart = window.location.origin + '/wp-json/wc/store/v1/cart';
		setConfig( NAME, { cart } );
		vi.stubGlobal( 'fetch', ( input: string ) =>
			Promise.resolve(
				input === cart
					? new Response( '{}', { headers: { Nonce: 'n' } } )
					: new Response( '{}', { status: 201 } )
			)
		);
		const form = document.querySelector< HTMLFormElement >(
			'#cbuild-review-form'
		)!;
		form.innerHTML =
			'<input type="hidden" name="add-to-cart" value="77"><input type="hidden" name="cbuild[picks][deck]" value="7">';
		setElement( form );
		quick.offer.mockClear();
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		vi.unstubAllGlobals();
		expect( quick.offer ).toHaveBeenCalledOnce();
		expect( quick.offer ).toHaveBeenLastCalledWith(
			expect.objectContaining( { banner: null } )
		);
	} );

	it( 'offers nothing on a new view before AR is ready', () => {
		page();
		callbacks.scene();
		expect( quick.offer ).not.toHaveBeenCalled();
	} );

	it( 'sends the review’s form when the banner is tapped, as Add to cart does (D-1044)', async () => {
		page();
		const form = document.querySelector( 'form' )!;
		const sent = vi.fn();
		form.requestSubmit = sent;
		await actions.three();
		await settle();
		needs().tapped();
		expect( sent ).toHaveBeenCalledTimes( 1 );
		form.remove();
		expect( () => needs().tapped() ).not.toThrow();
		// A tap that comes once the builder has gone sends nothing.
		const tap = needs().tapped;
		reset();
		expect( () => tap() ).not.toThrow();
	} );

	// D-911: once on open and once on failure, with the kit, the mode and which, and nothing else.
	it( 'tells the page it opened, once a press has handed the model to Quick Look', async () => {
		const heard = hear();
		page();
		await actions.three();
		await settle();
		quick.press.mockReturnValueOnce( false );
		actions.ar();
		expect( heard ).toEqual( [] );
		actions.ar();
		expect( heard ).toEqual( [
			{ kit: 77, mode: 'quick-look', outcome: 'opened' },
		] );
	} );

	it( 'tells the page it failed where the model fails, or AR’s chunk does not load', async () => {
		const heard = hear();
		page();
		await actions.three();
		await settle();
		needs().failed();
		expect( heard ).toEqual( [
			{ kit: 77, mode: 'quick-look', outcome: 'failed' },
		] );
		// A failure once the builder has gone tells no one, and throws nothing.
		const fail = needs().failed;
		reset();
		expect( () => fail() ).not.toThrow();
		expect( heard ).toHaveLength( 1 );
		// reset() closes the 3D view as the view's own close does, so the next press opens it again.
		page();
		opened.ar.mockRejectedValue( new Error( 'offline' ) );
		await actions.three();
		await settle();
		expect( heard ).toHaveLength( 2 );
		expect( heard[ 1 ] ).toEqual( {
			kit: 77,
			mode: 'quick-look',
			outcome: 'failed',
		} );
	} );

	it( 'tells nothing of AR when the 3D view itself fails', async () => {
		const heard = hear();
		page();
		opened.open.mockImplementation( () => {
			throw new Error( 'no WebGL 2' );
		} );
		await actions.three();
		await settle();
		expect( heard ).toEqual( [] );
		// Nor is the device asked about AR for a view that never drew.
		expect( route.offered ).not.toHaveBeenCalled();
		drawn.show.mockImplementationOnce( () => {
			throw new Error( 'lost' );
		} );
		opened.open.mockImplementation( () => drawn );
		await actions.three();
		await settle();
		expect( state.three.failed ).toBe( true );
		expect( route.offered ).not.toHaveBeenCalled();
	} );

	// The options audit's N2 (D-1045): a canvas a plugin veils would be shown sharp at real size.
	it( 'shows the button once ready, unless a plugin veils the canvas', () => {
		expect( state.arShown ).toBe( false );
		state.ar.ready = true;
		expect( state.arShown ).toBe( true );
		state.view.three = { ar: true, veiled: true };
		expect( state.arShown ).toBe( false );
		state.view.three = { ar: true, veiled: false };
		expect( state.arShown ).toBe( true );
		delete state.view.three;
		expect( state.arShown ).toBe( true );
	} );

	// Zach's N1 (1 December): on a desktop, where the device says no, the button offers the build's link as a QR code.
	describe( 'on a desktop', () => {
		it( 'offers the QR code where the device has no AR and a fine pointer, and loads no AR code', async () => {
			fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			expect( state.ar.desk ).toBe( true );
			expect( state.arShown ).toBe( true );
			expect( opened.ar ).not.toHaveBeenCalled();
		} );

		it( 'offers nothing on a phone with no AR', async () => {
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			expect( state.ar.desk ).toBe( false );
			expect( state.arShown ).toBe( false );
		} );

		it( 'offers nothing where the view closed while the device was asked', async () => {
			fine = true;
			page();
			let answer: ( value: null ) => void = () => undefined;
			route.offered.mockReturnValue(
				new Promise( ( done ) => {
					answer = done;
				} )
			);
			await actions.three();
			await actions.three();
			answer( null );
			await settle();
			expect( state.ar.desk ).toBe( false );
		} );

		it( 'opens the dialog on the press, with the link and its code, and no event', async () => {
			fine = true;
			const heard = hear();
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			state.ar.copied = 'Link copied.';
			await actions.ar();
			const dialog = document.querySelector( 'dialog' )!;
			expect( dialog.showModal ).toHaveBeenCalledTimes( 1 );
			expect( state.ar.link ).toBe(
				'https://shop.test/build/?cbuild[deck]=7#x'
			);
			expect( coder.qr ).toHaveBeenCalledWith( state.ar.link );
			expect( state.ar.copied ).toBe( '' );
			expect( state.ar.qr ).toBe( 'data:image/svg+xml;base64,QR' );
			expect( quick.press ).not.toHaveBeenCalled();
			expect( heard ).toEqual( [] );
		} );

		it( 'gives the focus back to its button when the dialog closes, as Safari never focused it', async () => {
			fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			await actions.ar();
			const dialog = document.querySelector( 'dialog' )!;
			const opener = document.querySelector< HTMLElement >(
				'.cbuild-3d__ar-button'
			)!;
			const other =
				document.querySelector< HTMLElement >( '.cbuild-3d__open' )!;
			other.focus();
			dialog.dispatchEvent( new Event( 'close' ) );
			expect( dialog.ownerDocument.activeElement ).toBe( opener );
			// Once: a later close, of a dialog opened another way, leaves the focus where it is.
			other.focus();
			dialog.dispatchEvent( new Event( 'close' ) );
			expect( dialog.ownerDocument.activeElement ).toBe( other );
		} );

		it( 'keeps the link, with no code, where the code can’t be made', async () => {
			fine = true;
			page();
			route.offered.mockResolvedValue( null );
			coder.qr.mockImplementation( () => {
				throw new Error( 'too long' );
			} );
			await actions.three();
			await settle();
			await actions.ar();
			expect( state.ar.qr ).toBe( '' );
			expect( state.ar.link ).not.toBe( '' );
		} );

		it( 'gives everything back when the view closes', async () => {
			fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			await actions.ar();
			state.ar.copied = 'Link copied.';
			await actions.three();
			expect( state.ar ).toMatchObject( {
				ready: false,
				desk: false,
				qr: '',
				link: '',
				copied: '',
			} );
		} );

		it( 'copies the link, and selects it where the browser refuses', async () => {
			page();
			state.ar.link = 'https://shop.test/b/';
			const written = vi.fn( () => Promise.resolve() );
			putBack( window.navigator, 'clipboard' );
			Object.defineProperty( window.navigator, 'clipboard', {
				configurable: true,
				value: { writeText: written },
			} );
			( state.view.review as Record< string, unknown > ).copied =
				'Link copied.';
			await actions.arCopy();
			expect( written ).toHaveBeenCalledWith( 'https://shop.test/b/' );
			// Said inside the dialog, as showModal() makes everything outside it inert (the review's A4).
			expect( state.ar.copied ).toBe( 'Link copied.' );
			expect( state.status ).toBe( '' );
			// S9-11: pressed again, the dialog's status is emptied and says it again on the next frame.
			const frames: FrameRequestCallback[] = [];
			const frame = vi
				.spyOn( window, 'requestAnimationFrame' )
				.mockImplementation( ( run ) => frames.push( run ) );
			await actions.arCopy();
			expect(
				state.ar.copied,
				'emptied, so the region hears a change'
			).toBe( '' );
			frames.forEach( ( run ) => run( 0 ) );
			expect( state.ar.copied ).toBe( 'Link copied.' );
			frame.mockRestore();
			written.mockRejectedValue( new Error( 'refused' ) );
			const field = document.querySelector< HTMLInputElement >(
				'.cbuild-3d__qr-link'
			)!;
			// Copy link is pressed in the open dialog.
			document.querySelector( 'dialog' )!.setAttribute( 'open', '' );
			field.value = 'https://shop.test/b/';
			state.ar.copied = '';
			await actions.arCopy();
			expect( field.ownerDocument.activeElement ).toBe( field );
			expect( field.selectionEnd ).toBe( field.value.length );
			expect( state.ar.copied ).toBe( '' );
			reset();
			await expect( actions.arCopy() ).resolves.toBeUndefined();
		} );

		it( 'leaves an earlier code out where the next can’t be made', async () => {
			fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			state.ar.qr = 'data:image/svg+xml;base64,OLD';
			coder.qr.mockImplementation( () => {
				throw new Error( 'too long' );
			} );
			await actions.ar();
			expect( state.ar.qr ).toBe( '' );
		} );

		it( 'opens nothing once the builder has gone', async () => {
			fine = true;
			page();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			state.ar.desk = true;
			reset();
			state.ar.desk = true;
			await expect( actions.ar() ).resolves.toBeUndefined();
			expect( coder.qr ).not.toHaveBeenCalled();
		} );

		it( 'opens nothing on a press where the page has no dialog', async () => {
			fine = true;
			document.body.innerHTML = '';
			page();
			document.querySelector( 'dialog' )!.remove();
			route.offered.mockResolvedValue( null );
			await actions.three();
			await settle();
			await expect( actions.ar() ).resolves.toBeUndefined();
			expect( coder.qr ).not.toHaveBeenCalled();
		} );
	} );

	it( 'gives Quick Look no board where the view’s renderer has none', async () => {
		page();
		const { board: _gone, ...without } = drawn;
		opened.open.mockImplementation( () => without );
		await actions.three();
		await settle();
		expect( needs().board() ).toBeNull();
	} );

	describe( 'with WebXR', () => {
		const xr = { requestSession: vi.fn() };

		beforeEach( () => {
			route.offered.mockResolvedValue( 'webxr' );
			Object.defineProperty( window.navigator, 'xr', {
				value: xr,
				configurable: true,
			} );
		} );

		afterEach( () => {
			delete ( window.navigator as { xr?: unknown } ).xr;
		} );

		it( 'gives WebXR the browser’s system, the server’s overlay, the 3D view’s renderer, its lend and its board (D-906)', async () => {
			page();
			await actions.three();
			await settle();
			expect( loaded.quickLook ).not.toHaveBeenCalled();
			expect( loaded.webXr ).toHaveBeenCalledTimes( 1 );
			expect( xrNeeds().xr ).toBe( xr );
			expect( xrNeeds().overlay ).toBe(
				document.querySelector( '.cbuild-3d__ar-overlay' )
			);
			expect( xrNeeds().renderer ).toBe( gl );
			expect( xrNeeds().lend() ).toBe( back );
			expect( xrNeeds().board() ).toBe( board );
			expect( state.ar.ready ).toBe( false );
			xrNeeds().ready( [] );
			expect( state.ar ).toMatchObject( { ready: true, plain: false } );
		} );

		it( 'says the deck is plain only where its texture is missing and its graphic is on another site (D-905)', async () => {
			page();
			opened.source.mockReturnValue( { url: '', foreign: true } );
			await actions.three();
			await settle();
			xrNeeds().ready( [ 'deck' ] );
			expect( state.ar.plain ).toBe( true );
			xrNeeds().ready( [] );
			expect( state.ar.plain ).toBe( false );
		} );

		it( 'tells WebXR when the view changes, through the 3D view’s own hook', async () => {
			page();
			await actions.three();
			await settle();
			opened.open.mock.calls[ 0 ]![ 0 ].changed();
			expect( session.changed ).toHaveBeenCalledTimes( 1 );
		} );

		it( 'asks for the session inside the press, before anything is awaited, and never the QR code', () => {
			page();
			return actions.three().then( async () => {
				await settle();
				state.ar.desk = true;
				const pressed = actions.ar();
				expect( session.press ).toHaveBeenCalledTimes( 1 );
				await pressed;
				expect(
					HTMLDialogElement.prototype.showModal
				).not.toHaveBeenCalled();
			} );
		} );

		it( 'turns the board and exits through the overlay’s buttons, and does nothing before a session can be', async () => {
			expect( () => {
				actions.arTurnLeft();
				actions.arTurnRight();
				actions.arExit();
			} ).not.toThrow();
			page();
			await actions.three();
			await settle();
			actions.arTurnLeft();
			actions.arTurnRight();
			actions.arExit();
			expect( session.turn.mock.calls ).toEqual( [ [ 1 ], [ -1 ] ] );
			expect( session.exit ).toHaveBeenCalledTimes( 1 );
		} );

		it( 'says what the live region says, and nothing once the session ends', async () => {
			page();
			await actions.three();
			await settle();
			xrNeeds().said( 'floor' );
			expect( state.ar.said ).toBe( 'floor' );
			expect( [ state.arPointing, state.arPlaced ] ).toEqual( [
				true,
				false,
			] );
			xrNeeds().said( 'placed' );
			expect( state.ar.said ).toBe( 'placed' );
			expect( [ state.arPointing, state.arPlaced ] ).toEqual( [
				false,
				true,
			] );
			xrNeeds().said( null );
			expect( state.ar.said ).toBe( '' );
			expect( [ state.arPointing, state.arPlaced ] ).toEqual( [
				false,
				false,
			] );
		} );

		it( 'tells the page the session opened and failed, as WebXR, and hides the button with its line on a failure (D-911, D-912)', async () => {
			const heard = hear();
			page();
			await actions.three();
			await settle();
			xrNeeds().ready( [] );
			xrNeeds().opened();
			expect( heard ).toEqual( [
				{ kit: 77, mode: 'webxr', outcome: 'opened' },
			] );
			xrNeeds().failed();
			expect( heard[ 1 ] ).toEqual( {
				kit: 77,
				mode: 'webxr',
				outcome: 'failed',
			} );
			expect( state.ar ).toMatchObject( { ready: false, failed: true } );
		} );

		it( 'keeps the failure through the next change, as the device refused the session, until the view closes', async () => {
			vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
			page();
			await actions.three();
			await settle();
			xrNeeds().ready( [] );
			xrNeeds().failed( new Error( 'refused' ) );
			xrNeeds().ready( [] );
			expect( state.ar.failed ).toBe( true );
			expect( state.arShown ).toBe( false );
			await actions.three();
			expect( state.ar.failed ).toBe( false );
		} );

		it( 'takes the focus from the overlay to the canvas where the session fails, and the end that follows leaves it there', async () => {
			vi.spyOn( console, 'warn' ).mockImplementation( () => undefined );
			page();
			await actions.three();
			await settle();
			xrNeeds().ready( [] );
			document
				.querySelector< HTMLElement >(
					'.cbuild-3d__ar-overlay button'
				)!
				.focus();
			xrNeeds().failed( new Error( 'cbuild-ar-hit-test' ) );
			const canvas = document.querySelector( '.cbuild-3d__canvas' )!;
			expect( canvas.ownerDocument.activeElement ).toBe( canvas );
			xrNeeds().ended();
			expect( canvas.ownerDocument.activeElement ).toBe( canvas );
		} );

		// The milestone 16 review, A5: a shopper who declines the camera keeps the button, and is told how to go on.
		it( 'says to allow the camera where the shopper declined it, keeps the button, tells the page nothing, and forgets it on the next press', async () => {
			const heard = hear();
			page();
			const permissions = { query: vi.fn() };
			putBack( window.navigator, 'permissions' );
			Object.defineProperty( window.navigator, 'permissions', {
				configurable: true,
				value: permissions,
			} );
			await actions.three();
			await settle();
			expect( xrNeeds().permissions ).toBe( permissions );
			xrNeeds().ready( [] );
			const button = document.querySelector< HTMLElement >(
				'.cbuild-3d__ar-button'
			)!;
			button.focus();
			xrNeeds().denied();
			expect( state.ar ).toMatchObject( {
				denied: true,
				failed: false,
				ready: true,
			} );
			expect( state.arShown ).toBe( true );
			expect( state.status ).toBe(
				'Allow this site to use the camera to see the board at real size, then try again.'
			);
			expect( button.ownerDocument.activeElement ).toBe( button );
			expect( heard ).toEqual( [] );
			await actions.ar();
			expect( state.ar.denied ).toBe( false );
			expect( session.press ).toHaveBeenCalledTimes( 1 );
			xrNeeds().denied();
			await actions.three();
			expect( state.ar.denied ).toBe( false );
		} );

		it( 'says nothing where the page has no line for a declined camera', async () => {
			page();
			await actions.three();
			await settle();
			document.querySelector( '.cbuild-3d__ar-denied' )!.remove();
			state.status = 'Before.';
			xrNeeds().denied();
			expect( state.status ).toBe( '' );
			expect( state.ar.denied ).toBe( true );
			// Told once the builder has gone, it throws nothing.
			reset();
			expect( () => xrNeeds().denied() ).not.toThrow();
		} );

		// S9-11: a polite region says nothing when its words are set to what it holds, so the camera declined a
		// second time empties it and says the words again on the next frame.
		it( 'says to allow the camera again where the shopper declines it a second time', async () => {
			const frames: FrameRequestCallback[] = [];
			const frame = vi
				.spyOn( window, 'requestAnimationFrame' )
				.mockImplementation( ( run ) => frames.push( run ) );
			page();
			await actions.three();
			await settle();
			xrNeeds().denied();
			const words =
				'Allow this site to use the camera to see the board at real size, then try again.';
			expect( state.status ).toBe( words );
			xrNeeds().denied();
			expect(
				state.status,
				'emptied, so the region hears a change'
			).toBe( '' );
			frames.forEach( ( run ) => run( 0 ) );
			expect( state.status ).toBe( words );
			frame.mockRestore();
		} );

		it( 'gives the focus back to the button when the session ends', async () => {
			page();
			await actions.three();
			await settle();
			xrNeeds().ended();
			const button = document.querySelector( '.cbuild-3d__ar-button' )!;
			expect( button.ownerDocument.activeElement ).toBe( button );
		} );

		it( 'gives the focus to nothing once the builder or its button has gone', async () => {
			page();
			await actions.three();
			await settle();
			const { ended } = xrNeeds();
			document.querySelector( '.cbuild-3d__ar-button' )!.remove();
			ended();
			expect(
				document.body.ownerDocument.activeElement,
				'the button has gone, so nothing takes the focus'
			).toBe( document.body );
			reset();
			ended();
			expect(
				document.body.ownerDocument.activeElement,
				'the builder has gone, so nothing takes the focus'
			).toBe( document.body );
		} );

		it( 'closes WebXR when the view closes, and answers nothing from it after', async () => {
			const heard = hear();
			page();
			await actions.three();
			await settle();
			const { opened: open, failed, said, ended } = xrNeeds();
			state.ar.said = 'placed';
			await actions.three();
			expect( session.close ).toHaveBeenCalledTimes( 1 );
			expect( state.ar.said ).toBe( '' );
			reset();
			expect( () => {
				open();
				failed();
				said( 'floor' );
				ended();
			} ).not.toThrow();
			expect( heard ).toEqual( [] );
		} );

		it( 'offers nothing where the page has no overlay', async () => {
			page();
			document.querySelector( '.cbuild-3d__ar-overlay' )!.remove();
			await actions.three();
			await settle();
			expect( opened.ar ).not.toHaveBeenCalled();
			expect( loaded.webXr ).not.toHaveBeenCalled();
		} );

		it( 'says so, with no button, where AR’s chunk does not load', async () => {
			const heard = hear();
			page();
			opened.ar.mockRejectedValueOnce( new Error( 'offline' ) );
			await actions.three();
			await settle();
			expect( state.ar.failed ).toBe( true );
			expect( heard ).toEqual( [
				{ kit: 77, mode: 'webxr', outcome: 'failed' },
			] );
		} );

		it( 'starts nothing where the view closed while the chunk loaded', async () => {
			page();
			let arrive: ( given: unknown ) => void = () => undefined;
			opened.ar.mockReturnValueOnce(
				new Promise( ( resolve ) => {
					arrive = resolve;
				} )
			);
			await actions.three();
			await settle();
			await actions.three();
			arrive( loaded );
			await settle();
			expect( loaded.webXr ).not.toHaveBeenCalled();
		} );
	} );
} );
