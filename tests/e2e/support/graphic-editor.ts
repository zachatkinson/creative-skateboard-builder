import { builderFixture } from './fixture';
import path from 'node:path';
import { axe } from './axe';
import { uncovered } from './covers';
import { graphicsRemoved, uploadsCleared } from './uploads';
import { answerDrawn } from './state';
import { expect, test, Page } from './test';

export const fixture = builderFixture;

export const IMAGE = path.join(
	process.cwd(),
	'tests',
	'Fixtures',
	'graphics',
	'plain.png'
);

/** The same size, all black, as dark art is (ALL-G-4). */
export const BLACK = path.join( path.dirname( IMAGE ), 'black.png' );

/**
 * A poster shaped as the owner's (#377): 249 by 354 px, its proportion 5,976 by 8,496's, grey with a red title band 6 %
 * to 25 % down and a blue band 90 % to 94 % down. Generated, never the owner's art.
 */
export const POSTER = path.join( path.dirname( IMAGE ), 'poster.png' );

/**
 * Open the editor's Adjust, where its steppers and fits are (#377, D-3822), if it is closed.
 *
 * @param page The page.
 */
export async function adjust( page: Page ): Promise< void > {
	const details = page.locator( '#cbuild-graphic .cbuild-graphic__adjust' );
	if (
		! ( await details.evaluate(
			( open ) => ( open as HTMLDetailsElement ).open
		) )
	) {
		await details.locator( 'summary' ).click();
	}
	await expect( details ).toHaveAttribute( 'open', '' );
}

/**
 * The upload route's refusal of a file it does not take, which a test causes on purpose: the suites' net lets it
 * through where the test declares it (D-3430).
 */
export const REFUSED = { url: /\/wp-json\/cbuild\/v1\/graphics$/, status: 415 };

/**
 * The kit's page on the deck step, the 8.0 in deck picked, which takes a graphic.
 */
export const deckStep = (): string => {
	const { graphic, parts } = fixture();
	const url = new URL( graphic.page );
	url.searchParams.set(
		'cbuild[deck]',
		String( parts[ 'builder-test-deck-8-0' ] )
	);
	url.searchParams.set( 'cbuild[step]', 'deck' );
	return url.toString();
};

/**
 * The deck step's cards with the graphic's deck picked: Choose a different deck, which the artwork state links to
 * (#375, D-3804).
 */
export const choosing = (): string => {
	const url = new URL( deckStep() );
	url.searchParams.set(
		'cbuild[_choose]',
		String( fixture().parts[ 'builder-test-deck-8-0' ] )
	);
	return url.toString();
};

/**
 * Upload the fixture's image through the editor's form.
 *
 * @param page     The page.
 * @param scripted Whether the page runs the script, which places the upload by Fit to deck through the route.
 * @param image    The image's file.
 * @param drawn    Whether to wait for the view the store asks once the upload is placed to be drawn: with the script,
 *                 unless the test holds that view itself (D-4253).
 */
export async function upload(
	page: Page,
	scripted = true,
	image = IMAGE,
	drawn = scripted
) {
	const editor = page.locator( '#cbuild-graphic' );
	// With the script, the upload is placed by Fit to deck: the editor is the new graphic's once that is answered.
	const fitted = scripted
		? page.waitForResponse(
				( answer ) =>
					answer.url().includes( '/placement' ) &&
					( answer.request().postData() ?? '' ).includes(
						'"frame":"fit"'
					)
			)
		: null;
	// Once placed, the store asks the route again and draws its answer over the editor: a stroke begun before then was
	// lost to the drawing (CI run 52746913223, rtl), so the upload is done once that answer is drawn (D-4253).
	const placing = async () => {
		await choose( page, image, scripted );
		await fitted;
	};
	await ( drawn ? answerDrawn( page, placing ) : placing() );
	await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
}

export interface Placed {
	name: string;
	width: number;
	height: number;
	left: number;
	top: number;
	given: { width: number; height: number; left: number; top: number };
}

/**
 * Choose a file in the editor: with the script it is sent as it is chosen (D-2749); without it, Upload sends the form.
 *
 * @param page     The page.
 * @param image    The file.
 * @param scripted Whether the page runs the script.
 */
export async function choose( page: Page, image: string, scripted: boolean ) {
	const editor = page.locator( '#cbuild-graphic' );
	await editor.locator( 'input[type=file]' ).setInputFiles( image );
	if ( ! scripted ) {
		await editor
			.getByRole( 'button', { name: /^(Upload|Téléverser)$/ } )
			.click();
	}
}

/**
 * axe on a region of the editor, each control cut by the sticky bar or stage first brought into view as a shopper
 * scrolls to it (D-527). On a phone the editor is taller than the screen, so its move buttons fell under the bar
 * wherever the upload left the page, and axe counted them too small (D-2475).
 *
 * @param page    The page.
 * @param name    What is being checked, for the message.
 * @param include The CSS selector of the region.
 */
export async function axeInView( page: Page, name: string, include: string ) {
	await uncovered( page );
	await axe( page, name, include );
}

/**
 * The middle of one of the placed graphic's corner handles, on the screen.
 *
 * @param page The page.
 * @param name The handle: `nw`, `ne`, `se` or `sw`.
 */
export async function handleAt(
	page: Page,
	name: string
): Promise< { x: number; y: number } > {
	const box = await page
		.locator(
			`.cbuild-graphic .cbuild-graphic__handle[data-handle="${ name }"]`
		)
		.boundingBox();
	if ( null === box ) {
		throw new Error( 'No handle drawn.' );
	}
	return { x: box.x + box.width / 2, y: box.y + box.height / 2 };
}

/**
 * The placement the page holds: the deck's art layer's style.
 *
 * @param page The page.
 */
export const placed = ( page: Page ) =>
	page
		.locator( '.cbuild-graphic .cbuild-graphic__art' )
		.getAttribute( 'style' );

export function clearUploads(): void {
	// The hour's upload counts start empty in each project's run of the file, so a lane's projects on one site never meet
	// the shop's hourly cap for the suite's pace (D-2260).
	test.beforeAll( () => uploadsCleared() );
}

export function editorHooks(): void {
	test.beforeEach( async ( { page } ) => {
		await page.goto( deckStep() );
	} );

	test.afterEach( () => graphicsRemoved() );
}
