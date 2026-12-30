/**
 * The editor's chunk (spec: The editor (A2); #402, D-4079): the graphic's round trips in the order the shopper chose. A
 * later choice, an upload or Remove graphic, wins over an earlier request still on its way; no placement is sent for a
 * graphic with no token; and a refusal the plugin did not write is said in the view's words (D-4078).
 */
import { putBack } from './support/put-back';
import { describe, expect, it, vi } from 'vitest';
import { navigator } from './support/nav-mock';
import { PAUSE } from '../../assets/src/builder/graphic/moves';
import { ours } from '../../assets/src/builder/graphic/client';
import {
	FAILED,
	ROUTES,
	UNSAVED,
	answer,
	art,
	done as ended,
	drag,
	drop,
	editor,
	frame,
	grab,
	move,
	remove,
	resetEditor,
	sent,
	state,
	upload,
	refused,
} from './support/graphic-editor';

resetEditor();

/** The new graphic's token. */
const TOKEN = 'c'.repeat( 32 );

/**
 * The upload's form, holding a file.
 */
function form(): HTMLFormElement {
	document.body.innerHTML =
		'<form><input type="file" name="cbuild_graphic_file" required></form>';
	const made = document.querySelector( 'form' ) as HTMLFormElement;
	Object.defineProperty( made.querySelector( 'input' ), 'files', {
		value: [ new File( [ 'png' ], 'deck.png', { type: 'image/png' } ) ],
	} );
	return made;
}

/**
 * An answer held until the test lets it go.
 */
function held(): {
	answer: Promise< Response >;
	release: ( response: Response ) => void;
} {
	let release: ( response: Response ) => void = () => undefined;
	const waiting = new Promise< Response >( ( done ) => ( release = done ) );
	return { answer: waiting, release };
}

/**
 * Remove graphic pressed, a new image chosen before it is answered, and the removal answered as given while the upload
 * is still on its way: the upload's answer, held, for the test to let go.
 *
 * @param shop    The store's state.
 * @param removed The removal's answer.
 * @param placing The placement's answer, where the upload is kept.
 */
async function crossed(
	shop: ReturnType< typeof state >,
	removed: Response,
	placing?: Response
): Promise< {
	release: ( response: Response ) => void;
	done: Promise< void >;
} > {
	const removal = held();
	sent.mockReturnValueOnce( removal.answer );
	const removing = remove( shop );
	await vi.advanceTimersByTimeAsync( 0 );
	const upload1 = held();
	sent.mockReturnValueOnce( upload1.answer );
	if ( placing ) {
		sent.mockResolvedValueOnce( placing );
	}
	const done = upload( shop, form() );
	removal.release( removed );
	await removing;
	return { release: upload1.release, done };
}

/** The addresses asked, in order. */
const asked = (): string[] =>
	sent.mock.calls.map( ( call ) => String( call[ 0 ] ) );

describe( 'the refusal’s words', () => {
	it( 'says the plugin’s words alone, by its code, and the view’s for any other', () => {
		expect(
			ours(
				{ code: 'cbuild_graphic_type', message: 'Not an image.' },
				'Ours.'
			)
		).toBe( 'Not an image.' );
		expect(
			ours(
				{
					code: 'rest_no_route',
					message:
						'No route was found matching the URL and request method.',
				},
				'Ours.'
			)
		).toBe( 'Ours.' );
		expect( ours( { message: 'No code.' }, 'Ours.' ) ).toBe( 'Ours.' );
		expect( ours( { code: 'cbuild_x', message: 7 }, 'Ours.' ) ).toBe(
			'Ours.'
		);
		expect( ours( { code: 7, message: 'Odd.' }, 'Ours.' ) ).toBe( 'Ours.' );
		expect( ours( { code: 'x_cbuild_', message: 'Odd.' }, 'Ours.' ) ).toBe(
			'Ours.'
		);
		expect( ours( null, 'Ours.' ) ).toBe( 'Ours.' );
		expect( ours( 'text', 'Ours.' ) ).toBe( 'Ours.' );
	} );

	it( 'says WordPress’s refusal of an upload, a placement and Remove graphic in the view’s words', async () => {
		const shop = state();
		const wordpress = {
			code: 'rest_no_route',
			message: 'No route was found matching the URL and request method.',
		};
		sent.mockResolvedValueOnce( answer( 404, wordpress ) );
		await frame( shop, 'fit' );
		expect( editor( shop ).said ).toBe( UNSAVED );
		sent.mockResolvedValueOnce( answer( 404, wordpress ) );
		await remove( shop );
		// The same words again, said again: emptied, then back on the next frame (ROT-F-703).
		expect( editor( shop ).said ).toBe( '' );
		vi.advanceTimersToNextFrame();
		expect( editor( shop ).said ).toBe( UNSAVED );
		sent.mockResolvedValueOnce( answer( 400, wordpress ) );
		await upload( shop, form() );
		expect( editor( shop ).said ).toBe( FAILED );
	} );
} );

