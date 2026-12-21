/**
 * Quick Look's half of the AR chunk (M16, D-902, D-905, D-911, D-912): the USDZ made when the open view settles,
 * never on frames or on the press; one `blob:` at a time; the server's hidden `rel="ar"` anchor pointed at it with the
 * fragment D-902 settles, and Apple's banner where the build can go to the cart; and what was left out of the export,
 * for the line beside the button.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { BoxGeometry, Group, Mesh, MeshStandardMaterial, Texture } from 'three';
import {
	PATIENCE,
	QUIET,
	TAPPED,
	TYPE,
	fits,
	usdzOf,
	quickLook,
	type Usdz,
	type QuickLookNeeds,
} from '../../assets/src/builder/three/ar/quicklook';
import {
	fragment,
	type Offer,
} from '../../assets/src/builder/three/ar/fragment';
import { MOVE } from '../../assets/src/builder/three/director';
import { putBack } from './support/put-back';

const LINK = 'https://shop.example/build/?cbuild%5Bdeck%5D=11';

/** The server's markup (templates/builder/three-ar.php): a hidden ar anchor holding one img. */
function markup(): HTMLAnchorElement {
	document.body.innerHTML =
		'<a class="cbuild-3d__ar-anchor" rel="ar" hidden><img alt=""></a>';
	return document.querySelector( 'a' ) as HTMLAnchorElement;
}

/** A scheduler the test runs by hand: each wait is kept with its time, and cancelled where asked. */
function scheduler() {
	const waits: { run: () => void; ms: number; cancelled: boolean }[] = [];
	const later = vi.fn( ( run: () => void, ms: number ) => {
		const wait = { run, ms, cancelled: false };
		waits.push( wait );
		return () => {
			wait.cancelled = true;
		};
	} );
	return {
		later,
		waits,
		/** Run every wait still standing, as the quiet time passing. */
		pass: () => {
			for ( const wait of waits.splice( 0 ) ) {
				if ( ! wait.cancelled ) {
					wait.run();
				}
			}
		},
	};
}

/** An export the test resolves by hand. */
function exports() {
	const pending: {
		resolve: ( given: Usdz ) => void;
		reject: ( why: unknown ) => void;
	}[] = [];
	const make = vi.fn(
		() =>
			new Promise< Usdz >( ( resolve, reject ) => {
				pending.push( { resolve, reject } );
			} )
	);
	return {
		make,
		pending,
		finish: async ( missing: Usdz[ 'missing' ] = [] ) => {
			pending
				.shift()
				?.resolve( { bytes: new ArrayBuffer( 8 ), missing } );
			await flush();
		},
		fail: async ( why: unknown ) => {
			pending.shift()?.reject( why );
			await flush();
		},
	};
}

/** Address factory: blob:1, blob:2… each kept until revoked. */
function addresses() {
	let count = 0;
	const live = new Set< string >();
	const blobs: Blob[] = [];
	return {
		live,
		blobs,
		urls: {
			createObjectURL: vi.fn( ( blob: Blob ) => {
				blobs.push( blob );
				const url = `blob:https://shop.example/${ ++count }`;
				live.add( url );
				return url;
			} ),
			revokeObjectURL: vi.fn( ( url: string ) => {
				live.delete( url );
			} ),
		},
	};
}

/**
 * The waits not cancelled.
 *
 * @param time The scheduler.
 */
const uncancelled = ( time: ReturnType< typeof scheduler > ) =>
	time.waits.filter( ( wait ) => ! wait.cancelled );

async function flush(): Promise< void > {
	for ( let i = 0; i < 5; i++ ) {
		await Promise.resolve();
	}
}

const board = new Group();

/**
 * Open Quick Look's half on the markup with every need a double.
 *
 * @param given What the case changes.
 */
