/**
 * The editor's chunk (spec: The editor (A2)): the upload is sent, placed with Fit to deck, and refused in the server's words.
 */
import { describe, expect, it, vi } from 'vitest';
import { navigator } from './support/nav-mock';
import { BUSY } from '../../assets/src/builder/graphic/files';
import {
	BUSY_WORDS,
	FAILED,
	MOST,
	OVER,
	ROUTES,
	UPLOADING,
	answer,
	art,
	editor,
	resetEditor,
	sent,
	state,
	upload,
} from './support/graphic-editor';

resetEditor();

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
			ROUTES.place.replace( ROUTES.token, 'b'.repeat( 32 ) )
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
		expect(
			navigator.drop,
			'no view asked by Remove graphic to drop'
		).not.toHaveBeenCalled();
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
		sent.mockResolvedValueOnce(
			answer( 201, { code: 'cbuild_graphic_type', message: 'odd' } )
		);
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
			answer( 413, {
				code: 'cbuild_graphic_type',
				message: 'That file is too large.',
			} )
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
			answer( 413, {
				code: 'cbuild_graphic_type',
				message: 'That file is too large.',
			} )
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
		// Said politely as all the editor says, through say(), its turn the next moment (F2-17).
		await vi.advanceTimersByTimeAsync( 1 );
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
		sent.mockResolvedValueOnce(
			answer( 413, {
				code: 'cbuild_graphic_type',
				message: 'Too large.',
			} )
		);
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
		await vi.advanceTimersByTimeAsync( BUSY + 1 );
		expect( shop.graphicSaid ).toBe( UPLOADING );
		answered(
			answer( 415, {
				code: 'cbuild_graphic_type',
				message: 'Not a JPEG or PNG.',
			} )
		);
		await refused;
		expect( shop.graphicSaid, "the refusal is the alert's" ).toBe( '' );
		sent.mockReturnValueOnce(
			new Promise< Response >( ( done ) => ( answered = done ) )
		);
		const next = upload( shop, form( new File( [ 'png' ], 'deck.png' ) ) );
		shop.graphicSaid = 'said since';
		answered(
			answer( 415, {
				code: 'cbuild_graphic_type',
				message: 'Not a JPEG or PNG.',
			} )
		);
		await next;
		expect( shop.graphicSaid, 'words said since are left' ).toBe(
			'said since'
		);
	} );

	// F2-17 (D-3946): an answer that comes as the busy words are about to be said leaves them unsaid, where the
	// placement after it is refused and says nothing politely of its own.
	it( 'leaves the busy words unsaid once the answer has come', async () => {
		const shop = state( false );
		sent.mockImplementationOnce(
			() =>
				new Promise( ( resolve ) => {
					setTimeout(
						() =>
							resolve(
								answer( 201, { token: 'b'.repeat( 32 ) } )
							),
						BUSY
					);
				} )
		).mockResolvedValueOnce(
			answer( 422, { code: 'cbuild_graphic_type', message: 'Not kept.' } )
		);
		const sending = upload(
			shop,
			form( new File( [ 'png' ], 'deck.png' ) )
		);
		await vi.advanceTimersByTimeAsync( BUSY );
		await sending;
		expect( editor( shop ).said ).toBe( 'Not kept.' );
		await vi.advanceTimersByTimeAsync( 2 * BUSY );
		expect( shop.graphicSaid ).toBe( '' );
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
		answered(
			answer( 413, {
				code: 'cbuild_graphic_type',
				message: 'Still too large.',
			} )
		);
		await first;
		expect( editor( shop ).said ).toBe( 'Still too large.' );
	} );

	// The M23 walkthrough, W3 (D-4041): where the press left the page, the placed deck was above the screen or under its
	// foot. Once the store has drawn it, the deck is brought into view, by the page's scroll padding, which holds the bar.
	it( 'brings the placed deck into view once it is drawn', async () => {
		const frames: FrameRequestCallback[] = [];
		vi.stubGlobal(
			'requestAnimationFrame',
			( drawn: FrameRequestCallback ) => frames.push( drawn )
		);
		const draw = () =>
			frames.splice( 0 ).forEach( ( drawn ) => drawn( 0 ) );
		const placing = () =>
			sent
				.mockResolvedValueOnce(
					answer( 201, { token: 'b'.repeat( 32 ) } )
				)
				.mockResolvedValueOnce( answer( 200, art() ) );
		const file = new File( [ 'png' ], 'deck.png' );
		const region = document.createElement( 'section' );
		region.className = 'cbuild-graphic';
		const deck = document.createElement( 'div' );
		deck.className = 'cbuild-graphic__deck';
		const brought = vi.fn();
		deck.scrollIntoView = brought;
		const sentForm = form( file );
		region.append( deck, sentForm );
		document.body.append( region );
		placing();
		const shop = state( false );
		await upload( shop, sentForm );
		expect( brought, 'not before it is drawn' ).not.toHaveBeenCalled();
		draw();
		expect( brought ).toHaveBeenCalledTimes( 1 );
		expect( brought ).toHaveBeenCalledWith( { block: 'nearest' } );
		// In deck-alone mode focus goes to the panel's heading instead (#374).
		const alone = state( false );
		( alone.view as { alone?: { on: boolean } } ).alone = { on: true };
		placing();
		await upload( alone, sentForm );
		draw();
		expect( brought, 'not in deck-alone mode' ).toHaveBeenCalledTimes( 1 );
		// A placement refused leaves no deck to show.
		sent.mockResolvedValueOnce(
			answer( 201, { token: 'b'.repeat( 32 ) } )
		).mockResolvedValueOnce(
			answer( 403, {
				code: 'cbuild_graphic_type',
				message: 'This page has been open too long.',
			} )
		);
		await upload( state( false ), sentForm );
		draw();
		expect( brought, 'no graphic placed' ).toHaveBeenCalledTimes( 1 );
		region.remove();
	} );

	it( 'brings nothing into view where the form is outside the editor, or the editor has no deck', async () => {
		const frames: FrameRequestCallback[] = [];
		vi.stubGlobal(
			'requestAnimationFrame',
			( drawn: FrameRequestCallback ) => frames.push( drawn )
		);
		for ( const inside of [ false, true ] ) {
			const sentForm = form( new File( [ 'png' ], 'deck.png' ) );
			if ( inside ) {
				const region = document.createElement( 'section' );
				region.className = 'cbuild-graphic';
				region.append( sentForm );
				document.body.append( region );
			}
			sent.mockResolvedValueOnce(
				answer( 201, { token: 'b'.repeat( 32 ) } )
			).mockResolvedValueOnce( answer( 200, art() ) );
			await upload( state( false ), sentForm );
			expect( frames ).toHaveLength( 1 );
			expect( () =>
				frames.splice( 0 ).forEach( ( drawn ) => drawn( 0 ) )
			).not.toThrow();
		}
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
