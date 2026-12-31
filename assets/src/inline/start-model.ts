/**
 * Add artwork to this board, where it stands in for Add to cart (#419, #424, D-4122, D-4234), drawn as the page would
 * draw its Add to cart, printed inline after the button (Front\StartPrint). The build step (tools/inline-assets.cjs,
 * L1-15) writes it as one line with no comments.
 *
 * The page has no Add to cart to measure, so the server prints a model of one before the button: WooCommerce's
 * `single_add_to_cart_button` in a `form.cart`, hidden, inert and out of the accessibility tree, which nothing clicks
 * or submits (`Front\StartModel`). A theme or a template's block may style Add to cart through a rule that names that
 * class, as Kadence Shop Kit's Add to cart block does, so the button, which must not carry the class, gets what those
 * rules give the model:
 *
 * - **Its look at rest**, from the model's computed style: font, padding, border, corners and colours. It holds where a
 *   stylesheet cannot be read, as one served from another origin cannot.
 * - **Every rule that styles the model**, its hover and focus too: each rule of the page's stylesheets one of whose
 *   selectors matches the model, with its `:hover`, `:focus`, `:focus-visible` or `:active` taken off its last
 *   compound, is written again for the button with those pseudo-classes on it, inside the rule's `@media` or
 *   `@supports`. Only the properties that draw a button go (fonts, colours, background, border, padding, shadow,
 *   outline, height, transition, custom properties), never its float, margin or display. A rule whose selector holds a
 *   pseudo-element, or a pseudo-class above among its ancestors, is not taken.
 *
 * Each is written at one specificity, three classes over the button's own two, and in the order the page's cascade
 * would apply them to the model: by the specificity of the selector that matched, then by where it stands. So the
 * model's look holds against the theme's base button rules the button already meets, and its hover against them too.
 * The specificity is counted as the selectors level 4 count it, with `:where()` as nothing and the other functional
 * pseudo-classes as their arguments, an estimate that orders the rules a theme writes for a button.
 *
 * It runs as the button is parsed, before the first paint, and again once the page has loaded, for the stylesheets a
 * page prints in its footer. The rules are written with the theme's transitions off, so the button shows no change of
 * look. Without it the button is the theme's `button alt`.
 *
 * The script holds no "less than" sign, which the build step checks (see start-match.ts). The build wraps it in a
 * function, so its names stay its own on the page.
 */

/** The button's selector at the specificity every rule is written at, before its pseudo-classes and filler. */
const TAKEN = '.cbuild-start .cbuild-start__link.cbuild-start__link--main';
/** A class repeated in place of the pseudo-classes a rule lacks, so every rule written has the same specificity. */
const FILLER = '.cbuild-start__link--main';
/** The most of the pseudo-classes below a rule taken may hold. */
const ROOM = 3;
/** The pseudo-classes a rule may hold on its last compound to be taken: the button's own states. */
const STATES = /:(?:hover|focus-visible|focus|active)(?![\w-])/g;
/** A declaration taken, by its property: one that draws a button, never one that places it. */
const DRAWING =
	/^(?:--|font|letter-spacing|line-height|text-(?:transform|decoration|shadow)|color:|background|border|padding|box-shadow|outline|min-height|height|transition|opacity|cursor)/;
/** What stands between two compounds of a selector. */
const COMBINATORS = ' >+~';
/** The computed properties of the model the button takes at rest. */
const SIDES = [ 'top', 'right', 'bottom', 'left' ];
const AT_REST = [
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
	...SIDES.flatMap( ( side ) => [
		`padding-${ side }`,
		`border-${ side }-width`,
		`border-${ side }-style`,
		`border-${ side }-color`,
	] ),
	...[ 'top-left', 'top-right', 'bottom-right', 'bottom-left' ].map(
		( corner ) => `border-${ corner }-radius`
	),
];

