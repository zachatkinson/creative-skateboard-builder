/**
 * The build's link as a QR code, for a desktop shopper to open it on a phone (M16, Zach's N1, D-1046). A chunk of its
 * own, `build/builder/qr.js`, loaded on the press alone, so the builder's script stays inside its 15 kB. Drawn in the
 * browser from the link the page already has: nothing is asked of another site.
 */
import { correction, generate } from 'lean-qr';
import { toSvgDataURL } from 'lean-qr/extras/svg';

/**
 * The code as an SVG image's address, black on white with the four modules of quiet zone the standard asks for, at
 * correction level M, which a phone reads from a screen.
 *
 * @param link The link.
 */
export function qr( link: string ): string {
	return toSvgDataURL(
		generate( link, { minCorrectionLevel: correction.M } ),
		{ on: 'black', off: 'white', pad: 4 }
	);
}
