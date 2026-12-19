/**
 * The store's side of See it at real size (M16): when the device is asked, when AR's chunk loads, and what Quick Look is given (D-903, D-905, D-908, D-1038).
 */
import { describe, expect, it, vi } from 'vitest';
import { scene } from './support/scene';
import {
	board,
	drawn,
	loaded,
	opened,
	quick,
	route,
} from './support/three-ar-mocks';
import {
	actions,
	needs,
	page,
	resetStore,
	settle,
	state,
} from './support/three-ar-store';

vi.mock(
	'../../assets/src/builder/three/index',
	async () => ( await import( './support/three-ar-mocks' ) ).opened
);
vi.mock(
	'../../assets/src/builder/ar-offered',
	async () => ( await import( './support/three-ar-mocks' ) ).route
);
vi.mock(
	'../../assets/src/builder/qr',
	async () => ( await import( './support/three-ar-mocks' ) ).coder
);

resetStore();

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

	it( 'gives Quick Look no board where the view’s renderer has none', async () => {
		page();
		const { board: _gone, ...without } = drawn;
		opened.open.mockImplementation( () => without );
		await actions.three();
		await settle();
		expect( needs().board() ).toBeNull();
	} );
} );
