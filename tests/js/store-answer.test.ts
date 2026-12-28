/**
 * The builder's store (D-148), private and locked.
 * What the page does once an answer is drawn: where focus goes, what the title and the live region say, the
 * builder's marks, Show more, and the route's limits in the page's words.
 */
import { describe, expect, it, vi } from 'vitest';
import { setConfig, setElement } from './support/interactivity';
import {
	ENDPOINT,
	START,
	NEXT,
	TITLE,
	actions,
	answer,
	defined,
	fetched,
	form,
	route,
	settle,
	state,
	wrapped,
	limited,
} from './support/store';
import { NAME } from '../../assets/src/builder/name';
import { reset } from '../../assets/src/builder/reset';
import { WAIT } from '../../assets/src/builder/navigate';
import { reserve, roomGone } from '../../assets/src/builder/held-room';
import { rooted } from '../../assets/src/builder/root';
import { browser } from '../../assets/src/builder/forms';

describe( 'the store', () => {
	/**
	 * The builder's markup, its init callback run on it.
	 */
	function builder(): HTMLElement {
		document.body.innerHTML = `
			<div class="cbuild">
				<div class="cbuild-errors" tabindex="-1"></div>
				<h2 class="cbuild__heading" tabindex="-1">Step</h2>
				<h3 class="cbuild-changes__heading" tabindex="-1">Changes</h3>
				<a href="/?cbuild%5Bstep%5D=trucks">Next</a>
			</div>`;
		const div = document.querySelector< HTMLElement >( '.cbuild' )!;
		setElement( div );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		setElement( document.querySelector( 'a' ) );
		return div;
	}

	/**
	 * A route that never answers, so each move is given up past the store's limit, and the page's words for it.
	 *
	 * @param late The page's words for a late answer.
	 */
	function hanging( late: string ): void {
		setConfig( NAME, { endpoint: ENDPOINT, late } );
		vi.stubGlobal(
			'fetch',
			( _input: string, init?: RequestInit ) =>
				new Promise< Response >( ( _done, fail ) =>
					init?.signal?.addEventListener( 'abort', () =>
						fail( new DOMException( 'Aborted', 'AbortError' ) )
					)
				)
		);
	}

	async function move(): Promise< void > {
		actions.follow(
			new MouseEvent( 'click', { cancelable: true, button: 0 } )
		);
		await settle();
	}

	// D-2782: a press keeps the estimate at the height last drawn, read in a frame once the builder starts and once each
	// answer is drawn, so the press itself lays nothing out.
	it( 'reads the estimate’s height once the builder starts and once an answer is drawn, for a press to keep', async () => {
		document.body.innerHTML = `
			<div class="cbuild">
				<p class="cbuild-bar__estimate"></p>
				<a href="/?cbuild%5Bstep%5D=trucks">Next</a>
			</div>`;
		const div = document.querySelector< HTMLElement >( '.cbuild' )!;
		const estimate = div.querySelector< HTMLElement >(
			'.cbuild-bar__estimate'
		)!;
		let height = 20;
		estimate.getBoundingClientRect = () => ( { height } ) as DOMRect;
		setElement( div );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		setElement( document.querySelector( 'a' ) );
		const shown = (): Parameters< typeof reserve >[ 0 ] =>
			state.view as unknown as Parameters< typeof reserve >[ 0 ];
		vi.advanceTimersToNextFrame();
		height = 40;
		reserve( shown(), '0' );
		expect( estimate.style.minBlockSize, 'as the builder started' ).toBe(
			'20px'
		);
		roomGone( shown() );
		await move();
		vi.advanceTimersToNextFrame();
		height = 60;
		reserve( shown(), '0' );
		expect( estimate.style.minBlockSize, 'as the answer drew it' ).toBe(
			'40px'
		);
		roomGone( shown() );
		// A test's reset forgets it, as a new page has read none.
		reset();
		rooted( div );
		reserve( shown(), '0' );
		expect( estimate.style.minBlockSize, 'after a reset' ).toBe( '' );
	} );

	it( "puts focus on the new step's heading once the page shows it, and says the step in the title", async () => {
		const div = builder();
		await move();
		expect( document.title ).toBe(
			'Step 2 of 7: Trucks - Build a complete - Shop'
		);
		expect(
			state.status,
			'the heading is read; the region says nothing'
		).toBe( '' );
		expect( div.ownerDocument.activeElement ).not.toBe(
			div.querySelector( '.cbuild__heading' )
		);
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement ).toBe(
			div.querySelector( '.cbuild__heading' )
		);
	} );

	it( 'puts focus on the error summary when one is shown', async () => {
		const div = builder();
		route.reply = () =>
			answer( {
				...NEXT,
				title: 'Error: Step 1 of 7: Deck',
				errors: { shown: true },
			} );
		await move();
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement ).toBe(
			div.querySelector( '.cbuild-errors' )
		);
		expect( document.title ).toBe(
			'Error: Step 1 of 7: Deck - Build a complete - Shop'
		);
	} );

	it( "puts focus on the change panel's heading, and says how many parts changed", async () => {
		const div = builder();
		route.reply = () =>
			answer( {
				...NEXT,
				isChanges: true,
				status: '2 parts no longer fit.',
			} );
		await move();
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement ).toBe(
			div.querySelector( '.cbuild-changes__heading' )
		);
		expect( state.status ).toBe( '2 parts no longer fit.' );
	} );

	// ALL-H-6 (D-3344): the swap pressed is found again by its ID, whatever the ID holds: a quote in it made the
	// selector throw inside the frame, and focus was lost after the Undo.
	it( 'puts focus back on the swap pressed after its Undo, whatever its ID holds', async () => {
		const div = builder();
		div.insertAdjacentHTML(
			'beforeend',
			`<div class="cbuild-swapped" tabindex="-1">Swapped: trucks.
				<a class="cbuild-swapped__undo" href="/?cbuild%5Bstep%5D=deck&_undo=1">Undo swap</a></div>
			<a id='cbuild-swap-"7\\' class="cbuild-swap" href="/?cbuild%5Bstep%5D=deck&swap=7">Swap</a>`
		);
		const swap = div.querySelector< HTMLElement >( '.cbuild-swap' )!;
		swap.tabIndex = 0;
		route.reply = () => answer( { ...START, swapped: { shown: true } } );
		setElement( swap );
		await move();
		vi.advanceTimersToNextFrame();
		route.reply = () => answer( { ...START, swapped: { shown: false } } );
		setElement( div.querySelector( '.cbuild-swapped__undo' ) );
		await move();
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( div.ownerDocument.activeElement, 'the swap pressed' ).toBe(
			swap
		);
	} );

	// #135, D-397: a smart swap stays on the step and may take away the control pressed, so focus goes to its notice, and
	// after the notice's Undo back to the swap that made it; the region says the build and total. #176.
	it( "puts focus on a swap's notice, and after its Undo back on the swap pressed", async () => {
		const div = builder();
		div.insertAdjacentHTML(
			'beforeend',
			`<div class="cbuild-swapped" tabindex="-1">Swapped: trucks.
				<a class="cbuild-swapped__undo" href="/?cbuild%5Bstep%5D=deck&_undo=1">Undo swap</a></div>
			<a id="cbuild-swap-7" class="cbuild-swap" href="/?cbuild%5Bstep%5D=deck&swap=7">Swap</a>
			<a class="cbuild-plain" href="/?cbuild%5Bstep%5D=deck&w=1">Width</a>`
		);
		const notice = div.querySelector< HTMLElement >( '.cbuild-swapped' )!;
		const swap = div.querySelector< HTMLElement >( '#cbuild-swap-7' )!;
		swap.tabIndex = 0;
		const swappedView = {
			...START,
			status: 'Swapped: trucks. Total: $97.00.',
			swapped: { shown: true },
		};
		route.reply = () => answer( swappedView );
		setElement( swap );
		await move();
		expect( state.status ).toBe( 'Swapped: trucks. Total: $97.00.' );
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement, 'the notice' ).toBe( notice );

		// Undo: the notice is gone, and focus goes back to the swap that made it.
		route.reply = () =>
			answer( {
				...START,
				status: 'Undone.',
				swapped: { shown: false },
			} );
		setElement( div.querySelector( '.cbuild-swapped__undo' ) );
		await move();
		expect( state.status ).toBe( 'Undone.' );
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement, 'the swap pressed' ).toBe(
			swap
		);

		// A swap pressed whose answer shows no notice: focus goes to the step's heading, not back to the swap.
		route.reply = () => answer( { ...START, swapped: { shown: false } } );
		div.ownerDocument.body.focus();
		setElement( swap );
		await move();
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement, 'the heading' ).toBe(
			div.querySelector( '.cbuild__heading' )
		);

		// A plain link that stays on the step is no swap: focus is left where it was.
		swap.focus();
		route.reply = () => answer( { ...START, swapped: { shown: true } } );
		setElement( div.querySelector( '.cbuild-plain' ) );
		await move();
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement, 'left alone' ).toBe( swap );
	} );

	it( "takes a pick that opens the change panel as a step: a new entry, the panel's heading focused, the title", async () => {
		const { radio } = form();
		document.body.insertAdjacentHTML(
			'afterbegin',
			'<h2 class="cbuild-changes__heading" tabindex="-1">Changes</h2>'
		);
		setElement( wrapped() );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const pushed = vi.spyOn( window.history, 'pushState' );
		const replaced = vi.spyOn( window.history, 'replaceState' );
		const panel = {
			...START,
			url: window.location.origin + '/?changes',
			title: 'Step 1 of 7: Deck',
			isChanges: true,
			status: '1 part no longer fits.',
		};
		route.reply = () => answer( panel );
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		vi.advanceTimersToNextFrame();
		expect( pushed ).toHaveBeenCalledWith( null, '', panel.url );
		expect( replaced ).not.toHaveBeenCalled();
		expect( radio.ownerDocument.activeElement ).toBe(
			document.querySelector( '.cbuild-changes__heading' )
		);
		expect( document.title ).toBe( 'Step 1 of 7: Deck' + TITLE.after );
		expect( state.status ).toBe( '1 part no longer fits.' );

		// A pick on a panel already shown, were there one, stays a pick.
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( replaced ).toHaveBeenCalledWith( null, '', panel.url );
	} );

	// "Never on load": a card settles at a pick alone, not when a page or a step is drawn with one picked (M11 audit,
	// finding 8). The stylesheet plays the settle only under this mark.
	it( 'marks the builder at a pick, so its card settles, until a new step is shown', async () => {
		const { radio } = form();
		const div = wrapped();
		setElement( div );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		expect( div.hasAttribute( 'data-picked' ), 'nothing picked yet' ).toBe(
			false
		);
		route.reply = () =>
			answer( { ...START, status: 'A deck. Total: $70.00.' } );
		actions.pick( { target: radio } as unknown as Event );
		// A mark with no value, as `data-ready` is.
		expect( div.getAttribute( 'data-picked' ) ).toBe( '' );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.status ).toBe( 'A deck. Total: $70.00.' );
		expect(
			div.hasAttribute( 'data-picked' ),
			'the pick’s own answer keeps it'
		).toBe( true );
		route.reply = () => answer( NEXT );
		actions.back();
		await settle();
		expect( state.view ).toEqual( NEXT );
		expect( div.hasAttribute( 'data-picked' ), 'a new step' ).toBe( false );
	} );

	// The settled card is no animated element once it has settled: Chromium restyles an element whose CSS animation
	// still matches each time the cards are restyled, at each press's focus and pick, though it has ended (#268, D-2472).
	it( 'lets the mark go once the picked card has settled, or its settle is cancelled, and not for any other animation', () => {
		const { radio } = form();
		const div = wrapped();
		setElement( div );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const ended = ( type: string, animationName: string ): void => {
			radio.dispatchEvent(
				Object.assign( new Event( type, { bubbles: true } ), {
					animationName,
				} )
			);
		};
		actions.pick( { target: radio } as unknown as Event );
		ended( 'animationend', 'cbuild-arrive' );
		expect(
			div.hasAttribute( 'data-picked' ),
			'another animation keeps it'
		).toBe( true );
		ended( 'animationend', 'cbuild-settle' );
		expect( div.hasAttribute( 'data-picked' ), 'settled' ).toBe( false );
		actions.pick( { target: radio } as unknown as Event );
		expect( div.hasAttribute( 'data-picked' ), 'the next pick' ).toBe(
			true
		);
		ended( 'animationcancel', 'cbuild-settle' );
		expect( div.hasAttribute( 'data-picked' ), 'cancelled' ).toBe( false );
	} );

	it( 'says the build and its total after a pick, and leaves focus and the title alone', async () => {
		const { radio } = form();
		document.body.insertAdjacentHTML(
			'afterbegin',
			'<h2 class="cbuild__heading" tabindex="-1">Step</h2>'
		);
		setElement( wrapped() );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		radio.focus();
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( 'A deck with trucks. Total: $97.00.' );
		expect( document.title ).toBe( 'Build a complete - Shop' );
		expect( radio.ownerDocument.activeElement ).toBe( radio );
	} );

	it( 'keeps focus on the control used and says the total after a move that stays on the step (assembly, a filter)', async () => {
		const div = builder();
		const used = div.querySelector( 'a' )!;
		used.focus();
		route.reply = () =>
			answer( {
				...START,
				url: window.location.origin + '/?assembly',
				status: 'A deck, assembled. Total: $85.00.',
			} );
		await move();
		vi.advanceTimersToNextFrame();
		expect(
			div.ownerDocument.activeElement,
			'the shopper keeps their place'
		).toBe( used );
		expect( state.status ).toBe( 'A deck, assembled. Total: $85.00.' );
	} );

	// The spec reviewer's M10 minor M1: once chosen, the width is the step's first line with Change. A width pressed
	// in the open fold folds it again, and focus goes to the line that now says it; with no width chosen yet the line
	// is hidden and the widths stay open.
	it( 'folds the widths behind their line after an answer, and gives that line the focus a width button had', async () => {
		const div = builder();
		div.insertAdjacentHTML(
			'beforeend',
			`<details class="cbuild-width__pick" open><summary class="cbuild-width__chosen">8.25″ Change</summary><button type="submit">8.5″</button></details>
			<details class="cbuild-width__pick" open><summary class="cbuild-width__chosen" hidden>Asking</summary></details>`
		);
		const [ chosen, asking ] =
			div.querySelectorAll< HTMLDetailsElement >( 'details' );
		const width = chosen!.querySelector( 'button' )!;
		width.focus();
		route.reply = () =>
			answer( {
				...START,
				url: window.location.origin + '/?width',
				status: 'Showing 8.5″ decks.',
			} );
		await move();
		vi.advanceTimersToNextFrame();
		expect( chosen!.open, 'the widths fold behind their line' ).toBe(
			false
		);
		expect( asking!.open, 'no width chosen: they stay open' ).toBe( true );
		expect(
			div.ownerDocument.activeElement,
			'the shopper keeps their place, on the line that says the width'
		).toBe( chosen!.querySelector( 'summary' ) );

		// A browser drops focus to the page as the fold hides the button, before the frame: the line takes it all the
		// same (#176).
		chosen!.open = true;
		width.focus();
		await move();
		width.blur();
		expect( div.ownerDocument.activeElement ).toBe(
			div.ownerDocument.body
		);
		vi.advanceTimersToNextFrame();
		expect(
			div.ownerDocument.activeElement,
			'from the page, too, to the line that says the width'
		).toBe( chosen!.querySelector( 'summary' ) );

		// Focus the view has put elsewhere before the frame stays there (F35, D-516).
		chosen!.open = true;
		width.focus();
		await move();
		const heading = div.querySelector< HTMLElement >( '.cbuild__heading' )!;
		heading.focus();
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement, 'left where it was put' ).toBe(
			heading
		);
	} );

	it( 'puts focus on the first new card after Show more, and says how many were added', async () => {
		const div = builder();
		div.insertAdjacentHTML(
			'beforeend',
			'<ul class="cbuild-cards"><li><input type="radio" name="cbuild[deck]" value="1"></li><li><input type="radio" name="cbuild[deck]" value="2"></li></ul>'
		);
		state.view = { ...START, step: { slot: 'deck', options: [ {}, {} ] } };
		route.reply = () =>
			answer( {
				...START,
				url: window.location.origin + '/?more',
				step: {
					slot: 'deck',
					options: [ {}, {}, {}, {} ],
					more: { added: '2 more shown, 4 of 4.' },
				},
				status: 'A deck. Total: $70.00.',
			} );
		await move();
		// The page draws the new cards before the next frame.
		div.querySelector( '.cbuild-cards' )!.insertAdjacentHTML(
			'beforeend',
			'<li><input type="radio" name="cbuild[deck]" value="3"></li><li><input type="radio" name="cbuild[deck]" value="4"></li>'
		);
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement ).toBe(
			div.querySelector( 'input[value="3"]' )
		);
		// Spec (configurator): "Show 30 more" says how many were added. The card is read with it; the total has not
		// changed, so it is not said.
		expect( state.status ).toBe( '2 more shown, 4 of 4.' );
	} );

	/**
	 * The step's cards, as the page draws them.
	 *
	 * @param div   The builder.
	 * @param count How many.
	 */
	function cards( div: HTMLElement, count: number ): void {
		const items = Array.from(
			{ length: count },
			( _, at ) =>
				`<li><input type="radio" name="cbuild[deck]" value="${ at + 1 }"></li>`
		).join( '' );
		div.insertAdjacentHTML(
			'beforeend',
			`<ul class="cbuild-cards">${ items }</ul>`
		);
	}

	// A search, a width or a chip that lists other cards, or as many, is no Show more: focus stays on the control used,
	// and the region says the total (spec: Keyboard and screen readers).
	it.each( [
		[ 'lists cards where there were none', undefined, [ {}, {} ] ],
		[
			'lists the same cards',
			[ { id: 1 }, { id: 2 } ],
			[ { id: 1 }, { id: 2 } ],
		],
		[
			'lists more cards, but others',
			[ { id: 1 }, { id: 2 } ],
			[ { id: 1 }, { id: 3 }, { id: 4 } ],
		],
	] )(
		'keeps focus on the control used, and says the total, when a search %s',
		async ( _name, was, now ) => {
			const div = builder();
			cards( div, now.length );
			const used = div.querySelector( 'a' )!;
			used.focus();
			state.view = { ...START, step: { slot: 'deck', options: was } };
			route.reply = () =>
				answer( {
					...START,
					url: window.location.origin + '/?found',
					step: { slot: 'deck', options: now, more: { added: '' } },
					status: 'A deck. Total: $70.00.',
				} );
			await move();
			vi.advanceTimersToNextFrame();
			expect( div.ownerDocument.activeElement ).toBe( used );
			expect( state.status ).toBe( 'A deck. Total: $70.00.' );
		}
	);

	// D-4000, amended by #420 (D-4124): "I don't know" stays in view beside the widths as the answer opens the sizing
	// chart, which is a modal dialog that takes focus itself as it opens and gives it back to "I don't know" as it
	// closes, so the answer leaves focus where the press put it, as for any link on the step.
	it.each( [
		[ 'its link, pressed', true, true ],
		[ 'its link, not the control used', true, false ],
		[ 'no link', false, false ],
	] )(
		'leaves focus on the control used when its link opens the sizing chart: %s',
		async ( _case, linked, pressed ) => {
			const div = builder();
			div.insertAdjacentHTML(
				'beforeend',
				( linked
					? '<span class="cbuild-width__ask"><a href="/?cbuild%5B_fit%5D=open">I don’t know</a></span>'
					: '' ) +
					'<div class="cbuild-width__sizing"><dialog class="cbuild-width__guide" open><a class="cbuild-width__close" href="/">Close</a></dialog></div>'
			);
			const next =
				div.querySelector< HTMLElement >( 'a[href*="trucks"]' )!;
			const ask = div.querySelector< HTMLElement >(
				'.cbuild-width__ask a'
			);
			const used = pressed ? ask! : next;
			setElement( ask ?? next );
			used.focus();
			state.view = { ...START, step: { slot: 'deck', options: [] } };
			route.reply = () =>
				answer( {
					...START,
					url: window.location.origin + '/?open',
					step: { slot: 'deck', options: [], more: { added: '' } },
					status: 'A deck. Total: $70.00.',
				} );
			await move();
			vi.advanceTimersToNextFrame();
			expect( div.ownerDocument.activeElement ).toBe( used );
		}
	);

	it( 'loads the page for a view that shows a piece the page was rendered without (D-4002)', async () => {
		const div = builder();
		div.insertAdjacentHTML(
			'beforeend',
			'<template data-cbuild-left="guide"></template><a class="cbuild-start" href="/?cbuild%5Bstep%5D=deck">Start</a>'
		);
		const start = div.querySelector< HTMLElement >( '.cbuild-start' )!;
		setElement( start );
		const assigned = vi
			.spyOn( browser, 'assign' )
			.mockImplementation( () => undefined );
		state.view = { ...START, status: 'Before.' };
		route.reply = () =>
			answer( {
				...START,
				url: window.location.origin + '/?start',
				guide: { shown: true },
				status: 'At the start.',
			} );
		await move();
		expect( assigned ).toHaveBeenCalledWith(
			( start as HTMLAnchorElement ).href
		);
		expect( state.view.status, 'the view not drawn' ).toBe( 'Before.' );
		assigned.mockRestore();
	} );

	it( 'still puts focus on the first new card after Show more where the server gives no count, and says nothing', async () => {
		const div = builder();
		cards( div, 3 );
		state.view = { ...START, step: { slot: 'deck', options: [ {}, {} ] } };
		state.status = 'A deck. Total: $70.00.';
		route.reply = () =>
			answer( {
				...START,
				url: window.location.origin + '/?more',
				step: { slot: 'deck', options: [ {}, {}, {} ] },
				status: 'A deck. Total: $70.00.',
			} );
		await move();
		vi.advanceTimersToNextFrame();
		expect( div.ownerDocument.activeElement ).toBe(
			div.querySelector( 'input[value="3"]' )
		);
		expect( state.status ).toBe( '' );
	} );

	it( 'moves no focus, and throws nothing, after Show more where the new cards are not drawn or no builder was found', async () => {
		const more = () =>
			answer( {
				...START,
				url: window.location.origin + '/?more',
				step: {
					slot: 'deck',
					options: [ {}, {}, {}, {} ],
					more: { added: '2 more shown, 4 of 4.' },
				},
			} );
		builder();
		state.view = { ...START, step: { slot: 'deck', options: [ {}, {} ] } };
		route.reply = more;
		await move();
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( document.body.ownerDocument.activeElement ).toBe(
			document.body
		);

		reset();
		document.body.innerHTML =
			'<a href="/?cbuild%5Bstep%5D=deck">Show more</a>';
		setElement( document.querySelector( 'a' ) );
		state.view = { ...START, step: { slot: 'deck', options: [ {}, {} ] } };
		await move();
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( state.status ).toBe( '2 more shown, 4 of 4.' );
	} );

	// D-152: the change panel is a step of its own, but going back to it, as to any address, makes no entry.
	it( 'makes no history entry going back to an address that shows the change panel', async () => {
		const pushed = vi.spyOn( window.history, 'pushState' );
		route.reply = () =>
			answer( {
				...START,
				url: window.location.origin + '/?changes',
				isChanges: true,
				status: '1 part no longer fits.',
			} );
		actions.back();
		await settle();
		expect( state.view ).toMatchObject( { isChanges: true } );
		expect( pushed ).not.toHaveBeenCalled();
	} );

	// Spec (configurator): Search, past the rate limit the step keeps what it shows and says when to try again.
	it( "says the route's rate limit in its own words, and forgets it once a view comes", async () => {
		route.reply = () =>
			limited( 'Too many searches. Try again in a minute.' );
		actions.back();
		await settle();
		expect( state.limited ).toBe(
			'Too many searches. Try again in a minute.'
		);
		expect( state.status ).toBe(
			'Too many searches. Try again in a minute.'
		);
		expect( state.view ).toBe( START );

		route.reply = () => answer( NEXT );
		actions.back();
		await settle();
		expect( state.view ).toEqual( NEXT );
		expect( state.limited ).toBe( '' );
	} );

	// The 1.9.0 audit's D-6 (D-2267): the editor's polite words go once a view comes where it is not shown, so a deck
	// that takes no graphic is not left with the last placement's resolution.
	it( "forgets the graphic editor's words once a view comes where the editor is not shown", async () => {
		state.graphicSaid = '206 DPI at print size. It may print soft.';
		route.reply = () =>
			answer( { ...NEXT, graphic: { shown: true } } as typeof NEXT );
		actions.back();
		await settle();
		expect( state.graphicSaid ).toBe(
			'206 DPI at print size. It may print soft.'
		);
		route.reply = () => answer( NEXT );
		actions.back();
		await settle();
		expect( state.graphicSaid ).toBe( '' );
	} );

	// D-364: past the store's limit the request is given up, and the step says so in the page's words, as past the rate limit.
	it( "says the page's words when the route has not answered in time, and keeps the view", async () => {
		hanging( 'The shop did not answer in time. Try again in a moment.' );
		actions.back();
		await vi.advanceTimersByTimeAsync( 10000 );
		await settle();
		expect( state.limited ).toBe(
			'The shop did not answer in time. Try again in a moment.'
		);
		expect( state.status ).toBe( state.limited );
		expect( state.pending ).toBe( false );
		expect( state.view ).toBe( START );

		// A page whose config has no words for it says nothing, rather than "undefined".
		reset();
		setConfig( NAME, { endpoint: ENDPOINT } );
		state.limited = '';
		actions.back();
		await vi.advanceTimersByTimeAsync( 10000 );
		await settle();
		expect( state.limited ).toBe( '' );
	} );

	// The 1.13.0 whole read's F3-3: a second late answer sets the same words, which a live region does not say again, so
	// the region is emptied and given them again on the next frame (sayAgain).
	it( 'says the late line again when a second move is late too', async () => {
		const late = 'The shop did not answer in time. Try again in a moment.';
		hanging( late );
		actions.back();
		await vi.advanceTimersByTimeAsync( 10000 );
		await settle();
		expect( state.status ).toBe( late );

		actions.back();
		await vi.advanceTimersByTimeAsync( 10000 );
		await settle();
		expect( state.limited ).toBe( late );
		expect( state.status ).toBe( '' );
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( late );
	} );

	it( "sends a signed-in shopper's REST nonce with each move, so the route reads them as themselves (D-2158)", async () => {
		const inits: ( RequestInit | undefined )[] = [];
		vi.stubGlobal( 'fetch', ( input: string, init?: RequestInit ) => {
			fetched.push( new URL( input ) );
			inits.push( init );
			return Promise.resolve().then( route.reply );
		} );
		setConfig( NAME, { endpoint: ENDPOINT, rest: 'r3st' } );
		document.body.innerHTML =
			'<a href="/?cbuild%5Bstep%5D=trucks">Next</a>';
		setElement( document.querySelector( 'a' ) );
		await move();
		expect( inits[ 0 ]?.headers ).toEqual( {
			Accept: 'application/json',
			'X-WP-Nonce': 'r3st',
		} );
		// A visitor's page, cached before 1.9.0 or not, sends none.
		reset();
		setConfig( NAME, { endpoint: ENDPOINT } );
		setElement( document.querySelector( 'a' ) );
		await move();
		expect( inits.at( -1 )?.headers ).toEqual( {
			Accept: 'application/json',
		} );
	} );

	it( 'says the step alone in the title when the page gave no title, and moves no focus with no builder found', async () => {
		setConfig( NAME, { endpoint: ENDPOINT } );
		document.body.innerHTML =
			'<a href="/?cbuild%5Bstep%5D=trucks">Next</a>';
		setElement( document.querySelector( 'a' ) );
		await move();
		vi.advanceTimersToNextFrame();
		expect( document.title ).toBe( 'Step 2 of 7: Trucks' );
		expect( document.body.ownerDocument.activeElement ).toBe(
			document.body
		);
	} );

	it( 'moves no focus, and throws nothing, when the builder has nothing to focus', async () => {
		document.body.innerHTML =
			'<div class="cbuild"><a href="/?cbuild%5Bstep%5D=trucks">Next</a></div>';
		setElement( document.querySelector< HTMLElement >( '.cbuild' ) );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		setElement( document.querySelector( 'a' ) );
		await move();
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( document.body.ownerDocument.activeElement ).toBe(
			document.body
		);
	} );

	it( 'reads a config with nothing in it as no page and no language, and asks for no page', () => {
		setConfig( NAME, { endpoint: ENDPOINT } );
		actions.back();
		// A builder on an archive or a template has no post: the route takes a page of 1 or more, and would refuse 0.
		expect( fetched[ 0 ]!.searchParams.has( 'page' ) ).toBe( false );
		expect( fetched[ 0 ]!.searchParams.get( 'locale' ) ).toBe( '' );
	} );
} );
