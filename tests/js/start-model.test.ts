/**
 * Add artwork to this board, drawn as the page's Add to cart from its hidden model (assets/src/inline/start-model.ts,
 * #424, D-4230): the model's look at rest, then every rule of the page's stylesheets that styles the model, its states
 * too, written again for the button at one specificity in the cascade's order. jsdom's CSSOM reads the stylesheets; the
 * computed style is a double.
 */
import { afterEach, beforeEach, expect, it, vi } from 'vitest';

const TAKEN = '.cbuild-start .cbuild-start__link.cbuild-start__link--main';
const FILLER = '.cbuild-start__link--main';
const REST = [
	'font-family',
	'font-size',
	'font-style',
	'font-weight',
	'letter-spacing',
	'line-height',
	'text-transform',
	'color',
	'background-color',
	'background-image',
	'box-shadow',
	'padding-top',
	'border-top-width',
	'border-top-style',
	'border-top-color',
	'padding-right',
	'border-right-width',
	'border-right-style',
	'border-right-color',
	'padding-bottom',
	'border-bottom-width',
	'border-bottom-style',
	'border-bottom-color',
	'padding-left',
	'border-left-width',
	'border-left-style',
	'border-left-color',
	'border-top-left-radius',
	'border-top-right-radius',
	'border-bottom-right-radius',
	'border-bottom-left-radius',
];
/** The rule the model's look at rest is written as, the double's computed value each property's name. */
const AT_REST = `${ TAKEN }${ FILLER.repeat( 3 ) }{${ REST.map(
	( name ) => `${ name }:${ name }!`
).join( ';' ) }}`;

/**
 * The button's selector with the states given and the filler for the rest.
 *
 * @param states The pseudo-classes.
 */
const as = ( ...states: string[] ): string =>
	TAKEN + states.join( '' ) + FILLER.repeat( 3 - states.length );

/**
 * A deck's page as the server prints it, the model before the button, with the stylesheets given.
 *
 * @param css   The page's stylesheets.
 * @param model Whether the model is printed.
 */
function page( css: string[], model = true ): HTMLElement {
	document.head.innerHTML = css
		.map( ( text ) => `<style>${ text }</style>` )
		.join( '' );
	document.body.innerHTML =
		'<div class="product"><div class="kwt">' +
		( model
			? '<div class="cbuild-start__model" hidden><form class="cart" inert aria-hidden="true"><button type="button" class="single_add_to_cart_button button alt" tabindex="-1">Add</button></form></div>'
			: '<div class="other"><button class="single_add_to_cart_button">Add</button></div>' ) +
		'<p class="cbuild-start"><a class="button alt cbuild-start__link--main cbuild-start__link" href="#">Add</a></p></div></div>';
	return document.querySelector< HTMLElement >( '.cbuild-start__link' )!;
}

/** Run the script once, as a page parses it. */
async function run(): Promise< void > {
	vi.resetModules();
	await import( '../../assets/src/inline/start-model' );
}

/** What the script wrote for the button, past its look at rest, or null where it wrote nothing. */
function written(): string | null {
	const style = document.head.lastElementChild;
	if ( ! style || style.textContent?.indexOf( AT_REST ) !== 0 ) {
		return null;
	}
	return style.textContent.slice( AT_REST.length );
}

beforeEach( () => {
	vi.stubGlobal( 'getComputedStyle', () => ( {
		getPropertyValue: ( name: string ) => `${ name }!`,
	} ) );
} );

afterEach( () => {
	vi.unstubAllGlobals();
	vi.restoreAllMocks();
	document.head.innerHTML = '';
	document.body.innerHTML = '';
} );

it( "writes the model's look at rest first, and nothing where no rule styles it", async () => {
	page( [ '.other { color: red; }' ] );
	await run();
	expect( document.head.children ).toHaveLength( 2 );
	expect( written() ).toBe( '' );
} );

it( 'writes nothing without a model, as beside Add to cart', async () => {
	page( [ '.single_add_to_cart_button { color: red; }' ], false );
	await run();
	expect( document.head.children ).toHaveLength( 1 );
} );

it( 'writes nothing where the page has no start button', async () => {
	page( [] );
	document.querySelector( '.cbuild-start__link' )!.remove();
	await run();
	expect( document.head.children ).toHaveLength( 0 );
	document.body.innerHTML = '';
	await run();
	expect( document.head.children ).toHaveLength( 0 );
} );

