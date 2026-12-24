/**
 * The builder's store (D-148), private and locked.
 * The deck step's artwork state on the stage (#375, D-3880, D-3881): the editor takes focus as the state
 * begins, and a move off the state waits for the artwork's end, the placement on its way sent and the preview off.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import {
	NEXT,
	START,
	actions,
	answer,
	fetched,
	form,
	route,
	settle,
	state,
	wrapped,
} from './support/store';
import * as editor from '../../assets/src/builder/graphic/index';
import { chunk } from '../../assets/src/builder/graphic-actions';
import { WAIT } from '../../assets/src/builder/navigate';
import { rooted } from '../../assets/src/builder/root';

vi.mock( '../../assets/src/builder/graphic/index', () => ( {
	done: vi.fn(),
} ) );

// Each test starts with the editor's end as the mock first gives it: a test that holds the end open ("sends Next only
// once the artwork has ended") would otherwise leave every later test's move waiting on it, in the shuffled order.
beforeEach( () => {
	vi.mocked( editor.done ).mockReset();
} );

/**
 * The deck step in its artwork state, or not.
 *
 * @param artwork Whether it is.
 */
const deck = ( artwork: boolean ) => ( {
	...START,
	step: { ...START.step, artwork },
} );

/** The page's document, read from the builder. */
const builderDocument = (): Document =>
	document.querySelector( '.cbuild' )!.ownerDocument;

/**
 * The step's form in a builder, with the editor the stage holds.
 */
function page(): ReturnType< typeof form > {
	const made = form();
	document.body.insertAdjacentHTML(
		'afterbegin',
		'<section class="cbuild-graphic" id="cbuild-graphic" tabindex="-1"><h3 role="none">Your own graphic</h3></section>'
	);
	// jsdom lays nothing out, and has no scrollIntoView: the editor's own, as a browser's, which the store calls (D-4058).
	document.querySelector< HTMLElement >( '#cbuild-graphic' )!.scrollIntoView =
		vi.fn();
	rooted( wrapped() );
	setElement( made.form );
	return made;
}

/**
 * Press the step's Next.
 *
 * @param next The button.
 */
function pressNext( next: HTMLButtonElement ): void {
	actions.submit(
		new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
	);
}

/**
 * A pick of the step's second card, its answer drawn and a frame after.
 *
 * @param radio The card's radio.
 */
async function picked( radio: HTMLInputElement ): Promise< void > {
	actions.pick( { target: radio } as unknown as Event );
	vi.advanceTimersByTime( WAIT );
	await settle();
	vi.advanceTimersToNextFrame();
	vi.advanceTimersToNextFrame();
}

