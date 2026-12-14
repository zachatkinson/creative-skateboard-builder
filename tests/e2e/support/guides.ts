/**
 * The proof's and the editor's guides, each a dark line and a light one beside it in its own style, as the focus ring
 * is (ALL-G-4, D-2413, D-229): on any art, black or white or anything between, one of the two stands out by 3:1 or
 * better (WCAG 1.4.11). The editor's deck and both proofs, the shopper's and staff's, are measured by the one check
 * (walkthrough D-8, D-2827).
 */
import { expect } from './test';

export interface GuideTones {
	guide: string;
	black: number;
	white: number;
	same: boolean;
	wide: boolean;
}

/**
 * Each guide's tones against black art and white, run in the page by `evaluateAll()`, so it holds all it needs.
 *
 * @param found The guides.
 * @return Each guide's better contrast on black and on white, and whether its two lines share a style and width.
 */
export function guideTones( found: Element[] ): GuideTones[] {
	const luminance = ( colour: string ) => {
		const scale = colour.startsWith( 'color(' ) ? 1 : 255;
		const [ r, g, b ] = ( colour.match( /[\d.]+/g ) ?? [] )
			.slice( 0, 3 )
			.map( ( part ) => {
				const c = Number( part ) / scale;
				return c <= 0.04045
					? c / 12.92
					: ( ( c + 0.055 ) / 1.055 ) ** 2.4;
			} );
		return 0.2126 * ( r ?? 0 ) + 0.7152 * ( g ?? 0 ) + 0.0722 * ( b ?? 0 );
	};
	const ratio = ( a: number, b: number ) =>
		( Math.max( a, b ) + 0.05 ) / ( Math.min( a, b ) + 0.05 );
	return found.map( ( guide ) => {
		const own = getComputedStyle( guide );
		const tones = [ own.borderTopColor, own.outlineColor ].map( luminance );
		return {
			guide: guide.className,
			// On the black art, and on white, the better of the two tones.
			black: Math.max( ...tones.map( ( t ) => ratio( t, 0 ) ) ),
			white: Math.max( ...tones.map( ( t ) => ratio( t, 1 ) ) ),
			same: own.outlineStyle === own.borderTopStyle,
			wide: parseFloat( own.outlineWidth ) >= 2,
		};
	} );
}

/**
 * Each guide shows on black art and on white, its two lines in one style, the light one drawn.
 *
 * @param guides The guides' tones, three or more.
 */
export function expectGuidesShow( guides: GuideTones[] ): void {
	expect( guides.length ).toBeGreaterThanOrEqual( 3 );
	for ( const one of guides ) {
		expect( one.black, `${ one.guide } on black` ).toBeGreaterThanOrEqual(
			3
		);
		expect( one.white, `${ one.guide } on white` ).toBeGreaterThanOrEqual(
			3
		);
		expect( one.same, `${ one.guide }: one line style` ).toBe( true );
		expect( one.wide, `${ one.guide }: its light line drawn` ).toBe( true );
	}
}
