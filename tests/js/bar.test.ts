/**
 * The phone bar's place among a theme's layout (D-163): an ancestor's `overflow: hidden` becomes `clip`, so the bar
 * can stick, and a theme's own bar fixed to the foot of the screen is measured, so the builder's sits above it. The
 * browser test runs both on Storefront, which does both.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { fit, taken, unclip } from '../../assets/src/builder/bar';
import { OVER, above, size, stage } from '../../assets/src/builder/bar-room';
import { putBack } from './support/put-back';

// What a test gives the document to find under the pointer is put back after it, passed or not (TJS-29).
beforeEach( () => {
	putBack( document, 'elementsFromPoint' );
} );

/**
 * A page: the builder, with its bar, inside two wrappers.
 *
 * @param outer The outer wrapper's style.
 * @param inner The inner wrapper's style.
 */
function page( outer: string, inner: string ) {
	document.body.innerHTML = `<div id="outer" style="${ outer }"><div id="inner" style="${ inner }"><div class="cbuild"><div class="cbuild-bar"></div></div></div></div><nav id="theme-bar"></nav>`;
	return {
		root: document.querySelector( '.cbuild' ) as HTMLElement,
		outer: document.getElementById( 'outer' ) as HTMLElement,
		inner: document.getElementById( 'inner' ) as HTMLElement,
		theme: document.getElementById( 'theme-bar' ) as HTMLElement,
	};
}

/**
 * Give an element a box on the screen.
 *
 * @param node   The element.
 * @param top    Its top.
 * @param height Its height.
 */
function box( node: Element, top: number, height: number ) {
	vi.spyOn( node, 'getBoundingClientRect' ).mockReturnValue(
		DOMRect.fromRect( { x: 0, y: top, width: 390, height } )
	);
}

afterEach( () => {
	vi.restoreAllMocks();
	document.documentElement.removeAttribute( 'style' );
	document.body.removeAttribute( 'style' );
} );

describe( 'unclip', () => {
	it( "turns an ancestor's hidden overflow to clip, each axis as it was, and keeps a block's formatting context", () => {
		const { root, outer, inner } = page(
			'overflow-x: hidden',
			'display: flex; overflow: hidden'
		);
		unclip( root );
		expect( outer.style.overflowX ).toBe( 'clip' );
		expect( outer.style.overflowY ).toBe( '' );
		expect( outer.style.display ).toBe( 'flow-root' );
		expect( inner.style.overflowX ).toBe( 'clip' );
		expect( inner.style.overflowY ).toBe( 'clip' );
		expect( inner.style.display ).toBe( 'flex' );
	} );

	it( 'leaves an ancestor that clips nothing, or scrolls, as it is, and the page root too', () => {
		const { root, outer, inner } = page( '', 'overflow-y: auto' );
		document.documentElement.style.overflowX = 'hidden';
		unclip( root );
		expect( outer.getAttribute( 'style' ) ).toBe( '' );
		expect( inner.getAttribute( 'style' ) ).toBe( 'overflow-y: auto' );
		expect( document.documentElement.style.overflowX ).toBe( 'hidden' );
	} );

	it( 'clips only the axis an ancestor hides', () => {
		const { root, outer } = page( 'overflow-y: hidden', '' );
		unclip( root );
		expect( outer.style.overflowY ).toBe( 'clip' );
		expect( outer.style.overflowX ).toBe( '' );
	} );

	it( 'is nothing to do in a document with no window', () => {
		const other = document.implementation.createHTMLDocument( '' );
		other.body.innerHTML =
			'<div style="overflow: hidden"><div class="cbuild"></div></div>';
		const root = other.querySelector( '.cbuild' ) as HTMLElement;
		expect( () => unclip( root ) ).not.toThrow();
		expect( root.parentElement?.style.overflow ).toBe( 'hidden' );
	} );
} );