it( "takes each rule that styles the model, in the cascade's order, its states on the button", async () => {
	page( [
		'.kwt .cart .button.single_add_to_cart_button:hover { color: red; }',
		'button { color: blue; } .single_add_to_cart_button { padding: 1px; }',
		'#nothing, .product .single_add_to_cart_button { border-radius: 6px; }',
		'.cart > .single_add_to_cart_button:focus-visible { outline: 2px solid; }',
		'.kwt .cart .button.alt:hover { color: green; }',
		'.cart :active:hover { opacity: 0.5; }',
	] );
	await run();
	expect( written() ).toBe(
		`${ as() }{color: blue}` +
			`${ as() }{padding: 1px}` +
			`${ as() }{border-radius: 6px}` +
			`${ as( ':focus-visible' ) }{outline: 2px solid}` +
			`${ as( ':active', ':hover' ) }{opacity: 0.5}` +
			`${ as( ':hover' ) }{color: red}` +
			`${ as( ':hover' ) }{color: green}`
	);
} );

it( 'counts ids, classes and types as the cascade does, :where() as nothing and :not() as what it holds', async () => {
	page( [
		'#product-1 button { --c: one; }',
		'.a.b.c.d.e.f.g.h.i.j, .single_add_to_cart_button.button.alt.alt.alt { --c: two; }',
		':where(.kwt .cart) .single_add_to_cart_button { --c: three; }',
		'button:not(.x) { --c: four; }',
		'[type="button"] { --c: five; }',
		'form button { --c: six; }',
		':is(.cart) button { --c: seven; }',
		'.kwt :is(button) { --c: eight; }',
		'button.button[tabindex] { --c: nine; }',
		':where(.kwt:not(.xx)) .single_add_to_cart_button { --c: ten; }',
		'button:nth-child(odd) { --c: twelve; }',
		'.single_add_to_cart_button:is(button) { --c: eleven; }',
		'div form button { --c: thirteen; }',
		'div div button { --c: fourteen; }',
	] );
	document.querySelector( '.product' )!.setAttribute( 'id', 'product-1' );
	await run();
	expect( written() ).toBe(
		[
			'six',
			'thirteen',
			'fourteen',
			'three',
			'five',
			'ten',
			'four',
			'seven',
			'eight',
			'twelve',
			'eleven',
			'nine',
			'two',
			'one',
		]
			.map( ( colour ) => `${ as() }{--c: ${ colour }}` )
			.join( '' )
	);
} );

it( 'takes only what draws a button, as written, and no rule with none of it', async () => {
	page( [
		'.single_add_to_cart_button { float: left; margin: 0; display: block; width: 9px; text-align: center; vertical-align: middle; }',
		'.single_add_to_cart_button { float: left; padding: 2px 4px; --tone: red; color: var(--tone) !important; font-family: "A;B", serif; text-transform: uppercase; text-decoration: none; text-shadow: none; letter-spacing: 1px; line-height: 2; background: url("a;b.png"); border: 1px solid; box-shadow: none; outline-offset: 2px; min-height: 40px; height: 44px; transition: color 0.2s; opacity: 1; cursor: pointer; max-height: 9px; color-scheme: dark; }',
	] );
	await run();
	expect( written() ).toBe(
		`${ as() }{padding: 2px 4px;--tone: red;color: var(--tone) !important;font-family: "A;B", serif;text-transform: uppercase;text-decoration: none;text-shadow: none;letter-spacing: 1px;line-height: 2;background: url("a;b.png");border: 1px solid;box-shadow: none;outline-offset: 2px;min-height: 40px;height: 44px;transition: color 0.2s;opacity: 1;cursor: pointer}`
	);
} );

it( 'leaves out a pseudo-element, a state above the button, too many states and a selector it cannot read', async () => {
	page( [
		'.single_add_to_cart_button::after { --c: a; }' +
			'.cart:hover .single_add_to_cart_button { --c: b; }' +
			'.single_add_to_cart_button:hover:focus:active:focus-visible { --c: c; }' +
			'.single_add_to_cart_button:focus-within { --c: d; }' +
			'.x .single_add_to_cart_button { --c: e; }' +
			'.single_add_to_cart_button:hover:focus:active { --c: f; }' +
			'[data-x~="y"] .single_add_to_cart_button, .cart .single_add_to_cart_button { --c: g; }',
	] );
	const matches = Element.prototype.matches;
	// A selector this browser cannot read throws, as one of another engine's prefixes does; and the page loads with the
	// pointer over the form, so a state above the button holds as the script runs.
	vi.spyOn( Element.prototype, 'matches' ).mockImplementation( function (
		this: Element,
		selector: string
	) {
		if ( selector.includes( 'data-x' ) ) {
			throw new SyntaxError( selector );
		}
		return (
			selector.startsWith( '.cart:hover' ) ||
			matches.call( this, selector )
		);
	} );
	await run();
	expect( written() ).toBe(
		`${ as() }{--c: g}${ as( ':hover', ':focus', ':active' ) }{--c: f}`
	);
} );

