/**
 * The editor's chunk (spec: The editor (A2)): a move is drawn at once and sent as numbers once the shopper pauses; the server's answer replaces it; drag and pinch make the moves.
 */
import { describe, expect, it, vi } from 'vitest';
import './support/nav-mock';
import { PAUSE } from '../../assets/src/builder/graphic/moves';
import { NAME } from '../../assets/src/builder/name';
import type { Pointer } from '../../assets/src/builder/graphic/index';
import type { State } from '../../assets/src/builder/shape';
import {
	UNSAVED,
	answer,
	art,
	drag,
	drop,
	editor,
	frame,
	grab,
	move,
	remove,
	resetEditor,
	sent,
	setConfig,
	state,
	upload,
	refused,
} from './support/graphic-editor';

resetEditor();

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

	it( 'waits for the pause after the last move, not the first', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art( '0,-6350,215900,0' ) ) );
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE - 50 );
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE - 50 );
		expect( sent, 'the shopper has not paused' ).not.toHaveBeenCalled();
		await vi.advanceTimersByTimeAsync( 50 );
		expect( sent ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'sends a framing with the placement the editor shows, the move before it sent with it, not alone (#423)', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art() ) );
		move( shop, 'left' );
		const shown = editor( shop ).art.at;
		expect( shown, 'the move is drawn' ).not.toBe( '0,0,215900,0' );
		await frame( shop, 'fill' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		expect(
			JSON.parse( String( sent.mock.calls[ 0 ]?.[ 1 ]?.body ) )
		).toEqual( {
			kit: 7,
			deck: 9,
			at: shown,
			frame: 'fill',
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
		// The same words again, said again: emptied, then back on the next frame (ROT-F-703).
		expect( editor( shop ).said ).toBe( '' );
		vi.advanceTimersToNextFrame();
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
		answered( refused( 429, 'Too many.' ) );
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
		// TJS-16: the framing's and the removal's, so the loop below reads two.
		expect( sent ).toHaveBeenCalledTimes( 2 );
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

	// The 1.14.0 rotation's ROT-F-708: a tap on the deck sent the placement it already had, and in deck-alone mode
	// asked for the whole view again.
	it( 'sends nothing for a tap that moves the graphic nowhere, and sends a drag', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art( '0,0,215900,0' ) ) );
		grab( shop, pointer( 1, 100, 100 ) );
		drop( shop, pointer( 1, 100, 100 ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).not.toHaveBeenCalled();
		grab( shop, pointer( 1, 100, 100 ) );
		drag( shop, pointer( 1, 140, 100 ) );
		drop( shop, pointer( 1, 140, 100 ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 1 );
	} );

	// The 1.14.0 re-read's RR-J-2 (D-4215): a second finger that lands and lifts without moving rebased the gesture on
	// the place the first had dragged to, so the last lift saw no move and the drag was never sent.
	it( 'sends a drag when a second pointer lands and lifts without moving, at the last lift', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art( '40000,0,215900,0' ) ) );
		grab( shop, pointer( 1, 100, 100 ) );
		drag( shop, pointer( 1, 140, 100 ) );
		grab( shop, pointer( 2, 200, 100 ) );
		drop( shop, pointer( 2, 200, 100 ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect(
			sent,
			'one pointer still down: nothing sent yet'
		).not.toHaveBeenCalled();
		drop( shop, pointer( 1, 140, 100 ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		// A tap with two pointers after it moves nothing from where that gesture began.
		grab( shop, pointer( 1, 100, 100 ) );
		grab( shop, pointer( 2, 200, 100 ) );
		drop( shop, pointer( 2, 200, 100 ) );
		drop( shop, pointer( 1, 100, 100 ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 1 );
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

	// #377 (D-3821): a corner handle scales the graphic about the opposite corner, and with Option or Alt turns it.
	it( 'scales the graphic by a corner, the opposite corner kept, and sends it once lifted', async () => {
		const shop = state();
		sent.mockResolvedValue( answer( 200, art( '0,0,215900,0' ) ) );
		const was = { ...editor( shop ).art.place };
		const corner = { ...pointer( 1, 100, 100 ), handle: 'se' };
		grab( shop, corner );
		drag( shop, { ...corner, x: 110, y: 110 } );
		const now = editor( shop ).art.place;
		expect( now.width ).toBeGreaterThan( was.width );
		expect( now.width / now.height ).toBeCloseTo(
			was.width / was.height,
			3
		);
		expect( now.x - now.width / 2 ).toBeCloseTo(
			was.x - was.width / 2,
			-1
		);
		expect( now.y - now.height / 2 ).toBeCloseTo(
			was.y - was.height / 2,
			-1
		);
		drop( shop, { ...corner, x: 110, y: 110 } );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).toHaveBeenCalledTimes( 1 );
		// The next drag, with no corner, moves it.
		grab( shop, pointer( 1, 100, 100 ) );
		drag( shop, pointer( 1, 101, 100 ) );
		expect( editor( shop ).art.place.width ).toBe( 215900 );
		drop( shop, pointer( 1, 101, 100 ) );
	} );

	it( 'turns the graphic by a corner with Option or Alt, its size and middle kept, by 15° with Shift', () => {
		const shop = state();
		const was = { ...editor( shop ).art.place };
		const corner = { ...pointer( 1, 0, 0 ), handle: 'ne', alt: true };
		grab( shop, corner );
		// The top right corner taken a quarter round, clockwise, about the middle.
		const half = { x: was.width / 2000, y: was.height / 2000 };
		drag( shop, { ...corner, x: half.y - half.x, y: half.x + half.y } );
		expect( editor( shop ).art.place ).toEqual( { ...was, turn: 90 } );
		// Swept 10°: kept to the degree, or with Shift held at the drag, 15°.
		const by = ( 10 * Math.PI ) / 180;
		const ten = {
			x: half.x * Math.cos( by ) + half.y * Math.sin( by ) - half.x,
			y: half.x * Math.sin( by ) - half.y * Math.cos( by ) + half.y,
		};
		drag( shop, { ...corner, ...ten } );
		expect( editor( shop ).art.place.turn ).toBe( 10 );
		drag( shop, { ...corner, ...ten, shift: true } );
		expect( editor( shop ).art.place.turn ).toBe( 15 );
		drop( shop, corner );
	} );

	it( 'twists the graphic with two fingers, and comes to rest on a quarter within 3°', () => {
		const shop = state();
		grab( shop, pointer( 1, 100, 100 ) );
		grab( shop, pointer( 2, 200, 100 ) );
		drag( shop, pointer( 2, 100, 200 ) );
		expect( editor( shop ).art.place.turn ).toBe( 90 );
		drag( shop, pointer( 2, 195, 110 ) );
		expect( editor( shop ).art.place.turn ).toBe( 6 );
		drag( shop, pointer( 2, 198, 105 ) );
		expect( editor( shop ).art.place.turn ).toBe( 0 );
		drop( shop, pointer( 2, 198, 105 ) );
		drop( shop, pointer( 1, 100, 100 ) );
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
