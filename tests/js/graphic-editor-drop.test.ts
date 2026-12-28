/**
 * The upload's drop zone (#390, D-3826): a file chosen, dropped or pasted goes through the same upload, one of another
 * type is refused in the server's words as it comes, the upload is highlighted while a file is dragged over it, and the
 * file being sent shows its name, its thumbnail and how much has gone, the share said politely past a moment.
 */
import { describe, expect, it, vi } from 'vitest';
import { NAME } from '../../assets/src/builder/name';
import './support/nav-mock';
import { BUSY } from '../../assets/src/builder/graphic/files';
import { SAYING } from '../../assets/src/builder/graphic/said';
import {
	FAILED,
	PERCENT,
	ROUTES,
	UPLOADING,
	WRONG,
	answer,
	art,
	dropped,
	editor,
	pace,
	resetEditor,
	sent,
	setConfig,
	shares,
	state,
} from './support/graphic-editor';

resetEditor();

const TOKEN = 'b'.repeat( 32 );

/**
 * The upload's form, with its file field and a piece inside it.
 */
function zone(): {
	form: HTMLFormElement;
	field: HTMLInputElement;
	piece: HTMLElement;
} {
	document.body.innerHTML =
		'<form><input type="file" name="cbuild_graphic_file"><p>Choose a file or drop it here.</p></form><p id="away"></p>';
	const form = document.querySelector( 'form' ) as HTMLFormElement;
	return {
		form,
		field: form.querySelector( 'input' ) as HTMLInputElement,
		piece: form.querySelector( 'p' ) as HTMLElement,
	};
}

/**
 * A list of files, as a drop, a paste or a field holds them.
 *
 * @param files The files.
 */
function list( ...files: File[] ): FileList {
	return files as unknown as FileList;
}

/**
 * A drag's event, leaving for the given element.
 *
 * @param type The drag's type.
 * @param to   Where the pointer went, for a drag leaving.
 */
function drag( type: string, to: Element | null = null ): Event {
	const event = new Event( type );
	Object.defineProperty( event, 'relatedTarget', { value: to } );
	return event;
}

/** Answers for an upload that is kept and placed. */
function kept(): void {
	sent.mockResolvedValueOnce(
		answer( 201, { token: TOKEN } )
	).mockResolvedValueOnce( answer( 200, { ...art(), token: TOKEN } ) );
}

/**
 * Everything said in the polite region, in order, as the region is written.
 *
 * @param shop The store's state.
 */
function heard( shop: ReturnType< typeof state > ): string[] {
	const said: string[] = [];
	let now = '';
	Object.defineProperty( shop, 'graphicSaid', {
		get: () => now,
		set: ( words: string ) => {
			now = words;
			said.push( words );
		},
	} );
	return said;
}

/** The file's thumbnail made and let go, as the browser would. */
function thumbs(): void {
	vi.spyOn( URL, 'createObjectURL' ).mockReturnValue( 'blob:thumb' );
	vi.spyOn( URL, 'revokeObjectURL' ).mockImplementation( () => undefined );
}

/**
 * An upload's answer that comes a moment past the editor's busy words.
 *
 * @param response The answer.
 */
function late( response: Response ): () => Promise< Response > {
	return () =>
		new Promise( ( resolve ) => {
			setTimeout( () => resolve( response ), BUSY + 10 );
		} );
}

/**
 * An upload kept and placed, each share told a second apart once its answer is on its way.
 *
 * @param told The shares told, 0 to 1, or below 0 for one the browser can't measure.
 */
function paced( ...told: number[] ): void {
	shares.push( ...told );
	pace.ms = SAYING;
	sent.mockImplementationOnce(
		late( answer( 201, { token: TOKEN } ) )
	).mockResolvedValueOnce( answer( 200, { ...art(), token: TOKEN } ) );
}

const PNG = new File( [ 'png' ], 'deck.png', { type: 'image/png' } );

/**
 * A file of a type the shop doesn't take dropped once, and refused in the server's words.
 */
async function droppedWrong() {
	const shop = state( false );
	const { form } = zone();
	const pdf = new File( [ '%PDF' ], 'deck.pdf', {
		type: 'application/pdf',
	} );
	await dropped( shop, drag( 'drop' ), list( pdf ), form );
	expect( editor( shop ).said ).toBe( WRONG );
	return { shop, form, pdf };
}

