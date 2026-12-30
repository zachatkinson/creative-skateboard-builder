/**
 * The sizing chart "I don't know" opens (#420, D-4124): opened as a modal dialog where the view says it is open with
 * the width asked, closed where it no longer is, and, closed by Escape, focus given back to "I don't know" and the step
 * asked for with it closed, as its Close link asks.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { navigator } from './support/nav-mock';
import { setElement } from './support/interactivity';
import { browser } from '../../assets/src/builder/forms';
import { rooted } from '../../assets/src/builder/root';
import { hold, state } from '../../assets/src/builder/store-state';
import type { State } from '../../assets/src/builder/shape';
import {
	sizingActions,
	sizingCallbacks,
	sizingState,
} from '../../assets/src/builder/sizing';

const CLOSE = '/deck/?cbuild%5Bstep%5D=deck&cbuild%5B_on%5D=deck';

/** A dialog whose modal state the test holds, as jsdom shows no modal. */
interface Held extends HTMLDialogElement {
	calls: string[];
	isModal: boolean;
}

function dialog( open: boolean, isModal = false ): Held {
	const element = document.createElement( 'dialog' ) as Held;
	element.open = open;
	element.isModal = isModal;
	element.calls = [];
	Object.defineProperty( element, 'matches', {
		value: ( selector: string ): boolean =>
			':modal' === selector
				? element.isModal
				: HTMLElement.prototype.matches.call( element, selector ),
	} );
	element.close = () => {
		element.calls.push( 'close' );
		element.open = false;
		element.isModal = false;
	};
	element.showModal = () => {
		element.calls.push( 'showModal' );
		element.open = true;
		element.isModal = true;
	};
	return element;
}

function view(
	asking: boolean,
	open: boolean,
	close = CLOSE,
	said = ''
): { guide: { open: boolean; close: { url: string } } } {
	// The help's answer, as the server sends it: its words empty until a size is asked.
	const guide = {
		open,
		close: { text: 'Close', url: close },
		help: { said: { text: said } },
	};
	hold( {
		view: { step: { shelf: { width: { asking, guide } } } },
	} as unknown as State );
	return { guide };
}

let page: HTMLElement;

beforeEach( () => {
	page = document.createElement( 'div' );
	page.innerHTML =
		'<details><summary class="cbuild-width__chosen">8″ Change</summary></details><span class="cbuild-width__ask"><a href="/?cbuild%5B_fit%5D=open">I don’t know</a></span><a class="elsewhere" href="/">Elsewhere</a>';
	document.body.append( page );
	rooted( page );
	navigator.go.mockClear();
} );

afterEach( () => {
	// Whatever a test left modal, closed, so the next starts with none.
	const left = dialog( false );
	setElement( left );
	view( false, false );
	sizingActions.sizingClosed();
	page.remove();
	rooted( null );
	setElement( null );
} );

/** Open the chart as the callback does, from the server's open, non-modal chart. */
function opened(): Held {
	const element = dialog( true );
	setElement( element );
	sizingCallbacks.sizing();
	return element;
}