/** A rule taken: the specificity of the selector that matched, and the rule as written for the button. */
type Taken = [ number, string ];

/**
 * Where a text holds one of the characters given outside brackets, parentheses and quotes.
 *
 * @param text  The text.
 * @param where The characters.
 */
function outside( text: string, where: string ): number[] {
	const found: number[] = [];
	let depth = 0;
	let quote = '';
	Array.from( text ).forEach( ( character, at ) => {
		if ( quote ) {
			quote = character === quote ? '' : quote;
		} else if ( '"\''.includes( character ) ) {
			quote = character;
		} else if ( '(['.includes( character ) ) {
			depth++;
		} else if ( ')]'.includes( character ) ) {
			depth--;
		} else if ( 0 === depth && where.includes( character ) ) {
			found.push( at );
		}
	} );
	return found;
}

/**
 * A text cut at one character outside brackets, parentheses and quotes, each piece trimmed.
 *
 * @param text The text.
 * @param at   The character.
 */
function pieces( text: string, at: string ): string[] {
	const cuts = outside( text, at );
	return [ -1, ...cuts ].map( ( from, index ) =>
		text.slice( from + 1, cuts[ index ] ?? text.length ).trim()
	);
}

/**
 * A selector's specificity as one number, ids, then classes, attributes and pseudo-classes, then types: `:where()`
 * counts nothing, and `:is()`, `:not()` and `:has()` count what they hold, the other functional pseudo-classes once.
 * Each id is a `#`, each class or pseudo-class a `.` or a `:`, an attribute counted as a class, and each type a letter
 * that starts a compound.
 *
 * @param selector One selector.
 */
