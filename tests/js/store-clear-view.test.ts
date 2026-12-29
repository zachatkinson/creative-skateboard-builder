/**
 * The builder's store (D-148), private and locked.
 * Keeping the control in focus clear of what covers the page, the phone bar and the stage that sticks on top,
 * and measuring the two for the stylesheet.
 */
import { describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import { actions, defined, state, stuck } from './support/store';
import { reset } from '../../assets/src/builder/reset';
import { reveal } from '../../assets/src/builder/clearance';
import { putBack } from './support/put-back';

describe( 'keeping focus clear of the phone bar', () => {
	function page( barTop: number ): {
		below: HTMLButtonElement;
		scrolled: string[];
	} {
		document.body.innerHTML = `
			<div class="cbuild">
				<button class="below">Next</button>
				<div class="cbuild-bar"><button class="in-bar">Next</button></div>
			</div>`;
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const scrolled: string[] = [];
		const box = ( top: number, bottom: number ) => () =>
			( { top, bottom, width: 320, height: bottom - top } ) as DOMRect;
		const bar = document.querySelector< HTMLElement >( '.cbuild-bar' )!;
		bar.getBoundingClientRect = box( barTop, barTop + 68 );
		bar.getClientRects = () =>
			( barTop < 0 ? [] : [ {} ] ) as unknown as DOMRectList;
		const below = document.querySelector< HTMLButtonElement >( '.below' )!;
		below.getBoundingClientRect = box( 600, 644 );
		below.scrollIntoView = ( options ) =>
			scrolled.push( JSON.stringify( options ) );
		return { below, scrolled };
	}

	it( 'brings a control the bar covers into view above it', () => {
		const { below, scrolled } = page( 632 );
		reveal( { target: below } as unknown as FocusEvent );
		expect( scrolled ).toEqual( [ '{"block":"nearest"}' ] );
	} );

	// #355: WebKit at 320 by 180, the stage and the bar static, left a card's radio reached by Tab wholly below the
	// screen. Focus that lands on a control no pixel of which is on the screen brings it in; one partly seen, as a
	// press lands on, is left where the shopper put it.
	it( 'brings a control wholly off the screen into view where the browser has not, and leaves one partly seen', () => {
		let { below, scrolled } = page( -1 );
		const height = Object.getOwnPropertyDescriptor( window, 'innerHeight' );
		Object.defineProperty( window, 'innerHeight', {
			value: 180,
			configurable: true,
		} );
		try {
			reveal( { target: below } as unknown as FocusEvent );
			expect( scrolled ).toEqual( [ '{"block":"nearest"}' ] );
			( { below, scrolled } = page( -1 ) );
			below.getBoundingClientRect = () =>
				( {
					top: 150,
					bottom: 194,
					width: 320,
					height: 44,
				} ) as DOMRect;
			reveal( { target: below } as unknown as FocusEvent );
			expect( scrolled, 'a control partly seen' ).toEqual( [] );
			// The edges: a box that ends where the screen starts, or starts where it ends, has no pixel on it; a
			// box with a height and no width still has a place.
			for ( const [ top, bottom, width ] of [
				[ -44, 0, 320 ],
				[ 180, 224, 320 ],
				[ 600, 644, 0 ],
			] as const ) {
				( { below, scrolled } = page( -1 ) );
				below.getBoundingClientRect = () =>
					( { top, bottom, width, height: bottom - top } ) as DOMRect;
				reveal( { target: below } as unknown as FocusEvent );
				expect( scrolled, `${ top } to ${ bottom }` ).toEqual( [
					'{"block":"nearest"}',
				] );
			}
			// A control off the screen that is not the builder's is left to its own page.
			( { below, scrolled } = page( -1 ) );
			document.body.append( below );
			reveal( { target: below } as unknown as FocusEvent );
			expect( scrolled, 'outside the builder' ).toEqual( [] );
		} finally {
			if ( height ) {
				Object.defineProperty( window, 'innerHeight', height );
			} else {
				Reflect.deleteProperty( window, 'innerHeight' );
			}
		}
	} );

	it( 'leaves a control the bar does not cover, the bar itself, and a page with no bar alone', () => {
		let { below, scrolled } = page( 650 );
		reveal( { target: below } as unknown as FocusEvent );
		expect( scrolled ).toEqual( [] );
		( { below, scrolled } = page( -1 ) );
		reveal( { target: below } as unknown as FocusEvent );
		// The bar is not shown at this width.
		expect( scrolled ).toEqual( [] );
		const inBar = document.querySelector( '.in-bar' )!;
		reveal( { target: inBar } as unknown as FocusEvent );
		reveal( { target: document } as unknown as FocusEvent );
		expect( scrolled ).toEqual( [] );
	} );

	// D-296: the builder's pieces are regions of their own, so init runs in one of them: the root around it takes the
	// focusin, and a focus anywhere in the builder is brought clear of the bar.
	it( 'brings a control the bar covers into view when it takes focus, from a region inside the builder', () => {
		const { below, scrolled } = page( 632 );
		const region = document.createElement( 'p' );
		document.querySelector( '.cbuild' )!.append( region );
		setElement( region );
		// jsdom has no layout: init fits the bar, which asks what is under its foot.
		Object.defineProperty( document, 'elementsFromPoint', {
			value: () => [],
			configurable: true,
		} );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();

		below.dispatchEvent( new FocusEvent( 'focusin', { bubbles: true } ) );
		expect( scrolled.length ).toBeGreaterThan( 0 );
		expect(
			scrolled.every( ( said ) => '{"block":"nearest"}' === said )
		).toBe( true );
		// A focus outside the builder is no concern of its own.
		const outside = document.createElement( 'button' );
		const main = document.createElement( 'main' );

		main.append( outside );
		document.body.append( main );
		outside.scrollIntoView = () => scrolled.push( 'outside' );
		outside.getBoundingClientRect = () =>
			( { top: 600, bottom: 644 } ) as DOMRect;
		outside.dispatchEvent( new FocusEvent( 'focusin', { bubbles: true } ) );
		expect( scrolled ).not.toContain( 'outside' );
	} );

	it( 'says on the builder whether an answer is awaited, from a region inside it', () => {
		page( 650 );
		const region = document.createElement( 'p' );
		document.querySelector( '.cbuild' )!.append( region );
		setElement( region );
		const busy = (
			defined.definition as { callbacks: { busy: () => void } }
		 ).callbacks.busy;
		state.pending = true;
		busy();
		expect(
			document.querySelector( '.cbuild' )!.getAttribute( 'aria-busy' )
		).toBe( 'true' );
		state.pending = false;
		busy();
		expect(
			document.querySelector( '.cbuild' )!.getAttribute( 'aria-busy' )
		).toBe( 'false' );
		// Outside a builder there is nothing to say it on, and nothing throws.
		const loose = document.createElement( 'p' );
		document.body.append( loose );
		setElement( loose );
		expect( busy ).not.toThrow();
		setElement( null );
		expect( busy ).not.toThrow();
	} );

	it( 'marks the builder ready from its last region, and nothing outside one', () => {
		page( 650 );
		const bar = document.querySelector< HTMLElement >( '.cbuild-bar' )!;
		setElement( bar );
		const ready = (
			defined.definition as { callbacks: { ready: () => void } }
		 ).callbacks.ready;
		ready();
		// A bare mark, as the server writes a boolean attribute.
		expect(
			document.querySelector( '.cbuild' )!.getAttribute( 'data-ready' )
		).toBe( '' );
		const loose = document.createElement( 'p' );
		document.body.append( loose );
		setElement( loose );
		expect( ready ).not.toThrow();
		expect( loose.hasAttribute( 'data-ready' ) ).toBe( false );
		setElement( null );
		expect( ready ).not.toThrow();
	} );

	// Firefox scrolls a focused control only once it leaves the screen: a card under what the dimmed Next says, above
	// the bar's own top, stayed there (D-388).
	it( 'brings a control under what the bar says over itself into view, and not while it says nothing', () => {
		for ( const said of [ 'cbuild-bar__missing', 'cbuild__limited' ] ) {
			let { below, scrolled } = page( 650 );
			const bar = document.querySelector< HTMLElement >( '.cbuild-bar' )!;
			const line = document.createElement( 'p' );
			line.className = said;
			bar.prepend( line );
			line.getBoundingClientRect = () =>
				( { top: 610, bottom: 642, height: 32 } ) as DOMRect;
			reveal( { target: below } as unknown as FocusEvent );
			expect( scrolled, `${ said }` ).toEqual( [
				'{"block":"nearest"}',
			] );
			( { below, scrolled } = page( 650 ) );
			const empty = document.createElement( 'p' );
			empty.className = said;
			document.querySelector( '.cbuild-bar' )!.prepend( empty );
			// Hidden, a line has no box at all.
			empty.getBoundingClientRect = () =>
				( { top: 0, bottom: 0, height: 0 } ) as DOMRect;
			reveal( { target: below } as unknown as FocusEvent );
			expect( scrolled, `${ said }, empty` ).toEqual( [] );
		}
	} );

	it( "leaves a control whose foot meets the bar's top alone", () => {
		const { below, scrolled } = page( 644 );
		reveal( { target: below } as unknown as FocusEvent );
		expect( scrolled ).toEqual( [] );
	} );

	it( 'scrolls nothing, and throws nothing, where no builder was found', () => {
		const { below, scrolled } = page( 632 );
		reset();
		expect( () =>
			reveal( { target: below } as unknown as FocusEvent )
		).not.toThrow();
		expect( scrolled ).toEqual( [] );
	} );
} );

describe( 'keeping focus clear of the stage that sticks on top', () => {
	function page( position: string ): {
		under: HTMLButtonElement;
		inside: HTMLButtonElement;
		scrolled: string[];
	} {
		document.body.innerHTML = `
			<div class="cbuild">
				<div class="cbuild__stage"><button class="inside">Show the top</button></div>
				<button class="under">Deck 8</button>
			</div>`;
		setElement( document.querySelector< HTMLElement >( '.cbuild' )! );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const scrolled: string[] = [];
		const stage =
			document.querySelector< HTMLElement >( '.cbuild__stage' )!;
		stage.getBoundingClientRect = () =>
			( { top: 0, bottom: 300 } ) as DOMRect;
		const real = window.getComputedStyle.bind( window );
		vi.spyOn( window, 'getComputedStyle' ).mockImplementation(
			( element ) =>
				element === stage
					? ( { position } as CSSStyleDeclaration )
					: real( element )
		);
		const under = document.querySelector< HTMLButtonElement >( '.under' )!;
		under.getBoundingClientRect = () =>
			( { top: 250, bottom: 294 } ) as DOMRect;
		const inside =
			document.querySelector< HTMLButtonElement >( '.inside' )!;
		inside.getBoundingClientRect = () =>
			( { top: 10, bottom: 54 } ) as DOMRect;
		for ( const button of [ under, inside ] ) {
			button.scrollIntoView = ( options ) =>
				scrolled.push( JSON.stringify( options ) );
		}
		return { under, inside, scrolled };
	}

	it( 'brings a control the stuck stage covers into view below it', () => {
		const { under, scrolled } = page( 'sticky' );
		reveal( { target: under } as unknown as FocusEvent );
		expect( scrolled ).toEqual( [ '{"block":"nearest"}' ] );
	} );

	it( 'leaves a control in the stage, and one under a stage that scrolls with the page, alone', () => {
		let { under, inside, scrolled } = page( 'sticky' );
		reveal( { target: inside } as unknown as FocusEvent );
		expect( scrolled ).toEqual( [] );
		( { under, inside, scrolled } = page( 'static' ) );
		reveal( { target: under } as unknown as FocusEvent );
		expect( scrolled ).toEqual( [] );
	} );

	it( 'leaves a control that starts where the stuck stage ends alone', () => {
		const { under, scrolled } = page( 'sticky' );
		under.getBoundingClientRect = () =>
			( { top: 300, bottom: 344 } ) as DOMRect;
		reveal( { target: under } as unknown as FocusEvent );
		expect( scrolled ).toEqual( [] );
	} );
} );

describe( 'measuring the bar and the stage', () => {
	function builder(): HTMLElement {
		document.body.innerHTML = `
			<div class="cbuild">
				<div class="cbuild__stage"></div>
				<div class="cbuild-bar"></div>
			</div>`;
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		setElement( root );
		return root;
	}

	/**
	 * Draw the bar and the stage at a height from the top of the screen, as tall as it, with nothing over the page's
	 * points.
	 *
	 * @param elements The bar and the stage.
	 * @param height   Their height now.
	 */
	function drawn( elements: HTMLElement[], height: () => number ): void {
		for ( const element of elements ) {
			element.getClientRects = () => [ {} ] as unknown as DOMRectList;
			element.getBoundingClientRect = () =>
				( { top: 0, bottom: height(), height: height() } ) as DOMRect;
		}
		Object.defineProperty( document, 'elementsFromPoint', {
			value: () => [],
			configurable: true,
		} );
	}

	/**
	 * A resize observer that keeps what it watches and its callback, which a test calls with the elements resized.
	 */
	function observed(): {
		watched: Element[];
		resized: ( ...elements: Element[] ) => void;
		heard: ( ...elements: Element[] ) => void;
	} {
		const watched: Element[] = [];
		let again: ( entries: Array< { target: Element } > ) => void = () =>
			undefined;
		let made = 0;
		vi.stubGlobal(
			'ResizeObserver',
			class {
				constructor(
					callback: ( entries: Array< { target: Element } > ) => void
				) {
					made++;
					again = callback;
				}
				observe( element: Element ): void {
					watched.push( element );
				}
			}
		);
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		// One observer for the bar and the stage, so their sizes are read before either is written (D-3170).
		expect( made, 'observers made' ).toBe( 1 );
		return {
			watched,
			heard: ( ...elements ) =>
				again( elements.map( ( target ) => ( { target } ) ) ),
			resized: ( ...elements ) => {
				again( elements.map( ( target ) => ( { target } ) ) );
				vi.advanceTimersToNextFrame();
			},
		};
	}

	it( 'measures the bar and the stage again whenever either changes size, and only the one that did', () => {
		const root = builder();
		const { watched, resized } = observed();
		expect( watched.map( ( one ) => one.className ) ).toEqual( [
			'cbuild-bar',
			'cbuild__stage',
		] );
		const page = document.documentElement.style;
		page.removeProperty( '--cbuild-bar-size' );
		page.removeProperty( '--cbuild-stage-size' );
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		const stage = root.querySelector< HTMLElement >( '.cbuild__stage' )!;
		for ( const element of [ bar, stage ] ) {
			element.getClientRects = () => [ {} ] as unknown as DOMRectList;
			element.getBoundingClientRect = () =>
				( { height: 120.2 } ) as DOMRect;
		}
		vi.spyOn( window, 'getComputedStyle' ).mockImplementation(
			() => ( { position: 'sticky', top: '8px' } ) as CSSStyleDeclaration
		);
		resized( stage );
		expect( page.getPropertyValue( '--cbuild-stage-size' ) ).toBe(
			'129px'
		);
		expect(
			page.getPropertyValue( '--cbuild-bar-size' ),
			'the bar untouched'
		).toBe( '' );
		page.removeProperty( '--cbuild-stage-size' );
		resized( bar );
		expect( page.getPropertyValue( '--cbuild-bar-size' ) ).toBe( '121px' );
		expect(
			page.getPropertyValue( '--cbuild-stage-size' ),
			'the stage untouched'
		).toBe( '' );
		resized( bar, stage );
		expect( page.getPropertyValue( '--cbuild-bar-size' ) ).toBe( '121px' );
	} );

	// The 1.13.0 whole read's F3-2: a resize observer delivers a first observation for each box it is given, which
	// init has just measured; where the sizes are still what init kept, that delivery writes nothing again.
	it( 'writes nothing again at the observer’s first delivery where the sizes are still what init kept', () => {
		const root = builder();
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		const stage = root.querySelector< HTMLElement >( '.cbuild__stage' )!;
		let height = 70;
		drawn( [ bar, stage ], () => height );
		vi.spyOn( window, 'getComputedStyle' ).mockImplementation(
			() => ( { position: 'sticky', top: '0px' } ) as CSSStyleDeclaration
		);
		const { resized } = observed();
		const page = document.documentElement.style;
		expect( page.getPropertyValue( '--cbuild-bar-size' ) ).toBe( '70px' );
		const written = vi.spyOn( page, 'setProperty' );
		const frames = vi.spyOn( window, 'requestAnimationFrame' );
		resized( bar, stage );
		expect( frames, 'no frame asked for' ).not.toHaveBeenCalled();
		expect( written, 'nothing written' ).not.toHaveBeenCalled();
		// Only the first delivery is init's: a later one with the same sizes is kept as before.
		resized( bar );
		expect( frames ).toHaveBeenCalledOnce();
		// A first delivery whose sizes changed since init is kept: the test above.
		height = 90;
		resized( bar );
		expect( page.getPropertyValue( '--cbuild-bar-size' ) ).toBe( '90px' );
	} );

	// #338 (D-3173, D-3221): the two sizes are registered not to inherit, so the graphic editor, whose room reads both
	// (--cbuild-graphic-room), is given them where it reads them, as the page's root is, and loses them as it does.
	it( 'keeps both sizes on the graphic editor too, which reads them for its room', () => {
		document.body.innerHTML = `
			<div class="cbuild">
				<div class="cbuild__stage"></div>
				<div class="cbuild-graphic__editor" hidden></div>
				<div class="cbuild-bar"></div>
			</div>`;
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		setElement( root );
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		const stage = root.querySelector< HTMLElement >( '.cbuild__stage' )!;
		const editor = root.querySelector< HTMLElement >(
			'.cbuild-graphic__editor'
		)!;
		let height = 80;
		drawn( [ bar, stage ], () => height );
		let position = 'sticky';
		vi.spyOn( window, 'getComputedStyle' ).mockImplementation(
			() => ( { position, top: '0px' } ) as CSSStyleDeclaration
		);
		const { resized } = observed();
		const page = document.documentElement.style;
		const kept = ( style: CSSStyleDeclaration ): string[] => [
			style.getPropertyValue( '--cbuild-bar-size' ),
			style.getPropertyValue( '--cbuild-stage-size' ),
		];
		expect( kept( editor.style ), 'once the script runs' ).toEqual( [
			'80px',
			'80px',
		] );
		height = 100;
		resized( bar, stage );
		expect( kept( editor.style ), 'after a resize' ).toEqual( [
			'100px',
			'100px',
		] );
		expect( kept( page ) ).toEqual( [ '100px', '100px' ] );
		position = 'static';
		resized( bar, stage );
		expect( kept( editor.style ), 'with nothing sticking' ).toEqual( [
			'',
			'0px',
		] );
		expect( kept( page ) ).toEqual( [ '', '0px' ] );
	} );

	// D-3170: the sizes are kept in the frame after the one the resize is drawn in, so the press's own frame paints
	// without the page's restyle, and resizes heard before that frame are kept once.
	it( 'keeps the sizes in the next frame, once for every resize heard before it', () => {
		const root = builder();
		const { heard } = observed();
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		const stage = root.querySelector< HTMLElement >( '.cbuild__stage' )!;
		for ( const element of [ bar, stage ] ) {
			element.getClientRects = () => [ {} ] as unknown as DOMRectList;
			element.getBoundingClientRect = () =>
				( { top: 0, bottom: 80, height: 80 } ) as DOMRect;
		}
		vi.spyOn( window, 'getComputedStyle' ).mockImplementation(
			() => ( { position: 'sticky', top: '0px' } ) as CSSStyleDeclaration
		);
		vi.advanceTimersToNextFrame();
		const page = document.documentElement.style;
		page.removeProperty( '--cbuild-bar-size' );
		page.removeProperty( '--cbuild-stage-size' );
		const write = vi.spyOn( page, 'setProperty' );
		const frames = vi.spyOn( window, 'requestAnimationFrame' );
		heard( stage );
		heard( bar );
		expect( frames, 'one frame asked for' ).toHaveBeenCalledTimes( 1 );
		expect(
			write,
			'nothing in the frame the resize is drawn in'
		).not.toHaveBeenCalled();
		vi.advanceTimersToNextFrame();
		expect( page.getPropertyValue( '--cbuild-bar-size' ) ).toBe( '80px' );
		expect( page.getPropertyValue( '--cbuild-stage-size' ) ).toBe( '80px' );
		expect( write ).toHaveBeenCalledTimes( 2 );
		vi.advanceTimersToNextFrame();
		expect( write, 'nothing more without a resize' ).toHaveBeenCalledTimes(
			2
		);
		heard( bar );
		vi.advanceTimersToNextFrame();
		expect( write, 'the bar alone, heard again' ).toHaveBeenCalledTimes(
			3
		);
	} );

	// D-3170: a focus that comes while the sizes wait for their frame is brought clear with them kept first, so the
	// scroll honours the bar as it is drawn.
	it( 'keeps the sizes waiting for their frame before it brings the control focus comes to clear', () => {
		const root = builder();
		const { heard } = observed();
		vi.advanceTimersToNextFrame();
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		bar.getClientRects = () => [ {} ] as unknown as DOMRectList;
		bar.getBoundingClientRect = () =>
			( { top: 700, bottom: 780, height: 80 } ) as DOMRect;
		vi.spyOn( window, 'getComputedStyle' ).mockImplementation(
			() => ( { position: 'sticky', top: '0px' } ) as CSSStyleDeclaration
		);
		const card = document.createElement( 'button' );
		root.prepend( card );
		card.getBoundingClientRect = () =>
			( { top: 660, bottom: 740, height: 80 } ) as DOMRect;
		const page = document.documentElement.style;
		const kept: string[] = [];
		card.scrollIntoView = () =>
			kept.push( page.getPropertyValue( '--cbuild-bar-size' ) );
		page.removeProperty( '--cbuild-bar-size' );
		page.removeProperty( '--cbuild-stage-size' );
		heard( bar );
		reveal( { target: card } as unknown as FocusEvent );
		expect( kept ).toEqual( [ '80px' ] );
		expect(
			page.getPropertyValue( '--cbuild-stage-size' ),
			'the stage, which did not change size, untouched'
		).toBe( '' );
		// Kept once: the frame has nothing left to write.
		const write = vi.spyOn( page, 'setProperty' );
		vi.advanceTimersToNextFrame();
		expect( write ).not.toHaveBeenCalled();
		reveal( { target: card } as unknown as FocusEvent );
		expect( write, 'nothing waits' ).not.toHaveBeenCalled();
	} );

	// D-3170: a part's first press grows a bare stage as the bar changes (D-3150). Each size written is a custom
	// property on the page's root, which the browser restyles whole at the next read: two observers, each reading after
	// the other's write, restyled the page twice inside the press, about 28 ms at a CPU slowed four times.
	it( 'reads the bar and the stage before it writes either, when both change size at once', () => {
		const root = builder();
		const { resized } = observed();
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		const stage = root.querySelector< HTMLElement >( '.cbuild__stage' )!;
		const said: string[] = [];
		for ( const element of [ bar, stage ] ) {
			element.getClientRects = () => {
				said.push( 'read' );
				return [ {} ] as unknown as DOMRectList;
			};
			element.getBoundingClientRect = () => {
				said.push( 'read' );
				return { top: 0, bottom: 120, height: 120 } as DOMRect;
			};
		}
		vi.spyOn( window, 'getComputedStyle' ).mockImplementation( () => {
			said.push( 'read' );
			return { position: 'sticky', top: '0px' } as CSSStyleDeclaration;
		} );
		const page = document.documentElement.style;
		const write = vi
			.spyOn( page, 'setProperty' )
			.mockImplementation( () => said.push( 'write' ) );
		resized( bar, stage );
		expect( write ).toHaveBeenCalledTimes( 2 );
		expect( said.indexOf( 'write' ), 'the first write' ).toBe(
			said.lastIndexOf( 'read' ) + 1
		);
	} );

	it( 'measures the bar again when what the dimmed Next says over it changes size', () => {
		const root = builder();
		root.querySelector( '.cbuild-bar' )!.innerHTML =
			'<div class="cbuild-bar__actions"><p class="cbuild-bar__missing"></p></div>';
		const watched: string[] = [];
		vi.stubGlobal(
			'ResizeObserver',
			class {
				observe( element: Element ): void {
					watched.push( element.className );
				}
			}
		);
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		expect( watched ).toEqual( [
			'cbuild-bar',
			'cbuild-bar__missing',
			'cbuild__stage',
		] );
	} );

	// The auditor's third pass on M12: the limit's line comes 10 s after a press, over a card picked with Space just
	// above the bar, which keeps focus. As the line takes its height the card in focus is brought clear (D-383).
	it( 'brings the control in focus clear when a line over the bar takes its height, and nothing else', () => {
		const root = builder();
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		bar.innerHTML =
			'<p class="cbuild__limited"></p><button class="in-bar">Next</button>';
		const card = document.createElement( 'input' );
		card.type = 'radio';
		root.prepend( card );
		const watched: Array<
			( entries: Array< { target: Element } > ) => void
		> = [];
		vi.stubGlobal(
			'ResizeObserver',
			class {
				constructor(
					private again: (
						entries: Array< { target: Element } >
					) => void
				) {}
				observe(): void {
					watched.push( this.again );
				}
			}
		);
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const line = bar.querySelector< HTMLElement >( '.cbuild__limited' )!;
		bar.getClientRects = () => [ {} ] as unknown as DOMRectList;
		bar.getBoundingClientRect = () =>
			( { top: 700, bottom: 780, height: 80 } ) as DOMRect;
		line.getBoundingClientRect = () =>
			( { top: 700, bottom: 700, height: 0 } ) as DOMRect;
		card.getBoundingClientRect = () =>
			( { top: 560, bottom: 696, height: 136 } ) as DOMRect;
		const scrolled: string[] = [];
		// The bar sticks at the foot, as on a phone.
		vi.spyOn( window, 'getComputedStyle' ).mockImplementation(
			() => ( { position: 'sticky', top: '0px' } ) as CSSStyleDeclaration
		);
		const sizeAtScroll: string[] = [];
		card.scrollIntoView = ( options ) => {
			sizeAtScroll.push(
				document.documentElement.style.getPropertyValue(
					'--cbuild-bar-size'
				)
			);
			scrolled.push( JSON.stringify( options ) );
		};
		// Focus said without a focus event, which another test's listener on the page could take.
		let focused: Element = card;
		// The page's own focus back after the test, passed or not (TJS-29).
		putBack( document, 'activeElement' );
		Object.defineProperty( document, 'activeElement', {
			get: () => focused,
			configurable: true,
		} );
		watched[ 0 ]!( [ { target: line } ] );
		vi.advanceTimersToNextFrame();
		expect( scrolled, 'the line says nothing' ).toEqual( [] );
		line.getBoundingClientRect = () =>
			( { top: 630, bottom: 692, height: 62 } ) as DOMRect;
		watched[ 0 ]!( [ { target: line } ] );
		// At once, as the page is when the bar grew, and once the bar's size is kept for the scroll padding to honour
		// (D-3170): a frame later the shopper may have scrolled the card away on purpose.
		expect( scrolled ).toEqual( [ '{"block":"nearest"}' ] );
		expect( sizeAtScroll ).toEqual( [ '150px' ] );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).toHaveLength( 1 );
		// Focus in the bar, or nowhere in the builder, is left where it is.
		focused = bar.querySelector< HTMLElement >( '.in-bar' )!;
		watched[ 0 ]!( [ { target: line } ] );
		vi.advanceTimersToNextFrame();
		const outside = document.createElement( 'button' );
		document.body.append( outside );
		outside.getBoundingClientRect = card.getBoundingClientRect;
		outside.scrollIntoView = card.scrollIntoView;
		focused = outside;
		watched[ 0 ]!( [ { target: line } ] );
		vi.advanceTimersToNextFrame();
		expect( scrolled ).toHaveLength( 1 );
	} );

	it( 'measures once, and watches nothing, where the browser has no resize observer', () => {
		builder();
		vi.stubGlobal( 'ResizeObserver', undefined );
		expect( () =>
			(
				defined.definition as { callbacks: { init: () => void } }
			 ).callbacks.init()
		).not.toThrow();
		expect(
			document.documentElement.style.getPropertyValue(
				'--cbuild-stage-size'
			)
		).toBe( '0px' );
	} );

	it( "measures the bar's height once the script runs", () => {
		const root = builder();
		vi.stubGlobal( 'ResizeObserver', undefined );
		stuck( root );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		const page = document.documentElement.style;
		expect( page.getPropertyValue( '--cbuild-bar-size' ) ).toBe( '70px' );
	} );

	it( 'watches only the bar or the stage the page has', () => {
		const watched: string[] = [];
		vi.stubGlobal(
			'ResizeObserver',
			class {
				// As a browser's: anything but an element is refused.
				observe( element: unknown ): void {
					if ( ! ( element instanceof Element ) ) {
						throw new TypeError( 'Not an element.' );
					}
					watched.push( element.className );
				}
			}
		);
		const init = (
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init;
		for ( const only of [ '.cbuild-bar', '.cbuild__stage' ] ) {
			builder().querySelector( only )!.remove();
			expect( () => init() ).not.toThrow();
		}
		expect( watched ).toEqual( [ 'cbuild__stage', 'cbuild-bar' ] );
	} );

	// D-163: a theme's `overflow: hidden` around the builder would keep the bar from sticking.
	it( 'fits the bar into the theme once the script runs, and again when the screen changes', () => {
		document.body.innerHTML = `
			<div class="site" style="overflow-x: hidden">
				<div class="cbuild"><div class="cbuild-bar"></div></div>
			</div>`;
		const site = document.querySelector< HTMLElement >( '.site' )!;
		const root = document.querySelector< HTMLElement >( '.cbuild' )!;
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		bar.getClientRects = () => [ {} ] as unknown as DOMRectList;
		Object.defineProperty( document, 'elementsFromPoint', {
			value: () => [],
			configurable: true,
		} );
		setElement( root );
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		expect( site.style.overflowX ).toBe( 'clip' );

		site.style.overflowX = 'hidden';
		actions.fit();
		vi.advanceTimersToNextFrame();
		expect( site.style.overflowX ).toBe( 'clip' );
	} );

	// The 1.13.0 whole read's F3-6: iOS Safari fires resize as its toolbars collapse while the shopper scrolls, so the
	// fit and the bar's size are read once in the next frame, however many came in it.
	it( 'fits and measures once in the next frame, however many times the screen changed in it', () => {
		const root = builder();
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		stuck( root );
		const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
		const read = vi.spyOn( bar, 'getBoundingClientRect' );
		actions.fit();
		actions.fit();
		actions.fit();
		expect( read ).not.toHaveBeenCalled();
		vi.advanceTimersToNextFrame();
		const once = read.mock.calls.length;
		expect( once ).toBeGreaterThan( 0 );
		actions.fit();
		actions.fit();
		vi.advanceTimersToNextFrame();
		expect( read ).toHaveBeenCalledTimes( once * 2 );
	} );

	it( 'fits nothing, and throws nothing, when the screen changes where no builder was found', () => {
		actions.fit();
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
	} );

	it( 'fits and measures the bar again when the screen changes', () => {
		const root = builder();
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();
		stuck( root );
		actions.fit();
		vi.advanceTimersToNextFrame();
		expect(
			document.documentElement.style.getPropertyValue(
				'--cbuild-bar-size'
			)
		).toBe( '70px' );
	} );
} );
