/**
 * COH-D-6 and COH-D-7 (the 1.9.0 release audit; D-2352): the builder's stylesheets read the custom properties a theme
 * sets (HOOKS.md) rather than writing their values out again, so a theme's `--cbuild-dim`, `--cbuild-control`,
 * `--cbuild-focus-ring` or `--cbuild-maple` reaches every rule it is documented for.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';

/** Where the builder's stylesheets are. */
const STYLES = join( __dirname, '../../assets/src/builder/style' );

/**
 * Each declaration of the builder's stylesheets, with its file and line.
 *
 * @param pattern What the declaration matches.
 */
function found( pattern: RegExp ): string[] {
	return readdirSync( STYLES )
		.filter( ( file ) => file.endsWith( '.scss' ) )
		.flatMap( ( file ) =>
			readFileSync( join( STYLES, file ), 'utf8' )
				.split( '\n' )
				.map( ( line, at ) => ( { line, at: at + 1 } ) )
				.filter( ( { line } ) => pattern.test( line ) )
				.map(
					( { line, at } ) => `${ file }:${ at }: ${ line.trim() }`
				)
		);
}

describe( "the builder's stylesheets and its custom properties", () => {
	it( 'dims what cannot be used now by --cbuild-dim alone', () => {
		// The shopper's art outside the deck, shown faint in the editor, is no control that can't be used: that one
		// declaration, its value and its file, is the only one let through (ALL-L5-10), not the whole partial.
		expect(
			found( /opacity:\s*0?\.\d/ ).map( ( line ) =>
				line.replace( /:\d+:/, ':' )
			)
		).toEqual( [ '_graphic.scss: opacity: 0.45;' ] );
	} );

	it( "gives a link that is a control --cbuild-control's height", () => {
		expect( found( /min-block-size:\s*1\.5rem/ ) ).toEqual( [] );
	} );

	it( "draws the focus ring's band at --cbuild-focus-ring everywhere", () => {
		expect( found( /0 0 0 \d+px var\(--cbuild-focus-contrast\)/ ) ).toEqual(
			[]
		);
	} );

	// F2-20 (1.13.0's whole read): a change of state moves at the builder's own ease, which a theme sets.
	it( 'eases every transition by --cbuild-ease', () => {
		expect(
			found( /transition:.*(?<!-)\bease(-in|-out|-in-out)?\b(?!-)/ )
		).toEqual( [] );
	} );

	// F2-5 and F2-6: the room kept for the bar without the script, and the deck picked that takes a graphic, each
	// written once in the tokens.
	it( "writes the bar's room and the artwork's deck picked once", () => {
		expect( found( /3\.25rem/ ) ).toEqual( [
			expect.stringMatching( /^_tokens\.scss:\d+: \$bar-room:/ ),
		] );
		expect( found( /scroll-margin-block-end:.*10rem/ ) ).toEqual( [] );
		expect( found( /cbuild-card__graphic:not\(\[hidden\]\)/ ) ).toEqual( [
			expect.stringMatching( /^_tokens\.scss:/ ),
		] );
	} );

	it( "says the maple's usual colour once", () => {
		expect( found( /#dcbf8f/i ) ).toHaveLength( 1 );
	} );

	// COH-D-18, COH-D-19 and COH-D-21 (the 1.9.0 release audit; D-2361): a rule said once.
	it( 'hides a thing to all but a screen reader by %cbuild-hidden alone', () => {
		expect( found( /clip-path:\s*inset\(50%\)/ ) ).toEqual( [
			expect.stringMatching( /^_tokens\.scss:/ ),
		] );
	} );

	it( "lays the bar's delivery line and notes out in the bar's own stylesheet", () => {
		expect(
			found( /cbuild-bar__more-lines/ ).filter(
				( line ) => ! line.startsWith( '_bar.scss:' )
			)
		).toEqual( [] );
	} );

	it( "says a calm wait once, for reduced motion and the kit's subtle Motion both", () => {
		// The line along the board's foot, once, and its calm stand-in, once, for both.
		expect( found( /cbuild-picture--drawing\)::after/ ) ).toHaveLength( 1 );
		expect(
			found( /display:\s*none;/ ).filter( ( line ) =>
				line.startsWith( '_waiting.scss:' )
			)
		).toHaveLength( 1 );
	} );

	// The 1.14.0 whole read's FRT-814 to FRT-818: a value, a pair or a block said once.
	it( 'says the wait for a script that never comes once, in the tokens', () => {
		expect( found( /\b4s\b/ ) ).toEqual( [
			expect.stringMatching( /^_tokens\.scss:\d+: \$settle: 4s;$/ ),
		] );
	} );

	it( "uses the board's row's floor where it is said, declared before its first use", () => {
		expect( found( /max\(10rem/ ) ).toEqual( [] );
		const three = found( /\$three-floor/ ).filter( ( line ) =>
			line.startsWith( '_three.scss:' )
		);
		expect( three[ 0 ] ).toMatch( /\$three-floor: 10rem;$/ );
		expect( three.length ).toBeGreaterThan( 2 );
	} );

	it( 'paints the words on a fill in the accent in one mixin', () => {
		expect(
			found( /-webkit-text-fill-color:\s*var\(--cbuild-on-accent\)/ )
		).toEqual( [ expect.stringMatching( /^_tokens\.scss:/ ) ] );
	} );

	it( "gives the bar's quiet words their look in one rule", () => {
		expect(
			found( /font-weight:\s*400/ ).filter( ( line ) =>
				line.startsWith( '_bar.scss:' )
			)
		).toHaveLength( 1 );
	} );

	it( "holds the filters' waits for the script in one scripting block", () => {
		expect(
			found( /@media \(scripting: enabled\)/ ).filter( ( line ) =>
				line.startsWith( '_filters.scss:' )
			)
		).toHaveLength( 1 );
	} );

	// ROT-F-705: the graphic editor's held room is held for the wait alone, as Upload is hidden, should the script
	// never come; then it takes none.
	// By a delay, not a duration, which a theme's reduced-motion reset shortens (RR-J-4, D-4224).
	it( "holds the graphic editor's room for the wait alone", () => {
		const graphic = readFileSync( join( STYLES, '_graphic.scss' ), 'utf8' );
		expect( graphic ).toMatch(
			/:is\(\.cbuild-graphic__controls, \.cbuild-graphic__drop\)\[hidden\] \{[^}]*max-block-size: 0;[^}]*animation: cbuild-unclip 0s \$settle reverse both;/
		);
	} );

	// ROT-F-706: the maple under the shopper's own graphic is a picture's colour in forced colours, as the top's is.
	it( 'keeps the maple under the graphic in forced colours', () => {
		for ( const [ file, rule ] of [
			[ '_board.scss', ':where(.cbuild-board__layer--graphic) {' ],
			[ '_picture.scss', ':where(.cbuild-picture__art:not([hidden])) {' ],
		] as const ) {
			const css = readFileSync( join( STYLES, file ), 'utf8' );
			const body = css.slice(
				css.indexOf( rule ),
				css.indexOf( '}', css.indexOf( rule ) )
			);
			expect( `${ file }: ${ body }` ).toContain( 'background: $maple;' );
			expect( `${ file }: ${ body }` ).toContain(
				'forced-color-adjust: none;'
			);
		}
	} );

	// FRT-506: the bare deck the editor and the proofs draw is the board picture's maple, not a second one.
	it( "draws the editor's bare deck in the board's maple", () => {
		const deck = readFileSync(
			join( __dirname, '../../assets/src/inline/graphic-deck.css' ),
			'utf8'
		);
		expect( deck ).toMatch(
			/\.cbuild-graphic__bleed\) \{[^}]*background: #dcbf8f;/
		);
	} );
} );