function specificity( selector: string ): number {
	const plain = selector
		.replace( /:where\((?:[^()]|\([^()]*\))*\)/g, '' )
		.replace( /\[[^\]]*\]/g, '.a' )
		.replace( /:(?:is|not|has)\(/g, ' ' )
		.replace( /[()]/g, '' );
	const count = ( pattern: RegExp ): number =>
		( plain.match( pattern ) ?? [] ).length;
	return (
		count( /#/g ) * 10000 +
		count( /[.:]/g ) * 100 +
		count( /(?:^|[\s>+~])[a-z]/gi )
	);
}

/**
 * A rule's declarations that draw a button, as written.
 *
 * @param style The rule's declarations.
 */
function drawing( style: string ): string {
	return pieces( style, ';' )
		.filter( ( declaration ) => DRAWING.test( declaration ) )
		.join( ';' );
}

/**
 * The button's selector for a selector that matches the model, with the states it names, or null where it does not
 * match, or names a state above its last compound, as `.cart:hover .button` does, which would match as the page loads
 * under the pointer, or more states than there is room for. A selector with a pseudo-element matches no element.
 *
 * @param selector One selector.
 * @param model    The model of Add to cart.
 */
function retarget( selector: string, model: Element ): string | null {
	const last = Math.max( -1, ...outside( selector, COMBINATORS ) ) + 1;
	const above = selector.slice( 0, last );
	const subject = selector.slice( last );
	const states = subject.match( STATES ) ?? [];
	const fits = ROOM === Math.max( ROOM, states.length );
	if ( above.match( STATES ) || ! fits ) {
		return null;
	}
	try {
		if (
			! model.matches( above + ( subject.replace( STATES, '' ) || '*' ) )
		) {
			return null;
		}
	} catch {
		// A selector this browser does not know matches nothing.
		return null;
	}
	return TAKEN + states.join( '' ) + FILLER.repeat( ROOM - states.length );
}

/**
 * The rules of a list that style the model, written again for the button, each wrapped as the list is.
 *
 * @param rules The rules.
 * @param model The model of Add to cart.
 * @param wrap  What the list's rules are wrapped in: its `@media` or `@supports`.
 */
function walk(
	rules: CSSRuleList | CSSRule[],
	model: Element,
	wrap: ( text: string ) => string
): Taken[] {
	return Array.from( rules ).flatMap( ( rule ): Taken[] => {
		if ( rule instanceof CSSStyleRule ) {
			const style = drawing( rule.style.cssText );
			return style
				? pieces( rule.selectorText, ',' ).flatMap( ( selector ) => {
						const button = retarget( selector, model );
						return button
							? [
									[
										specificity( selector ),
										wrap( `${ button }{${ style }}` ),
									] satisfies Taken,
								]
							: [];
					} )
				: [];
		}
		if ( rule instanceof CSSMediaRule ) {
			const media = rule.media.mediaText;
			return walk( rule.cssRules, model, ( text ) =>
				wrap( `@media ${ media }{${ text }}` )
			);
		}
		if ( rule instanceof CSSSupportsRule ) {
			const condition = rule.conditionText;
			return walk( rule.cssRules, model, ( text ) =>
				wrap( `@supports ${ condition }{${ text }}` )
			);
		}
		if ( rule instanceof CSSImportRule ) {
			return rule.styleSheet ? read( rule.styleSheet, model, wrap ) : [];
		}
		// A browser before cascade layers has none to walk, and the stylesheet's other rules stand.
		const Layer = window.CSSLayerBlockRule as
			typeof CSSLayerBlockRule | undefined;
		return Layer && rule instanceof Layer
			? walk( rule.cssRules, model, wrap )
			: [];
	} );
}

/**
 * A stylesheet's rules that style the model, or none where the page may not read it: one from another origin.
 *
 * @param sheet The stylesheet.
 * @param model The model of Add to cart.
 * @param wrap  What its rules are wrapped in.
 */
function read(
	sheet: CSSStyleSheet,
	model: Element,
	wrap: ( text: string ) => string
): Taken[] {
	try {
		return walk( sheet.cssRules, model, wrap );
	} catch {
		// Another origin's stylesheet, or one still loading.
		return [];
	}
}

/**
 * The button's rules: the model's look at rest, then every rule that styles the model, in the cascade's order.
 *
 * @param model The model of Add to cart.
 */
function written( model: Element ): string {
	const computed = getComputedStyle( model );
	const rest = AT_REST.map(
		( name ) => `${ name }:${ computed.getPropertyValue( name ) }`
	).join( ';' );
	const taken = Array.from( document.styleSheets )
		.flatMap( ( sheet ) => read( sheet, model, ( text ) => text ) )
		.sort( ( [ one ], [ other ] ) => one - other );
	return [
		`${ TAKEN }${ FILLER.repeat( ROOM ) }{${ rest }}`,
		...taken.map( ( [ , text ] ) => text ),
	].join( '' );
}

/**
 * Draw the button as the model: its rules written with its transitions off, so it shows no change of look.
 *
 * @param button The button.
 * @param model  The model of Add to cart.
 * @param style  The stylesheet the rules are written to.
 */
function draw(
	button: HTMLElement,
	model: Element,
	style: HTMLStyleElement
): void {
	button.style.transition = 'none';
	style.textContent = written( model );
	// Read the layout, so the rules are drawn with no transition before the theme's comes back.
	void button.offsetHeight;
	button.style.transition = '';
}

const before = document.currentScript?.previousElementSibling;
const start =
	before && before.matches( '.cbuild-start' )
		? before
		: document.querySelector( '.cbuild-start' );
const button = start?.querySelector( '.cbuild-start__link' );
const holder = start?.previousElementSibling;
const model =
	holder && holder.matches( '.cbuild-start__model' )
		? holder.querySelector( '.single_add_to_cart_button' )
		: null;
if ( button instanceof HTMLElement && model ) {
	const style = document.createElement( 'style' );
	document.head.append( style );
	draw( button, model, style );
	window.addEventListener( 'load', () => draw( button, model, style ) );
}

// A module to its tests, which import it; the build drops this line, and the page gets a script (L1-15).
export {};
