/**
 * The proof's and the editor's guides, each a dark line and a light one beside it in its own style, as the focus ring
 * is (ALL-G-4, D-2413, D-229): on any art, black or white or anything between, one of the two stands out by 3:1 or
 * better (WCAG 1.4.11). The editor's deck and both proofs, the shopper's and staff's, are measured by the one check
 * (walkthrough D-8, D-2827).
 */
import { expect } from './test';
import { contrastOf } from './contrast';

export interface GuideTones {
	guide: string;
	/** The two lines' colours, as computed: the border's and the outline's. */
	tones: string[];
	same: boolean;
	wide: boolean;
}

/**
 * Each guide's two tones, run in the page by `evaluateAll()`, so it holds all it needs. The contrast is worked out
 * after, by the browser tests' one rule (support/contrast.ts, D-3434).
 *
 * @param found The guides.
 * @return Each guide's two tones, and whether its two lines share a style and width.
 */
export function guideTones( found: Element[] ): GuideTones[] {
	return found.map( ( guide ) => {
		const own = getComputedStyle( guide );
		return {
			guide: guide.className,
			tones: [ own.borderTopColor, own.outlineColor ],
			same: own.outlineStyle === own.borderTopStyle,
			wide: parseFloat( own.outlineWidth ) >= 2,
		};
	} );
}

/**
 * The better of a guide's two tones on art of one colour, each laid over the art by its alpha.
 *
 * @param tones The guide's two tones.
 * @param art   The art's colour.
 */
function better( tones: string[], art: string ): number {
	return Math.max(
		...tones.map( ( tone ) =>
			contrastOf( { colour: tone, grounds: [ art ] } )
		)
	);
}

/**
 * Each guide shows on black art and on white, its two lines in one style, the light one drawn.
 *
 * @param guides The guides' tones, three or more.
 */
export function expectGuidesShow( guides: GuideTones[] ): void {
	expect( guides.length ).toBeGreaterThanOrEqual( 3 );
	for ( const one of guides ) {
		expect(
			better( one.tones, 'rgb(0, 0, 0)' ),
			`${ one.guide } on black`
		).toBeGreaterThanOrEqual( 3 );
		expect(
			better( one.tones, 'rgb(255, 255, 255)' ),
			`${ one.guide } on white`
		).toBeGreaterThanOrEqual( 3 );
		expect( one.same, `${ one.guide }: one line style` ).toBe( true );
		expect( one.wide, `${ one.guide }: its light line drawn` ).toBe( true );
	}
}