describe( 'Remove graphic, then a new image before it is answered', () => {
	// #402: the removal's view came in after the upload, cleared its token, and its placement went to graphics//placement.
	it( 'places the new graphic and asks for no view of the removal’s', async () => {
		const shop = state();
		const field = document.createElement( 'input' );
		document.body.append( field );
		const removal = held();
		sent.mockReturnValueOnce( removal.answer );
		const removing = remove( shop, field );
		await vi.advanceTimersByTimeAsync( 0 );
		const upload1 = held();
		sent.mockReturnValueOnce( upload1.answer ).mockResolvedValueOnce(
			answer( 200, { ...art(), token: TOKEN } )
		);
		const uploading = upload( shop, form() );
		removal.release( new Response( null, { status: 204 } ) );
		await removing;
		expect(
			navigator.go,
			'no view asked for the removal'
		).not.toHaveBeenCalled();
		expect(
			editor( shop ).art.shown,
			'the old one shown until the new is placed'
		).toBe( true );
		expect( field.ownerDocument.activeElement ).not.toBe( field );
		upload1.release( answer( 201, { token: TOKEN } ) );
		await uploading;
		expect( asked() ).toEqual( [
			ROUTES.remove,
			ROUTES.upload,
			ROUTES.place.replace( ROUTES.token, TOKEN ),
		] );
		expect( editor( shop ).art.token ).toBe( TOKEN );
		expect( editor( shop ).art.shown ).toBe( true );
		// The upload's own view alone, for the bar and the status (#405).
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		field.remove();
	} );

	it( 'asks for the view once the new image places nothing, so the picture drops the graphic taken off', async () => {
		const shop = state();
		const uploading = await crossed(
			shop,
			new Response( null, { status: 204 } )
		);
		uploading.release( refused( 415, 'No.' ) );
		await uploading.done;
		expect( editor( shop ).said ).toBe( 'No.' );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		// The next upload owes nothing.
		sent.mockResolvedValueOnce( refused( 415, 'No.' ) );
		await upload( shop, form() );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'asks for the view where the new image is kept but its placement refused', async () => {
		const shop = state();
		const uploading = await crossed(
			shop,
			new Response( null, { status: 204 } ),
			answer( 404, { code: 'cbuild_no_graphic', message: 'Gone.' } )
		);
		uploading.release( answer( 201, { token: TOKEN } ) );
		await uploading.done;
		expect( editor( shop ).said ).toBe( 'Gone.' );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'owes no view where the removal was refused, and says nothing of it', async () => {
		const shop = state();
		const uploading = await crossed(
			shop,
			answer( 403, { code: 'cbuild_graphic_nonce', message: 'Stale.' } )
		);
		expect( editor( shop ).said ).toBe( '' );
		uploading.release( refused( 415, 'No.' ) );
		await uploading.done;
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( 'gives the token to the editor the page shows, where a view replaced it meanwhile', async () => {
		const shop = state();
		const upload1 = held();
		sent.mockReturnValueOnce( upload1.answer ).mockResolvedValueOnce(
			answer( 200, { ...art(), token: TOKEN } )
		);
		const uploading = upload( shop, form() );
		await vi.advanceTimersByTimeAsync( 0 );
		shop.view = {
			...shop.view,
			graphic: {
				...editor( shop ),
				art: { ...editor( shop ).art, token: '', shown: false },
			},
		};
		upload1.release( answer( 201, { token: TOKEN } ) );
		await uploading;
		expect( asked()[ 1 ] ).toBe(
			ROUTES.place.replace( ROUTES.token, TOKEN )
		);
		expect( editor( shop ).art.shown ).toBe( true );
	} );
} );

describe( 'a new image, then Remove graphic before it is answered', () => {
	it( 'places nothing: the removal is the later choice', async () => {
		const shop = state();
		const upload1 = held();
		sent.mockReturnValueOnce( upload1.answer );
		const sentForm = form();
		const uploading = upload( shop, sentForm );
		await vi.advanceTimersByTimeAsync( 0 );
		sent.mockResolvedValueOnce( new Response( null, { status: 204 } ) );
		await remove( shop );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		upload1.release( answer( 201, { token: TOKEN } ) );
		await uploading;
		expect( asked() ).toEqual( [ ROUTES.upload, ROUTES.remove ] );
		expect( editor( shop ).art.shown ).toBe( false );
		expect( editor( shop ).art.token ).not.toBe( TOKEN );
		expect( editor( shop ).chosen ).toBe( '' );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
	} );
} );

describe( 'a move, a turn or a framing', () => {
	it( 'sends nothing while Remove graphic is on its way, and again once it is answered', async () => {
		const shop = state();
		const removal = held();
		sent.mockReturnValueOnce( removal.answer );
		const removing = remove( shop );
		await vi.advanceTimersByTimeAsync( 0 );
		move( shop, 'right90' );
		await frame( shop, 'fit' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( asked() ).toEqual( [ ROUTES.remove ] );
		removal.release(
			answer( 403, { code: 'cbuild_graphic_nonce', message: 'Stale.' } )
		);
		await removing;
		sent.mockResolvedValueOnce( answer( 200, art() ) );
		await frame( shop, 'fit' );
		expect( asked() ).toHaveLength( 2 );
	} );

	it( 'is waited for before Remove graphic is sent, and its answer not drawn', async () => {
		const shop = state();
		const placing = held();
		sent.mockReturnValueOnce( placing.answer );
		const framing = frame( shop, 'fill' );
		sent.mockResolvedValueOnce( new Response( null, { status: 204 } ) );
		const removing = remove( shop );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( asked(), 'the removal waits' ).toHaveLength( 1 );
		placing.release( answer( 200, art( '1,1,215900,0' ) ) );
		await framing;
		await removing;
		expect( asked()[ 1 ] ).toBe( ROUTES.remove );
		expect( editor( shop ).art.at ).not.toBe( '1,1,215900,0' );
		expect( editor( shop ).art.shown ).toBe( false );
	} );

	it( 'waiting for the pause as a new image is chosen is not sent, and one answered late is not drawn', async () => {
		const shop = state();
		const placing = held();
		sent.mockReturnValueOnce( placing.answer );
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		move( shop, 'up' );
		sent.mockResolvedValueOnce(
			answer( 201, { token: TOKEN } )
		).mockResolvedValueOnce(
			answer( 200, { ...art( '0,0,100000,0' ), token: TOKEN } )
		);
		await upload( shop, form() );
		await vi.advanceTimersByTimeAsync( PAUSE );
		placing.release( answer( 200, art( '0,-3175,215900,0' ) ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( asked() ).toHaveLength( 3 );
		expect( editor( shop ).art.token ).toBe( TOKEN );
		expect( editor( shop ).art.at ).toBe( '0,0,100000,0' );
	} );

	// #405: the view an upload asks for may come in while a move is answered; the answer goes to the editor it brings.
	it( 'answered after a view replaced the editor, is drawn in the editor the page shows', async () => {
		const shop = state();
		const placing = held();
		sent.mockReturnValueOnce( placing.answer );
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		shop.view = {
			...shop.view,
			graphic: {
				...editor( shop ),
				art: { ...editor( shop ).art, at: '0,0,215900,0' },
			},
		};
		placing.release( answer( 200, art( '0,-3175,215900,0' ) ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( editor( shop ).art.at ).toBe( '0,-3175,215900,0' );
		sent.mockResolvedValueOnce(
			answer( 403, { code: 'cbuild_graphic_nonce', message: 'Stale.' } )
		);
		const before = editor( shop );
		const framing = frame( shop, 'fill' );
		shop.view = { ...shop.view, graphic: { ...before, said: '' } };
		await framing;
		expect( editor( shop ).said ).toBe( 'Stale.' );
	} );

	// #438: the view may come in after a refusal's status and before its words: they, and the graphic put back, go to
	// the editor the page shows once they are read.
	it( 'refused, its words read after a view replaced the editor, is said and put back on the editor the page shows', async () => {
		const shop = state();
		const refusal = answer( 403, {
			code: 'cbuild_graphic_nonce',
			message: 'Stale.',
		} );
		let words: ( read: unknown ) => void = () => undefined;
		refusal.json = () =>
			new Promise( ( done ) => {
				words = done;
			} );
		sent.mockResolvedValueOnce( refusal );
		const was = editor( shop ).art.at;
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		const before = editor( shop );
		shop.view = {
			...shop.view,
			graphic: { ...before, said: '', art: { ...before.art } },
		};
		words( { code: 'cbuild_graphic_nonce', message: 'Stale.' } );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( editor( shop ) ).not.toBe( before );
		expect( editor( shop ).said ).toBe( 'Stale.' );
		expect( editor( shop ).art.at ).toBe( was );
		expect( before.said ).toBe( '' );
	} );

	// #405: the view an upload asks for may come in between a move and its pause; the move is sent all the same.
	it( 'drawn before a view replaced the editor, is drawn on the new one and sent', async () => {
		const shop = state();
		sent.mockResolvedValueOnce( answer( 200, art( '0,-3175,215900,0' ) ) );
		move( shop, 'up' );
		shop.view = {
			...shop.view,
			graphic: {
				...editor( shop ),
				art: { ...editor( shop ).art, at: '0,0,215900,0' },
			},
		};
		await vi.advanceTimersByTimeAsync( PAUSE );
		const [ , init ] = sent.mock.calls[ 0 ] as [ string, RequestInit ];
		expect( JSON.parse( String( init.body ) ).at ).toBe(
			'0,-3175,215900,0'
		);
		expect( editor( shop ).art.at ).toBe( '0,-3175,215900,0' );
	} );

	it( 'is never sent for a graphic with no token', async () => {
		const shop = state();
		editor( shop ).art.token = '';
		await frame( shop, 'fit' );
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).not.toHaveBeenCalled();
	} );
} );

describe( 'a choice made while another is on its way', () => {
	/** A pointer on the deck, at a spot. */
	const pointer = { id: 1, x: 100, y: 100, across: 247.65 };

	it( 'leaves a move waiting for its pause unsent by the artwork’s end, once a new image is chosen', async () => {
		const shop = state();
		move( shop, 'up' );
		const upload1 = held();
		sent.mockReturnValueOnce( upload1.answer );
		const uploading = upload( shop, form() );
		await vi.advanceTimersByTimeAsync( 0 );
		await ended( shop );
		expect( asked() ).toEqual( [ ROUTES.upload ] );
		upload1.release( refused( 415, 'No.' ) );
		await uploading;
	} );

	it( 'sends nothing for a drag lifted while Remove graphic is on its way', async () => {
		const shop = state();
		const removal = held();
		sent.mockReturnValueOnce( removal.answer );
		const removing = remove( shop );
		await vi.advanceTimersByTimeAsync( 0 );
		grab( shop, pointer );
		drag( shop, { ...pointer, x: pointer.x + 10 } );
		drop( shop, { ...pointer, x: pointer.x + 10 } );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( asked() ).toEqual( [ ROUTES.remove ] );
		removal.release( new Response( null, { status: 204 } ) );
		await removing;
	} );

	// The 1.14.0 review: an earlier placement's answer, landing while a drag held the graphic, drew over the drag, so the
	// graphic snapped back under the pointer and a lift with no move after sent the answer's place (D-4202).
	it( 'keeps a drag drawn when the placement before it is answered mid-drag, and sends where it was dragged', async () => {
		const shop = state();
		const placing = held();
		sent.mockReturnValueOnce( placing.answer );
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		grab( shop, pointer );
		drag( shop, { ...pointer, x: pointer.x + 10 } );
		const dragged = editor( shop ).art.at;
		placing.release( answer( 200, art( '1,1,215900,0' ) ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( editor( shop ).art.at, 'no snap back' ).toBe( dragged );
		drop( shop, { ...pointer, x: pointer.x + 10 } );
		sent.mockResolvedValueOnce( answer( 200, art( dragged ) ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( asked() ).toHaveLength( 2 );
		const [ , init ] = sent.mock.calls[ 1 ] as [ string, RequestInit ];
		expect( JSON.parse( String( init.body ) ).at ).toBe( dragged );
	} );

	// Answered while a pointer is down but before it moves, the answer is drawn: the graphic was not being moved yet.
	it( 'draws the answer that lands while a pointer is held still, and sends where it put it once lifted', async () => {
		const shop = state();
		const placing = held();
		sent.mockReturnValueOnce( placing.answer );
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		grab( shop, pointer );
		placing.release( answer( 200, art( '1,1,215900,0' ) ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( editor( shop ).art.at ).toBe( '1,1,215900,0' );
		drop( shop, pointer );
		sent.mockResolvedValueOnce( answer( 200, art( '1,1,215900,0' ) ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( asked() ).toHaveLength( 2 );
		const [ , init ] = sent.mock.calls[ 1 ] as [ string, RequestInit ];
		expect( JSON.parse( String( init.body ) ).at ).toBe( '1,1,215900,0' );
	} );

	// The 1.14.0 rotation's ROT-F-708: a pointer lifted with no move sent the placement the server already had.
	it( 'sends nothing for a pointer lifted with no move, and where the graphic is for one that moved it', async () => {
		const shop = state();
		grab( shop, pointer );
		drop( shop, pointer );
		await vi.advanceTimersByTimeAsync( PAUSE );
		expect( sent ).not.toHaveBeenCalled();
		grab( shop, pointer );
		drag( shop, { ...pointer, x: pointer.x + 10 } );
		drop( shop, { ...pointer, x: pointer.x + 10 } );
		const at = editor( shop ).art.at;
		sent.mockResolvedValueOnce( answer( 200, art( at ) ) );
		await vi.advanceTimersByTimeAsync( PAUSE );
		const [ , init ] = sent.mock.calls[ 0 ] as [ string, RequestInit ];
		expect( JSON.parse( String( init.body ) ).at ).toBe( at );
	} );

	it( 'frames the editor a view brought as it is, not where the last move was drawn on the one it replaced', async () => {
		const shop = state();
		move( shop, 'up' );
		shop.view = {
			...shop.view,
			graphic: {
				...editor( shop ),
				art: { ...editor( shop ).art, at: '0,0,215900,0' },
			},
		};
		const placing = held();
		sent.mockReturnValueOnce( placing.answer );
		const framing = frame( shop, 'fill' );
		expect( editor( shop ).art.at ).toBe( '0,0,215900,0' );
		placing.release( answer( 200, art( '1,1,215900,0' ) ) );
		await framing;
		expect( editor( shop ).art.at ).toBe( '1,1,215900,0' );
	} );

	/**
	 * A new image kept, and a move made while its Fit to deck is on its way: the fit's answer, held, for the test to let
	 * go, once the move's placement is answered.
	 *
	 * @param shop The store's state.
	 * @param fit  The fit's answer.
	 */
	async function movedWhileFitted(
		shop: ReturnType< typeof state >,
		fit: Promise< Response >
	): Promise< void > {
		sent.mockResolvedValueOnce( answer( 201, { token: TOKEN } ) )
			.mockReturnValueOnce( fit )
			.mockResolvedValueOnce( answer( 200, { ...art(), token: TOKEN } ) );
		const uploading = upload( shop, form() );
		await vi.advanceTimersByTimeAsync( 0 );
		move( shop, 'up' );
		await vi.advanceTimersByTimeAsync( PAUSE );
		await uploading;
	}

	// #405: the fit's answer is not drawn, as the move's is, but the server kept the graphic, so the bar is drawn again.
	it( 'asks for the view where a move is made while the new image is fitted, and the fit is kept', async () => {
		const shop = state();
		const fit = held();
		const moving = movedWhileFitted( shop, fit.answer );
		await vi.advanceTimersByTimeAsync( 0 );
		fit.release( answer( 200, { ...art(), token: TOKEN } ) );
		await moving;
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'asks for no view where a move is made while the new image is fitted, and the fit is refused or lost', async () => {
		const shop = state();
		const fit = held();
		const moving = movedWhileFitted( shop, fit.answer );
		await vi.advanceTimersByTimeAsync( 0 );
		fit.release(
			answer( 404, { code: 'cbuild_no_graphic', message: 'Gone.' } )
		);
		await moving;
		let fail: ( reason: unknown ) => void = () => undefined;
		const lost = movedWhileFitted(
			shop,
			new Promise< Response >( ( _, reject ) => ( fail = reject ) )
		);
		await vi.advanceTimersByTimeAsync( 0 );
		fail( new TypeError( 'Offline.' ) );
		await lost;
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( 'places nothing and asks for no view for an upload answered with an empty token', async () => {
		const shop = state();
		sent.mockResolvedValueOnce( answer( 201, { token: '' } ) );
		await upload( shop, form() );
		expect( asked() ).toEqual( [ ROUTES.upload ] );
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( 'asks for the view once where the new image, chosen after one Remove graphic, is followed by another', async () => {
		const shop = state();
		const uploading = await crossed(
			shop,
			new Response( null, { status: 204 } )
		);
		sent.mockResolvedValueOnce( new Response( null, { status: 204 } ) );
		await remove( shop );
		uploading.release( answer( 201, { token: TOKEN } ) );
		await uploading.done;
		expect( asked() ).toHaveLength( 3 );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'owes no view where the removal is lost on the network after a new image is chosen', async () => {
		const shop = state();
		let fail: ( reason: unknown ) => void = () => undefined;
		sent.mockReturnValueOnce(
			new Promise< Response >( ( _, reject ) => ( fail = reject ) )
		);
		const removing = remove( shop );
		await vi.advanceTimersByTimeAsync( 0 );
		sent.mockResolvedValueOnce( refused( 415, 'No.' ) );
		const uploading = upload( shop, form() );
		fail( new TypeError( 'Offline.' ) );
		await removing;
		await uploading;
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( 'leaves the page as it is where a view with no editor comes in while the new image is fitted', async () => {
		const shop = state();
		const fit = held();
		sent.mockResolvedValueOnce(
			answer( 201, { token: TOKEN } )
		).mockReturnValueOnce( fit.answer );
		const uploading = upload( shop, form() );
		await vi.advanceTimersByTimeAsync( 0 );
		const bare = { ...shop.view };
		delete bare.graphic;
		shop.view = bare;
		const drawn = vi.spyOn( window, 'requestAnimationFrame' );
		const scrolled = vi.fn();
		putBack( Element.prototype, 'scrollIntoView' );
		Element.prototype.scrollIntoView = scrolled;
		fit.release( answer( 200, { ...art(), token: TOKEN } ) );
		await uploading;
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		// TJS-15: nothing drawn for it, nor scrolled to.
		expect( drawn ).not.toHaveBeenCalled();
		expect( scrolled ).not.toHaveBeenCalled();
	} );
} );
