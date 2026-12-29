/**
 * "Build a complete with this deck", matched to Add to cart (assets/src/inline/start-match.ts, #133, #149, D-377,
 * D-416): Add to cart's font and height, words that read on the button's fill, and the outline where the theme draws
 * the button as Add to cart's twin. The browser's computed styles are doubles here, by element.
 */
import { afterEach, beforeEach, expect, it, vi } from 'vitest';

const WHITE = 'rgb(255, 255, 255)';
const BLACK = 'rgb(0, 0, 0)';
const CLEAR = 'rgba(0, 0, 0, 0)';

type Drawn = {
	color?: string;
	backgroundColor?: string;
	display?: string;
	sides?: Record< string, string >;
	fonts?: Partial< Record< string, string > >;
};

const drawn = new Map< Element, Drawn >();

/**
 * A computed style double, live as the browser's is: it reads how the element is drawn now.
 *
 * @param element The element.
 */
function computed( element: Element ): CSSStyleDeclaration {
	const now = (): Drawn => drawn.get( element ) ?? {};
	const font = ( key: string, fallback: string ) => () =>
		now().fonts?.[ key ] ?? fallback;
	const style = {
		getPropertyValue: ( key: string ) => now().sides?.[ key ] ?? '',
	};
	const read: Record< string, () => string > = {
		color: () => now().color ?? BLACK,
		backgroundColor: () => now().backgroundColor ?? CLEAR,
		display: () => now().display ?? 'inline-block',
		fontFamily: font( 'fontFamily', 'Theme Sans' ),
		fontSize: font( 'fontSize', '18px' ),
		fontWeight: font( 'fontWeight', '700' ),
		letterSpacing: font( 'letterSpacing', '1px' ),
		lineHeight: font( 'lineHeight', '24px' ),
	};
	for ( const [ key, get ] of Object.entries( read ) ) {
		Object.defineProperty( style, key, { get } );
	}
	return style as unknown as CSSStyleDeclaration;
}

/**
 * Run the script once, as a page parses it.
 */
async function run(): Promise< void > {
	vi.resetModules();
	await import( '../../assets/src/inline/start-match' );
}

/**
 * A product's form with Add to cart and a start button after it.
 *
 * @param cart   How Add to cart is drawn.
 * @param button How the start button is drawn.
 */
function page( cart: Drawn = {}, button: Drawn = {} ) {
	document.body.innerHTML =
		'<div class="product"><button class="single_add_to_cart_button">Add to cart</button>' +
		'<p class="cbuild-start"><a class="button cbuild-start__link" href="#">Build</a></p></div>';
	const add = document.querySelector( '.single_add_to_cart_button' )!;
	const link = document.querySelector< HTMLElement >(
		'.cbuild-start__link'
	)!;
	drawn.set( add, cart );
	drawn.set( link, button );
	return { add, link };
}

beforeEach( () => {
	drawn.clear();
	vi.stubGlobal( 'getComputedStyle', computed );
	vi.stubGlobal( 'ResizeObserver', undefined );
} );

afterEach( () => {
	vi.unstubAllGlobals();
	document.body.innerHTML = '';
	// The document's own currentScript goes, so the browser's answers again (ALL-L5-6).
	Reflect.deleteProperty( document, 'currentScript' );
} );

it( "copies Add to cart's font, and its padding with the borders' difference made up", async () => {
	const { link } = page(
		{
			sides: {
				'padding-top': '10px',
				'border-top-width': '3px',
				'padding-bottom': '6px',
				'border-bottom-width': '1px',
			},
			fonts: { fontFamily: 'Cart Serif', lineHeight: '30px' },
		},
		{
			sides: { 'border-top-width': '1px', 'border-bottom-width': '2px' },
		}
	);
	await run();
	expect( link.style.fontFamily ).toBe( 'Cart Serif' );
	expect( link.style.fontSize ).toBe( '18px' );
	expect( link.style.fontWeight ).toBe( '700' );
	expect( link.style.letterSpacing ).toBe( '1px' );
	expect( link.style.lineHeight ).toBe( '30px' );
	expect( link.style.paddingTop ).toBe( '12px' );
	expect( link.style.paddingBottom ).toBe( '5px' );
	expect( link.style.transition ).toBe( '' );
} );

it( 'never pads below nothing, and reads a side it cannot read as nothing', async () => {
	const { link } = page(
		{ sides: { 'padding-top': '1px', 'padding-bottom': 'auto' } },
		{ sides: { 'border-top-width': '4px' } }
	);
	await run();
	expect( link.style.paddingTop ).toBe( '0px' );
	expect( link.style.paddingBottom ).toBe( '0px' );
} );

