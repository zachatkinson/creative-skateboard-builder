/**
 * The build's link as a QR code (M16, D-1046): an SVG image's address, black on white, with its quiet zone.
 */
import { describe, expect, it } from 'vitest';
import { correction, generate } from 'lean-qr';
import { toSvgDataURL } from 'lean-qr/extras/svg';
import { qr } from '../../assets/src/builder/qr';

describe( 'qr', () => {
	it( 'draws the link as an SVG image, black on white, four modules of quiet zone, at level M or above', () => {
		const link = 'https://shop.test/build/?cbuild%5Bdeck%5D=7';
		const made = qr( link );
		expect( made ).toMatch( /^data:image\/svg\+xml;base64,/ );
		const svg = atob( made.split( ',' )[ 1 ]! );
		const code = generate( link, { minCorrectionLevel: correction.M } );
		// The quiet zone: four modules a side.
		expect( svg ).toContain(
			`viewBox="-4 -4 ${ code.size + 8 } ${ code.size + 8 }"`
		);
		expect( svg ).toContain( 'black' );
		expect( svg ).toContain( 'white' );
		// Level L makes a smaller code for this link than M asks, so the module's size above is M's and not L's
		// (ALL-L4-7): the viewBox tells the two levels apart only where their sizes differ.
		expect( generate( link ).size ).toBeLessThan( code.size );
	} );

	// TJS-27: the modules drawn are the link's own, at M, not another's.
	it( "encodes the link it is given, each module as lean-qr's code for it has it", () => {
		const link = 'https://shop.test/build/?cbuild%5Bdeck%5D=7';
		const drawn = ( of: string ) =>
			toSvgDataURL(
				generate( of, { minCorrectionLevel: correction.M } ),
				{ on: 'black', off: 'white', pad: 4 }
			);
		expect( qr( link ) ).toBe( drawn( link ) );
		expect( qr( link ) ).not.toBe(
			drawn( 'https://shop.test/build/?cbuild%5Bdeck%5D=8' )
		);
	} );
} );
