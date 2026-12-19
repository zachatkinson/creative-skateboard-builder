/**
 * The store's side of See it at real size (M16): the press opens the model, the view's close gives everything back, and a model that fails says so (D-912).
 */
import { describe, expect, it, vi } from 'vitest';
import { loaded, opened, quick } from './support/three-ar-mocks';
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
} );