it( 'makes an inline button an inline block, and leaves any other display', async () => {
	const { link } = page( {}, { display: 'inline' } );
	await run();
	expect( link.style.display ).toBe( 'inline-block' );
	const other = page( {}, { display: 'block' } );
	await run();
	expect( other.link.style.display ).toBe( '' );
} );

it( 'does nothing where the button or Add to cart is missing', async () => {
	document.body.innerHTML =
		'<p class="cbuild-start"><a class="cbuild-start__link" href="#">Build</a></p>';
	await run();
	expect(
		document.querySelector< HTMLElement >( '.cbuild-start__link' )!.style
			.fontFamily
	).toBe( '' );
	document.body.innerHTML =
		'<button class="single_add_to_cart_button">Add</button><p class="cbuild-start"><span>Build</span></p>';
	const before = document.body.innerHTML;
	await run();
	// ALL-L5-2: Add to cart and the start are left as they were, not only nothing thrown.
	expect( document.body.innerHTML ).toBe( before );
} );

it( 'finds Add to cart outside a product too', async () => {
	document.body.innerHTML =
		'<button class="single_add_to_cart_button">Add</button><p class="cbuild-start"><a class="cbuild-start__link" href="#">Build</a></p>';
	drawn.set( document.querySelector( '.single_add_to_cart_button' )!, {
		fonts: { fontFamily: 'Loose' },
	} );
	await run();
	expect(
		document.querySelector< HTMLElement >( '.cbuild-start__link' )!.style
			.fontFamily
	).toBe( 'Loose' );
} );

it( "keeps words that read on the button's own fill", async () => {
	const { link } = page(
		{ backgroundColor: 'rgb(200, 0, 0)', color: WHITE },
		{ backgroundColor: 'rgb(0, 0, 100)', color: WHITE }
	);
	await run();
	expect( link.classList.contains( 'cbuild-start__link--words' ) ).toBe(
		false
	);
	expect( link.classList.contains( 'cbuild-start__link--outline' ) ).toBe(
		false
	);
} );

it( "gives words that do not read Add to cart's, where they read on the fill", async () => {
	const { link } = page(
		{ backgroundColor: 'rgb(0, 80, 0)', color: 'rgb(250, 250, 200)' },
		{ backgroundColor: 'rgb(0, 0, 90)', color: 'rgb(10, 10, 60)' }
	);
	await run();
	expect( link.classList.contains( 'cbuild-start__link--words' ) ).toBe(
		true
	);
	expect( link.style.getPropertyValue( '--cbuild-start-words' ) ).toBe(
		'rgb(250, 250, 200)'
	);
	// Add to cart's words read: no outline is needed for them.
	expect( link.classList.contains( 'cbuild-start__link--outline' ) ).toBe(
		false
	);
} );

it( "gives black or white, whichever reads more, where Add to cart's words do not read either, with the outline", async () => {
	const light = page(
		{ backgroundColor: 'rgb(0, 0, 120)', color: 'rgb(240, 240, 240)' },
		{ backgroundColor: 'rgb(230, 230, 230)', color: 'rgb(220, 220, 220)' }
	);
	await run();
	expect( light.link.style.getPropertyValue( '--cbuild-start-words' ) ).toBe(
		BLACK
	);
	expect(
		light.link.classList.contains( 'cbuild-start__link--outline' )
	).toBe( true );
	expect( light.link.style.getPropertyValue( '--cbuild-start-ink' ) ).toBe(
		'rgb(0, 0, 120)'
	);
	const dark = page(
		{ backgroundColor: 'rgb(250, 250, 0)', color: 'rgb(20, 20, 20)' },
		{ backgroundColor: 'rgb(20, 20, 30)', color: 'rgb(40, 40, 40)' }
	);
	await run();
	expect( dark.link.style.getPropertyValue( '--cbuild-start-words' ) ).toBe(
		WHITE
	);
} );

it( "reads the button's words on the first background behind it where it has no fill", async () => {
	const { link } = page(
		{ backgroundColor: 'rgb(0, 0, 0)', color: WHITE },
		{ backgroundColor: CLEAR, color: 'rgb(30, 30, 30)' }
	);
	const product = document.querySelector( '.product' )!;
	drawn.set( product, { backgroundColor: 'rgba(20, 20, 20, 0.5)' } );
	await run();
	// Dark words on a dark row: they take white, which reads more than black there.
	expect( link.style.getPropertyValue( '--cbuild-start-words' ) ).toBe(
		WHITE
	);
} );

