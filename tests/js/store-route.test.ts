/**
 * The builder's store (D-148), private and locked.
 * How a step's form, a link and Back ask the state route and show its view, what each does without JavaScript
 * when the route fails, and how chips, sorts and the search narrow the step.
 */
import { describe, expect, it, vi } from 'vitest';
import { setConfig, setElement } from './support/interactivity';
import {
	ENDPOINT,
	START,
	NEXT,
	actions,
	answer,
	defined,
	fetched,
	form,
	link,
	route,
	settle,
	state,
} from './support/store';
import { browser } from '../../assets/src/builder/forms';
import { NAME } from '../../assets/src/builder/name';
import { noteAddress } from '../../assets/src/builder/nav';
import { SLOW, WAIT } from '../../assets/src/builder/navigate';

describe( 'the store', () => {
	// The guide's Show builds warned in the console (the M15 walkthrough's #9): WordPress hands an action not marked
	// with withSyncEvent() an event whose preventDefault() warns, and from WordPress 7.0 does nothing.
	it( 'marks every action that reads its event at once, as preventDefault() must be, with withSyncEvent()', () => {
		const all = actions as unknown as Record<
			string,
			( ( ...args: never[] ) => unknown ) & { sync?: boolean }
		>;
		const reads = Object.keys( all ).filter( ( name ) =>
			/event\.(?:preventDefault|stopPropagation|stopImmediatePropagation|currentTarget)\b/.test(
				String( all[ name ] )
			)
		);
		expect( reads.sort() ).toEqual( [
			'add',
			'follow',
			'graphicFiles',
			'graphicKey',
			'graphicRemove',
			'graphicUpload',
			'submit',
		] );
		expect( reads.map( ( name ) => [ name, all[ name ]?.sync ] ) ).toEqual(
			[
				[ 'add', true ],
				[ 'follow', true ],
				[ 'graphicFiles', true ],
				[ 'graphicKey', true ],
				[ 'graphicRemove', true ],
				[ 'graphicUpload', true ],
				[ 'submit', true ],
			]
		);
	} );

	// Spec (configurator): Phone, "The filters sit behind a Filters button, so the cards come first."
	it( 'folds the filters behind the Filters button once the script runs, and the button opens and closes them', () => {
		state.folded = false;
		document.body.innerHTML = '<div class="cbuild"></div>';
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		expect( state.folded ).toBe( true );
		actions.filters();
		expect( state.folded ).toBe( false );
		actions.filters();
		expect( state.folded ).toBe( true );
	} );

	// Chips and sorts ask the route as they change, so their Apply buttons, there for the page without the script, hide.
	it( 'hides the Apply buttons once the script runs, and starts with no builder found without throwing', () => {
		state.live = false;
		document.body.innerHTML = '<div class="cbuild"></div>';
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		const init = (
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init;
		init();
		expect( state.live ).toBe( true );

		state.live = false;
		setElement( null );
		expect( () => init() ).not.toThrow();
		expect( state.live ).toBe( true );
	} );

	it( 'goes to an address as the browser would without JavaScript', () => {
		browser.assign( window.location.origin + '/?page_id=25#cbuild' );
		expect( window.location.hash ).toBe( '#cbuild' );
	} );

	it( 'is private and locked', () => {
		expect( defined.options ).toEqual( { lock: true } );
		expect( NAME ).toBe( 'creative-skateboard-builder' );
	} );

	it( "sends a step's form to the route, the button pressed among its fields, and shows its view", async () => {
		const { form: step, next } = form();
		setElement( step );
		const pushed = vi.spyOn( window.history, 'pushState' );
		const event = new SubmitEvent( 'submit', {
			submitter: next,
			cancelable: true,
		} );
		actions.submit( event );
		expect( event.defaultPrevented ).toBe( true );
		expect( state.pending, 'not before the shopper has waited' ).toBe(
			false
		);
		vi.advanceTimersByTime( SLOW );
		expect( state.pending ).toBe( true );
		expect( fetched ).toHaveLength( 1 );
		expect( fetched[ 0 ]!.origin + fetched[ 0 ]!.pathname ).toBe(
			ENDPOINT
		);
		expect( [ ...fetched[ 0 ]!.searchParams ] ).toEqual( [
			[ 'cbuild[trucks]', '30' ],
			[ 'cbuild[deck]', '12' ],
			[ 'cbuild[step]', 'trucks' ],
			[ 'page', '25' ],
			[ 'locale', 'fr_CA' ],
			[ '_fields', 'view' ],
		] );
		await settle();
		expect( state.view ).toEqual( NEXT );
		expect( state.pending ).toBe( false );
		expect( pushed ).toHaveBeenCalledWith(
			null,
			'',
			window.location.origin + '/?next'
		);
	} );

	// Found by the browser test of Clear search (spec review S-b): Enter sent the search at once, and the search still
	// waiting from the same keys went out after a button pressed within 150 ms, so Clear search was undone.
	it( 'drops a search still waiting when the form is sent, so a button pressed after it is the last word', async () => {
		document.body.innerHTML = `
			<form method="get" action="/">
				<input type="hidden" name="page_id" value="25">
				<input type="search" name="cbuild[_q]" value="Zebracorn">
				<button type="submit" name="cbuild[_q]" value="">Clear search</button>
			</form>`;
		const step = document.querySelector( 'form' )!;
		const box = document.querySelector( 'input[type=search]' )!;
		const clear = document.querySelector( 'button' )!;
		setElement( step );
		actions.search( { target: box } as unknown as Event );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: clear, cancelable: true } )
		);
		vi.advanceTimersByTime( 1000 );
		await settle();
		expect( fetched ).toHaveLength( 1 );
		expect(
			fetched[ 0 ]!.searchParams.getAll( 'cbuild[_q]' ).at( -1 )
		).toBe( '' );
	} );

	it( 'sends the form as it would be sent without JavaScript when the route fails, the button pressed in it', async () => {
		const { form: step, next } = form();
		setElement( step );
		route.reply = () => answer( null, 503 );
		const sent = vi
			.spyOn( browser, 'submit' )
			.mockImplementation( () => undefined );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: next, cancelable: true } )
		);
		await settle();
		// The button travels as the browser sends it, so no field is made for it (audit, spec review S11).
		expect( sent ).toHaveBeenCalledWith( step, next );
		expect( step.querySelectorAll( 'input[type=hidden]' ) ).toHaveLength(
			2
		);
		expect( state.view ).toBe( START );
	} );

	it( 'sends a form through the browser with the button pressed, and its own handlers stand aside while it does', () => {
		const { form: step, next } = form();
		setElement( step );
		const seen: boolean[] = [];
		const request = vi
			.spyOn( HTMLFormElement.prototype, 'requestSubmit' )
			.mockImplementation( function ( this: HTMLFormElement ) {
				// What the browser does: the submit event, then the request unless a handler stops it.
				for ( const handler of [ actions.submit, actions.add ] ) {
					const event = new SubmitEvent( 'submit', {
						submitter: next,
						cancelable: true,
					} );
					void handler( event );
					seen.push( event.defaultPrevented );
				}
			} );
		browser.submit( step, next );
		expect( request ).toHaveBeenCalledOnce();
		expect( request.mock.contexts[ 0 ] ).toBe( step );
		expect( request.mock.calls[ 0 ] ).toEqual( [ next ] );
		expect( seen ).toEqual( [ false, false ] );
		expect( fetched ).toHaveLength( 0 );

		// Once sent, the handlers are the store's again.
		const after = new SubmitEvent( 'submit', {
			submitter: next,
			cancelable: true,
		} );
		actions.submit( after );
		expect( after.defaultPrevented ).toBe( true );
	} );

	it( 'sends a form with no button pressed, or one that is not its own, by the form alone', () => {
		const { form: step } = form();
		const request = vi
			.spyOn( HTMLFormElement.prototype, 'requestSubmit' )
			.mockImplementation( () => undefined );
		browser.submit( step, null );
		const stranger = document.createElement( 'button' );
		browser.submit( step, stranger );
		expect( request.mock.calls ).toEqual( [
			[ undefined ],
			[ undefined ],
		] );
	} );

	it( 'leaves a submit on anything but a form alone', () => {
		document.body.innerHTML = '<div></div>';
		setElement( document.querySelector( 'div' ) );
		const event = new SubmitEvent( 'submit', { cancelable: true } );
		actions.submit( event );
		expect( event.defaultPrevented ).toBe( false );
		expect( fetched ).toHaveLength( 0 );
	} );

	it( 'asks for the same step with a pick once the shopper stops picking, and replaces the history entry', async () => {
		const { radio } = form();
		const replaced = vi.spyOn( window.history, 'replaceState' );
		radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		actions.pick( { target: radio } as unknown as Event );
		expect( state.pending ).toBe( false );
		vi.advanceTimersByTime( WAIT );
		expect( fetched ).toHaveLength( 1 );
		expect( [ ...fetched[ 0 ]!.searchParams ] ).toEqual( [
			[ 'cbuild[trucks]', '30' ],
			[ 'cbuild[deck]', '12' ],
			[ 'cbuild[step]', 'deck' ],
			[ 'page', '25' ],
			[ 'locale', 'fr_CA' ],
			[ '_fields', 'view' ],
		] );
		await settle();
		expect( replaced ).toHaveBeenCalledWith(
			null,
			'',
			window.location.origin + '/?next'
		);
	} );

	it( 'follows a link on the builder through the route, as a new history entry', async () => {
		link( '/?page_id=25&cbuild%5Bdeck%5D=12&cbuild%5Bstep%5D=deck' );
		const pushed = vi.spyOn( window.history, 'pushState' );
		const event = new MouseEvent( 'click', {
			cancelable: true,
			button: 0,
		} );
		actions.follow( event );
		expect( event.defaultPrevented ).toBe( true );
		expect( [ ...fetched[ 0 ]!.searchParams ] ).toEqual( [
			[ 'cbuild[deck]', '12' ],
			[ 'cbuild[step]', 'deck' ],
			[ 'page', '25' ],
			[ 'locale', 'fr_CA' ],
			[ '_fields', 'view' ],
		] );
		await settle();
		expect( pushed ).toHaveBeenCalledOnce();
	} );

	it( "opens the link without JavaScript's help when the route fails", async () => {
		link( '/?cbuild%5Bstep%5D=deck' );
		route.reply = () =>
			Promise.reject( new TypeError( 'Failed to fetch' ) );
		const went = vi
			.spyOn( browser, 'assign' )
			.mockImplementation( () => undefined );
		actions.follow(
			new MouseEvent( 'click', { cancelable: true, button: 0 } )
		);
		// Asked once again before it falls back (#436, D-4252).
		await settle();
		await settle();
		expect( fetched, 'asked once again' ).toHaveLength( 2 );
		expect( went ).toHaveBeenCalledWith(
			window.location.origin + '/?cbuild%5Bstep%5D=deck'
		);
	} );

	it.each( [
		[ 'the middle button', { button: 1 } ],
		[ 'Command', { button: 0, metaKey: true } ],
		[ 'Control', { button: 0, ctrlKey: true } ],
		[ 'Shift', { button: 0, shiftKey: true } ],
		[ 'Option', { button: 0, altKey: true } ],
	] )( 'leaves a click with %s to the browser', ( _name, init ) => {
		link( '/?cbuild%5Bstep%5D=deck' );
		const event = new MouseEvent( 'click', { cancelable: true, ...init } );
		actions.follow( event );
		expect( event.defaultPrevented ).toBe( false );
		expect( fetched ).toHaveLength( 0 );
	} );

	// D-4276: the error summary's link to the graphic's box puts focus on the box, as the browser does without the
	// script; a link to it from anywhere else, or to a control the page doesn't hold, is a move.
	it.each( [
		[ 'in the summary, to a control on the page', true, true, true ],
		[ 'elsewhere, to a control on the page', false, true, false ],
		[ 'in the summary, to a control not on the page', true, false, false ],
	] )(
		'follows a link %s',
		( _name, summary: boolean, there: boolean, focused: boolean ) => {
			const href = '/?cbuild%5Bstep%5D=review#cbuild-proof-confirm';
			document.body.innerHTML = `<div class="${
				summary ? 'cbuild-errors' : 'cbuild-step'
			}"><a href="${ href }">Tick the box</a></div>${
				there ? '<input type="checkbox" id="cbuild-proof-confirm">' : ''
			}`;
			const anchor = document.querySelector( 'a' )!;
			setElement( anchor );
			const event = new MouseEvent( 'click', {
				cancelable: true,
				button: 0,
			} );
			actions.follow( event );
			expect( event.defaultPrevented ).toBe( true );
			expect(
				anchor.ownerDocument.activeElement?.id ===
					'cbuild-proof-confirm'
			).toBe( focused );
			expect( fetched ).toHaveLength( focused ? 0 : 1 );
		}
	);

	it( 'leaves a link to another site, or a click on anything but a link, to the browser', () => {
		link( 'https://elsewhere.example/?cbuild%5Bstep%5D=deck' );
		const away = new MouseEvent( 'click', { cancelable: true, button: 0 } );
		actions.follow( away );
		expect( away.defaultPrevented ).toBe( false );

		document.body.innerHTML = '<span></span>';
		setElement( document.querySelector( 'span' ) );
		const span = new MouseEvent( 'click', { cancelable: true, button: 0 } );
		actions.follow( span );
		expect( span.defaultPrevented ).toBe( false );
		expect( fetched ).toHaveLength( 0 );
	} );

	it( 'shows the build the address holds when the shopper goes back, making no entry', async () => {
		window.history.replaceState(
			null,
			'',
			'/?page_id=25&cbuild%5Bdeck%5D=11'
		);
		const pushed = vi.spyOn( window.history, 'pushState' );
		const replaced = vi.spyOn( window.history, 'replaceState' );
		actions.back();
		expect( fetched[ 0 ]!.searchParams.get( 'cbuild[deck]' ) ).toBe( '11' );
		await settle();
		expect( state.view ).toEqual( NEXT );
		expect( pushed ).not.toHaveBeenCalled();
		expect( replaced ).not.toHaveBeenCalled();
	} );

	// The 1.14.0 rotation's ROT-F-501: the skip link, a link to the step's heading, makes a history entry, and the
	// browser fires popstate for it, so the builder asked the route again for the build it shows, and moved focus to
	// any error summary. An entry whose address differs only in its fragment is the page it shows: nothing is asked.
	it( 'asks nothing when the shopper goes back or on to an address that differs only in its fragment', async () => {
		link( '/?cbuild%5Bstep%5D=deck' );
		actions.follow(
			new MouseEvent( 'click', { cancelable: true, button: 0 } )
		);
		await settle();
		const asked = fetched.length;
		state.status = 'As it was.';
		const shown = window.location.pathname + window.location.search;
		window.history.pushState( null, '', shown + '#cbuild-heading' );
		actions.back();
		window.history.replaceState( null, '', shown );
		actions.back();
		await settle();
		expect( fetched ).toHaveLength( asked );
		expect( state.status ).toBe( 'As it was.' );
		// An address that moved is asked as ever, its fragment changed with it or not.
		window.history.replaceState( null, '', '/?page_id=25' );
		actions.back();
		expect( fetched ).toHaveLength( asked + 1 );
		window.history.replaceState( null, '', '/?page_id=26#cbuild-heading' );
		actions.back();
		expect( fetched ).toHaveLength( asked + 2 );
	} );

	// The address noted where the builder starts, and where a chip replaces it, is the one a fragment's entry is held to:
	// noted before either, an older address made the first Back after them ask again (ROT-F-501, D-4133).
	it( 'holds a fragment alone to the address the builder started at, or a chip replaced it with', async () => {
		window.history.replaceState( null, '', '/?page_id=24' );
		noteAddress();
		const at = '/?page_id=25&cbuild%5Bstep%5D=deck';
		window.history.replaceState( null, '', at );
		document.body.innerHTML = '<div class="cbuild"></div>';
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		window.history.pushState( null, '', at + '#cbuild-heading' );
		actions.back();
		expect( fetched ).toHaveLength( 0 );
		document.body.innerHTML = `
			<form method="get" action="/">
				<input type="checkbox" name="cbuild[brand][]" value="acme" checked>
			</form>`;
		actions.narrow( {
			target: document.querySelector( 'input' ),
		} as unknown as Event );
		await settle();
		const asked = fetched.length;
		window.history.pushState( null, '', '/?next#cbuild-heading' );
		actions.back();
		expect( fetched ).toHaveLength( asked );
	} );

	it( 'reloads the page it went back to when the route fails', async () => {
		route.reply = () => answer( null, 500 );
		const reloaded = vi
			.spyOn( browser, 'reload' )
			.mockImplementation( () => undefined );
		actions.back();
		await settle();
		expect( reloaded ).toHaveBeenCalledOnce();
	} );

	it( 'asks the route the page names, once, however many moves', async () => {
		link( '/?cbuild%5Bstep%5D=deck' );
		actions.follow(
			new MouseEvent( 'click', { cancelable: true, button: 0 } )
		);
		setConfig( NAME, {
			endpoint: 'https://other.example/x',
			page: 1,
			locale: 'en_US',
		} );
		actions.back();
		expect( fetched.map( ( url ) => url.origin + url.pathname ) ).toEqual( [
			ENDPOINT,
			ENDPOINT,
		] );
	} );

	it( 'falls back when the page names no route', async () => {
		setConfig( NAME, {} );
		const reloaded = vi
			.spyOn( browser, 'reload' )
			.mockImplementation( () => undefined );
		actions.back();
		await settle();
		expect( fetched ).toHaveLength( 0 );
		expect( reloaded ).toHaveBeenCalledOnce();
	} );
} );

