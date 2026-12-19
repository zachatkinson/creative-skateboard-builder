/**
 * The product screen's script (D-083, D-086): the admin kit it loads on a press, and the field it hands over once drawn.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { REACH } from '../../assets/src/admin/reach-event';
import { open, type Query } from '../../assets/src/admin/part-link';
import { kit, opens } from '../../assets/src/admin/part-kit';
import { start } from '../../assets/src/admin/part-specs';
import type { PackQuery } from '../../assets/src/admin/pack-order';
import {
	clicks,
	focus,
	jQuery,
	recordScrolling,
	screen,
	variation,
} from './support/part-specs';

recordScrolling();

describe( 'the admin kit', () => {
	// The listeners a test puts on the page for the address handed on, taken off after it (ALL-L4-10).
	let listening: AbortController;
	beforeEach( () => {
		listening = new AbortController();
	} );
	afterEach( () => {
		listening.abort();
	} );

	/**
	 * Each field handed on as the one the address names, heard on the page until the test ends.
	 */
	const reached = (): Element[] => {
		const handed: Element[] = [];
		document.addEventListener(
			REACH,
			( event ) => handed.push( event.target as Element ),
			{ signal: listening.signal }
		);
		return handed;
	};

	// A window of its own, whose document is a copy of the page, with frames run at once: each loads the kit once.
	function host(): Window {
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML = document.body.innerHTML;
		return {
			document: page,
			requestAnimationFrame: ( run: FrameRequestCallback ) => {
				run( 0 );
				return 0;
			},
		} as unknown as Window;
	}

	// The scripts a page was given, by their address.
	function scripts( page: Document = document ): string[] {
		return Array.from(
			page.head.querySelectorAll< HTMLScriptElement >( 'script' )
		).map( ( script ) => script.getAttribute( 'src' ) ?? '' );
	}

	// The panel as the server draws it with the kit: the address, and a control the kit stands in front of.
	function drawn( address = 'https://shop.example/kit.js?ver=1' ) {
		screen();
		const panel = document.getElementById( 'cbuild_part_specs' );
		panel?.setAttribute( 'data-cbuild-kit', address );
		panel?.insertAdjacentHTML(
			'beforeend',
			'<div class="cbuild-form"><div class="cbuild-form__server"><input id="cbuild-spec-deck-length"></div></div>'
		);
	}

	beforeEach( () => {
		document.head.innerHTML = '';
	} );

	it( 'is loaded once however often it is asked for, and says so once it has loaded', async () => {
		drawn();
		const win = host();
		const first = kit( win );
		const second = kit( win );
		expect( scripts( win.document ) ).toEqual( [
			'https://shop.example/kit.js?ver=1',
		] );
		win.document.head
			.querySelector( 'script' )
			?.dispatchEvent( new Event( 'load' ) );
		await expect( first ).resolves.toBe( true );
		await expect( second ).resolves.toBe( true );
		expect( scripts( win.document ) ).toHaveLength( 1 );
	} );

	// D-681: the script the screens share comes first, then the panel's own, each its own address.
	it( 'is each script the panel names, in order, and loaded once all of them have', async () => {
		drawn(
			'https://shop.example/kit.js?ver=1 https://shop.example/part-specs-form.js?ver=2'
		);
		const win = host();
		let loaded = false;
		const loading = kit( win ).then( ( done ) => {
			loaded = done;
			return done;
		} );
		expect( scripts( win.document ) ).toEqual( [
			'https://shop.example/kit.js?ver=1',
			'https://shop.example/part-specs-form.js?ver=2',
		] );
		const [ first, second ] = Array.from(
			win.document.head.querySelectorAll( 'script' )
		);
		// Run in the order given, as the page's own scripts are, though each is fetched at once.
		expect( [ first?.async, second?.async ] ).toEqual( [ false, false ] );
		first?.dispatchEvent( new Event( 'load' ) );
		await Promise.resolve();
		expect( loaded ).toBe( false );
		second?.dispatchEvent( new Event( 'load' ) );
		await expect( loading ).resolves.toBe( true );
		expect( kit( win ) ).toBe( kit( win ) );
		expect( scripts( win.document ) ).toHaveLength( 2 );
	} );

	it( 'is not loaded where any of its scripts fails', async () => {
		drawn(
			'https://shop.example/kit.js?ver=1 https://shop.example/part-specs-form.js?ver=2'
		);
		const win = host();
		const loading = kit( win );
		const [ first, second ] = Array.from(
			win.document.head.querySelectorAll( 'script' )
		);
		second?.dispatchEvent( new Event( 'load' ) );
		first?.dispatchEvent( new Event( 'error' ) );
		await expect( loading ).resolves.toBe( false );
	} );

	it( "that fails to load says so, and the server's form stays the panel", async () => {
		drawn();
		const win = host();
		const loading = kit( win );
		win.document.head
			.querySelector( 'script' )
			?.dispatchEvent( new Event( 'error' ) );
		await expect( loading ).resolves.toBe( false );
	} );

	it( 'is not loaded where the panel carries no address', async () => {
		screen();
		const none = host();
		await expect( kit( none ) ).resolves.toBe( false );
		drawn( '' );
		const empty = host();
		await expect( kit( empty ) ).resolves.toBe( false );
		expect( [
			...scripts( none.document ),
			...scripts( empty.document ),
		] ).toEqual( [] );
	} );

	it( "is loaded by a press on the tab, a variation's heading or Expand, and by nothing else", () => {
		drawn();
		document
			.getElementById( 'variable_product_options' )
			?.insertAdjacentHTML(
				'beforeend',
				'<a class="expand_all" href="#">Expand</a>' +
					variation( 3, true )
			);
		for ( const [ selector, loads ] of [
			[ 'a[href="#general_product_data"]', false ],
			[ '#row-3 .wc-metabox-content input', false ],
			[ 'a[href="#cbuild_part_specs"]', true ],
			[ '#row-3 > h3', true ],
			[ '.expand_all', true ],
		] as const ) {
			const win = host();
			opens( win );
			win.document.querySelector< HTMLElement >( selector )?.click();
			expect( [ selector, scripts( win.document ).length ] ).toEqual( [
				selector,
				loads ? 1 : 0,
			] );
		}
	} );

	it( 'is handed a field the address names that it stands in front of, once drawn', async () => {
		drawn();
		const seen = clicks();
		const handed = reached();
		const { $ } = jQuery();
		open( document, '#cbuild-spec-deck-length', $, () =>
			Promise.resolve( true )
		);
		expect( seen ).toEqual( [ '#cbuild_part_specs' ] );
		expect( handed ).toEqual( [] );
		await vi.waitFor( () => expect( handed ).toHaveLength( 1 ) );
		expect( handed[ 0 ]?.id ).toBe( 'cbuild-spec-deck-length' );
	} );

	// D-1066: the Picture's field is in a part the server drew, which the kit has moved into its card.
	it( 'is handed a field of a part the server drew, which it holds in its card', async () => {
		drawn();
		document
			.querySelector( '.cbuild-form' )
			?.insertAdjacentHTML(
				'afterbegin',
				'<div class="cbuild-form__app"><input id="cbuild-spec-layer"></div>'
			);
		const handed = reached();
		const { $ } = jQuery();
		open( document, '#cbuild-spec-layer', $, () =>
			Promise.resolve( true )
		);
		await vi.waitFor( () => expect( handed ).toHaveLength( 1 ) );
		expect( handed[ 0 ]?.id ).toBe( 'cbuild-spec-layer' );
	} );

	// D-1066: with the Picture a card of the kit, a variation whose cards are all shut shows no field, only the
	// cards' headings, which are buttons; focus goes to the first.
	it( "moves focus to the first card's heading, where every card of the kit is shut", async () => {
		document.body.innerHTML = `
			<div id="${ 'cbuild_part_specs' }"><div class="cbuild-form">
				<div class="cbuild-form__server" hidden><input id="cbuild-spec-deck-width"></div>
				<div class="cbuild-form__app">
					<div role="button" tabindex="0" id="heading-deck" aria-expanded="false">Deck</div>
					<div hidden><input id="kit-deck-width"></div>
				</div>
			</div></div>`;
		const app = document.querySelector( '.cbuild-form__app' )!;
		const drawnLater = app.innerHTML;
		app.innerHTML = '';
		// Frames run by hand, so the wait is counted in frames and not in a real time (ALL-L4-6).
		const frames: FrameRequestCallback[] = [];
		vi.spyOn( window, 'requestAnimationFrame' ).mockImplementation(
			( run: FrameRequestCallback ) => frames.push( run )
		);
		const flush = (): void =>
			frames.splice( 0 ).forEach( ( run ) => run( 0 ) );
		const { $ } = jQuery();
		open( document, '#cbuild_part_specs', $, () =>
			Promise.resolve( true )
		);
		// The kit draws its cards some frames after its script loads. Until then nothing is focused: the server's own
		// control is hidden behind the kit, and is not taken in its place (ALL-L-5, D-2956).
		await vi.waitFor( () => expect( frames.length ).toBeGreaterThan( 0 ) );
		for ( let frame = 0; frame < 5; frame++ ) {
			flush();
			await Promise.resolve();
		}
		expect( frames, 'still waiting for the cards' ).not.toHaveLength( 0 );
		expect( focus() ).toBe( document.body );
		app.innerHTML = drawnLater;
		flush();
		await vi.waitFor( () => expect( focus()?.id ).toBe( 'heading-deck' ) );
	} );

	it( "that did not load leaves the field to the server's control, as before", async () => {
		drawn();
		const { $ } = jQuery();
		const handed = reached();
		open( document, '#cbuild-spec-deck-length', $, () =>
			Promise.resolve( false )
		);
		await vi.waitFor( () =>
			expect( focus()?.id ).toBe( 'cbuild-spec-deck-length' )
		);
		expect( handed ).toEqual( [] );
		// A field outside the kit's server form is the server's either way.
		open( document, '#cbuild-spec-deck-width', $, () =>
			Promise.resolve( true )
		);
		expect( focus()?.id ).toBe( 'cbuild-spec-deck-width' );
	} );

	it( 'is waited for before focus moves into the panel, past what it hides', async () => {
		drawn();
		const panel = document.getElementById( 'cbuild_part_specs' );
		panel?.insertAdjacentHTML(
			'afterbegin',
			'<div hidden><input id="hidden-first"></div>'
		);
		const { $ } = jQuery();
		let loaded: ( done: boolean ) => void = () => undefined;
		open(
			document,
			'#cbuild_part_specs',
			$,
			() =>
				new Promise( ( done ) => {
					loaded = done;
				} )
		);
		expect( focus()?.id ).not.toBe( 'panel-first' );
		loaded( true );
		await vi.waitFor( () => expect( focus()?.id ).toBe( 'panel-first' ) );
	} );

	// On a page of its own (#220): started on the test file's document, a click there also reached every click listener
	// an earlier test's start() left on it, each loading the kit for its own window, a second script in the head.
	it( 'is asked for by the script where the panel carries its address, and not where it does not', () => {
		drawn();
		const { $, ready } = jQuery();
		const win = Object.assign( host(), {
			jQuery: $,
			location: { hash: '#cbuild-spec-deck-length' },
			addEventListener: () => undefined,
		} ) as unknown as Window & { jQuery?: Query & PackQuery };
		start( win );
		ready[ 0 ]?.();
		expect( scripts( win.document ) ).toEqual( [
			'https://shop.example/kit.js?ver=1',
		] );
	} );

	it( 'is named by the event the kit listens for', () => {
		expect( REACH ).toBe( 'cbuild-reach' );
	} );

	it( 'is not asked for by the script on a page with no panel, which it still starts on', () => {
		const { $, ready } = jQuery();
		const heard: string[] = [];
		const win = {
			document: document.implementation.createHTMLDocument( '' ),
			jQuery: $,
			location: { hash: '#cbuild_part_specs' },
			addEventListener: ( type: string ) => heard.push( type ),
		} as unknown as Window & { jQuery?: Query & PackQuery };
		start( win );
		ready[ 0 ]?.();
		expect( heard ).toEqual( [ 'hashchange' ] );
		expect( scripts( win.document ) ).toEqual( [] );
	} );

	it( 'is not loaded on a page with no panel', async () => {
		const bare = {
			document: document.implementation.createHTMLDocument( '' ),
		} as unknown as Window;
		await expect( kit( bare ) ).resolves.toBe( false );
	} );

	it( "is loaded on the press's way down, before a handler on what was pressed can stop it", () => {
		drawn();
		const win = host();
		opens( win );
		const tabLink = win.document.querySelector< HTMLElement >(
			'a[href="#cbuild_part_specs"]'
		)!;
		tabLink.addEventListener( 'click', ( event ) =>
			event.stopPropagation()
		);
		tabLink.click();
		expect( scripts( win.document ) ).toHaveLength( 1 );
	} );

	it( 'is loaded by a press once the script has started', () => {
		drawn();
		const win = host();
		start( win as Window & { jQuery?: Query & PackQuery } );
		win.document
			.querySelector< HTMLElement >( 'a[href="#cbuild_part_specs"]' )!
			.click();
		expect( scripts( win.document ) ).toHaveLength( 1 );
	} );

	it( 'is handed the field two frames after it loads, once React has drawn DataForm', async () => {
		drawn();
		const frames: FrameRequestCallback[] = [];
		vi.stubGlobal( 'requestAnimationFrame', ( run: FrameRequestCallback ) =>
			frames.push( run )
		);
		const handed = reached();
		const { $ } = jQuery();
		open( document, '#cbuild-spec-deck-length', $, () =>
			Promise.resolve( true )
		);
		await vi.waitFor( () => expect( frames ).toHaveLength( 1 ) );
		frames.splice( 0 ).forEach( ( run ) => run( 0 ) );
		expect( handed ).toEqual( [] );
		expect( frames ).toHaveLength( 1 );
		frames.splice( 0 ).forEach( ( run ) => run( 0 ) );
		await vi.waitFor( () => expect( handed ).toHaveLength( 1 ) );
		vi.unstubAllGlobals();
	} );

	it( 'is handed the field at once on a page with no window to draw in', async () => {
		drawn();
		const page = document.implementation.createHTMLDocument( '' );
		page.body.innerHTML = document.body.innerHTML;
		const handed: Element[] = [];
		page.addEventListener( REACH, ( event ) =>
			handed.push( event.target as Element )
		);
		const { $ } = jQuery();
		open( page, '#cbuild-spec-deck-length', $, () =>
			Promise.resolve( true )
		);
		await vi.waitFor( () => expect( handed ).toHaveLength( 1 ) );
	} );
} );