it( 'passes over a background with no alpha left, and takes white where none is behind', async () => {
	const { link } = page(
		{ backgroundColor: 'rgb(0, 0, 0)', color: WHITE },
		{ backgroundColor: CLEAR, color: 'rgb(250, 250, 250)' }
	);
	drawn.set( document.querySelector( '.product' )!, {
		backgroundColor: 'rgba(0, 0, 0, 0)',
	} );
	await run();
	// Near-white words on the white behind: Add to cart's white does not read either, so black.
	expect( link.style.getPropertyValue( '--cbuild-start-words' ) ).toBe(
		BLACK
	);
} );

it( 'takes a fill with no alpha left as none, in the syntax with spaces too (FRT-507)', async () => {
	const { link } = page(
		{ backgroundColor: 'rgb(0, 0, 0)', color: WHITE },
		{ backgroundColor: 'rgb(0 0 0 / 0)', color: 'rgb(250, 250, 250)' }
	);
	await run();
	// No fill, so the white behind: near-white words read nowhere there, and take Add to cart's black.
	expect( link.style.getPropertyValue( '--cbuild-start-words' ) ).toBe(
		BLACK
	);
	// The keyword, as an older engine computes it, is none too.
	const keyword = page(
		{ backgroundColor: 'rgb(0, 0, 0)', color: WHITE },
		{ backgroundColor: 'transparent', color: 'rgb(250, 250, 250)' }
	);
	await run();
	expect(
		keyword.link.style.getPropertyValue( '--cbuild-start-words' )
	).toBe( BLACK );
} );

it( 'leaves words alone where the fill is no colour it can read', async () => {
	const { link } = page(
		{ backgroundColor: 'rgb(0, 0, 0)', color: WHITE },
		{ backgroundColor: 'hsl(0 0% 50%)', color: BLACK }
	);
	await run();
	expect( link.classList.contains( 'cbuild-start__link--words' ) ).toBe(
		false
	);
} );

it( 'reads a colour only as the browser computes it, whole, and a fill as none only when it is none', async () => {
	// Each is no colour the script reads, so the button's words are left alone on it.
	const fills = [
		'srgb(128, 128, 128)',
		'rgb(128, 128, 128) x',
		'xtransparent',
		'transparentx',
	];
	const worded: string[] = [];
	for ( const fill of fills ) {
		const { link } = page(
			{ backgroundColor: 'rgb(0, 0, 0)', color: WHITE },
			{ backgroundColor: fill, color: 'rgb(250, 250, 250)' }
		);
		await run();
		if ( link.classList.contains( 'cbuild-start__link--words' ) ) {
			worded.push( fill );
		}
	}
	expect( worded ).toEqual( [] );
	// Spaces inside the brackets are no channel: white words on this white read nowhere, so they take black.
	const { link } = page(
		{ backgroundColor: 'rgb(0, 0, 0)', color: WHITE },
		{ backgroundColor: 'rgb( 255, 255, 255 )', color: 'rgb(250, 250, 250)' }
	);
	await run();
	expect( link.style.getPropertyValue( '--cbuild-start-words' ) ).toBe(
		BLACK
	);
} );

it( "puts white on rgb(121, 121, 121) just under 4.5:1, by WCAG's curve above its linear part", async () => {
	// 1.05 / 0.2412 = 4.35. Read with the curve's 1.055 multiplied, not divided, it would be 4.52, and pass.
	const { link } = page(
		{ backgroundColor: 'rgb(200, 0, 0)', color: BLACK },
		{ backgroundColor: 'rgb(121, 121, 121)', color: WHITE }
	);
	await run();
	expect( link.style.getPropertyValue( '--cbuild-start-words' ) ).toBe(
		BLACK
	);
} );

it( "outlines Add to cart's twin in Add to cart's fill where it reads on the page", async () => {
	const { link } = page(
		{ backgroundColor: 'rgb(0, 0, 150)', color: WHITE },
		{ backgroundColor: 'rgb(0, 0, 150)', color: WHITE }
	);
	await run();
	expect( link.classList.contains( 'cbuild-start__link--outline' ) ).toBe(
		true
	);
	expect( link.style.getPropertyValue( '--cbuild-start-ink' ) ).toBe(
		'rgb(0, 0, 150)'
	);
} );

it( "outlines it in Add to cart's words where only they read on the page, and not at all where neither does", async () => {
	const words = page(
		{ backgroundColor: 'rgb(250, 250, 240)', color: 'rgb(0, 0, 0)' },
		{ backgroundColor: 'rgb(250, 250, 240)', color: 'rgb(0, 0, 0)' }
	);
	await run();
	expect( words.link.style.getPropertyValue( '--cbuild-start-ink' ) ).toBe(
		BLACK
	);
	const neither = page(
		{ backgroundColor: 'rgb(240, 240, 240)', color: 'rgb(250, 250, 250)' },
		{ backgroundColor: 'rgb(240, 240, 240)', color: BLACK }
	);
	await run();
	expect(
		neither.link.classList.contains( 'cbuild-start__link--outline' )
	).toBe( false );
} );