describe( 'the drop zone', () => {
	it( 'is highlighted while a file is dragged over it, through its pieces, and not once it leaves or drops', async () => {
		const shop = state( false );
		const { form, piece } = zone();
		await dropped( shop, drag( 'dragenter' ), list(), form );
		expect( editor( shop ).dragged ).toBe( true );
		// From the form onto a piece of it: still over it.
		await dropped( shop, drag( 'dragleave', piece ), list(), form );
		expect( editor( shop ).dragged ).toBe( true );
		await dropped( shop, drag( 'dragover' ), list( PNG ), form );
		expect( editor( shop ).dragged ).toBe( true );
		// A drag's files may be held from the page until it drops.
		await dropped( shop, drag( 'dragover' ), undefined, form );
		await dropped( shop, drag( 'dragover' ), null, form );
		expect( editor( shop ).dragged ).toBe( true );
		await dropped(
			shop,
			drag( 'dragleave', document.getElementById( 'away' ) ),
			list(),
			form
		);
		expect( editor( shop ).dragged ).toBe( false );
		await dropped( shop, drag( 'dragleave' ), list( PNG ), form );
		expect( editor( shop ).dragged ).toBe( false );
		await dropped( shop, drag( 'dragenter' ), list( PNG ), form );
		kept();
		await dropped( shop, drag( 'drop' ), list( PNG ), form );
		expect( editor( shop ).dragged ).toBe( false );
		// A drag over sends nothing, though it may carry a file.
		expect( sent ).toHaveBeenCalledTimes( 2 );
	} );

	it( 'sends a dropped image as a chosen one is sent, and places it', async () => {
		const shop = state( false );
		const { form } = zone();
		kept();
		await dropped( shop, drag( 'drop' ), list( PNG ), form );
		const [ url, init ] = sent.mock.calls[ 0 ] as [ string, RequestInit ];
		expect( url ).toBe( ROUTES.upload );
		expect( init.method ).toBe( 'POST' );
		expect( ( init.body as FormData ).get( 'graphic' ) ).toBe( PNG );
		expect( editor( shop ).art.shown ).toBe( true );
	} );

	it( "refuses a dropped file of a type the shop doesn't take in the server's words, and sends nothing", async () => {
		const { shop, form, pdf } = await droppedWrong();
		await dropped( shop, new Event( 'paste' ), list( pdf ), form );
		expect( sent ).not.toHaveBeenCalled();
		// Chosen, it goes to the server, which refuses it in the same words, as it always has.
		sent.mockResolvedValueOnce(
			answer( 415, { code: 'cbuild_graphic_type', message: WRONG } )
		);
		await dropped( shop, new Event( 'change' ), list( pdf ), form );
		expect( sent ).toHaveBeenCalledTimes( 1 );
	} );

	// The 1.14.0 rotation's ROT-F-703: a second wrong drop set the alert to the words it already held, which a screen
	// reader does not say again. It is emptied, and the words come back on the next frame.
	it( 'says a second wrong drop again: the alert emptied, then its words back on the next frame', async () => {
		vi.useFakeTimers();
		const { shop, form, pdf } = await droppedWrong();
		await dropped( shop, drag( 'drop' ), list( pdf ), form );
		expect( editor( shop ).said ).toBe( '' );
		vi.advanceTimersToNextFrame();
		expect( editor( shop ).said ).toBe( WRONG );
		vi.useRealTimers();
	} );

	it( 'sends a pasted image while the editor shows and takes an upload, and nothing else', async () => {
		const shop = state( false );
		const { form } = zone();
		const paste = new Event( 'paste' );
		// No file pasted, or the editor hidden or closed: nothing sent.
		await dropped( shop, paste, list(), form );
		editor( shop ).shown = false;
		await dropped( shop, paste, list( PNG ), form );
		editor( shop ).shown = true;
		editor( shop ).closed = true;
		await dropped( shop, paste, list( PNG ), form );
		expect( sent ).not.toHaveBeenCalled();
		editor( shop ).closed = false;
		kept();
		await dropped( shop, paste, list( PNG ), form );
		expect(
			(
				( sent.mock.calls[ 0 ]?.[ 1 ] as RequestInit ).body as FormData
			 ).get( 'graphic' )
		).toBe( PNG );
	} );

	it( 'sends a chosen file through the same upload and empties the field after a refusal too, so the same file can be sent again', async () => {
		const shop = state( false );
		const { form, field } = zone();
		Object.defineProperty( field, 'files', {
			configurable: true,
			get: () => list( PNG ),
		} );
		const emptied = vi.spyOn( form, 'reset' );
		sent.mockResolvedValueOnce(
			answer( 422, {
				code: 'cbuild_graphic_type',
				message: 'Too small.',
			} )
		);
		await dropped( shop, new Event( 'change' ), field.files, field );
		expect(
			(
				( sent.mock.calls[ 0 ]?.[ 1 ] as RequestInit ).body as FormData
			 ).get( 'graphic' )
		).toBe( PNG );
		expect( editor( shop ).said ).toBe( 'Too small.' );
		expect( emptied ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'leaves an event alone where the editor is gone or the zone is no form', async () => {
		const shop = state( false );
		const { form } = zone();
		const bare = { view: {} } as unknown as typeof shop;
		await dropped( bare, drag( 'drop' ), list( PNG ), form );
		await dropped( shop, drag( 'drop' ), list( PNG ), null );
		await dropped( shop, drag( 'drop' ), list( PNG ), document.body );
		const loose = document.createElement( 'input' );
		await dropped( shop, new Event( 'change' ), list( PNG ), loose );
		expect( sent ).not.toHaveBeenCalled();
		expect( editor( shop ).dragged ).toBe( false );
	} );
} );

describe( 'the file being sent', () => {
	it( 'shows its name and thumbnail at once and the share sent, says each quarter past a moment, and goes once placed', async () => {
		const shop = state( false );
		const { form } = zone();
		const made = vi
			.spyOn( URL, 'createObjectURL' )
			.mockReturnValue( 'blob:thumb' );
		const gone = vi
			.spyOn( URL, 'revokeObjectURL' )
			.mockImplementation( () => undefined );
		setConfig( NAME, { locale: 'fr_CA' } );
		const said = heard( shop );
		paced( -1, 0.1, 0.3, 0.6, 1 );
		const sending = dropped( shop, drag( 'drop' ), list( PNG ), form );
		expect( editor( shop ).chosen ).toBe( 'deck.png' );
		expect( editor( shop ).thumb ).toBe( 'blob:thumb' );
		expect( made ).toHaveBeenCalledWith( PNG );
		expect( editor( shop ).progress ).toBe( 0 );
		await vi.advanceTimersByTimeAsync( BUSY + 10 + 6 * SAYING );
		await sending;
		// Said on its way, then each quarter once, in the page's own language; the last gives way to what the
		// placement says, as words said within a second of each other do.
		await vi.advanceTimersByTimeAsync( 8 * SAYING );
		const quarter = ( share: number ) =>
			PERCENT.replace(
				'%s',
				new Intl.NumberFormat( 'fr-CA', { style: 'percent' } ).format(
					share
				)
			);
		expect( said.filter( ( words ) => words.startsWith( 'Upl' ) ) ).toEqual(
			[ UPLOADING, ...[ 0.25, 0.5 ].map( quarter ) ]
		);
		// Placed: the name and thumbnail go, the thumbnail let go.
		expect( editor( shop ).chosen ).toBe( '' );
		expect( editor( shop ).thumb ).toBe( '' );
		expect( editor( shop ).progress ).toBe( 0 );
		expect( gone ).toHaveBeenCalledWith( 'blob:thumb' );
	} );

	// WordPress names a locale's variant after a second underscore, which `Intl` reads only as a tag's subtag, and a
	// variant of four letters, as ao90, not even then: each quarter is said in the tag `Intl` reads, else the language
	// and region alone, never a throw that leaves every quarter unsaid (F2-1).
	it.each( [
		[ 'de_DE_formal', 'de-DE-formal' ],
		[ 'pt_PT_ao90', 'pt-PT' ],
	] )( 'says each quarter in %s as %s reads it', async ( locale, tag ) => {
		const shop = state( false );
		const { form } = zone();
		thumbs();
		setConfig( NAME, { locale } );
		// The tag each quarter is put in: pt-PT writes a share as the browser's own English does, so it is read here.
		const formats = vi.spyOn( Intl, 'NumberFormat' );
		const said = heard( shop );
		// The last quarter gives way to what the placement says, as in the test above.
		paced( 0.3, 0.6, 1 );
		const sending = dropped( shop, drag( 'drop' ), list( PNG ), form );
		await vi.advanceTimersByTimeAsync( BUSY + 10 + 5 * SAYING );
		await sending;
		await vi.advanceTimersByTimeAsync( 8 * SAYING );
		const quarter = ( share: number ) =>
			PERCENT.replace(
				'%s',
				new Intl.NumberFormat( tag, { style: 'percent' } ).format(
					share
				)
			);
		expect( said.filter( ( words ) => words.startsWith( 'Upl' ) ) ).toEqual(
			[ UPLOADING, ...[ 0.25, 0.5 ].map( quarter ) ]
		);
		expect( formats ).toHaveBeenCalledWith( tag, { style: 'percent' } );
		expect(
			formats.mock.calls.every( ( [ asked ] ) => tag === asked )
		).toBe( true );
	} );

	it( 'draws the share sent as it goes, and says nothing of a quick one', async () => {
		const shop = state( false );
		const { form } = zone();
		thumbs();
		// A share the browser can't measure leaves the last one drawn.
		shares.push( 0.42, -1 );
		// Refused: the name and thumbnail stay beside the refusal, and the share drawn.
		sent.mockResolvedValueOnce(
			answer( 422, {
				code: 'cbuild_graphic_type',
				message: 'Too small.',
			} )
		);
		await dropped( shop, drag( 'drop' ), list( PNG ), form );
		expect( editor( shop ).progress ).toBe( 42 );
		expect( editor( shop ).chosen ).toBe( 'deck.png' );
		expect( editor( shop ).said ).toBe( 'Too small.' );
		await vi.advanceTimersByTimeAsync( 4 * SAYING );
		expect( shop.graphicSaid ).toBe( '' );
	} );

	// F2-17: a quarter waiting for the editor's second between things said is not said after the refusal's alert.
	it( 'says no quarter after a refusal, though one was waiting to be said', async () => {
		const shop = state( false );
		const { form } = zone();
		thumbs();
		const said = heard( shop );
		// Two quarters told at once, the second waiting for the first's second, then the refusal.
		shares.push( 0.3, 0.6 );
		sent.mockImplementationOnce(
			late(
				answer( 422, {
					code: 'cbuild_graphic_type',
					message: 'Too small.',
				} )
			)
		);
		const sending = dropped( shop, drag( 'drop' ), list( PNG ), form );
		await vi.advanceTimersByTimeAsync( BUSY + 10 );
		await sending;
		expect( editor( shop ).said ).toBe( 'Too small.' );
		const before = said.length;
		await vi.advanceTimersByTimeAsync( 4 * SAYING );
		expect( said.slice( before ) ).toEqual( [] );
		expect( shop.graphicSaid ).toBe( '' );
	} );

	it( "says the view's words where the answer is one a page can't read, and keeps no token a refusal holds", async () => {
		const shop = state( false );
		const { form } = zone();
		thumbs();
		// No status an answer can hold: no answer.
		sent.mockResolvedValueOnce( {
			status: 0,
			text: () => Promise.resolve( '' ),
		} );
		await dropped( shop, drag( 'drop' ), list( PNG ), form );
		expect( editor( shop ).said ).toBe( FAILED );
		// Refused by its status, a token in it is not placed.
		sent.mockResolvedValueOnce(
			answer( 500, {
				token: TOKEN,
				code: 'cbuild_graphic_type',
				message: 'Not now.',
			} )
		);
		await dropped( shop, drag( 'drop' ), list( PNG ), form );
		expect( editor( shop ).said ).toBe( 'Not now.' );
		expect( sent ).toHaveBeenCalledTimes( 2 );
		expect( editor( shop ).art.shown ).toBe( false );
	} );
} );