function open( given: Partial< QuickLookNeeds > = {} ) {
	const anchor = markup();
	const time = scheduler();
	const job = exports();
	const at = addresses();
	const needs = {
		anchor,
		board: vi.fn( () => board ),
		offer: { link: LINK } as Offer,
		ready: vi.fn(),
		failed: vi.fn(),
		tapped: vi.fn(),
		make: job.make,
		urls: at.urls,
		later: time.later,
		...given,
	};
	const view = quickLook( needs );
	if ( ! view ) {
		throw new Error( 'expected the anchor to fit' );
	}
	return { anchor, time, job, at, needs, view };
}

const SCALE = `allowsContentScaling=0&canonicalWebPageURL=${ encodeURIComponent(
	LINK
) }`;

afterEach( () => {
	vi.restoreAllMocks();
	vi.useRealTimers();
	document.body.innerHTML = '';
} );

describe( 'fragment', () => {
	it( 'fixes the scale and gives the link to share, escaped (D-902)', () => {
		expect( fragment( { link: LINK } ) ).toBe( SCALE );
		expect(
			fragment( { link: 'https://shop.example/a b?x=1&y=2#top' } )
		).toBe(
			'allowsContentScaling=0&canonicalWebPageURL=https%3A%2F%2Fshop.example%2Fa%20b%3Fx%3D1%26y%3D2%23top'
		);
	} );

	it( 'adds Apple’s banner, each value escaped, the subtitle only where given', () => {
		expect(
			fragment( {
				link: LINK,
				banner: {
					action: 'Ajouter au panier',
					title: 'Planche & roues #2',
					price: '129,00 $',
				},
			} )
		).toBe(
			`${ SCALE }&callToAction=Ajouter%20au%20panier&checkoutTitle=Planche%20%26%20roues%20%232&price=129%2C00%20%24`
		);
		expect(
			fragment( {
				link: LINK,
				banner: {
					action: 'Add to cart',
					title: 'Your board',
					subtitle: '8 parts = 1 board',
					price: '$129.00',
				},
			} )
		).toBe(
			`${ SCALE }&callToAction=Add%20to%20cart&checkoutTitle=Your%20board&checkoutSubtitle=8%20parts%20%3D%201%20board&price=%24129.00`
		);
	} );

	it( 'leaves the banner out where the build can’t go to the cart', () => {
		expect( fragment( { link: LINK, banner: null } ) ).toBe( SCALE );
	} );
} );

describe( 'fits', () => {
	it( 'takes the server’s anchor: rel ar, one child, an img (D-902)', () => {
		expect( fits( markup() ) ).toBe( true );
		document.body.innerHTML =
			'<a rel="noopener ar" hidden><img alt=""></a>';
		expect( fits( document.querySelector( 'a' ) as Element ) ).toBe( true );
	} );

	it( 'refuses an anchor a theme has changed', () => {
		for ( const html of [
			'<a rel="nofollow" hidden><img alt=""></a>',
			'<a hidden><img alt=""></a>',
			'<a rel="ar" hidden></a>',
			'<a rel="ar" hidden><span></span></a>',
			'<a rel="ar" hidden><img alt=""><img alt=""></a>',
			'<a rel="ar" hidden><span><img alt=""></span></a>',
			'<div rel="ar" hidden><img alt=""></div>',
		] ) {
			document.body.innerHTML = html;
			expect( [
				html,
				fits( document.body.firstElementChild as Element ),
			] ).toEqual( [ html, false ] );
		}
	} );
} );

