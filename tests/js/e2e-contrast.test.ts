// @vitest-environment node
import { readFileSync, readdirSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import {
	contrastOf,
	groundOf,
	luminance,
	parse,
	ratio,
} from '../e2e/support/contrast';

/**
 * Contrast as the browser tests measure it (tests/e2e/support/contrast.ts, D-3434): one rule, where eight copies held
 * two thresholds and three read a see-through ground as black (the 1.11.0 audit's ALL-J-3 and ALL-J2-6).
 */
describe( 'contrast as painted, for the browser tests', () => {
	it( 'reads a see-through ground as what is behind it, not as black', () => {
		// White words on a fill with no alpha, on a white page: nothing to read.
		expect(
			contrastOf( {
				colour: 'rgb(255, 255, 255)',
				grounds: [ 'rgba(0, 0, 0, 0)', 'rgb(255, 255, 255)' ],
			} )
		).toBe( 1 );
		// And with nothing painted behind it at all, the canvas is white.
		expect(
			contrastOf( {
				colour: 'rgb(255, 255, 255)',
				grounds: [ 'rgba(0, 0, 0, 0)', 'transparent' ],
			} )
		).toBe( 1 );
	} );

	it( 'mixes a half see-through ground, and half see-through words, with what is under them', () => {
		const half = groundOf( [ 'rgba(0, 0, 0, 0.5)', 'rgb(255, 255, 255)' ] );
		expect( half.r ).toBeCloseTo( 0.5 );
		expect( half.a ).toBe( 1 );
		// Black words at half alpha on white are the same grey as that ground, against white.
		expect(
			contrastOf( {
				colour: 'rgba(0, 0, 0, 0.5)',
				grounds: [ 'rgb(255, 255, 255)' ],
			} )
		).toBeCloseTo(
			ratio( luminance( 'rgb(255, 255, 255)' ), luminance( half ) )
		);
	} );

	it( 'measures black on white as 21 and a colour on itself as 1', () => {
		expect(
			contrastOf( {
				colour: 'rgb(0, 0, 0)',
				grounds: [ 'rgb(255, 255, 255)' ],
			} )
		).toBeCloseTo( 21 );
		expect(
			contrastOf( {
				colour: 'rgb(18, 52, 86)',
				grounds: [ 'rgb(18, 52, 86)' ],
			} )
		).toBe( 1 );
	} );

	it( 'reads the colours a browser computes: commas, spaces, a slash, percentages and color(srgb)', () => {
		expect( parse( 'rgb(255, 0, 0)' ) ).toEqual( {
			r: 1,
			g: 0,
			b: 0,
			a: 1,
		} );
		expect( parse( 'rgb(255 0 0 / 0.25)' ).a ).toBe( 0.25 );
		expect( parse( 'rgba(0, 0, 255, 50%)' ).a ).toBe( 0.5 );
		expect( parse( 'color(srgb 0.5 0.25 1)' ) ).toEqual( {
			r: 0.5,
			g: 0.25,
			b: 1,
			a: 1,
		} );
		expect( parse( 'transparent' ).a ).toBe( 0 );
		expect( () => parse( 'currentcolor' ) ).toThrow( 'currentcolor' );
	} );

	it( 'takes sRGB’s 0.04045 as the line between the two curves', () => {
		// 10 of 255 is 0.0392, under either threshold; 0.0404 lies between WCAG 2.0's 0.03928 and sRGB's 0.04045.
		expect( luminance( { r: 0.0404, g: 0, b: 0, a: 1 } ) ).toBeCloseTo(
			0.2126 * ( 0.0404 / 12.92 ),
			8
		);
	} );
} );

describe( 'one home for contrast and for layout shifts in the browser tests', () => {
	it( 'leaves no spec its own luminance or its own shift observer (ALL-J-3, D-3434)', () => {
		const folder = path.join( process.cwd(), 'tests', 'e2e' );
		const specs = readdirSync( folder ).filter( ( file ) =>
			file.endsWith( '.spec.ts' )
		);
		expect( specs.length ).toBeGreaterThan( 20 );
		const copies = specs.filter( ( file ) =>
			/0\.04045|0\.03928|type: 'layout-shift'/.test(
				readFileSync( path.join( folder, file ), 'utf8' )
			)
		);
		expect( copies ).toEqual( [] );
	} );
} );