it( 'keeps each rule inside its @media and @supports, and takes a layer and an import as they stand', async () => {
	page( [
		'@media (min-width: 576px) { @supports (display: grid) { .single_add_to_cart_button { padding: 1px; } } }',
		'@supports (color: red) { .single_add_to_cart_button { color: red; } }',
		'@layer theme { .single_add_to_cart_button { --c: layered; } }',
		'@font-face { font-family: X; }',
	] );
	const imported = document.createElement( 'style' );
	imported.textContent = '.single_add_to_cart_button { --c: imported; }';
	document.body.append( imported );
	const sheet = imported.sheet!;
	const rule = Object.create( CSSImportRule.prototype ) as CSSImportRule;
	Object.defineProperty( rule, 'styleSheet', { value: sheet } );
	const empty = Object.create( CSSImportRule.prototype ) as CSSImportRule;
	Object.defineProperty( empty, 'styleSheet', { value: null } );
	const importing = {
		get cssRules() {
			return [ rule, empty ];
		},
	};
	const sheets = Array.from( document.styleSheets ).filter(
		( each ) => each !== sheet
	);
	vi.spyOn( document, 'styleSheets', 'get' ).mockImplementation(
		() =>
			[
				...sheets,
				importing,
				...Array.from( document.head.querySelectorAll( 'style' ) )
					.slice( 4 )
					.map( ( own ) => own.sheet ),
			] as unknown as StyleSheetList
	);
	await run();
	expect( written() ).toBe(
		`@media (min-width: 576px){@supports (display: grid){${ as() }{padding: 1px}}}` +
			`@supports (color: red){${ as() }{color: red}}` +
			`${ as() }{--c: layered}` +
			`${ as() }{--c: imported}`
	);
} );

it( "skips a stylesheet it may not read, another origin's", async () => {
	page( [ '.single_add_to_cart_button { color: red; }' ] );
	const real = Array.from( document.styleSheets );
	const foreign = {
		get cssRules(): CSSRuleList {
			throw new DOMException( 'Not allowed', 'SecurityError' );
		},
	};
	vi.spyOn( document, 'styleSheets', 'get' ).mockImplementation(
		() =>
			[
				foreign,
				...real,
				...Array.from( document.head.querySelectorAll( 'style' ) )
					.slice( 1 )
					.map( ( own ) => own.sheet ),
			] as unknown as StyleSheetList
	);
	await run();
	window.dispatchEvent( new Event( 'load' ) );
	expect( written() ).toBe( `${ as() }{color: red}` );
} );

it( "draws again once the page has loaded, with the footer's stylesheets, its transitions off as it does", async () => {
	const button = page( [] );
	button.style.transition = 'color 1s';
	const seen: string[] = [];
	vi.spyOn( button, 'offsetHeight', 'get' ).mockImplementation( () => {
		seen.push( button.style.transition );
		return 0;
	} );
	await run();
	expect( written() ).toBe( '' );
	const late = document.createElement( 'style' );
	late.textContent = '.single_add_to_cart_button:hover { color: red; }';
	document.body.append( late );
	window.dispatchEvent( new Event( 'load' ) );
	expect( written() ).toBe( `${ as( ':hover' ) }{color: red}` );
	expect( seen ).toEqual( [ 'none', 'none' ] );
	expect( button.style.transition ).toBe( '' );
	expect( document.head.querySelectorAll( 'style' ) ).toHaveLength( 1 );
} );

it( 'draws the button just before the script, where the page has more than one', async () => {
	page( [ '.single_add_to_cart_button { color: red; }' ] );
	const first = document.querySelector( '.kwt' )!;
	const second = first.cloneNode( true ) as Element;
	second
		.querySelector( '.cbuild-start__model' )!
		.replaceWith( document.createElement( 'div' ) );
	document.querySelector( '.product' )!.prepend( second );
	const script = document.createElement( 'script' );
	first.append( script );
	vi.spyOn( document, 'currentScript', 'get' ).mockReturnValue( script );
	await run();
	expect( written() ).toBe( `${ as() }{color: red}` );
} );

it( 'reads a selector list and its compounds outside parentheses, and a state that is the whole subject', async () => {
	page( [
		'.kwt :is(.x, .cart) > .single_add_to_cart_button { --c: p; }',
		'.x, :focus { --c: q; }',
	] );
	await run();
	expect( written() ).toBe( `${ as( ':focus' ) }{--c: q}${ as() }{--c: p}` );
} );

it( 'reads a browser with no cascade layers, keeping the rest of the stylesheet', async () => {
	page( [
		'@font-face { font-family: X; } @layer t { .single_add_to_cart_button { --c: l; } } .single_add_to_cart_button { --c: k; }',
	] );
	vi.stubGlobal( 'CSSLayerBlockRule', undefined );
	await run();
	expect( written() ).toBe( `${ as() }{--c: k}` );
} );
