/**
 * The editor in the store (spec: The editor (A2)): each control hands the chunk the shopper's move, a key the editor
 * takes is held from the page at once, the forms are sent through the routes, and a pointer is read as it happens.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import * as editor from '../../assets/src/builder/graphic/index';
import {
	chunk,
	done as ended,
	graphicActions,
	graphicState,
} from '../../assets/src/builder/graphic-actions';
import { hold } from '../../assets/src/builder/store-state';
import type { State } from '../../assets/src/builder/shape';

/** The editor's chunk as the tests stand it in, given again once a test made it fail (ALL-L-12). */
const standIn = vi.hoisted( () => () => ( {
	move: vi.fn(),
	frame: vi.fn(),
	upload: vi.fn(),
	dropped: vi.fn(),
	remove: vi.fn(),
	grab: vi.fn(),
	drag: vi.fn(),
	drop: vi.fn(),
	preview: vi.fn(),
	back: vi.fn(),
	done: vi.fn(),
} ) );

vi.mock( '../../assets/src/builder/graphic/index', standIn );

const shop = { view: {} } as unknown as State;

/** Whether a test made the chunk fail to load, for the afterEach to load it again. */
let failing = false;

/**
 * An element the directive runs on.
 *
 * @param html Its markup.
 */
function element( html: string ): HTMLElement {
	document.body.innerHTML = html;
	const found = document.body.firstElementChild as HTMLElement;
	setElement( found );
	return found;
}

beforeEach( () => {
	hold( shop );
} );

afterEach( () => {
	vi.clearAllMocks();
	setElement( null );
	// A chunk a test made fail loads again for the next, passed or not (ALL-L-12): the stand-in, not the real
	// editor, which doUnmock would leave a later fresh import to load.
	if ( failing ) {
		vi.doMock( '../../assets/src/builder/graphic/index', standIn );
		failing = false;
	}
} );

describe( 'before the chunk is in', () => {
	// ALL-L4-9: the move and the lift are lost, not handed to the chunk once it comes in.
	it( 'leaves a pointer moving or lifting alone, as a drag starts with a pointer down', async () => {
		vi.resetModules();
		const fresh =
			await import( '../../assets/src/builder/graphic-actions' );
		const pointer = {
			pointerId: 1,
			clientX: 0,
			clientY: 0,
		} as PointerEvent;
		fresh.graphicActions.graphicDrag( pointer );
		fresh.graphicActions.graphicDrop( pointer );
		// The artwork's end with no chunk asked for: nothing was edited (#376).
		await expect( fresh.done( shop ) ).resolves.toBeUndefined();
		const loaded = await fresh.chunk();
		await Promise.resolve();
		expect( loaded.drag ).not.toHaveBeenCalled();
		expect( loaded.drop ).not.toHaveBeenCalled();
	} );
} );