describe( 'quickLook', () => {
	it( 'opens nothing on an anchor that doesn’t fit, and builds no markup', () => {
		const anchor = markup();
		anchor.replaceChildren();
		const later = vi.fn();
		expect(
			quickLook( {
				anchor,
				board: () => board,
				offer: { link: LINK },
				ready: vi.fn(),
				failed: vi.fn(),
				tapped: vi.fn(),
				later,
			} )
		).toBeNull();
		expect( anchor.childElementCount ).toBe( 0 );
		expect( later ).not.toHaveBeenCalled();
	} );

	it( 'makes the first USDZ once the open view settles, not before (D-905)', async () => {
		const { anchor, time, job, at, needs } = open();
		expect( time.later ).toHaveBeenCalledOnce();
		expect( time.waits[ 0 ]?.ms ).toBe( QUIET );
		expect( job.make ).not.toHaveBeenCalled();
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		time.pass();
		expect( job.make ).toHaveBeenCalledExactlyOnceWith( board );
		expect( needs.ready ).not.toHaveBeenCalled();
		await job.finish();
		expect( at.urls.createObjectURL ).toHaveBeenCalledOnce();
		expect( at.blobs[ 0 ]?.type ).toBe( TYPE );
		expect( at.blobs[ 0 ]?.size ).toBe( 8 );
		expect( anchor.getAttribute( 'href' ) ).toBe(
			`blob:https://shop.example/1#${ SCALE }`
		);
		expect( needs.ready ).toHaveBeenCalledExactlyOnceWith( [] );
	} );

	it( 'waits out the camera’s move before it exports', () => {
		expect( QUIET ).toBe( MOVE );
		expect( TYPE ).toBe( 'model/vnd.usdz+zip' );
	} );

	it( 'makes one USDZ for a run of changes, and none on frames', async () => {
		const { time, job, view } = open();
		view.changed();
		view.changed();
		view.changed();
		expect(
			time.waits.filter( ( wait ) => ! wait.cancelled )
		).toHaveLength( 1 );
		time.pass();
		expect( job.make ).toHaveBeenCalledOnce();
		await job.finish();
		time.pass();
		expect( job.make ).toHaveBeenCalledOnce();
	} );

	it( 'makes another after a change, revoking the previous address (D-905)', async () => {
		const { anchor, time, job, at, needs, view } = open();
		time.pass();
		await job.finish();
		view.changed();
		time.pass();
		expect( job.make ).toHaveBeenCalledTimes( 2 );
		// The one made before the change is the board from before it: the anchor holds no model meanwhile (F2, D-1852).
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		expect( view.press() ).toBe( false );
		expect( at.urls.revokeObjectURL ).not.toHaveBeenCalled();
		await job.finish( [ 'deck' ] );
		expect( at.urls.revokeObjectURL ).toHaveBeenCalledExactlyOnceWith(
			'blob:https://shop.example/1'
		);
		expect( [ ...at.live ] ).toEqual( [ 'blob:https://shop.example/2' ] );
		expect( anchor.getAttribute( 'href' ) ).toBe(
			`blob:https://shop.example/2#${ SCALE }`
		);
		expect( needs.ready ).toHaveBeenLastCalledWith( [ 'deck' ] );
		expect( needs.ready ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'makes the next once the one in hand is made, for a change during an export', async () => {
		const { time, job, view } = open();
		time.pass();
		view.changed();
		view.changed();
		expect( time.waits ).toHaveLength( 0 );
		await job.finish();
		expect( time.waits ).toHaveLength( 1 );
		time.pass();
		expect( job.make ).toHaveBeenCalledTimes( 2 );
		await job.finish();
		expect( time.waits ).toHaveLength( 0 );
	} );

	it( 'makes nothing where the view has no board', async () => {
		const { time, job, view, needs } = open( {
			board: vi.fn( () => null ),
		} );
		time.pass();
		expect( needs.board ).toHaveBeenCalledOnce();
		expect( job.make ).not.toHaveBeenCalled();
		view.changed();
		expect( time.waits ).toHaveLength( 1 );
	} );

	it( 'says an export that fails, and keeps what was ready', async () => {
		const { anchor, time, job, at, needs, view } = open();
		time.pass();
		await job.finish();
		view.changed();
		time.pass();
		const why = new Error( 'no canvas' );
		await job.fail( why );
		expect( needs.failed ).toHaveBeenCalledExactlyOnceWith( why );
		expect( needs.ready ).toHaveBeenCalledOnce();
		// The one ready before the change is kept, but never offered for the board after it (F2, D-1852).
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		expect( view.press() ).toBe( false );
		expect( at.urls.revokeObjectURL ).not.toHaveBeenCalled();
		view.changed();
		time.pass();
		expect( job.make ).toHaveBeenCalledTimes( 3 );
	} );

	// F2 (#212, D-1852): a pick made with the view open sent its total to the anchor at once, while the model stayed
	// the one from before the pick: a press in the gap opened the old board under the new build's Add to cart.
	it( 'holds no model and opens nothing from a change until the board after it is made, and says so', async () => {
		const stale = vi.fn();
		const { anchor, time, job, needs, view } = open( { stale } );
		time.pass();
		await job.finish();
		expect( view.press() ).toBe( true );
		view.changed();
		view.changed();
		expect( stale ).toHaveBeenCalledOnce();
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		view.offer( {
			link: LINK,
			banner: { action: 'Add to cart', title: 'Kit', price: '$189.00' },
		} );
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		expect( view.press() ).toBe( false );
		time.pass();
		await job.finish();
		expect( needs.ready ).toHaveBeenCalledTimes( 2 );
		expect( anchor.getAttribute( 'href' ) ).toContain(
			'blob:https://shop.example/2#'
		);
		expect( anchor.getAttribute( 'href' ) ).toContain( 'price=%24189.00' );
		expect( view.press() ).toBe( true );
		view.changed();
		expect( stale ).toHaveBeenCalledTimes( 2 );
	} );

	// #257 (D-2170): until a pick's answer is in, the board shown is the one before it, so nothing is made or opened.
	it( 'holds from a pick until its answer, makes nothing meanwhile, and makes the board shown after it', async () => {
		const stale = vi.fn();
		const { anchor, time, job, needs, view } = open( { stale } );
		time.pass();
		await job.finish();
		expect( view.press() ).toBe( true );
		view.hold();
		expect( stale ).toHaveBeenCalledOnce();
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		expect( view.press() ).toBe( false );
		// The board before the pick changes meanwhile, a picture of its own arriving: still nothing is made.
		view.changed();
		expect( uncancelled( time ) ).toHaveLength( 0 );
		view.hold();
		expect( stale ).toHaveBeenCalledOnce();
		expect( uncancelled( time ) ).toHaveLength( 0 );
		view.answered();
		expect( uncancelled( time ) ).toHaveLength( 1 );
		// The answer's view changes the board: the wait starts again from it.
		view.changed();
		expect( uncancelled( time ) ).toHaveLength( 1 );
		time.pass();
		expect( job.make ).toHaveBeenCalledTimes( 2 );
		await job.finish();
		expect( needs.ready ).toHaveBeenCalledTimes( 2 );
		expect( anchor.getAttribute( 'href' ) ).toContain(
			'blob:https://shop.example/2#'
		);
		expect( view.press() ).toBe( true );
	} );

	// #267: the answer is in the store at once, but the 3D view draws its scene only after the next frame; where that frame
	// came past the quiet time, the board from before the answer was made, and the answer's board again after it.
	it( 'makes nothing of the board before an answer until the 3D view has drawn the answer, however late (#267)', async () => {
		let behind = false;
		const { anchor, time, job, needs, view } = open( {
			behind: vi.fn( () => behind ),
		} );
		time.pass();
		await job.finish();
		view.hold();
		behind = true;
		view.answered();
		time.pass();
		expect( job.make ).toHaveBeenCalledOnce();
		expect( uncancelled( time ) ).toHaveLength( 1 );
		behind = false;
		view.changed();
		time.pass();
		expect( job.make ).toHaveBeenCalledTimes( 2 );
		await job.finish();
		expect( needs.ready ).toHaveBeenCalledTimes( 2 );
		expect( anchor.getAttribute( 'href' ) ).toContain(
			'blob:https://shop.example/2#'
		);
	} );

	// An answer that changes nothing the board draws, or one that failed, brings no change: the wait goes on until the
	// 3D view has drawn the store's view, then makes it.
	it( 'makes the answer’s board once drawn, with no change to wake it', async () => {
		let behind = true;
		const { time, job } = open( { behind: () => behind } );
		time.pass();
		time.pass();
		expect( job.make ).not.toHaveBeenCalled();
		behind = false;
		time.pass();
		expect( job.make ).toHaveBeenCalledOnce();
	} );

	it( 'cancels the wait for a model when a pick is sent', () => {
		const { time, job, view } = open();
		expect( uncancelled( time ) ).toHaveLength( 1 );
		view.hold();
		expect( uncancelled( time ) ).toHaveLength( 0 );
		time.pass();
		expect( job.make ).not.toHaveBeenCalled();
	} );

	it( 'offers no model a pick overtook while it was made, and makes the next once the answer is in', async () => {
		const { anchor, time, job, needs, view } = open();
		time.pass();
		view.hold();
		await job.finish();
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		expect( view.press() ).toBe( false );
		expect( needs.ready ).not.toHaveBeenCalled();
		expect( uncancelled( time ) ).toHaveLength( 0 );
		view.answered();
		time.pass();
		await job.finish();
		expect( needs.ready ).toHaveBeenCalledOnce();
		expect( anchor.getAttribute( 'href' ) ).toContain(
			'blob:https://shop.example/2#'
		);
	} );

	it( 'makes the next once the one in hand is made, for an answer that came during an export', async () => {
		const { time, job, needs, view } = open();
		time.pass();
		view.hold();
		view.answered();
		expect( uncancelled( time ) ).toHaveLength( 0 );
		await job.finish();
		expect( needs.ready ).not.toHaveBeenCalled();
		expect( uncancelled( time ) ).toHaveLength( 1 );
		time.pass();
		await job.finish();
		expect( needs.ready ).toHaveBeenCalledOnce();
	} );

	it( 'makes nothing for an answer no pick waited for, nor for a pick after the view closed', async () => {
		const stale = vi.fn();
		const { time, job, view } = open( { stale } );
		time.pass();
		await job.finish();
		view.answered();
		expect( uncancelled( time ) ).toHaveLength( 0 );
		expect( view.press() ).toBe( true );
		view.close();
		view.hold();
		view.answered();
		expect( stale ).not.toHaveBeenCalled();
		expect( uncancelled( time ) ).toHaveLength( 0 );
		expect( job.make ).toHaveBeenCalledOnce();
	} );

	it( 'says nothing is stale before the first model, as the button is not yet shown', () => {
		const stale = vi.fn();
		const { view } = open( { stale } );
		view.changed();
		expect( stale ).not.toHaveBeenCalled();
	} );

	it( 'offers no model a change overtook while it was made, and makes the next', async () => {
		const { anchor, time, job, needs, view } = open();
		time.pass();
		await job.finish();
		view.changed();
		time.pass();
		view.changed();
		await job.finish();
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		expect( view.press() ).toBe( false );
		expect( needs.ready ).toHaveBeenCalledOnce();
		time.pass();
		await job.finish();
		expect( anchor.getAttribute( 'href' ) ).toContain(
			'blob:https://shop.example/3#'
		);
		expect( needs.ready ).toHaveBeenCalledTimes( 2 );
	} );

	// A pick that brings a picture made two exports, the first without it and thrown away (F2).
	it( 'waits for the board’s pictures before it exports, so a pick costs one export', async () => {
		let waiting = true;
		const { time, job, view } = open( {
			waiting: vi.fn( () => waiting ),
		} );
		time.pass();
		expect( job.make ).not.toHaveBeenCalled();
		expect( time.waits ).toHaveLength( 1 );
		waiting = false;
		view.changed();
		time.pass();
		expect( job.make ).toHaveBeenCalledOnce();
		await job.finish();
		expect( time.waits ).toHaveLength( 0 );
	} );

	it( 'exports what it has once a picture keeps it waiting past its patience', () => {
		const { time, job } = open( { waiting: () => true } );
		for ( let at = 0; at < PATIENCE; at++ ) {
			time.pass();
			expect( job.make ).not.toHaveBeenCalled();
		}
		time.pass();
		expect( job.make ).toHaveBeenCalledOnce();
		expect( PATIENCE * QUIET ).toBe( 10000 );
	} );

	it( 'opens what is ready on the press, and makes nothing then', async () => {
		const { anchor, time, job, view } = open();
		const clicks: string[] = [];
		// The test catches the anchor's click, as the browser test's stub does (D-914); the module never stops it.
		anchor.addEventListener( 'click', ( event ) => {
			clicks.push(
				`${ anchor.getAttribute( 'href' ) } ${ event.defaultPrevented }`
			);
			event.preventDefault();
		} );
		expect( view.press() ).toBe( false );
		expect( clicks ).toEqual( [] );
		time.pass();
		await job.finish();
		expect( view.press() ).toBe( true );
		expect( clicks ).toEqual( [
			`blob:https://shop.example/1#${ SCALE } false`,
		] );
		expect( job.make ).toHaveBeenCalledOnce();
		expect( time.waits ).toHaveLength( 0 );
	} );

	it( 'rewrites the fragment for a new link or banner without another export', async () => {
		const { anchor, time, job, view } = open();
		const banner = {
			action: 'Add to cart',
			title: 'Your board',
			price: '$129.00',
		};
		view.offer( { link: LINK, banner } );
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		time.pass();
		await job.finish();
		expect( anchor.getAttribute( 'href' ) ).toBe(
			`blob:https://shop.example/1#${ fragment( { link: LINK, banner } ) }`
		);
		view.offer( { link: 'https://shop.example/build/' } );
		expect( anchor.getAttribute( 'href' ) ).toBe(
			'blob:https://shop.example/1#allowsContentScaling=0&canonicalWebPageURL=https%3A%2F%2Fshop.example%2Fbuild%2F'
		);
		expect( job.make ).toHaveBeenCalledOnce();
	} );

	it( 'hears the banner’s tap on the anchor, and nothing else', () => {
		const { anchor, needs } = open();
		anchor.dispatchEvent(
			new MessageEvent( 'message', { data: 'something else' } )
		);
		expect( needs.tapped ).not.toHaveBeenCalled();
		anchor.dispatchEvent( new MessageEvent( 'message', { data: TAPPED } ) );
		expect( needs.tapped ).toHaveBeenCalledOnce();
		expect( TAPPED ).toBe( '_apple_ar_quicklook_button_tapped' );
	} );

	it( 'gives everything back on close: the wait, the address, the href and the tap', async () => {
		const { anchor, time, job, at, needs, view } = open();
		time.pass();
		await job.finish();
		view.changed();
		const standing = time.waits[ 0 ];
		view.close();
		expect( standing?.cancelled ).toBe( true );
		expect( at.live.size ).toBe( 0 );
		expect( at.urls.revokeObjectURL ).toHaveBeenCalledExactlyOnceWith(
			'blob:https://shop.example/1'
		);
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		anchor.dispatchEvent( new MessageEvent( 'message', { data: TAPPED } ) );
		expect( needs.tapped ).not.toHaveBeenCalled();
		expect( view.press() ).toBe( false );
		view.changed();
		view.offer( { link: LINK } );
		expect( time.waits.filter( ( wait ) => ! wait.cancelled ) ).toEqual(
			[]
		);
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		view.close();
		expect( at.urls.revokeObjectURL ).toHaveBeenCalledOnce();
	} );

	it( 'takes the ready model’s href off the anchor on close', async () => {
		const { anchor, time, job, view } = open();
		time.pass();
		await job.finish();
		expect( anchor.hasAttribute( 'href' ) ).toBe( true );
		view.close();
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
	} );

	it( 'closes before the first is made with nothing to revoke', () => {
		const { time, at, view } = open();
		view.close();
		expect( time.waits[ 0 ]?.cancelled ).toBe( true );
		expect( at.urls.revokeObjectURL ).not.toHaveBeenCalled();
	} );

	it( 'drops an export that ends after the view has closed', async () => {
		const { anchor, time, job, at, needs, view } = open();
		time.pass();
		view.changed();
		view.close();
		await job.finish();
		expect( at.urls.createObjectURL ).not.toHaveBeenCalled();
		expect( needs.ready ).not.toHaveBeenCalled();
		expect( anchor.hasAttribute( 'href' ) ).toBe( false );
		expect( time.waits ).toHaveLength( 0 );
	} );

	it( 'says nothing of an export that fails after the view has closed', async () => {
		const { time, job, needs, view } = open();
		time.pass();
		view.close();
		await job.fail( new Error( 'late' ) );
		expect( needs.failed ).not.toHaveBeenCalled();
	} );

	describe( 'by default', () => {
		let created: Blob[];

		beforeEach( () => {
			created = [];
			putBack( URL, 'createObjectURL' );
			putBack( URL, 'revokeObjectURL' );
			URL.createObjectURL = vi.fn( ( blob: Blob ) => {
				created.push( blob );
				return `blob:https://shop.example/${ created.length }`;
			} );
			URL.revokeObjectURL = vi.fn();
		} );

		it( 'waits on the page’s timer and makes the USDZ with the export, on the page’s addresses', async () => {
			vi.useFakeTimers();
			const anchor = markup();
			const deck = new Group();
			deck.userData.slot = 'deck';
			const unread = new MeshStandardMaterial();
			// A graphic its host refused: never drawn, so nothing is waited for (F2).
			const refused = new Texture();
			refused.userData.refused = true;
			unread.userData.texture = refused;
			deck.add( new Mesh( new BoxGeometry( 200, 800, 11 ), unread ) );
			const given = new Group();
			given.add( deck );
			const ready = vi.fn();
			const view = quickLook( {
				anchor,
				board: () => given,
				offer: { link: LINK },
				ready,
				failed: vi.fn(),
				tapped: vi.fn(),
			} );
			await vi.advanceTimersByTimeAsync( QUIET - 1 );
			expect( created ).toHaveLength( 0 );
			expect( vi.getTimerCount() ).toBe( 1 );
			await vi.advanceTimersByTimeAsync( 1 );
			vi.useRealTimers();
			await vi.waitFor( () => expect( ready ).toHaveBeenCalled(), {
				timeout: 5000,
			} );
			expect( ready ).toHaveBeenCalledWith( [ 'deck' ] );
			expect( created[ 0 ]?.type ).toBe( TYPE );
			expect( created[ 0 ]?.size ).toBeGreaterThan( 0 );
			view?.close();
			expect( URL.revokeObjectURL ).toHaveBeenCalledWith(
				'blob:https://shop.example/1'
			);
		} );

		it( 'cancels the page’s timer on close', () => {
			vi.useFakeTimers();
			const make = vi.fn();
			const view = quickLook( {
				anchor: markup(),
				board: () => board,
				offer: { link: LINK },
				ready: vi.fn(),
				failed: vi.fn(),
				tapped: vi.fn(),
				make,
			} );
			// ALL-L5-2: a view there to close, or the test closes nothing.
			expect( view ).not.toBeNull();
			view!.close();
			vi.advanceTimersByTime( QUIET * 2 );
			expect( make ).not.toHaveBeenCalled();
		} );
	} );
} );

describe( 'usdzOf', () => {
	it( 'is the export’s USDZ and what it left out', async () => {
		const given = new Group();
		given.add(
			new Mesh(
				new BoxGeometry( 200, 800, 11 ),
				new MeshStandardMaterial()
			)
		);
		const { bytes, missing } = await usdzOf( given );
		expect( missing ).toEqual( [] );
		// A zip: the USDZ's first bytes are PK.
		expect( [ ...new Uint8Array( bytes, 0, 2 ) ] ).toEqual( [
			0x50, 0x4b,
		] );
	} );
} );
