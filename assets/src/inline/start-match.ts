/**
 * "Build a complete with this deck", matched to Add to cart (#133, D-377), printed inline after each button
 * (Front\StartButton). The build step (tools/inline-assets.cjs, L1-15) writes it as one line with no comments.
 *
 * It gives the button just printed Add to cart's font, weight and height as the page draws them: a theme may style
 * Add to cart through its own class or a setting aimed at it alone, which no rule of the plugin's can name without
 * naming the theme. The padding makes up any difference in the borders. Its colours (#149, D-416):
 *
 * - **Its words.** Where the theme's own words read below 4.5:1 on the button's fill (or, with no fill, on the first
 *   background behind it), as a page builder's row that colours its links makes them, the button takes Add to cart's
 *   words where they read on that fill, else black or white, whichever reads more, with the outline.
 * - **The outline.** Where the theme draws the button in Add to cart's fill, whatever its words, or its words read on
 *   its fill in neither its own colour nor Add to cart's, it takes the outline, in Add to cart's fill where that reads
 *   at 4.5:1 or more against the first background behind the button that is not transparent (white where none is),
 *   else in Add to cart's words where they do, else not at all (WCAG 1.4.3, 1.4.11).
 *
 * The ratio is WCAG's, from relative luminance; a part-transparent background is read as solid, and a background image
 * not at all. The script holds no "less than" sign, which the build step checks: a block theme passes the template's
 * markup through WordPress's texturizer, which takes a "<" and a later ">" in a script for a tag and turns the
 * script's "&&" into entities. Comparisons are written with Math.min() and Math.max() for that reason.
 *
 * It runs as the button is parsed, before the first paint, and finds every start button where a page has moved the
 * script away from it. A theme's button may change size at a breakpoint, so a ResizeObserver on Add to cart copies
 * them again whenever its size changes, and lets go once it leaves the page. The copy is made with the theme's
 * transitions off, so a theme that eases every change of its buttons (Kadence's) shows no growing or shrinking button.
 * Without it the button is the theme's as it stands.
 *
 * The build wraps it in a function, so its names stay its own on the page (tools/inline-assets.cjs). It finds the start
 * button as the element before the script the page is parsing.
 */
const WHITE = 'rgb(255, 255, 255)';
const BLACK = 'rgb(0, 0, 0)';
// What stands between a computed colour's channels.
// Stryker disable next-line Regex: a run of separators split one at a time leaves empty strings, which channels() drops.
const SEPARATORS = /[\s,/]+/;
const COPIED = [
	'fontFamily',
	'fontSize',
	'fontWeight',
	'letterSpacing',
	'lineHeight',
] as const;
type Side = 'Top' | 'Bottom';

/**
 * A colour's channels as the browser computes it, `rgb()` or `rgba()`, or null for anything else.
 *
 * @param colour The computed colour.
 */
function channels( colour: string ): number[] | null {
	const inner = /^rgba?\(([^)]*)\)$/.exec( colour )?.[ 1 ];
	return undefined === inner
		? null
		: inner.split( SEPARATORS ).filter( Boolean ).map( parseFloat );
}

/**
 * A channel's share of the light, on WCAG's curve: linear in the dark, a power above.
 *
 * @param channel The channel, 0 to 255.
 */
function light( channel: number ): number {
	const linear = channel / 255;
	return linear === Math.min( linear, 0.04045 )
		? linear / 12.92
		: Math.pow( ( linear + 0.055 ) / 1.055, 2.4 );
}

/**
 * A colour's relative luminance (WCAG 2.2).
 *
 * @param rgb Its channels.
 */
function luminance( rgb: number[] ): number {
	const [ red = 0, green = 0, blue = 0 ] = rgb;
	return (
		0.2126 * light( red ) + 0.7152 * light( green ) + 0.0722 * light( blue )
	);
}

/**
 * The contrast ratio of two computed colours, or 0 where either is not one.
 *
 * @param one   A colour.
 * @param other Another.
 */
function ratio( one: string, other: string ): number {
	const first = channels( one );
	const second = channels( other );
	if ( ! first || ! second ) {
		return 0;
	}
	const a = luminance( first );
	const b = luminance( second );
	return ( Math.max( a, b ) + 0.05 ) / ( Math.min( a, b ) + 0.05 );
}

/**
 * Whether two colours read at 4.5:1 or more.
 *
 * @param one   A colour.
 * @param other Another.
 */
function reads( one: string, other: string ): boolean {
	return 4.5 === Math.min( ratio( one, other ), 4.5 );
}

/**
 * The first of these colours that reads on a ground, or an empty string where none does.
 *
 * @param colours The colours, in the order they are wanted.
 * @param ground  The ground.
 */
function readable( colours: string[], ground: string ): string {
	return colours.find( ( colour ) => reads( colour, ground ) ) ?? '';
}

/**
 * Whether a computed colour is no fill at all: `transparent`, or a colour whose alpha is nothing, in either syntax
 * the browser computes (FRT-507).
 *
 * @param colour The colour.
 */
function clear( colour: string ): boolean {
	return 'transparent' === colour || 0 === channels( colour )?.[ 3 ];
}