describe( 'the controls', () => {
	it( "loads the editor's chunk once", async () => {
		expect( await chunk() ).toBe( await chunk() );
	} );

	it( "hands the chunk the move a button names, and none for a name it doesn't know", async () => {
		element( '<button data-move="left90"></button>' );
		graphicActions.graphicMove();
		await chunk();
		await vi.waitFor( () =>
			expect( editor.move ).toHaveBeenCalledWith( shop, 'left90', false )
		);
		element( '<button data-move="sideways"></button>' );
		graphicActions.graphicMove();
		setElement( null );
		graphicActions.graphicMove();
		await chunk();
		expect( editor.move ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'hands it the framing a button names', async () => {
		element( '<button data-frame="fill"></button>' );
		graphicActions.graphicFrame();
		await vi.waitFor( () =>
			expect( editor.frame ).toHaveBeenCalledWith( shop, 'fill' )
		);
		setElement( null );
		graphicActions.graphicFrame();
		await vi.waitFor( () =>
			expect( editor.frame ).toHaveBeenLastCalledWith( shop, '' )
		);
	} );

	it( 'holds a key the editor takes from the page at once, and leaves the rest', async () => {
		const taken = new KeyboardEvent( 'keydown', {
			key: ']',
			cancelable: true,
		} );
		graphicActions.graphicKey( taken );
		expect( taken.defaultPrevented ).toBe( true );
		await vi.waitFor( () =>
			expect( editor.move ).toHaveBeenCalledWith( shop, 'right1', false )
		);
		// With Shift, the chunk is told, and makes the move further (#377, D-3821).
		graphicActions.graphicKey(
			new KeyboardEvent( 'keydown', {
				key: 'ArrowUp',
				shiftKey: true,
				cancelable: true,
			} )
		);
		await vi.waitFor( () =>
			expect( editor.move ).toHaveBeenLastCalledWith( shop, 'up', true )
		);
		const left = new KeyboardEvent( 'keydown', {
			key: 'Tab',
			cancelable: true,
		} );
		graphicActions.graphicKey( left );
		expect( left.defaultPrevented ).toBe( false );
		await chunk();
		expect( editor.move ).toHaveBeenCalledTimes( 2 );
	} );
} );

describe( 'the forms', () => {
	it( 'sends the upload through the route, not the page', async () => {
		const form = element( '<form></form>' );
		const sent = new SubmitEvent( 'submit', { cancelable: true } );
		graphicActions.graphicUpload( sent );
		expect( sent.defaultPrevented ).toBe( true );
		await vi.waitFor( () =>
			expect( editor.upload ).toHaveBeenCalledWith( shop, form )
		);
		element( '<div></div>' );
		graphicActions.graphicUpload(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await chunk();
		expect( editor.upload ).toHaveBeenCalledTimes( 1 );
	} );

	it( "sends Remove graphic through the route, with the upload's file field to focus (D-2226)", async () => {
		const editorBlock = element(
			'<section class="cbuild-graphic"><input type="text"><form><input type="file"></form><div><form></form></div></section>'
		);
		const field = editorBlock.querySelector( 'input[type=file]' );
		setElement( editorBlock.querySelector( 'div form' ) as HTMLElement );
		const sent = new SubmitEvent( 'submit', { cancelable: true } );
		graphicActions.graphicRemove( sent );
		expect( sent.defaultPrevented ).toBe( true );
		await vi.waitFor( () =>
			expect( editor.remove ).toHaveBeenCalledWith( shop, field )
		);
		element( '<form></form>' );
		graphicActions.graphicRemove(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await vi.waitFor( () =>
			expect( editor.remove ).toHaveBeenLastCalledWith( shop, null )
		);
		setElement( null );
		graphicActions.graphicRemove(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await vi.waitFor( () =>
			expect( editor.remove ).toHaveBeenCalledTimes( 3 )
		);
		expect( editor.remove ).toHaveBeenLastCalledWith( shop, null );
	} );
} );

describe( 'a pointer on the deck', () => {
	it( "is captured and read as it happens, with the deck's width", async () => {
		const deck = element( '<div></div>' );
		deck.setPointerCapture = vi.fn();
		vi.spyOn( deck, 'getBoundingClientRect' ).mockReturnValue(
			DOMRect.fromRect( { x: 0, y: 0, width: 300, height: 900 } )
		);
		const down = { pointerId: 3, clientX: 10, clientY: 20 } as PointerEvent;
		graphicActions.graphicGrab( down );
		expect( deck.setPointerCapture ).toHaveBeenCalledWith( 3 );
		await vi.waitFor( () =>
			expect( editor.grab ).toHaveBeenCalledWith( shop, {
				id: 3,
				x: 10,
				y: 20,
				across: 300,
			} )
		);
		graphicActions.graphicDrag( {
			pointerId: 3,
			clientX: 15,
			clientY: 25,
		} as PointerEvent );
		await vi.waitFor( () =>
			expect( editor.drag ).toHaveBeenCalledWith( shop, {
				id: 3,
				x: 15,
				y: 25,
				across: 300,
			} )
		);
		setElement( null );
		graphicActions.graphicDrop( {
			pointerId: 3,
			clientX: 15,
			clientY: 25,
		} as PointerEvent );
		await vi.waitFor( () =>
			expect( editor.drop ).toHaveBeenCalledWith( shop, {
				id: 3,
				x: 15,
				y: 25,
				across: 0,
			} )
		);
		graphicActions.graphicGrab( {
			pointerId: 4,
			clientX: 0,
			clientY: 0,
		} as PointerEvent );
		await vi.waitFor( () =>
			expect( editor.grab ).toHaveBeenCalledTimes( 2 )
		);
	} );
} );

// The 1.9.0 audit's UX-2: a key with Ctrl or Command, or Alt with an arrow, is the browser's (as the 3D view's, D-493):
// Ctrl or Command and plus or minus zoom the page (WCAG 1.4.4), Alt and an arrow or Command and [ go back. AltGr, which
// is Ctrl and Alt together, types [ and ] on many keyboards, and stays the editor's.
describe( 'a key with a modifier', () => {
	it( 'leaves a key with Ctrl or Command, or Alt and an arrow, to the browser', async () => {
		for ( const held of [
			{ key: '+', ctrlKey: true },
			{ key: '-', metaKey: true },
			{ key: '[', metaKey: true },
			{ key: ']', ctrlKey: true },
			{ key: 'ArrowLeft', altKey: true },
			{ key: 'ArrowRight', metaKey: true },
		] ) {
			const pressed = new KeyboardEvent( 'keydown', {
				...held,
				cancelable: true,
			} );
			graphicActions.graphicKey( pressed );
			expect( [ held, pressed.defaultPrevented ] ).toEqual( [
				held,
				false,
			] );
		}
		await chunk();
		expect( editor.move ).not.toHaveBeenCalled();
	} );

	it( 'takes [ and ] typed with AltGr, and a key with Shift', async () => {
		for ( const held of [
			{ key: '[', ctrlKey: true, altKey: true },
			{ key: ']', altKey: true },
			{ key: '+', shiftKey: true },
			{ key: 'ArrowLeft', ctrlKey: true, altKey: true },
			{ key: 'ArrowUp' },
		] ) {
			const pressed = new KeyboardEvent( 'keydown', {
				...held,
				cancelable: true,
			} );
			graphicActions.graphicKey( pressed );
			expect( [ held, pressed.defaultPrevented ] ).toEqual( [
				held,
				true,
			] );
		}
		await vi.waitFor( () =>
			expect( editor.move ).toHaveBeenCalledTimes( 5 )
		);
	} );
} );

// The 1.9.0 audit's JS-2: the editor's chunk failing to load is tried again on the next press, and the upload and
// Remove graphic are sent as the plain forms, as without the script (as the 3D view's, D-481).
describe( 'a chunk that fails to load', () => {
	it( 'is loaded again on the next press, and the forms are sent as without the script', async () => {
		// The other tests' chunk, loaded before the modules are made again, so they keep the mocks they read.
		await chunk();
		vi.resetModules();
		let fails = 2;
		failing = true;
		vi.doMock( '../../assets/src/builder/graphic/index', () => {
			if ( fails > 0 ) {
				fails--;
				throw new Error( 'The chunk did not load.' );
			}
			return { move: vi.fn(), upload: vi.fn() };
		} );
		const fresh =
			await import( '../../assets/src/builder/graphic-actions' );
		const directive = await import( './support/interactivity' );
		fresh.graphicActions.graphicMove();
		await expect( fresh.chunk() ).rejects.toThrow();
		document.body.innerHTML = '<form></form>';
		const form = document.body.firstElementChild as HTMLFormElement;
		directive.setElement( form );
		const submit = vi
			.spyOn( form, 'submit' )
			.mockImplementation( () => undefined );
		const sent = new SubmitEvent( 'submit', { cancelable: true } );
		fresh.graphicActions.graphicUpload( sent );
		expect( sent.defaultPrevented ).toBe( true );
		await vi.waitFor( () => expect( submit ).toHaveBeenCalledTimes( 1 ) );
		const loaded = await fresh.chunk();
		expect( loaded.upload ).toBeDefined();
	} );

	// The 1.10.0 audit's ALL-H-3: a pointer moving or lifted while the chunk is on its way, which then fails to load,
	// is lost as a press is, and leaves no rejection unhandled.
	// ALL-H-8 (D-3346): a fault inside the chunk's own work, not its load, is reported, not left as a rejection no one
	// handles: a press or a drag the chunk fails on says why in the console's report.
	it( 'reports a fault in what the chunk was asked, a press or a drag, with no rejection unhandled', async () => {
		await chunk();
		const reported = vi.fn();
		vi.stubGlobal( 'reportError', reported );
		const unhandled: unknown[] = [];
		const heard = ( reason: unknown ): void => {
			unhandled.push( reason );
		};
		process.on( 'unhandledRejection', heard );
		vi.mocked( editor.upload ).mockRejectedValueOnce(
			new Error( 'The upload broke.' )
		);
		vi.mocked( editor.drag ).mockImplementationOnce( () => {
			throw new Error( 'The drag broke.' );
		} );
		element( '<form></form>' );
		graphicActions.graphicUpload(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		graphicActions.graphicDrag( {
			pointerId: 1,
			clientX: 0,
			clientY: 0,
		} as PointerEvent );
		await vi.waitFor( () => expect( reported ).toHaveBeenCalledTimes( 2 ) );
		await new Promise( ( done ) => setTimeout( done, 0 ) );
		process.off( 'unhandledRejection', heard );
		vi.unstubAllGlobals();
		expect( unhandled ).toEqual( [] );
	} );

	it( 'loses a drag and a drop on a chunk that fails to load, with no rejection unhandled', async () => {
		await chunk();
		vi.resetModules();
		failing = true;
		vi.doMock( '../../assets/src/builder/graphic/index', () => {
			throw new Error( 'The chunk did not load.' );
		} );
		const fresh =
			await import( '../../assets/src/builder/graphic-actions' );
		// The artwork's end while a chunk that fails is on its way: nothing to draw, and no throw (#376).
		const asked = fresh.chunk().catch( () => undefined );
		await expect( fresh.done( shop ) ).resolves.toBeUndefined();
		await asked;
		const unhandled: unknown[] = [];
		const heard = ( reason: unknown ): void => {
			unhandled.push( reason );
		};
		process.on( 'unhandledRejection', heard );
		try {
			const pointer = {
				pointerId: 1,
				clientX: 0,
				clientY: 0,
			} as PointerEvent;
			fresh.graphicActions.graphicGrab( pointer );
			fresh.graphicActions.graphicDrag( pointer );
			fresh.graphicActions.graphicDrop( pointer );
			await expect( fresh.chunk() ).rejects.toThrow();
			await new Promise( ( done ) => setTimeout( done, 0 ) );
		} finally {
			process.off( 'unhandledRejection', heard );
		}
		expect( unhandled ).toEqual( [] );
	} );

	it( 'sends Remove graphic as its plain form, and nothing where its element is no form', async () => {
		await chunk();
		vi.resetModules();
		failing = true;
		vi.doMock( '../../assets/src/builder/graphic/index', () => {
			throw new Error( 'The chunk did not load.' );
		} );
		const fresh =
			await import( '../../assets/src/builder/graphic-actions' );
		const directive = await import( './support/interactivity' );
		document.body.innerHTML =
			'<section class="cbuild-graphic"><form></form><div></div></section>';
		const form = document.body.querySelector( 'form' ) as HTMLFormElement;
		const submit = vi
			.spyOn( form, 'submit' )
			.mockImplementation( () => undefined );
		directive.setElement( form );
		const sent = new SubmitEvent( 'submit', { cancelable: true } );
		fresh.graphicActions.graphicRemove( sent );
		expect( sent.defaultPrevented ).toBe( true );
		await vi.waitFor( () => expect( submit ).toHaveBeenCalledTimes( 1 ) );
		directive.setElement(
			document.body.querySelector( 'div' ) as HTMLElement
		);
		fresh.graphicActions.graphicRemove(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await expect( fresh.chunk() ).rejects.toThrow();
		expect( submit ).toHaveBeenCalledTimes( 1 );
		// D-2749: a file chosen is sent as the plain form too.
		document.body.innerHTML = '<form><input type="file"></form>';
		const chosen = document.body.querySelector( 'form' ) as HTMLFormElement;
		const field = chosen.querySelector( 'input' ) as HTMLInputElement;
		Object.defineProperty( field, 'files', {
			configurable: true,
			get: () => [ new File( [ 'x' ], 'art.png' ) ],
		} );
		const sends = vi
			.spyOn( chosen, 'submit' )
			.mockImplementation( () => undefined );
		directive.setElement( field );
		fresh.graphicActions.graphicFiles( new Event( 'change' ) as never );
		await vi.waitFor( () => expect( sends ).toHaveBeenCalledTimes( 1 ) );
		// #390 (D-3826): a drop has no plain form to go in, so it is lost, as a press is, and so is an event heard on no
		// element, with no fault to report.
		const reported = vi.fn();
		vi.stubGlobal( 'reportError', reported );
		directive.setElement( chosen );
		fresh.graphicActions.graphicFiles( new Event( 'drop' ) as never );
		await expect( fresh.chunk() ).rejects.toThrow();
		directive.setElement( null );
		fresh.graphicActions.graphicFiles( new Event( 'change' ) as never );
		await expect( fresh.chunk() ).rejects.toThrow();
		await Promise.resolve();
		expect( sends ).toHaveBeenCalledTimes( 1 );
		expect( reported ).not.toHaveBeenCalled();
	} );
} );

// #295 (D-2736): the picked deck's link to its upload moves focus to the file field, under the list, which the browser
// brings into view clear of the bar; without a field it is left to the browser, which follows the link.
describe( 'the way to the upload', () => {
	// The lane audit (D-2743): the section is found from the link's own address, as the template writes it, and its
	// file field focused, not an ID the script keeps of its own.
	it( "focuses the file field in the section the link's address names and keeps the link from the address", () => {
		document.body.innerHTML =
			'<a href="#elsewhere">Upload your graphic</a><section id="elsewhere"><input type="text"><input type="file" name="art"></section>';
		setElement( document.body.querySelector< HTMLElement >( 'a' ) );
		const event = new MouseEvent( 'click', { cancelable: true } );
		graphicActions.graphicOpen( event );
		expect(
			document.body.ownerDocument.activeElement?.getAttribute( 'name' )
		).toBe( 'art' );
		expect( event.defaultPrevented ).toBe( true );
	} );

	it( 'leaves the link to the browser where its address names no file field', () => {
		for ( const html of [
			'<a href="#cbuild-graphic">Upload your graphic</a>',
			'<a href="#cbuild-graphic">Upload your graphic</a><section id="cbuild-graphic"></section>',
			'<a>Upload your graphic</a><input type="file">',
			'<a href="#">Upload your graphic</a><input type="file">',
		] ) {
			document.body.innerHTML = html;
			setElement( document.body.querySelector< HTMLElement >( 'a' ) );
			const event = new MouseEvent( 'click', { cancelable: true } );
			graphicActions.graphicOpen( event );
			expect( event.defaultPrevented ).toBe( false );
		}
		setElement( null );
		const event = new MouseEvent( 'click', { cancelable: true } );
		graphicActions.graphicOpen( event );
		expect( event.defaultPrevented ).toBe( false );
	} );
} );

describe( 'a file chosen, dropped or pasted', () => {
	/**
	 * An event of the given type carrying the given files, as a drop carries them in its data, and a paste in its
	 * clipboard's.
	 *
	 * @param type  The event's type.
	 * @param files Its files, or none for an event that holds no data.
	 */
	function carrying(
		type: string,
		files?: File[]
	): DragEvent & ClipboardEvent {
		const event = new Event( type, { cancelable: true } );
		if ( undefined !== files ) {
			Object.defineProperty(
				event,
				'paste' === type ? 'clipboardData' : 'dataTransfer',
				{ value: { files } }
			);
		}
		return event as DragEvent & ClipboardEvent;
	}

	const png = new File( [ 'x' ], 'art.png', { type: 'image/png' } );

	// D-2749: with the script the upload starts as the file is chosen, the field's own files handed to the chunk.
	it( "hands a chosen file's field and files to the chunk", async () => {
		document.body.innerHTML =
			'<form><input type="file" name="graphic"></form>';
		const field = document.body.querySelector(
			'input'
		) as HTMLInputElement;
		Object.defineProperty( field, 'files', {
			configurable: true,
			get: () => [ png ],
		} );
		setElement( field );
		const event = carrying( 'change' );
		graphicActions.graphicFiles( event );
		await vi.waitFor( () =>
			expect( editor.dropped ).toHaveBeenCalledWith(
				shop,
				event,
				[ png ],
				field
			)
		);
	} );

	// #390 (D-3826): a drag's and a paste's files are read as they happen, and the browser kept from opening the file.
	it( "reads a drop's and a paste's files at once, and keeps the browser from the drag", async () => {
		document.body.innerHTML = '<form></form>';
		const form = document.body.querySelector( 'form' ) as HTMLFormElement;
		setElement( form );
		for ( const type of [ 'dragenter', 'dragover', 'dragleave' ] ) {
			const event = carrying( type, [] );
			graphicActions.graphicFiles( event );
			expect( event.defaultPrevented ).toBe( true );
		}
		const drop = carrying( 'drop', [ png ] );
		graphicActions.graphicFiles( drop );
		expect( drop.defaultPrevented ).toBe( true );
		const paste = carrying( 'paste', [ png ] );
		graphicActions.graphicFiles( paste );
		expect( paste.defaultPrevented ).toBe( true );
		await vi.waitFor( () => {
			expect( editor.dropped ).toHaveBeenCalledWith(
				shop,
				drop,
				[ png ],
				form
			);
			expect( editor.dropped ).toHaveBeenCalledWith(
				shop,
				paste,
				[ png ],
				form
			);
		} );
	} );

	it( 'leaves a paste with no file to the browser, so text is pasted as ever', () => {
		setElement( null );
		for ( const paste of [
			carrying( 'paste', [] ),
			carrying( 'paste' ),
		] ) {
			graphicActions.graphicFiles( paste );
			expect( paste.defaultPrevented ).toBe( false );
		}
	} );
} );

// #376 (D-3825): Preview in 3D and Back to your artwork are the chunk's; the artwork's end is a function for the deck
// step's own actions; and the editor holds the stage in the deck step's artwork with no preview asked.
describe( 'the 3D view while the shopper edits', () => {
	it( "hands Preview in 3D and Back to your artwork to the chunk, and the artwork's end once it is in", async () => {
		graphicActions.graphicPreview();
		await vi.waitFor( () =>
			expect( editor.preview ).toHaveBeenCalledWith( shop )
		);
		graphicActions.graphicDone();
		await vi.waitFor( () =>
			expect( editor.back ).toHaveBeenCalledWith( shop )
		);
		await ended( shop );
		expect( editor.done ).toHaveBeenCalledWith( shop );
	} );

	it( 'holds the stage in the artwork with no preview asked', () => {
		const at = ( artwork: unknown, graphicPreview: boolean ) => {
			hold( {
				view: { step: { artwork } },
				graphicPreview,
			} as unknown as State );
			return graphicState.graphicStaged;
		};
		expect( at( true, false ) ).toBe( true );
		expect( at( true, true ) ).toBe( false );
		expect( at( false, false ) ).toBe( false );
		expect( at( undefined, false ) ).toBe( false );
		expect( at( 'true', false ) ).toBe( false );
	} );
} );