describe( 'taken', () => {
	it( "measures the tallest fixed bar of the theme's at the foot of the screen, by its own box or an ancestor's", () => {
		const { root, theme } = page( '', '' );
		theme.style.position = 'fixed';
		theme.innerHTML = '<a id="link">Cart</a>';
		const link = document.getElementById( 'link' ) as HTMLElement;
		box( theme, window.innerHeight - 67.5, 67.5 );
		document.elementsFromPoint = vi.fn( () => [
			link,
			root,
			document.body,
		] );
		expect( taken( root ) ).toBe( 68 );
		expect( document.elementsFromPoint ).toHaveBeenCalledWith(
			window.innerWidth * 0.5,
			window.innerHeight - 1
		);
	} );

	it( "counts nothing of the builder's own, nothing that is not fixed, nothing above the foot and nothing half the screen tall", () => {
		const { root, theme, outer } = page( '', '' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		bar.style.position = 'fixed';
		box( bar, window.innerHeight - 60, 60 );
		box( outer, window.innerHeight - 60, 60 );
		theme.style.position = 'fixed';
		box( theme, 0, window.innerHeight );
		document.elementsFromPoint = vi.fn( () => [ bar, outer, theme ] );
		expect( taken( root ) ).toBe( 0 );

		box( theme, window.innerHeight - 100, 90 );
		expect( taken( root ) ).toBe( 0 );
	} );

	it( 'counts a bar whose foot is the last pixel row of the screen, and not one exactly half the screen tall', () => {
		const { root, theme } = page( '', '' );
		theme.style.position = 'fixed';
		document.elementsFromPoint = vi.fn( () => [ theme ] );
		box( theme, window.innerHeight - 51, 50 );
		expect( taken( root ) ).toBe( 51 );

		box( theme, window.innerHeight / 2, window.innerHeight / 2 );
		expect( taken( root ) ).toBe( 0 );
	} );

	it( 'never counts the page itself, fixed as a theme may fix it while a menu is open', () => {
		const { root, theme } = page( '', '' );
		document.documentElement.style.position = 'fixed';
		box( document.documentElement, window.innerHeight - 50, 50 );
		document.elementsFromPoint = vi.fn( () => [ theme ] );
		expect( taken( root ) ).toBe( 0 );
	} );

	it( 'is nothing taken in a document with no window', () => {
		const other = document.implementation.createHTMLDocument( '' );
		other.body.innerHTML = '<div class="cbuild"></div>';
		expect( taken( other.querySelector( '.cbuild' ) as HTMLElement ) ).toBe(
			0
		);
	} );
} );

describe( 'fit', () => {
	it( "sets the theme's bar's height on the page while the builder's bar is shown, and takes it away after", () => {
		const { root, theme, outer } = page( 'overflow-x: hidden', '' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		const shown = vi
			.spyOn( bar, 'getClientRects' )
			.mockReturnValue( [ new DOMRect() ] as unknown as DOMRectList );
		theme.style.position = 'fixed';
		box( theme, window.innerHeight - 50, 50 );
		document.elementsFromPoint = vi.fn( () => [ theme ] );
		fit( root );
		expect(
			document.documentElement.style.getPropertyValue(
				'--cbuild-bar-offset'
			)
		).toBe( '50px' );
		expect( outer.style.overflowX ).toBe( 'clip' );

		document.elementsFromPoint = vi.fn( () => [] );
		fit( root );
		expect(
			document.documentElement.style.getPropertyValue(
				'--cbuild-bar-offset'
			)
		).toBe( '' );

		document.documentElement.style.setProperty(
			'--cbuild-bar-offset',
			'50px'
		);
		shown.mockReturnValue( [] as unknown as DOMRectList );
		fit( root );
		expect(
			document.documentElement.style.getPropertyValue(
				'--cbuild-bar-offset'
			)
		).toBe( '' );
	} );
} );

// D-272: the bar is as tall as its lines make it: the total, the estimate, and Back and Next on a row of their own
// where they do not fit beside the total. The page's scroll padding reads its height, so focus stays clear of it.
// S5-4 (the 1.6.0 audit): what the bar says over itself is counted in one place, for the page's scroll padding and the
// focused control's clearance alike.
describe( 'above', () => {
	it( 'rises to the highest line the bar says over itself, and counts none that is empty or hidden', () => {
		const { root } = page( '', '' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		bar.innerHTML =
			'<p class="cbuild-bar__missing"></p><p class="cbuild__limited"></p>';
		const [ missing, limited ] = bar.querySelectorAll( OVER );
		box( bar, 600, 150 );
		box( missing!, 0, 0 );
		box( limited!, 0, 0 );
		expect( above( bar ), 'nothing said' ).toBe( 0 );
		box( missing!, 560, 40 );
		expect( above( bar ) ).toBe( 40 );
		box( limited!, 520, 40 );
		expect( above( bar ), 'the limit’s line, higher' ).toBe( 80 );
	} );
} );

describe( 'size', () => {
	const read = () =>
		document.documentElement.style.getPropertyValue( '--cbuild-bar-size' );

	it( "sets the bar's height on the page while it sticks over the page, and takes it away when it doesn't", () => {
		const { root } = page( '', '' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		const shown = vi
			.spyOn( bar, 'getClientRects' )
			.mockReturnValue( [ new DOMRect() ] as unknown as DOMRectList );
		box( bar, 600, 149.5 );
		bar.style.position = 'sticky';
		size( root );
		expect( read() ).toBe( '150px' );

		// Pinned under the panel on a desktop, it is in the page's flow and covers nothing.
		bar.style.position = 'static';
		size( root );
		expect( read() ).toBe( '' );

		bar.style.position = 'sticky';
		size( root );
		shown.mockReturnValue( [] as unknown as DOMRectList );
		size( root );
		expect( read(), 'no bar shown' ).toBe( '' );
	} );

	// What a press of the dimmed Next says sits over the bar, so focus stays clear of it too while it says something
	// (WCAG 2.4.11; M11 audit, finding 7).
	it( 'counts what the dimmed Next says over the bar while it says something', () => {
		const { root } = page( '', '' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		bar.innerHTML = '<p class="cbuild-bar__missing"></p>';
		const missing = bar.firstElementChild as HTMLElement;
		vi.spyOn( bar, 'getClientRects' ).mockReturnValue( [
			new DOMRect(),
		] as unknown as DOMRectList );
		bar.style.position = 'sticky';
		box( bar, 600, 100 );
		// Empty, it has no height, wherever the browser puts it.
		box( missing, 590, 0 );
		size( root );
		expect( read(), 'nothing said' ).toBe( '100px' );
		box( missing, 540.5, 44 );
		size( root );
		expect( read() ).toBe( '160px' );
		// Below the bar's top, as it never is, it adds nothing.
		box( missing, 620, 20 );
		size( root );
		expect( read() ).toBe( '100px' );
	} );

	// The limit's line sits over the bar too, where a shopper scrolled to a card sees it (D-364, D-383): the taller of
	// the two counts, and a hidden line nothing.
	it( "counts the limit's line over the bar while it shows, and the taller of it and what Next says", () => {
		const { root } = page( '', '' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		bar.innerHTML =
			'<p class="cbuild__limited" hidden></p><p class="cbuild-bar__missing"></p>';
		const limited = bar.querySelector( '.cbuild__limited' ) as HTMLElement;
		const missing = bar.querySelector(
			'.cbuild-bar__missing'
		) as HTMLElement;
		vi.spyOn( bar, 'getClientRects' ).mockReturnValue( [
			new DOMRect(),
		] as unknown as DOMRectList );
		bar.style.position = 'sticky';
		box( bar, 600, 100 );
		box( limited, 0, 0 );
		box( missing, 590, 0 );
		size( root );
		expect( read(), 'nothing said' ).toBe( '100px' );
		box( limited, 530, 62 );
		size( root );
		expect( read(), "the limit's line" ).toBe( '170px' );
		box( missing, 500, 44 );
		size( root );
		expect( read(), 'the taller of the two' ).toBe( '200px' );
	} );

	// #382 (D-3793): in the page's flow, what a press of the dimmed Next says takes room at the step's end, as the press
	// asked for it; the limit's line, which comes on its own, takes none, or the bar would move as it came (D-364).
	it( "keeps room in the page's flow for what a press says, and none for the limit's line", () => {
		const { root } = page( '', '' );
		const panel = document.createElement( 'div' );
		panel.className = 'cbuild__body';
		root.prepend( panel );
		const room = () => panel.style.getPropertyValue( '--cbuild-bar-size' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		bar.innerHTML =
			'<p class="cbuild__limited"></p><p class="cbuild-bar__missing"></p>';
		const limited = bar.querySelector( '.cbuild__limited' ) as HTMLElement;
		const missing = bar.querySelector(
			'.cbuild-bar__missing'
		) as HTMLElement;
		vi.spyOn( bar, 'getClientRects' ).mockReturnValue( [
			new DOMRect(),
		] as unknown as DOMRectList );
		box( bar, 600, 100 );
		box( limited, 500, 62 );
		box( missing, 0, 0 );
		for ( const position of [ 'static', 'sticky' ] ) {
			bar.style.position = position;
			size( root );
			expect( room(), `the limit's line, ${ position }` ).toBe( '' );
		}
		box( missing, 555.5, 44 );
		size( root );
		expect( room(), 'a press, sticky' ).toBe( '45px' );
		bar.style.position = 'static';
		size( root );
		expect( room(), 'a press' ).toBe( '45px' );
		// In a panel that scrolls on its own, under a bar that doesn't stick, nothing said is no room, not 0px.
		panel.style.overflowY = 'auto';
		box( limited, 0, 0 );
		box( missing, 0, 0 );
		size( root );
		expect( room(), 'nothing said, its own scroll' ).toBe( '' );
	} );

	// Under the panel on a desktop the bar is in the flow, and the lines lie over the panel's foot, which scrolls
	// inside itself: their height is the panel's scroll padding, sticky or not (D-383).
	it( "makes the height of what the bar says over itself the panel's scroll padding, sticky or not, and none while it says nothing", () => {
		const { root } = page( '', '' );
		const panel = document.createElement( 'div' );
		panel.className = 'cbuild__body';
		root.prepend( panel );
		const said = () =>
			panel.style.getPropertyValue( 'scroll-padding-block-end' );
		const room = () => panel.style.getPropertyValue( '--cbuild-bar-size' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		bar.innerHTML = '<p class="cbuild__limited"></p>';
		const limited = bar.querySelector( '.cbuild__limited' ) as HTMLElement;
		const shown = vi
			.spyOn( bar, 'getClientRects' )
			.mockReturnValue( [ new DOMRect() ] as unknown as DOMRectList );
		bar.style.position = 'static';
		box( bar, 600, 100 );
		box( limited, 0, 0 );
		size( root );
		expect( said(), 'nothing said' ).toBe( '' );
		box( limited, 529.5, 62 );
		size( root );
		expect( said(), 'under the panel' ).toBe( '71px' );
		expect( read(), 'the page has no bar over it' ).toBe( '' );
		// #382 (D-3793): in the page's flow, room that came with the line would move the bar under it (D-364).
		expect( room(), 'no room in the page’s flow' ).toBe( '' );
		// In a panel that scrolls on its own, what the bar says over itself lies over its end, and room there moves
		// nothing on the screen.
		panel.style.overflowY = 'auto';
		size( root );
		expect( room(), 'the room at the panel’s end' ).toBe( '71px' );
		panel.style.removeProperty( 'overflow-y' );
		bar.style.position = 'sticky';
		size( root );
		expect( said(), 'sticky' ).toBe( '71px' );
		expect( read() ).toBe( '171px' );
		expect( room(), 'the bar follows the panel in the page' ).toBe( '' );
		// Where the panel scrolls on its own, the sticky bar lies over its foot, all of it.
		panel.style.overflowY = 'auto';
		size( root );
		expect( room(), 'the panel scrolls on its own' ).toBe( '171px' );
		box( limited, 0, 0 );
		size( root );
		expect( said(), 'said and gone' ).toBe( '' );
		expect( room(), 'the bar alone' ).toBe( '100px' );
		panel.style.removeProperty( 'overflow-y' );
		size( root );
		expect( room(), 'nothing over the panel’s end' ).toBe( '' );
		box( limited, 529.5, 62 );
		size( root );
		shown.mockReturnValue( [] as unknown as DOMRectList );
		size( root );
		expect( said(), 'no bar shown' ).toBe( '' );
	} );
} );

describe( 'size, a tall bar', () => {
	const read = () =>
		document.documentElement.style.getPropertyValue( '--cbuild-bar-size' );

	// #387 (D-3841): at 200 % text on a phone the sticky bar took 493 of 640 pixels, which left the cards about 100.
	// Over a third of the window it is marked, and the stylesheet lets it scroll with the page: nothing over the page.
	it( 'marks the bar tall over a third of the window, keeps no room for it there, and takes the mark away under', () => {
		const { root } = page( '', '' );
		const bar = root.querySelector( '.cbuild-bar' ) as HTMLElement;
		const shown = vi
			.spyOn( bar, 'getClientRects' )
			.mockReturnValue( [ new DOMRect() ] as unknown as DOMRectList );
		vi.spyOn( window, 'innerHeight', 'get' ).mockReturnValue( 600 );
		bar.style.position = 'sticky';
		box( bar, 300, 200 );
		size( root );
		expect( root.hasAttribute( 'data-tall' ), 'a third, exactly' ).toBe(
			false
		);
		expect( read() ).toBe( '200px' );
		box( bar, 300, 200.5 );
		size( root );
		expect( root.hasAttribute( 'data-tall' ) ).toBe( true );
		expect( read(), 'it covers nothing' ).toBe( '' );
		const marked = vi.spyOn( root, 'toggleAttribute' );
		size( root );
		expect(
			marked,
			'written only where it changes'
		).not.toHaveBeenCalled();
		box( bar, 500, 100 );
		size( root );
		expect( root.hasAttribute( 'data-tall' ) ).toBe( false );
		expect( read(), 'read again as it now sticks' ).toBe( '100px' );
		shown.mockReturnValue( [] as unknown as DOMRectList );
		box( bar, 0, 400 );
		size( root );
		expect( root.hasAttribute( 'data-tall' ), 'no bar shown' ).toBe(
			false
		);
	} );
} );

// The auditor's M10 review, 1 (WCAG 2.4.11): narrower than 64rem the stage sticks at the top of the screen, so the page
// keeps focus clear of it as it does of the bar. The scroll padding reads where the stage's foot is.
describe( 'stage', () => {
	const read = () =>
		document.documentElement.style.getPropertyValue(
			'--cbuild-stage-size'
		);

	it( "sets the stage's foot on the page while it sticks, and nothing to clear when it doesn't", () => {
		const { root } = page( '', '' );
		root.insertAdjacentHTML(
			'afterbegin',
			'<div class="cbuild__stage"></div>'
		);
		const shown = root.querySelector( '.cbuild__stage' ) as HTMLElement;
		vi.spyOn( shown, 'getClientRects' ).mockReturnValue( [
			new DOMRect(),
		] as unknown as DOMRectList );
		shown.style.position = 'sticky';
		shown.style.top = '40px';
		box( shown, 40, 293.4 );
		stage( root );
		expect(
			read(),
			"a theme's header of 40 px and the stage under it"
		).toBe( '334px' );

		// At the top of the page the stage has not stuck yet: it stands under the page's title, its foot at 696 px of
		// a 720 px screen. What it covers is where its foot will be once it sticks, or the page kept no room to scroll
		// a control into (verify, 19 November: "Start from Street" behind the footer at 1280 by 720).
		box( shown, 394, 302 );
		stage( root );
		expect( read(), 'not stuck yet' ).toBe( '342px' );

		// From 64rem the stage is beside the panel and covers nothing, nor below 320 px, where it scrolls away.
		shown.style.position = 'static';
		stage( root );
		expect( read() ).toBe( '0px' );

		// Hidden, as the change panel hides it, it covers nothing though its style still says it sticks.
		shown.style.position = 'sticky';
		vi.mocked( shown.getClientRects ).mockReturnValue(
			[] as unknown as DOMRectList
		);
		stage( root );
		expect( read(), 'hidden' ).toBe( '0px' );
		root.querySelector( '.cbuild__stage' )?.remove();
		stage( root );
		expect( read(), 'no stage' ).toBe( '0px' );
	} );
} );