/**
 * The first background behind an element that is not transparent, or white where none is.
 *
 * @param from The element.
 */
function behind( from: Element ): string {
	for ( let node: Element | null = from; node; node = node.parentElement ) {
		const colour = getComputedStyle( node ).backgroundColor;
		if ( channels( colour ) && ! clear( colour ) ) {
			return colour;
		}
	}
	return WHITE;
}

/**
 * Give the button Add to cart's font and height as the page draws them, with the padding making up any difference in
 * the borders, and again whenever Add to cart changes size, until it leaves the page.
 *
 * @param button The start button.
 * @param cart   Add to cart.
 * @param theirs Add to cart's computed style.
 * @param ours   The button's computed style.
 */
function follow(
	button: HTMLElement,
	cart: Element,
	theirs: CSSStyleDeclaration,
	ours: CSSStyleDeclaration
): void {
	const side = ( style: CSSStyleDeclaration, key: string ): number =>
		parseFloat( style.getPropertyValue( key ) ) || 0;
	const pad = ( at: Side ): string =>
		Math.max(
			0,
			side( theirs, `padding-${ at.toLowerCase() }` ) +
				side( theirs, `border-${ at.toLowerCase() }-width` ) -
				side( ours, `border-${ at.toLowerCase() }-width` )
		) + 'px';
	const copy = (): void => {
		if ( ! cart.isConnected ) {
			// Stryker disable next-line OptionalChaining: copy() meets a cart gone from the page only when the observer calls it, so there is one.
			observer?.disconnect();
			return;
		}
		button.style.transition = 'none';
		COPIED.forEach( ( key ) => {
			button.style[ key ] = theirs[ key ];
		} );
		button.style.paddingTop = pad( 'Top' );
		button.style.paddingBottom = pad( 'Bottom' );
		// Read the layout, so the copy is drawn with no transition before the theme's comes back.
		void button.offsetHeight;
		button.style.transition = '';
	};
	const observer = window.ResizeObserver ? new ResizeObserver( copy ) : null;
	copy();
	observer?.observe( cart );
}

/**
 * The button's words, where its own do not read on its fill: Add to cart's where they read there, else black or
 * white, whichever reads more.
 *
 * @param button The start button.
 * @param fill   Its fill, or the first background behind it where it has none.
 * @param theirs Add to cart's computed style.
 * @param ours   The button's computed style.
 * @return Whether its words read in its own colour or Add to cart's.
 */
function words(
	button: HTMLElement,
	fill: string,
	theirs: CSSStyleDeclaration,
	ours: CSSStyleDeclaration
): boolean {
	const own = reads( ours.color, fill );
	if ( own || ! channels( fill ) ) {
		return own;
	}
	const darker =
		ratio( BLACK, fill ) ===
		Math.max( ratio( BLACK, fill ), ratio( WHITE, fill ) );
	const taken =
		readable( [ theirs.color ], fill ) || ( darker ? BLACK : WHITE );
	button.style.setProperty( '--cbuild-start-words', taken );
	button.classList.add( 'cbuild-start__link--words' );
	return taken === theirs.color;
}

/**
 * Colour the button: its words where its own do not read, and the outline where the theme draws it as Add to cart's
 * twin or its words read in neither colour, in Add to cart's fill or words, whichever reads on the page first.
 *
 * @param start  The button's paragraph.
 * @param button The start button.
 * @param theirs Add to cart's computed style.
 * @param ours   The button's computed style.
 */
function paint(
	start: Element,
	button: HTMLElement,
	theirs: CSSStyleDeclaration,
	ours: CSSStyleDeclaration
): void {
	const ground = behind( start );
	const fill = clear( ours.backgroundColor ) ? ground : ours.backgroundColor;
	const legible = words( button, fill, theirs, ours );
	const theirFill = clear( theirs.backgroundColor )
		? theirs.color
		: theirs.backgroundColor;
	const ink = readable( [ theirFill, theirs.color ], ground );
	if (
		ink &&
		( ours.backgroundColor === theirs.backgroundColor || ! legible )
	) {
		button.style.setProperty( '--cbuild-start-ink', ink );
		button.classList.add( 'cbuild-start__link--outline' );
	}
}

/**
 * Match one start button to the Add to cart beside it.
 *
 * @param start The button's paragraph.
 */
function match( start: Element ): void {
	const button = start.querySelector( '.cbuild-start__link' );
	const cart = ( start.closest( '.product' ) || document ).querySelector(
		'.single_add_to_cart_button'
	);
	if ( ! ( button instanceof HTMLElement ) || ! cart ) {
		return;
	}
	const theirs = getComputedStyle( cart );
	const ours = getComputedStyle( button );
	paint( start, button, theirs, ours );
	if ( 'inline' === ours.display ) {
		button.style.display = 'inline-block';
	}
	follow( button, cart, theirs, ours );
}

const before = document.currentScript?.previousElementSibling;
const starts =
	before && before.matches( '.cbuild-start' )
		? [ before ]
		: Array.from( document.querySelectorAll( '.cbuild-start' ) );
starts.forEach( match );

// A module to its tests, which import it; the build drops this line, and the page gets a script (L1-15).
export {};
