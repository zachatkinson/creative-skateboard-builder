/**
 * The builder's store (D-148), private and locked.
 * Keeping the control in use where it was on the screen as an answer is drawn above it (D-185).
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import {
	START,
	NEXT,
	actions,
	answer,
	defined,
	route,
	settle,
	state,
} from './support/store';
import { WAIT } from '../../assets/src/builder/navigate';

// CI run 43520699158: the first deck's answer moved Next by 166 pixels, and WebKit dropped a press it came during
// (D-185).
describe( 'keeping the control in use where it was', () => {
	function builder(): {
		radio: HTMLInputElement;
		filter: HTMLButtonElement;
	} {
		document.body.innerHTML = `
			<div class="cbuild">
				<button type="button">8.0</button>
				<form class="cbuild-step" method="get" action="/">
					<input type="hidden" name="page_id" value="25">
					<input type="radio" name="cbuild[deck]" value="11">
					<input type="radio" name="cbuild[deck]" value="12" checked>
				</form>
			</div>`;
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		setElement( root );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		return {
			radio: root.querySelectorAll< HTMLInputElement >(
				'input[type=radio]'
			)[ 1 ]!,
			filter: root.querySelector( 'button' )!,
		};
	}

	function at( element: Element, tops: number[] ): void {
		let asked = 0;
		element.getBoundingClientRect = () =>
			( {
				top: tops[ Math.min( asked++, tops.length - 1 ) ],
			} ) as DOMRect;
	}

	async function pick( radio: HTMLInputElement ): Promise< void > {
		route.reply = () => answer( { ...START, status: 'A deck.' } );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
	}

	let scrolled: ReturnType< typeof vi.fn >;
	beforeEach( () => {
		scrolled = vi.fn();
		vi.stubGlobal( 'scrollBy', scrolled );
	} );

	it( 'scrolls the page by what the view moved the part picked, once it is drawn and before it is painted', async () => {
		const { radio } = builder();
		// Before the view, after it, and back where it was once scrolled.
		at( radio, [ 300, 134, 300 ] );
		await pick( radio );
		expect( state.view ).toMatchObject( { status: 'A deck.' } );
		expect( scrolled ).not.toHaveBeenCalled();
		vi.advanceTimersToNextFrame();
		expect( scrolled ).toHaveBeenCalledExactlyOnceWith( 0, -166 );
	} );

	it( 'keeps the control with focus in the builder where it was, ahead of the part picked', async () => {
		const { radio, filter } = builder();
		filter.focus();
		at( filter, [ 100, 160, 100 ] );
		at( radio, [ 300, 0 ] );
		await pick( radio );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).toHaveBeenCalledExactlyOnceWith( 0, 60 );
	} );

	// WebKit focuses no button a pointer presses: the control under the press is kept in place, ahead of what has focus,
	// and once the pointer comes up, or the browser takes the press over, focus decides again.
	it( 'keeps the control under a press where it was, ahead of the one with focus, until the press ends', async () => {
		for ( const end of [ 'pointerup', 'pointercancel' ] ) {
			const { radio, filter } = builder();
			radio.focus();
			at( radio, [ 300, 300 ] );
			at( filter, [ 610, 584, 610 ] );
			filter.dispatchEvent(
				new Event( 'pointerdown', { bubbles: true } )
			);
			await pick( radio );
			vi.advanceTimersToNextFrame();
			expect( scrolled ).toHaveBeenCalledExactlyOnceWith( 0, -26 );

			scrolled.mockClear();
			document.dispatchEvent( new Event( end ) );
			at( filter, [ 610, 584 ] );
			at( radio, [ 300, 300 ] );
			await pick( radio );
			vi.advanceTimersToNextFrame();
			expect( scrolled ).not.toHaveBeenCalled();
			scrolled.mockClear();
		}
	} );

	it( 'keeps no press on what is not a control, or once the builder is gone', async () => {
		const { radio } = builder();
		const step = document.querySelector( 'form' )!;
		at( radio, [ 300, 300 ] );
		at( step, [ 10, 50 ] );
		step.dispatchEvent( new Event( 'pointerdown', { bubbles: true } ) );
		await pick( radio );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).not.toHaveBeenCalled();

		// A press held when the builder was drawn again is on a control no longer in it.
		const { filter } = builder();
		filter.dispatchEvent( new Event( 'pointerdown', { bubbles: true } ) );
		const { radio: again } = builder();
		at( filter, [ 610, 584 ] );
		at( again, [ 300, 300 ] );
		await pick( again );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).not.toHaveBeenCalled();
	} );

	it( 'keeps a press on a button in an element the page can focus from focusing that element, and no other', () => {
		document.body.innerHTML = `
			<main tabindex="-1">
				<div class="cbuild">
					<figure id="cbuild-picture" tabindex="-1"><button type="button"><span>Show the top</span></button></figure>
					<button type="button" class="next">Next</button>
					<button type="submit" class="default" tabindex="-1"></button>
					<p tabindex="-1"><a href="#x">A link</a></p>
				</div>
			</main>`;
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		setElement( root );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		// Two earlier tests drew the builder on the body itself, and their listener stays there: the press stops at the
		// page's main, past this builder's own listener, as the page's other listeners are none of this test's.
		document
			.querySelector( 'main' )!
			.addEventListener( 'mousedown', ( event ) =>
				event.stopPropagation()
			);
		const prevented = ( element: Element ): boolean =>
			! element.dispatchEvent(
				new Event( 'mousedown', { bubbles: true, cancelable: true } )
			);
		expect(
			prevented( root.querySelector( 'figure span' )! ),
			'the turn'
		).toBe( true );
		expect(
			prevented( root.querySelector( 'figure' )! ),
			'the figure'
		).toBe( false );
		expect(
			prevented( root.querySelector( '.next' )! ),
			'a button whose focusable ancestor is outside the builder'
		).toBe( false );
		expect(
			prevented( root.querySelector( '.default' )! ),
			'a button the page can focus itself'
		).toBe( false );
		expect( prevented( root.querySelector( 'a' )! ), 'a link' ).toBe(
			false
		);
	} );

	it( 'scrolls by a pixel, and by nothing for less', async () => {
		const { radio } = builder();
		at( radio, [ 300, 299, 300 ] );
		await pick( radio );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).toHaveBeenCalledExactlyOnceWith( 0, -1 );

		scrolled.mockClear();
		at( radio, [ 300, 300.5 ] );
		await pick( radio );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).not.toHaveBeenCalled();
	} );

	it( 'scrolls again by what is left where the first scroll moved the control too, as the phone bar does (D-267)', async () => {
		const { radio, filter } = builder();
		filter.focus();
		// Next in the bar: stuck at the screen's foot after the view, then at the builder's end once scrolled.
		at( filter, [ 614, 785, 653, 614 ] );
		at( radio, [ 300, 0 ] );
		await pick( radio );
		vi.advanceTimersToNextFrame();
		expect( scrolled.mock.calls ).toEqual( [
			[ 0, 171 ],
			[ 0, 39 ],
		] );
	} );

	it( 'scrolls three times at most for a control that never comes back', async () => {
		const { radio } = builder();
		at( radio, [ 300, 400 ] );
		await pick( radio );
		vi.advanceTimersToNextFrame();
		expect( scrolled.mock.calls ).toEqual( [
			[ 0, 100 ],
			[ 0, 100 ],
			[ 0, 100 ],
		] );
	} );

	it( 'scrolls nothing for a control the view took off the page, or with nothing picked or focused', async () => {
		const { radio } = builder();
		at( radio, [ 300, 0 ] );
		await pick( radio );
		radio.remove();
		vi.advanceTimersToNextFrame();
		expect( scrolled ).not.toHaveBeenCalled();

		const again = builder().radio;
		again.checked = false;
		await pick( again );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).not.toHaveBeenCalled();
	} );

	it( 'keeps the part picked where it was when the builder itself has focus', async () => {
		const { radio } = builder();
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		root.tabIndex = -1;
		root.focus();
		at( radio, [ 300, 134, 300 ] );
		await pick( radio );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).toHaveBeenCalledExactlyOnceWith( 0, -166 );
	} );

	it( 'leaves focus where it was when the part picked, not a control with focus, sits in a folded width', async () => {
		document.body.innerHTML = `
			<div class="cbuild">
				<form class="cbuild-step" method="get" action="/">
					<details class="cbuild-width__pick">
						<summary class="cbuild-width__chosen">8.25″ Change</summary>
						<input type="radio" name="cbuild[deck]" value="12" checked>
					</details>
				</form>
			</div>`;
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const radio =
			document.querySelector< HTMLInputElement >( 'input[type=radio]' )!;
		at( radio, [ 300, 300 ] );
		await pick( radio );
		vi.advanceTimersToNextFrame();
		expect( document.body.ownerDocument.activeElement ).toBe(
			document.body
		);
	} );

	it( 'leaves a width fold with no line open after an answer', async () => {
		const { radio } = builder();
		document
			.querySelector( '.cbuild' )!
			.insertAdjacentHTML(
				'beforeend',
				'<details class="cbuild-width__pick" open><button type="submit">8.5″</button></details>'
			);
		await pick( radio );
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect(
			document.querySelector< HTMLDetailsElement >( 'details' )!.open
		).toBe( true );
	} );

	it( 'leaves a move to another step to its own focus and motion', async () => {
		const { radio } = builder();
		at( radio, [ 300, 0 ] );
		const sheet = document.querySelector( 'form' )!;
		setElement( sheet );
		route.reply = () => answer( NEXT );
		actions.submit( new SubmitEvent( 'submit', { cancelable: true } ) );
		await settle();
		vi.advanceTimersToNextFrame();
		expect( state.view ).toEqual( NEXT );
		expect( scrolled ).not.toHaveBeenCalled();
	} );
} );
