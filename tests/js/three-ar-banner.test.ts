/**
 * The store's side of See it at real size (M16): Quick Look's banner for the cart (D-1044), the page's cbuild:ar events, and when the button shows.
 */
import { describe, expect, it, vi } from 'vitest';
import { setConfig, setElement } from './support/interactivity';
import { NAME } from '../../assets/src/builder/name';
import { reset } from '../../assets/src/builder/reset';
import { drawn, opened, quick, route } from './support/three-ar-mocks';
import {
	actions,
	bannered,
	callbacks,
	hear,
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
} );