describe( 'narrowing the step', () => {
	function chips(): {
		chip: HTMLInputElement;
		sort: HTMLSelectElement;
		loose: HTMLInputElement;
	} {
		document.body.innerHTML = `
			<form method="get" action="/">
				<input type="hidden" name="page_id" value="25">
				<input type="checkbox" name="cbuild[brand][]" value="acme" checked>
				<select name="cbuild[sort]"><option value="price-asc" selected>Price</option></select>
			</form>
			<input type="checkbox" class="loose" name="loose" value="1" checked>`;
		return {
			chip: document.querySelector< HTMLInputElement >(
				'form input[type=checkbox]'
			)!,
			sort: document.querySelector( 'select' )!,
			loose: document.querySelector< HTMLInputElement >( '.loose' )!,
		};
	}

	it( 'asks for the same step with a chip or a sort, at once, and replaces the history entry', async () => {
		const replaced = vi.spyOn( window.history, 'replaceState' );
		// The page drawn afresh for each, so the chip is on it when it is changed, not
		// taken off by the sort's page (ALL-L5-7).
		for ( const which of [ 'chip', 'sort' ] as const ) {
			const target = chips()[ which ];
			expect( target.isConnected ).toBe( true );
			fetched.length = 0;
			state.view = START;
			actions.narrow( { target } as unknown as Event );
			await settle();
			expect( fetched ).toHaveLength( 1 );
			expect( [ ...fetched[ 0 ]!.searchParams ] ).toEqual( [
				[ 'cbuild[brand][]', 'acme' ],
				[ 'cbuild[sort]', 'price-asc' ],
				[ 'cbuild[step]', 'deck' ],
				[ 'page', '25' ],
				[ 'locale', 'fr_CA' ],
				[ '_fields', 'view' ],
			] );
		}
		expect( replaced ).toHaveBeenCalledWith(
			null,
			'',
			window.location.origin + '/?next'
		);
	} );

	it( 'leaves a change outside a form, or on anything but a chip or a sort, alone', async () => {
		const { loose } = chips();
		actions.narrow( { target: loose } as unknown as Event );
		actions.narrow( {
			target: document.querySelector( 'form' ),
		} as unknown as Event );
		await settle();
		expect( fetched ).toEqual( [] );
	} );

	it( 'sends the form as it would be sent without JavaScript when the route fails on a chip', async () => {
		const { chip } = chips();
		route.reply = () => answer( null, 503 );
		const sent = vi
			.spyOn( browser, 'submit' )
			.mockImplementation( () => undefined );
		actions.narrow( { target: chip } as unknown as Event );
		await settle();
		expect( sent ).toHaveBeenCalledWith( chip.form, null );
	} );

	function box(): HTMLInputElement {
		document.body.innerHTML = `
			<form method="get" action="/">
				<input type="hidden" name="page_id" value="25">
				<input type="search" name="cbuild[_q]" value="Zebra">
			</form>`;
		return document.querySelector< HTMLInputElement >(
			'input[type=search]'
		)!;
	}

	// SPEC-CONFIGURATOR, Search: the step is asked again 150 ms after the last key.
	it( 'asks for the step with the search 150 ms after the last key, and replaces the history entry', async () => {
		const search = box();
		const replaced = vi.spyOn( window.history, 'replaceState' );
		actions.search( { target: search } as unknown as Event );
		vi.advanceTimersByTime( 100 );
		search.value = 'Zebracorn';
		actions.search( { target: search } as unknown as Event );
		vi.advanceTimersByTime( 149 );
		expect( fetched, 'not while the shopper types' ).toHaveLength( 0 );
		vi.advanceTimersByTime( 1 );
		expect( fetched ).toHaveLength( 1 );
		expect( [ ...fetched[ 0 ]!.searchParams ] ).toEqual( [
			[ 'cbuild[_q]', 'Zebracorn' ],
			[ 'cbuild[step]', 'deck' ],
			[ 'page', '25' ],
			[ 'locale', 'fr_CA' ],
			[ '_fields', 'view' ],
		] );
		await settle();
		expect( state.view ).toEqual( NEXT );
		expect( replaced ).toHaveBeenCalledWith(
			null,
			'',
			window.location.origin + '/?next'
		);
	} );

	// The auditor's M10 review, 19: an answer to the search as it was would put the box back to what it was asked with.
	it( 'drops the answer to a search the shopper has gone on typing over', async () => {
		const search = box();
		let release: ( response: Response ) => void = () => undefined;
		route.reply = () =>
			new Promise< Response >( ( done ) => {
				release = done;
			} );
		actions.search( { target: search } as unknown as Event );
		vi.advanceTimersByTime( 150 );
		await settle();
		expect( fetched ).toHaveLength( 1 );
		actions.search( { target: search } as unknown as Event );
		release( answer( NEXT ) );
		await settle();
		expect( state.view ).toBe( START );
	} );

	it( 'asks nothing for a key in a box outside a form, or on anything but a box', async () => {
		const loose = document.createElement( 'input' );
		document.body.innerHTML = '';
		document.body.append( loose );
		for ( const target of [ loose, document.body ] ) {
			actions.search( { target } as unknown as Event );
		}
		expect( () => vi.advanceTimersByTime( 1000 ) ).not.toThrow();
		await settle();
		expect( fetched ).toEqual( [] );
	} );
} );