describe( 'the artwork state on the stage', () => {
	it( 'puts focus on the editor once a pick begins the artwork state', async () => {
		state.view = deck( false );
		const { radio } = page();
		radio.focus();
		route.reply = () => answer( deck( true ) );
		await picked( radio );
		expect( builderDocument().activeElement?.id ).toBe( 'cbuild-graphic' );
	} );

	it( 'leaves focus where it is at a pick that stays in the artwork state or never enters it', async () => {
		for ( const [ before, after ] of [
			[ true, true ],
			[ false, false ],
			[ true, false ],
		] as const ) {
			state.view = deck( before );
			const { radio } = page();
			radio.focus();
			route.reply = () => answer( deck( after ) );
			await picked( radio );
			expect(
				builderDocument().activeElement,
				`from ${ String( before ) } to ${ String( after ) }`
			).toBe( radio );
		}
	} );

	it( 'puts focus on the editor where a step change lands in the artwork state', async () => {
		state.view = NEXT;
		const { next } = page();
		route.reply = () => answer( deck( true ) );
		pressNext( next );
		await settle();
		vi.advanceTimersToNextFrame();
		vi.advanceTimersToNextFrame();
		expect( builderDocument().activeElement?.id ).toBe( 'cbuild-graphic' );
	} );

	// From the cards, the picked deck's link to its upload goes to the step's artwork state (D-3880): a move on the
	// same step, which otherwise leaves focus on the control used.
	it( 'puts focus on the editor where the upload’s link from the cards begins the artwork state', async () => {
		state.view = deck( false );
		page();
		document
			.querySelector( '.cbuild' )!
			.insertAdjacentHTML(
				'beforeend',
				`<a class="cbuild-card__upload" href="${ window.location.origin }/?page_id=25&cbuild%5Bdeck%5D=12#cbuild-graphic">Upload your graphic</a>`
			);
		const link = document.querySelector< HTMLElement >(
			'.cbuild-card__upload'
		)!;
		link.focus();
		setElement( link );
		route.reply = () => answer( deck( true ) );
		actions.follow(
			new MouseEvent( 'click', { cancelable: true, button: 0 } )
		);
		await settle();
		vi.advanceTimersToNextFrame();
		vi.advanceTimersToNextFrame();
		expect( builderDocument().activeElement?.id ).toBe( 'cbuild-graphic' );
	} );

	// D-4058: focus alone left the scroll to the browser, and WebKit, finding the editor partly on the screen, did not
	// move it; the editor then grew above the cards, and the browser's scroll anchoring kept the card in place, the
	// editor pushed off the top (CI run 51006983417, webkit-phone). It is brought to the top, then focused unscrolled.
	it( 'brings the editor to the top of the screen as it takes focus, whichever way the artwork state begins', async () => {
		for ( const entrance of [ 'pick', 'step' ] as const ) {
			state.view = 'pick' === entrance ? deck( false ) : NEXT;
			const { radio, next } = page();
			const editorSection =
				document.querySelector< HTMLElement >( '#cbuild-graphic' )!;
			const scrolled = vi.mocked( editorSection.scrollIntoView );
			const focused = vi.spyOn( editorSection, 'focus' );
			route.reply = () => answer( deck( true ) );
			if ( 'pick' === entrance ) {
				radio.focus();
				await picked( radio );
			} else {
				pressNext( next );
				await settle();
				vi.advanceTimersToNextFrame();
				vi.advanceTimersToNextFrame();
			}
			expect( { entrance, calls: scrolled.mock.calls } ).toEqual( {
				entrance,
				calls: expect.arrayContaining( [ [ { block: 'start' } ] ] ),
			} );
			expect( { entrance, calls: focused.mock.calls } ).toEqual( {
				entrance,
				calls: expect.arrayContaining( [
					[ { preventScroll: true } ],
				] ),
			} );
			expect(
				scrolled.mock.invocationCallOrder[ 0 ],
				`${ entrance }: the scroll before the focus`
			).toBeLessThan( focused.mock.invocationCallOrder[ 0 ]! );
		}
	} );

	// A theme or another plugin that takes the editor off the page leaves the artwork state with nothing to bring up:
	// focus stays where it was, and nothing throws in the frame (D-4058).
	it( 'leaves focus where it is where the artwork state begins with no editor on the page', async () => {
		state.view = deck( false );
		const { radio } = page();
		document.querySelector( '#cbuild-graphic' )!.remove();
		radio.focus();
		route.reply = () => answer( deck( true ) );
		await picked( radio );
		expect( builderDocument().activeElement ).toBe( radio );
	} );

	// The M23 walkthrough's W6 (D-4034): Choose a different deck left focus on the page's body, the link gone with the
	// artwork state. The cards come back with the picked deck's card ticked, and focus goes to it, as the design says.
	it( 'puts focus on the picked deck’s card where Choose a different deck ends the artwork state', async () => {
		for ( const [ before, after, focused ] of [
			[ true, false, 'the picked card' ],
			[ false, false, 'the link' ],
		] as const ) {
			state.view = deck( before );
			const { radio } = page();
			for ( const control of document.querySelectorAll(
				'input[type=radio]'
			) ) {
				control.classList.add( 'cbuild-card__control' );
			}
			document
				.querySelector( '.cbuild' )!
				.insertAdjacentHTML(
					'beforeend',
					`<a class="cbuild-card__choose" href="${ window.location.origin }/?page_id=25&cbuild%5B_choose%5D=12">Choose a different deck</a>`
				);
			const link = document.querySelector< HTMLElement >(
				'.cbuild-card__choose'
			)!;
			link.focus();
			setElement( link );
			route.reply = () => answer( deck( after ) );
			actions.follow(
				new MouseEvent( 'click', { cancelable: true, button: 0 } )
			);
			await settle();
			await settle();
			vi.advanceTimersToNextFrame();
			vi.advanceTimersToNextFrame();
			expect( builderDocument().activeElement, `${ focused }` ).toBe(
				'the link' === focused ? link : radio
			);
		}
	} );

	it( 'sends Next only once the artwork has ended, the editor loaded', async () => {
		await chunk();
		let end = (): void => undefined;
		vi.mocked( editor.done ).mockImplementation(
			() =>
				new Promise< void >( ( resolve ) => {
					end = resolve;
				} )
		);
		state.view = deck( true );
		const { next } = page();
		pressNext( next );
		await settle();
		expect( editor.done ).toHaveBeenCalledWith( state );
		expect( fetched, 'nothing asked before the end' ).toHaveLength( 0 );
		end();
		await settle();
		expect( fetched ).toHaveLength( 1 );
		expect( fetched[ 0 ]!.searchParams.get( 'cbuild[step]' ) ).toBe(
			'trucks'
		);
	} );

	it( 'sends the move where the artwork’s end fails, as nothing more can be sent', async () => {
		await chunk();
		vi.mocked( editor.done ).mockRejectedValue( new Error( 'gone' ) );
		state.view = deck( true );
		const { next } = page();
		pressNext( next );
		await settle();
		await settle();
		expect( fetched ).toHaveLength( 1 );
	} );

	it( 'goes at once outside the artwork state, the editor loaded', async () => {
		await chunk();
		state.view = deck( false );
		const { next } = page();
		pressNext( next );
		expect( fetched, 'asked at once' ).toHaveLength( 1 );
		expect( editor.done ).not.toHaveBeenCalled();
	} );

	it( 'follows Choose a different deck, and the browser’s Back, once the artwork has ended', async () => {
		await chunk();
		vi.mocked( editor.done ).mockResolvedValue( undefined );
		state.view = deck( true );
		document.body.innerHTML = `<a href="${ window.location.origin }/?page_id=25&cbuild%5B_choose%5D=12">Choose a different deck</a>`;
		wrapped();
		setElement( document.querySelector( 'a' ) );
		const click = new MouseEvent( 'click', {
			cancelable: true,
			button: 0,
		} );
		actions.follow( click );
		expect( click.defaultPrevented, 'the store follows it' ).toBe( true );
		expect( fetched ).toHaveLength( 0 );
		await settle();
		expect( editor.done ).toHaveBeenCalledTimes( 1 );
		expect( fetched ).toHaveLength( 1 );
		expect( fetched[ 0 ]!.searchParams.get( 'cbuild[_choose]' ) ).toBe(
			'12'
		);
		state.view = deck( true );
		actions.back();
		expect( fetched ).toHaveLength( 1 );
		await settle();
		expect( editor.done ).toHaveBeenCalledTimes( 2 );
		expect( fetched ).toHaveLength( 2 );
	} );
} );
