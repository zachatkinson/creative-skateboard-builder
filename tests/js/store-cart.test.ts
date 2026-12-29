/**
 * The builder's store (D-148), private and locked.
 * The review's two moves: adding the build to the cart, and copying the build's link.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { setConfig, setElement } from './support/interactivity';
import {
	ENDPOINT,
	START,
	NEXT,
	CART,
	REVIEW,
	actions,
	answer,
	defined,
	form,
	settle,
	state,
} from './support/store';
import { browser } from '../../assets/src/builder/forms';
import { NAME } from '../../assets/src/builder/name';
import { SETTLE } from '../../assets/src/builder/say';
import { reset } from '../../assets/src/builder/reset';
import { LIMIT, SLOW, WAIT } from '../../assets/src/builder/navigate';

describe( 'adding to the cart', () => {
	function review(): { root: HTMLElement; sheet: HTMLFormElement } {
		document.body.innerHTML = `
			<div class="cbuild">
				<form method="post" action="/?review">
					<input type="hidden" name="add-to-cart" value="7">
					<input type="hidden" name="cbuild[picks][deck]" value="101">
					<input type="hidden" name="cbuild[assembly]" value="1">
					<button type="submit">Add to cart</button>
				</form>
				<p class="cbuild-review__added" tabindex="-1"></p>
			</div>`;
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		setElement( root );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const sheet = document.querySelector( 'form' )!;
		setElement( sheet );
		state.view = REVIEW;
		return { root, sheet };
	}

	function cart( added: number ): string[] {
		const asked: string[] = [];
		vi.stubGlobal( 'fetch', ( input: string, init?: RequestInit ) => {
			asked.push( ( init?.method ?? 'GET' ) + ' ' + input );
			return Promise.resolve(
				input === CART
					? new Response( '{}', { headers: { Nonce: 'n' } } )
					: new Response( '{}', { status: added } )
			);
		} );
		return asked;
	}

	it( 'posts the build to the Store API, tells the carts, says so, and sends the builder its own event', async () => {
		const { root, sheet } = review();
		const asked = cart( 201 );
		const told: string[] = [];
		// As WooCommerce's own add sends it: bubbling, and cancelable.
		const carts = ( event: Event ) =>
			told.push(
				`carts:${ String( event.bubbles ) },${ String( event.cancelable ) }`
			);
		let detail: unknown;
		const builder = ( event: Event ) => {
			told.push(
				'builder:' + String( ( event.target as Element ).className )
			);
			detail = ( event as CustomEvent ).detail;
		};
		root.ownerDocument.addEventListener( 'wc-blocks_added_to_cart', carts );
		root.ownerDocument.addEventListener( 'cbuild:added', builder );
		const submitted = vi.spyOn( browser, 'submit' );
		const event = new SubmitEvent( 'submit', { cancelable: true } );
		await actions.add( event );
		vi.advanceTimersToNextFrame();
		root.ownerDocument.removeEventListener(
			'wc-blocks_added_to_cart',
			carts
		);
		root.ownerDocument.removeEventListener( 'cbuild:added', builder );

		expect( event.defaultPrevented ).toBe( true );
		expect( asked ).toEqual( [
			'GET ' + CART,
			'POST ' + CART + '/add-item',
		] );
		expect( told ).toEqual( [ 'carts:true,true', 'builder:cbuild' ] );
		expect( detail ).toEqual( {
			kit: 7,
			picks: { deck: 101 },
			assembly: true,
		} );
		expect( state.added ).toBe( true );
		// Said once: focus moves to the notice, which a screen reader reads, so the status says nothing more.
		expect( state.status ).toBe( '' );
		expect( state.pending ).toBe( false );
		expect( submitted ).not.toHaveBeenCalled();
		expect( root.ownerDocument.activeElement ).toBe(
			root.querySelector( '.cbuild-review__added' )
		);
		expect( sheet.isConnected ).toBe( true );
	} );

	it( 'leaves focus to a cart drawer that opened on the add, and says the add instead', async () => {
		// Cowork's review, minor 10: the Mini-Cart's drawer, set to open on an add, takes focus, and the builder's
		// move to its notice was lost, so a screen reader never heard it.
		const { root } = review();
		cart( 201 );
		const drawer = document.createElement( 'button' );
		document.body.append( drawer );
		const opens = () => drawer.focus();
		root.ownerDocument.addEventListener( 'wc-blocks_added_to_cart', opens );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		vi.advanceTimersToNextFrame();
		root.ownerDocument.removeEventListener(
			'wc-blocks_added_to_cart',
			opens
		);

		expect( root.ownerDocument.activeElement ).toBe( drawer );
		expect( state.added ).toBe( true );
		expect( state.status ).toBe( REVIEW.review.added );
		drawer.remove();
	} );

	it( 'says the add the same way when the drawer opens a beat after the notice took focus', async () => {
		// Claude in Cowork's recheck, finding 10: on the demo the drawer took focus 5 ms after the notice, and nothing
		// was said.
		const { root } = review();
		cart( 201 );
		const drawer = document.createElement( 'button' );
		document.body.append( drawer );
		const opens = () => window.setTimeout( () => drawer.focus(), 100 );
		root.ownerDocument.addEventListener( 'wc-blocks_added_to_cart', opens );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		vi.advanceTimersToNextFrame();
		root.ownerDocument.removeEventListener(
			'wc-blocks_added_to_cart',
			opens
		);
		expect( root.ownerDocument.activeElement ).toBe(
			root.querySelector( '.cbuild-review__added' )
		);
		expect( state.status ).toBe( '' );

		vi.advanceTimersByTime( 100 );
		expect( root.ownerDocument.activeElement ).toBe( drawer );
		expect( state.status ).toBe( REVIEW.review.added );
		drawer.remove();
	} );

	it( 'says nothing more once the add has settled, wherever the shopper moves focus after', async () => {
		const { root } = review();
		cart( 201 );
		const elsewhere = document.createElement( 'button' );
		document.body.append( elsewhere );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		vi.advanceTimersToNextFrame();
		vi.advanceTimersByTime( SETTLE );
		elsewhere.focus();
		expect( state.status ).toBe( '' );
		expect( root.contains( root.ownerDocument.activeElement ) ).toBe(
			false
		);
		elsewhere.remove();
	} );

	it( 'puts focus on the notice where the page around the builder took it, as a theme may on a click', async () => {
		// Storefront under WebKit focuses its content's wrapper, which holds the builder: no drawer opened.
		const { root } = review();
		cart( 201 );
		const wrapper = document.createElement( 'div' );
		wrapper.tabIndex = -1;
		root.before( wrapper );
		wrapper.append( root );
		const focuses = () => wrapper.focus();
		root.ownerDocument.addEventListener(
			'wc-blocks_added_to_cart',
			focuses
		);
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		vi.advanceTimersToNextFrame();
		root.ownerDocument.removeEventListener(
			'wc-blocks_added_to_cart',
			focuses
		);
		expect( root.ownerDocument.activeElement ).toBe(
			root.querySelector( '.cbuild-review__added' )
		);
		expect( state.status ).toBe( '' );
	} );

	it( 'adds the build once when Add to cart is pressed again while it adds', async () => {
		review();
		const asked = cart( 201 );
		const first = new SubmitEvent( 'submit', { cancelable: true } );
		const again = new SubmitEvent( 'submit', { cancelable: true } );
		const adding = actions.add( first );
		await actions.add( again );
		await adding;

		expect( again.defaultPrevented ).toBe( true );
		expect(
			asked.filter( ( line ) => line.endsWith( '/add-item' ) )
		).toHaveLength( 1 );
	} );

	// The 1.14.0 rotation's ROT-F-502: an add whose request never answered left Add to cart pending, and every press
	// after it ignored, until the page was loaded again. Past LIMIT ms it is given up: the add is no longer pending, the
	// late words are said, and the form is not sent, since the add may yet have reached the cart. A press after it adds.
	it( 'gives up an add that has not answered within LIMIT ms, says so and sends nothing, and adds on the next press', async () => {
		review();
		setConfig( NAME, {
			cart: CART,
			endpoint: ENDPOINT,
			late: 'The shop did not answer in time.',
		} );
		const aborted: boolean[] = [];
		vi.stubGlobal( 'fetch', ( _input: string, init?: RequestInit ) => {
			init?.signal?.addEventListener( 'abort', () =>
				aborted.push( true )
			);
			return new Promise< Response >( () => {} );
		} );
		const submitted = vi
			.spyOn( browser, 'submit' )
			.mockImplementation( () => undefined );
		const adding = actions.add(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await vi.advanceTimersByTimeAsync( LIMIT );
		await adding;
		expect( state.pending ).toBe( false );
		expect( aborted ).toEqual( [ true ] );
		expect( submitted ).not.toHaveBeenCalled();
		expect( state.added ).toBe( false );
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( 'The shop did not answer in time.' );
		const asked = cart( 201 );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		expect(
			asked.filter( ( line ) => line.endsWith( '/add-item' ) )
		).toHaveLength( 1 );
		expect( state.added ).toBe( true );
	} );

	// The 1.14.0 rotation's ROT-F-503: the builder went pending at the press, muting the total on every quick add.
	it( 'shows the add on its way once the shopper has waited SLOW ms for it, and not at all for a quick one', async () => {
		review();
		let respond: ( response: Response ) => void = () => undefined;
		vi.stubGlobal( 'fetch', ( input: string ) =>
			input === CART
				? Promise.resolve(
						new Response( '{}', { headers: { Nonce: 'n' } } )
					)
				: new Promise< Response >( ( resolve ) => {
						respond = resolve;
					} )
		);
		const adding = actions.add(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await vi.advanceTimersByTimeAsync( SLOW - 1 );
		expect( state.pending ).toBe( false );
		await vi.advanceTimersByTimeAsync( 1 );
		expect( state.pending ).toBe( true );
		respond( new Response( '{}', { status: 201 } ) );
		await adding;
		expect( state.pending ).toBe( false );
		// A quick add, answered at once: never pending.
		cart( 201 );
		const seen: boolean[] = [];
		const quick = actions.add(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		seen.push( state.pending );
		await quick;
		await vi.advanceTimersByTimeAsync( SLOW );
		seen.push( state.pending );
		expect( seen ).toEqual( [ false, false ] );
	} );

	// A page cached before its words were in the config gives up as quietly as it can: nothing said.
	it( 'says nothing on giving up an add where the page has no late words', async () => {
		review();
		setConfig( NAME, { cart: CART, endpoint: ENDPOINT } );
		vi.stubGlobal( 'fetch', () => new Promise< Response >( () => {} ) );
		state.status = '';
		const adding = actions.add(
			new SubmitEvent( 'submit', { cancelable: true } )
		);
		await vi.advanceTimersByTimeAsync( LIMIT );
		await adding;
		vi.advanceTimersToNextFrame();
		expect( state.pending ).toBe( false );
		expect( state.status ).toBe( '' );
	} );

	it( "sends the form to WooCommerce's own handler when the add fails, and says nothing was added", async () => {
		const { root, sheet } = review();
		cart( 400 );
		const submitted = vi
			.spyOn( browser, 'submit' )
			.mockImplementation( () => undefined );
		const told: string[] = [];
		const builder = () => told.push( 'added' );
		root.ownerDocument.addEventListener( 'cbuild:added', builder );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		root.ownerDocument.removeEventListener( 'cbuild:added', builder );
		expect( submitted ).toHaveBeenCalledWith( sheet, null );
		expect( state.added ).toBe( false );
		expect( state.pending ).toBe( false );
		expect( told ).toEqual( [] );
	} );

	it( 'leaves a submit on anything but a form alone', async () => {
		const { root } = review();
		setElement( root.querySelector( 'p' ) );
		const event = new SubmitEvent( 'submit', { cancelable: true } );
		await actions.add( event );
		expect( event.defaultPrevented ).toBe( false );
	} );

	it( 'forgets an add once the view moves on', async () => {
		review();
		cart( 201 );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		expect( state.added ).toBe( true );
		vi.stubGlobal( 'fetch', () => Promise.resolve( answer( NEXT ) ) );
		const { radio } = form();
		actions.pick( { target: radio } as unknown as Event );
		vi.advanceTimersByTime( WAIT );
		await settle();
		expect( state.added ).toBe( false );
	} );

	it( "sends the form to WooCommerce's own handler, asking nothing, where the page names no Store API cart", async () => {
		const { sheet } = review();
		setConfig( NAME, { endpoint: ENDPOINT } );
		const asked = cart( 201 );
		const submitted = vi
			.spyOn( browser, 'submit' )
			.mockImplementation( () => undefined );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		expect( asked ).toEqual( [] );
		expect( submitted ).toHaveBeenCalledWith( sheet, null );
	} );

	it( "sends the builder's event with no assembly where the form asks for none", async () => {
		const { root, sheet } = review();
		sheet.querySelector( '[name="cbuild[assembly]"]' )!.remove();
		cart( 201 );
		let detail: unknown;
		const builder = ( event: Event ) => {
			detail = ( event as CustomEvent ).detail;
		};
		root.addEventListener( 'cbuild:added', builder );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		root.removeEventListener( 'cbuild:added', builder );
		expect( detail ).toEqual( {
			kit: 7,
			picks: { deck: 101 },
			assembly: false,
		} );
	} );

	it( 'says the add once, though focus moves again after a drawer took it', async () => {
		const { root } = review();
		cart( 201 );
		const drawer = document.createElement( 'button' );
		const close = document.createElement( 'button' );
		document.body.append( drawer, close );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		vi.advanceTimersToNextFrame();
		drawer.focus();
		expect( state.status ).toBe( REVIEW.review.added );
		// Something said since, such as a link copied, is not said over by the add again.
		state.status = REVIEW.review.copied;
		close.focus();
		expect( state.status ).toBe( REVIEW.review.copied );
		expect( root.contains( root.ownerDocument.activeElement ) ).toBe(
			false
		);
	} );

	it( 'says nothing more while the shopper moves about the builder after an add, and the add once a drawer takes focus', async () => {
		const { root } = review();
		cart( 201 );
		const drawer = document.createElement( 'button' );
		document.body.append( drawer );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		vi.advanceTimersToNextFrame();
		root.querySelector( 'button' )!.focus();
		expect( state.status ).toBe( '' );
		drawer.focus();
		expect( state.status ).toBe( REVIEW.review.added );
	} );

	it( 'puts focus on the notice where the browser says no element has focus', async () => {
		const { root } = review();
		cart( 201 );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		Object.defineProperty( document, 'activeElement', {
			get: () => null,
			configurable: true,
		} );
		try {
			vi.advanceTimersToNextFrame();
		} finally {
			delete ( document as { activeElement?: unknown } ).activeElement;
		}
		expect( root.ownerDocument.activeElement ).toBe(
			root.querySelector( '.cbuild-review__added' )
		);
		expect( state.status ).toBe( '' );
	} );

	it( 'throws nothing where the review shows no notice to focus', async () => {
		const { root } = review();
		root.querySelector( '.cbuild-review__added' )!.remove();
		cart( 201 );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( state.added ).toBe( true );
	} );

	it( "adds the build and tells the carts where the builder's element was never found, though a drawer takes focus", async () => {
		document.body.innerHTML = `
			<form method="post" action="/?review">
				<input type="hidden" name="add-to-cart" value="7">
				<input type="hidden" name="cbuild[picks][deck]" value="101">
				<button type="submit">Add to cart</button>
			</form>`;
		setElement( document.querySelector( 'form' ) );
		state.view = REVIEW;
		cart( 201 );
		const drawer = document.createElement( 'button' );
		document.body.append( drawer );
		const told: string[] = [];
		const opens = () => {
			told.push( 'carts' );
			drawer.focus();
		};
		document.addEventListener( 'wc-blocks_added_to_cart', opens );
		await actions.add( new SubmitEvent( 'submit', { cancelable: true } ) );
		document.removeEventListener( 'wc-blocks_added_to_cart', opens );
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( told ).toEqual( [ 'carts' ] );
		expect( state.added ).toBe( true );
		expect( drawer.ownerDocument.activeElement ).toBe( drawer );
	} );

	it( 'sends the builder an event for each pick, with the kit, the slot and the part', () => {
		const { radio } = form();
		document.body.insertAdjacentHTML(
			'afterbegin',
			'<div class="cbuild"></div>'
		);
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		root.appendChild( radio.form! );
		setElement( root );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		state.view = { ...START, kit: 7 };
		let detail: unknown;
		const picked = ( event: Event ) => {
			detail = ( event as CustomEvent ).detail;
		};
		root.ownerDocument.addEventListener( 'cbuild:pick', picked );
		actions.pick( { target: radio } as unknown as Event );
		root.ownerDocument.removeEventListener( 'cbuild:pick', picked );
		expect( detail ).toEqual( { kit: 7, slot: 'deck', part: 12 } );
	} );
} );

describe( 'copying the build link', () => {
	function share( writeText?: ( text: string ) => Promise< void > ): {
		link: HTMLInputElement;
	} {
		Object.defineProperty( navigator, 'clipboard', {
			value: undefined === writeText ? undefined : { writeText },
			configurable: true,
		} );
		document.body.innerHTML = `
			<div class="cbuild">
				<input class="cbuild-share__link" readonly value="${ REVIEW.review.link }">
				<button type="button">Copy link</button>
			</div>`;
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		state.view = REVIEW;
		state.status = '';
		return { link: document.querySelector( 'input' )! };
	}

	afterEach( () => {
		Object.defineProperty( navigator, 'clipboard', {
			value: undefined,
			configurable: true,
		} );
	} );

	it( 'offers Copy link only where the browser has a clipboard to write to', () => {
		share();
		expect( state.canCopy ).toBe( false );
		share( () => Promise.resolve() );
		expect( state.canCopy ).toBe( true );
	} );

	it( "copies the build's shared link, not the page's own address, and says so", async () => {
		const copied: string[] = [];
		share( ( text ) => {
			copied.push( text );
			return Promise.resolve();
		} );
		await actions.copy();
		expect( copied ).toEqual( [ REVIEW.review.link ] );
		expect( state.status ).toBe( 'Link copied.' );
	} );

	// S9-11: a polite region says nothing when its words are set to what it holds, so a second Copy link empties it
	// and says the words again on the next frame, as the dimmed Next does.
	it( 'says the link was copied again when Copy link is pressed a second time', async () => {
		share( () => Promise.resolve() );
		await actions.copy();
		await actions.copy();
		expect( state.status, 'emptied, so the region hears a change' ).toBe(
			''
		);
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( 'Link copied.' );
	} );

	it( 'selects the link for the shopper to copy when the browser refuses', async () => {
		const { link } = share( () => Promise.reject( new Error( 'denied' ) ) );
		await actions.copy();
		expect( state.status ).toBe( '' );
		expect( link.ownerDocument.activeElement ).toBe( link );
		expect( link.selectionStart ).toBe( 0 );
		expect( link.selectionEnd ).toBe( REVIEW.review.link.length );
	} );

	it( 'throws nothing when the browser refuses and there is no link to select, or no builder', async () => {
		const { link } = share( () => Promise.reject( new Error( 'denied' ) ) );
		link.remove();
		await expect( actions.copy() ).resolves.toBeUndefined();
		reset();
		await expect( actions.copy() ).resolves.toBeUndefined();
		expect( state.status ).toBe( '' );
	} );
} );