it( 'takes an Add to cart with no fill by its words for the outline', async () => {
	const { link } = page(
		{ backgroundColor: CLEAR, color: 'rgb(0, 90, 0)' },
		{ backgroundColor: CLEAR, color: 'rgb(0, 90, 0)' }
	);
	await run();
	expect( link.style.getPropertyValue( '--cbuild-start-ink' ) ).toBe(
		'rgb(0, 90, 0)'
	);
} );

it( 'reads a dim colour on its linear part of the curve', async () => {
	// Black's channels are below 0.04045, so its luminance is linear, 0: against rgb(117, 117, 117) the ratio is 4.56,
	// which the curve's other part, 0.0008 for black, would put at 4.48, under 4.5.
	const { link } = page(
		{ backgroundColor: 'rgb(200, 0, 0)', color: WHITE },
		{ backgroundColor: 'rgb(117, 117, 117)', color: BLACK }
	);
	await run();
	expect( link.classList.contains( 'cbuild-start__link--words' ) ).toBe(
		false
	);
} );

it( 'matches only the button before it, where it follows one', async () => {
	page();
	document.body.insertAdjacentHTML(
		'beforeend',
		'<div class="product"><button class="single_add_to_cart_button">Add</button><p class="cbuild-start"><a class="cbuild-start__link" href="#">Two</a></p><script></script></div>'
	);
	const [ first, second ] = Array.from(
		document.querySelectorAll< HTMLElement >( '.cbuild-start__link' )
	) as [ HTMLElement, HTMLElement ];
	const script = document.querySelector( 'script' );
	Object.defineProperty( document, 'currentScript', {
		configurable: true,
		get: () => script,
	} );
	await run();
	expect( first.style.fontFamily ).toBe( '' );
	expect( second.style.fontFamily ).toBe( 'Theme Sans' );
} );

it( 'matches every button where the script is not after one', async () => {
	page();
	document.body.insertAdjacentHTML(
		'beforeend',
		'<div class="product"><button class="single_add_to_cart_button">Add</button><p class="cbuild-start"><a class="cbuild-start__link" href="#">Two</a></p></div><div></div><script></script>'
	);
	const script = document.querySelector( 'script' );
	Object.defineProperty( document, 'currentScript', {
		configurable: true,
		get: () => script,
	} );
	await run();
	const links = document.querySelectorAll< HTMLElement >(
		'.cbuild-start__link'
	);
	// Both buttons, the page's and the one added after it (ALL-L5-3).
	expect( links ).toHaveLength( 2 );
	for ( const link of links ) {
		expect( link.style.fontFamily ).toBe( 'Theme Sans' );
	}
} );

it( 'copies again when Add to cart changes size, and lets go once it leaves the page', async () => {
	const watched: Array< {
		heard: () => void;
		target?: Element;
		gone: boolean;
	} > = [];
	vi.stubGlobal(
		'ResizeObserver',
		class {
			record: { heard: () => void; target?: Element; gone: boolean };
			constructor( heard: () => void ) {
				this.record = { heard, gone: false };
				watched.push( this.record );
			}
			observe( target: Element ) {
				this.record.target = target;
			}
			disconnect() {
				this.record.gone = true;
			}
		}
	);
	const { add, link } = page();
	await run();
	expect( watched ).toHaveLength( 1 );
	const watch = watched[ 0 ]!;
	expect( watch.target ).toBe( add );
	drawn.set( add, { fonts: { fontSize: '22px' } } );
	link.style.fontSize = '';
	watch.heard();
	expect( link.style.fontSize ).toBe( '22px' );
	expect( watch.gone ).toBe( false );
	add.remove();
	link.style.fontSize = '';
	watch.heard();
	expect( watch.gone ).toBe( true );
	expect( link.style.fontSize ).toBe( '' );
} );

it( "turns the button's transition off while it copies, and back on after", async () => {
	const { link } = page();
	const seen: string[] = [];
	Object.defineProperty( link, 'offsetHeight', {
		configurable: true,
		get: () => {
			seen.push( link.style.transition );
			return 0;
		},
	} );
	await run();
	expect( seen ).toEqual( [ 'none' ] );
	expect( link.style.transition ).toBe( '' );
} );