describe( 'the sizing chart', () => {
	it( 'opens the server’s open chart as a modal where the view says it is open with the width asked', () => {
		view( true, true );
		const element = opened();
		expect( element.calls ).toEqual( [ 'close', 'showModal' ] );
		expect( element.isModal ).toBe( true );
	} );

	it( 'leaves a chart already modal as it is', () => {
		view( true, true );
		const element = dialog( true, true );
		setElement( element );
		sizingCallbacks.sizing();
		expect( element.calls ).toEqual( [] );
	} );

	it.each( [
		[ 'the guide shut', true, false ],
		[ 'the width not asked', false, true ],
		[ 'neither', false, false ],
	] )(
		'closes it where the view says otherwise: %s',
		( _case, asking, open ) => {
			view( asking, open );
			const element = dialog( true, true );
			setElement( element );
			sizingCallbacks.sizing();
			expect( element.calls ).toEqual( [ 'close' ] );
		}
	);

	it( 'reads nothing where the element is no dialog, or the view has no shelf', () => {
		view( true, true );
		const div = document.createElement( 'div' );
		Object.defineProperty( div, 'matches', {
			value: () => {
				throw new Error( 'read' );
			},
		} );
		setElement( div );
		expect( () => sizingCallbacks.sizing() ).not.toThrow();
		hold( { view: { step: {} } } as unknown as State );
		const element = dialog( true );
		setElement( element );
		sizingCallbacks.sizing();
		expect( element.calls ).toEqual( [ 'close' ] );
	} );

	it.each( [
		[ 'open with the width asked', true, true, 'Said.' ],
		[ 'the guide shut', true, false, '' ],
		[ 'the width not asked', false, true, '' ],
	] )(
		'says the builder’s status in its own region only while it is a modal: %s',
		( _case, asking, open, said ) => {
			view( asking, open );
			state.status = 'Said.';
			expect( sizingState.sizingStatus ).toBe( said );
		}
	);

	it( 'says nothing in its own region where the view has no shelf', () => {
		hold( { view: { step: {} }, status: 'Said.' } as unknown as State );
		expect( sizingState.sizingStatus ).toBe( '' );
	} );

	it( 'closed by Escape on an entry it was drawn open on, gives focus back to I don’t know and asks for the step with it closed in that entry’s place', () => {
		const { guide } = view( true, true );
		const element = opened();
		element.close();
		sizingActions.sizingClosed();
		expect( page.ownerDocument.activeElement ).toBe(
			page.querySelector( '.cbuild-width__ask a' )
		);
		expect( guide.open, 'closed at once' ).toBe( false );
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		const asked = navigator.go.mock.calls[ 0 ]![ 0 ] as {
			fields: [ string, string ][];
			history: string;
			fallback: () => void;
		};
		expect( asked.fields ).toEqual( [
			[ 'cbuild[step]', 'deck' ],
			[ 'cbuild[_on]', 'deck' ],
		] );
		// Replaced, so Back from it leaves the step, as after any view (#425, D-4230).
		expect( asked.history ).toBe( 'replace' );
		const assign = vi
			.spyOn( browser, 'assign' )
			.mockImplementation( () => undefined );
		asked.fallback();
		expect( assign ).toHaveBeenCalledWith(
			new URL( CLOSE, window.location.href ).href
		);
		assign.mockRestore();
	} );

	it( 'asks once: a second close says nothing, even with the chart still open in the view', () => {
		const { guide } = view( true, true );
		const element = opened();
		element.close();
		sizingActions.sizingClosed();
		guide.open = true;
		( page.querySelector( '.elsewhere' ) as HTMLElement ).focus();
		sizingActions.sizingClosed();
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
		expect( page.ownerDocument.activeElement ).toBe(
			page.querySelector( '.elsewhere' )
		);
	} );

	it( 'closes with no builder found, and a view with no shelf or no width, asking for nothing', () => {
		for ( const step of [ {}, { shelf: {} } ] ) {
			view( true, true );
			const element = opened();
			rooted( null );
			hold( { view: { step } } as unknown as State );
			element.close();
			expect( () => sizingActions.sizingClosed() ).not.toThrow();
			rooted( page );
		}
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	it( 'takes a close before any chart was opened here for none', async () => {
		vi.resetModules();
		const fresh = await import( '../../assets/src/builder/sizing' );
		const held = await import( '../../assets/src/builder/store-state' );
		const rootOf = await import( '../../assets/src/builder/root' );
		rootOf.rooted( page );
		held.hold( {
			view: {
				step: {
					shelf: {
						width: {
							asking: true,
							guide: {
								open: true,
								close: { url: CLOSE },
								help: { said: { text: '' } },
							},
						},
					},
				},
			},
		} as unknown as State );
		setElement( dialog( false ) );
		( page.querySelector( '.elsewhere' ) as HTMLElement ).focus();
		fresh.sizingActions.sizingClosed();
		expect( navigator.go ).not.toHaveBeenCalled();
		expect( page.ownerDocument.activeElement ).toBe(
			page.querySelector( '.elsewhere' )
		);
	} );

	it( 'takes the close of the server’s open chart, before it is a modal, for none', () => {
		view( true, true );
		const element = dialog( true );
		setElement( element );
		sizingActions.sizingClosed();
		expect( navigator.go ).not.toHaveBeenCalled();
		( page.querySelector( '.elsewhere' ) as HTMLElement ).focus();
		const shown = opened();
		// The close showModal() came after fires once it is open again as a modal.
		sizingActions.sizingClosed();
		expect( navigator.go ).not.toHaveBeenCalled();
		expect( page.ownerDocument.activeElement ).toBe(
			page.querySelector( '.elsewhere' )
		);
		expect( shown.open ).toBe( true );
	} );

	it( 'closed as the view says, asks for nothing more, focus still given back', () => {
		const { guide } = view( true, true );
		const element = opened();
		guide.open = false;
		element.close();
		sizingActions.sizingClosed();
		expect( navigator.go ).not.toHaveBeenCalled();
		expect( page.ownerDocument.activeElement ).toBe(
			page.querySelector( '.cbuild-width__ask a' )
		);
	} );

	it( 'asks for nothing where the chart has no Close address', () => {
		const { guide } = view( true, true, '' );
		const element = opened();
		element.close();
		sizingActions.sizingClosed();
		expect( navigator.go ).not.toHaveBeenCalled();
		expect( guide.open ).toBe( true );
	} );

	it( 'gives focus to nothing where the step has no I don’t know', () => {
		view( true, true );
		page.querySelector( '.cbuild-width__ask' )!.remove();
		( page.querySelector( '.elsewhere' ) as HTMLElement ).focus();
		const element = opened();
		element.close();
		sizingActions.sizingClosed();
		expect( page.ownerDocument.activeElement ).toBe(
			page.querySelector( '.elsewhere' )
		);
		expect( navigator.go ).toHaveBeenCalledTimes( 1 );
	} );

	// RR-J-3 (D-4223): a width chosen from the chart's answer folds "I don't know" away, and the dialog's close handed
	// focus back to it there, so the page's.
	it( 'closed by a width chosen, gives focus to the width chosen, not I don’t know', () => {
		const { guide } = view( true, true );
		const element = opened();
		view( false, false );
		guide.open = false;
		element.close();
		sizingActions.sizingClosed();
		expect( page.ownerDocument.activeElement ).toBe(
			page.querySelector( '.cbuild-width__chosen' )
		);
		expect( navigator.go ).not.toHaveBeenCalled();
	} );

	// #426 (D-4232): on a phone the answer landed below the chart's fold, and nothing in view changed.
	it( 'brings the answer into view inside the chart once it is in, on the frame after, and nothing before', () => {
		const frames: FrameRequestCallback[] = [];
		vi.stubGlobal(
			'requestAnimationFrame',
			( frame: FrameRequestCallback ) => frames.push( frame )
		);
		view( true, true );
		const element = opened();
		const said = document.createElement( 'div' );
		said.className = 'cbuild-width__said';
		const scrolled = vi.fn();
		said.scrollIntoView = scrolled;
		element.append( said );
		expect( frames, 'no answer yet' ).toHaveLength( 0 );
		view( true, true, CLOSE, 'Try 8″.' );
		sizingCallbacks.sizing();
		expect( scrolled, 'drawn first' ).not.toHaveBeenCalled();
		frames.forEach( ( frame ) => frame( 0 ) );
		expect( scrolled ).toHaveBeenCalledExactlyOnceWith( {
			block: 'nearest',
		} );
		vi.unstubAllGlobals();
	} );

	it( 'brings nothing into view where the chart has no answer drawn', () => {
		vi.stubGlobal(
			'requestAnimationFrame',
			( frame: FrameRequestCallback ) => frame( 0 )
		);
		view( true, true, CLOSE, 'Try 8″.' );
		expect( () => opened() ).not.toThrow();
		vi.unstubAllGlobals();
	} );
} );
