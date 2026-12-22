/**
 * Stylelint rule cbuild/block-scope (D-3746): in a piece partial of the builder's styles, every selector begins with
 * a block class the partial owns (tools/style-map.json), and what it styles, its last compound, holds no class of
 * another piece's. That is what lets a change to one partial run only the browser specs that show its blocks.
 * The shared partials (the map's "shared" list) are exempt; a partial in neither list fails.
 */
'use strict';
const fs = require( 'node:fs' );
const path = require( 'node:path' );
// eslint-disable-next-line import/no-extraneous-dependencies -- Stylelint comes with @wordpress/scripts, which runs it on this tree.
const stylelint = require( 'stylelint' );
const parser = require( 'postcss-selector-parser' );
const resolveNested = require( 'postcss-resolve-nested-selector' );

const ruleName = 'cbuild/block-scope';
const messages = stylelint.utils.ruleMessages( ruleName, {
	leak: ( selector, why ) =>
		`"${ selector }" ${ why } (D-3746: move it to the partial whose block it styles, or a shared partial listed in tools/style-map.json)`,
	unlisted: ( name ) =>
		`"${ name }" is in neither the shared nor the partials list of tools/style-map.json`,
} );
// Classes any piece may use: the builder's root and its modifiers, the shared button and the screen-reader text.
const neutral =
	/^(cbuild|cbuild--[a-z0-9-]+|cbuild-(button(--[a-z-]+)?|calm|crossing|back)|screen-reader-text|__interp)$/;

const owns = ( blocks, cls ) =>
	blocks.some(
		( b ) =>
			cls === b ||
			cls.startsWith( b + '__' ) ||
			cls.startsWith( b + '--' )
	);

/**
 * Each selector of a list, with its classes in document order, each with whether it sits in the last compound. A rule's
 * selector resolves to its comma list as one string, so each of its selectors is read apart (F2-10).
 * @param {string} selector A resolved selector, or a list of them.
 */
function classesOf( selector ) {
	const lists = [];
	parser( ( root ) => {
		root.each( ( sel ) => {
			const out = [];
			// A selector a Sass variable writes shows as `.__interp`.
			lists.push( { text: sel.toString(), classes: out } );
			let last = sel.nodes.length;
			while ( last > 0 && sel.nodes[ last - 1 ].type !== 'combinator' ) {
				last--;
			}
			// A class in :has() only conditions the element; it does not style it.
			const walk = ( node, subject ) => {
				if ( node.type === 'class' ) {
					out.push( { name: node.value, subject } );
				}
				const inner =
					subject && node.type === 'pseudo' && node.value === ':has'
						? false
						: subject;
				if ( node.nodes ) {
					node.nodes.forEach( ( n ) => walk( n, inner ) );
				}
			};
			sel.nodes.forEach( ( n, i ) => {
				// Inside :not() a class excludes; only a class that is there, in any other pseudo's argument, counts.
				if ( n.type === 'pseudo' && n.value === ':not' ) {
					return;
				}
				walk( n, i >= last );
			} );
		} );
	} ).processSync( selector.replace( /#\{[^}]*\}/g, '.__interp' ) );
	return lists;
}

/**
 * Why a selector, or any selector of a list, is not this partial's: empty where each is.
 * @param {string}   selector A resolved selector, or a list of them.
 * @param {string[]} blocks   The partial's blocks.
 */
function judge( selector, blocks ) {
	for ( const { text, classes } of classesOf( selector ) ) {
		const why = judgeOne( text, classes, blocks );
		if ( why ) {
			return why;
		}
	}
	return '';
}

/**
 * Why one selector is not this partial's, or empty.
 * @param {string}   selector The selector.
 * @param {Object[]} found    Its classes.
 * @param {string[]} blocks   The partial's blocks.
 */
function judgeOne( selector, found, blocks ) {
	const classes = found.filter( ( c ) => ! neutral.test( c.name ) );
	// A selector a Sass variable writes (`#{$chosen}`) is judged by the classes it shows, and passes with none: the
	// variable is set in the same partial or the tokens.
	if ( classes.length === 0 ) {
		return selector.includes( '.__interp' ) ||
			/^(&|>)/.test( selector.trim() )
			? ''
			: 'names no block class';
	}
	if ( ! owns( blocks, classes[ 0 ].name ) ) {
		return `begins with .${ classes[ 0 ].name }, not a block of this partial`;
	}
	const stray = classes.find(
		( c ) => c.subject && ! owns( blocks, c.name )
	);
	return stray ? `styles .${ stray.name }, not a block of this partial` : '';
}

const rule = ( primary, secondary ) => ( root, result ) => {
	if (
		! stylelint.utils.validateOptions( result, ruleName, {
			actual: primary,
		} )
	) {
		return;
	}
	const file = root.source && root.source.input.file;
	if ( ! file ) {
		return;
	}
	const map = JSON.parse(
		fs.readFileSync(
			( secondary && secondary.map ) ||
				path.join( __dirname, 'style-map.json' ),
			'utf8'
		)
	);
	const name = path
		.basename( file )
		.replace( /^_/, '' )
		.replace( /\.scss$/, '' );
	if ( map.shared.includes( name ) ) {
		return;
	}
	const blocks = map.partials[ name ];
	if ( ! blocks ) {
		stylelint.utils.report( {
			ruleName,
			result,
			message: messages.unlisted( name ),
			node: root,
			word: '',
		} );
		return;
	}
	root.walkRules( ( r ) => {
		if (
			r.parent.type === 'atrule' &&
			/keyframes$/.test( r.parent.name )
		) {
			return;
		}
		if ( r.selector.startsWith( '%' ) ) {
			return;
		}
		const seen = new Set();
		for ( const selector of resolveNested( r.selector, r ) ) {
			if ( seen.has( selector ) ) {
				continue;
			}
			seen.add( selector );
			const why = judge( selector, blocks );
			if ( why ) {
				stylelint.utils.report( {
					ruleName,
					result,
					node: r,
					message: messages.leak(
						selector.replace( /\s+/g, ' ' ).slice( 0, 90 ),
						why
					),
				} );
			}
		}
	} );
};
rule.ruleName = ruleName;
rule.messages = messages;
module.exports = stylelint.createPlugin( ruleName, rule );
