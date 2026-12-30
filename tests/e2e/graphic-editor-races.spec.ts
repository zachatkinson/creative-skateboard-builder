/**
 * The graphic editor's round trips in the order the shopper chose (spec: The editor (A2); #402): a later choice wins
 * over an earlier request still on its way, no request goes for a graphic with no token, and what the editor says when
 * a route fails is the builder's own words, never WordPress's.
 */

import type { Page, Request, Route } from '@playwright/test';
import { twoFrames } from './support/shifts';
import { expect, test } from './support/test';
import {
	BLACK,
	IMAGE,
	adjust,
	clearUploads,
	editorHooks,
	upload,
} from './support/graphic-editor';

clearUploads();

/** A graphic's placement, by its token: `graphics/<token>/placement`, the token never empty. */
const PLACEMENT = /\/graphics\/([^/?]*)\/placement/;

/** The kit's placement Remove graphic takes off: `graphics/placement`. */
const REMOVAL = /\/graphics\/placement(\?|$)/;

/** The upload's route. */
const UPLOADS = /\/graphics(\?|$)/;

/**
 * WordPress's own refusal of each placement from now, as a route that is not there answers (#402).
 *
 * @param page    The page.
 * @param message WordPress's words, which the shopper never sees.
 */
async function unrouted( page: Page, message: string ): Promise< void > {
	await page.route( PLACEMENT, ( route ) =>
		route.fulfill( {
			status: 404,
			contentType: 'application/json',
			body: JSON.stringify( {
				code: 'rest_no_route',
				message,
				data: { status: 404 },
			} ),
		} )
	);
}

/**
 * Hold a route's answers: each request reaches the shop's server at once, as the shopper's would, and its answer is
 * held until released, as a slow line holds it; an upload is held on its way instead. Only the first request of the method is held.
 *
 * @param page   The page.
 * @param url    The route's address.
 * @param method The method held.
 */
async function holding(
	page: Page,
	url: RegExp,
	method: string
): Promise< { seen: Promise< Request >; release: () => void } > {
	let release: () => void = () => undefined;
	const held = new Promise< void >( ( done ) => ( release = done ) );
	let saw: ( request: Request ) => void = () => undefined;
	const seen = new Promise< Request >( ( done ) => ( saw = done ) );
	let first = true;
	await page.route( url, async ( route: Route ) => {
		// The first answer alone is held: the requests after it go as they come.
		if ( method !== route.request().method() || ! first ) {
			await route.fallback();
			return;
		}
		first = false;
		saw( route.request() );
		// An upload is held before it is sent: Playwright's fetch of the route can't send a file's form again.
		if ( 'POST' === method ) {
			await held;
			await route.continue();
			return;
		}
		const response = await route.fetch();
		await held;
		await route.fulfill( { response } );
	} );
	return { seen, release };
}

/**
 * The placements the page asks for, by their token, as they are sent.
 *
 * @param page The page.
 */
function placements( page: Page ): string[] {
	const tokens: string[] = [];
	page.on( 'request', ( request ) => {
		const token = PLACEMENT.exec( request.url() )?.[ 1 ];
		if ( 'PUT' === request.method() && undefined !== token ) {
			tokens.push( token );
		}
	} );
	return tokens;
}

/**
 * Remove graphic, pressed.
 *
 * @param page The page.
 */
async function removing( page: Page ): Promise< void > {
	await page
		.locator( '#cbuild-graphic' )
		.getByRole( 'button', { name: /^(Remove graphic|Retirer l’image)$/ } )
		.click();
}

/**
 * Hold the view the editor asks for again once an upload is placed with Fit to deck (#405): the request reaches the
 * shop's server at once and its answer is held until released, so what the shopper does meanwhile comes first (#418).
 *
 * @param page The page.
 */
async function holdingView(
	page: Page
): Promise< { seen: Promise< void >; release: () => void } > {
	let release: () => void = () => undefined;
	const held = new Promise< void >( ( done ) => ( release = done ) );
	let saw: () => void = () => undefined;
	const seen = new Promise< void >( ( done ) => ( saw = done ) );
	let armed = false;
	// The view is asked once Fit to deck answers: only a request for it after the fit is sent is held.
	page.on( 'request', ( request ) => {
		if (
			'PUT' === request.method() &&
			PLACEMENT.test( request.url() ) &&
			( request.postData() ?? '' ).includes( '"frame":"fit"' )
		) {
			armed = true;
		}
	} );
	await page.route( /\/state/, async ( route: Route ) => {
		if ( ! armed || 'GET' !== route.request().method() ) {
			await route.fallback();
			return;
		}
		armed = false;
		saw();
		const response = await route.fetch();
		await held;
		await route.fulfill( { response } );
	} );
	return { seen, release };
}

test.describe( 'the graphic editor’s round trips', () => {
	editorHooks();

	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip(
			false === javaScriptEnabled,
			'Without the script each form loads a page: nothing overlaps.'
		);
	} );

	// #402: the removal's answer, and the view it asks for, came after the new upload's, so the new graphic's token went
	// with the old view and its placement went to `graphics//placement`, which answered WordPress's 404 in its words.
	test( 'Remove graphic then a new image before the removal answers: the new graphic is placed', async ( {
		page,
	} ) => {
		await upload( page );
		const editor = page.locator( '#cbuild-graphic' );
		const tokens = placements( page );
		const removal = await holding( page, REMOVAL, 'DELETE' );
		const uploads = await holding( page, UPLOADS, 'POST' );
		await removing( page );
		await removal.seen;
		await editor.locator( 'input[type=file]' ).setInputFiles( BLACK );
		await uploads.seen;
		// The removal answers first, then the upload: the order the review saw. The upload chosen since holds the editor,
		// so the removal asks no view (D-4079): every view of the deck step, the editor's, asked from its answer until
		// the fit is sent is counted. Next's answer, asked ahead for the trucks step (D-355), is not the removal's.
		const views: string[] = [];
		let fitting = false;
		page.on( 'request', ( request ) => {
			if (
				PLACEMENT.test( request.url() ) &&
				'PUT' === request.method()
			) {
				fitting = true;
			}
			if (
				! fitting &&
				request.url().includes( '/state' ) &&
				'deck' ===
					new URL( request.url() ).searchParams.get( 'cbuild[step]' )
			) {
				views.push( request.url() );
			}
		} );
		const removed = page.waitForResponse(
			( answer ) =>
				REMOVAL.test( answer.url() ) &&
				'DELETE' === answer.request().method()
		);
		removal.release();
		await removed;
		const fitted = page.waitForResponse(
			( answer ) =>
				PLACEMENT.test( answer.url() ) &&
				( answer.request().postData() ?? '' ).includes(
					'"frame":"fit"'
				)
		);
		uploads.release();
		expect( ( await fitted ).status() ).toBe( 200 );
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
		await expect(
			editor.locator( '.cbuild-graphic__refused' )
		).toBeHidden();
		expect( tokens, 'no placement sent without a token' ).not.toContain(
			''
		);
		expect( views, 'no view asked for the removal' ).toEqual( [] );
	} );

	// #402's other actions: Replace. A move's answer on its way as a new image is chosen is the old graphic's, and
	// is not drawn over the new one.
	test( 'a new image chosen while a move is answered: the new graphic stays drawn', async ( {
		page,
	} ) => {
		await upload( page );
		const editor = page.locator( '#cbuild-graphic' );
		const art = editor.locator( '.cbuild-graphic__art' );
		const before = await art.getAttribute( 'src' );
		const moves = await holding( page, PLACEMENT, 'PUT' );
		await adjust( page );
		await editor.locator( '[data-move="right"]' ).click();
		const moved = await moves.seen;
		const fitted = page.waitForResponse(
			( answer ) =>
				PLACEMENT.test( answer.url() ) &&
				( answer.request().postData() ?? '' ).includes(
					'"frame":"fit"'
				)
		);
		await editor.locator( 'input[type=file]' ).setInputFiles( BLACK );
		await fitted;
		await expect( art ).not.toHaveAttribute( 'src', String( before ) );
		const after = await art.getAttribute( 'src' );
		// The old graphic's late answer is let in, and the new one stays: read once that answer has come and the page
		// has drawn two frames since, in place of a fixed 500 ms (TJS-9).
		const late = page.waitForResponse(
			( answer ) => answer.request() === moved
		);
		moves.release();
		await late;
		await twoFrames( page );
		await expect( art ).toHaveAttribute( 'src', String( after ) );
		await expect(
			editor.locator( '.cbuild-graphic__refused' )
		).toBeHidden();
	} );

	// #402's other actions: a turn or Fit to deck pressed while Remove graphic is on its way sends nothing for the
	// graphic being taken off, so no refusal follows the removal.
	test( 'a turn or Fit to deck while Remove graphic is answered sends nothing', async ( {
		page,
	} ) => {
		await upload( page );
		const editor = page.locator( '#cbuild-graphic' );
		await adjust( page );
		const tokens = placements( page );
		const removal = await holding( page, REMOVAL, 'DELETE' );
		await removing( page );
		await removal.seen;
		await editor.locator( '[data-move="right90"]' ).click();
		await editor.locator( '[data-frame="fit"]' ).click();
		// Fixed wait: past the editor's pause, a move would have been sent.
		await page.waitForTimeout( 400 );
		expect( tokens, 'nothing sent while the graphic is taken off' ).toEqual(
			[]
		);
		removal.release();
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeHidden();
		await expect(
			editor.locator( '.cbuild-graphic__refused' )
		).toBeHidden();
		expect( tokens ).toEqual( [] );
	} );

	// #402: WordPress's own refusal, as a route that is not there answers, is said in the builder's words.
	test( 'a placement refused by WordPress is said in the builder’s words', async ( {
		page,
	} ) => {
		await upload( page );
		const editor = page.locator( '#cbuild-graphic' );
		await unrouted(
			page,
			'No route was found matching the URL and request method.'
		);
		await adjust( page );
		await editor.locator( '[data-frame="fill"]' ).click();
		const words = editor.locator( '.cbuild-graphic__refused' );
		await expect( words ).toBeVisible();
		await expect( words ).not.toHaveText( /No route was found/ );
		await expect( words ).toHaveText(
			/Your change didn't reach the shop|Votre modification n’est pas parvenue à la boutique/
		);
	} );

	// #418: the view asked after an upload came after a placement WordPress refused, and its editor said nothing, so the
	// refusal went from the screen.
	test( 'a refusal said while the view asked after an upload is on its way stays once the view comes', async ( {
		page,
	} ) => {
		const view = await holdingView( page );
		// The view is held here, so the upload is not waited on to draw it.
		await upload( page, true, IMAGE, false );
		await view.seen;
		const editor = page.locator( '#cbuild-graphic' );
		await unrouted( page, 'No route was found.' );
		await adjust( page );
		await editor.locator( '[data-frame="fill"]' ).click();
		const words = editor.locator( '.cbuild-graphic__refused' );
		await expect( words ).toBeVisible();
		const shown = page.waitForResponse( ( answer ) =>
			answer.url().includes( '/state' )
		);
		view.release();
		await shown;
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
		await expect( words ).toBeVisible();
		await expect( words ).toHaveText(
			/Your change didn't reach the shop|Votre modification n’est pas parvenue à la boutique/
		);
	} );

	// #418: a placement the server kept while that view was on its way is the shopper's later choice: the view, asked
	// before it, does not put the graphic back where Fit to deck left it.
	test( 'a placement kept while the view asked after an upload is on its way stays once the view comes', async ( {
		page,
	} ) => {
		const view = await holdingView( page );
		// The view is held here, so the upload is not waited on to draw it.
		await upload( page, true, IMAGE, false );
		await view.seen;
		const editor = page.locator( '#cbuild-graphic' );
		const art = editor.locator( '.cbuild-graphic__art' );
		const fitted = await art.getAttribute( 'style' );
		const pictureFitted =
			( await page
				.locator(
					'.cbuild-picture .cbuild-board__image[src*="/graphics/"]'
				)
				.getAttribute( 'style' ) ) ?? '';
		await adjust( page );
		const filled = page.waitForResponse(
			( answer ) =>
				PLACEMENT.test( answer.url() ) &&
				( answer.request().postData() ?? '' ).includes(
					'"frame":"fill"'
				)
		);
		await editor.locator( '[data-frame="fill"]' ).click();
		await filled;
		await expect( art ).not.toHaveAttribute( 'style', fitted ?? '' );
		const fill = await art.getAttribute( 'style' );
		const images = page.locator(
			'.cbuild-picture .cbuild-board__image[src*="/graphics/"]'
		);
		// The picture took Fill's place, so the view's coming can be seen to leave it (TJS-10).
		await expect( images ).not.toHaveAttribute( 'style', pictureFitted );
		const pictured = await images.getAttribute( 'style' );
		const shown = page.waitForResponse( ( answer ) =>
			answer.url().includes( '/state' )
		);
		view.release();
		await shown;
		await expect( editor.locator( '.cbuild-graphic__deck' ) ).toBeVisible();
		await expect( art ).toHaveAttribute( 'style', fill ?? '' );
		// The picture draws the graphic where the server kept it last, as the editor does.
		await expect( images ).toHaveAttribute( 'style', pictured ?? '' );
	} );

	// #438: the view asked after an upload came while a refusal's words were still on their way, after its status: the
	// words went to the editor the view had replaced, and the shopper saw no refusal.
	test( 'a refusal whose words come after the view asked after an upload is still said', async ( {
		page,
	} ) => {
		const view = await holdingView( page );
		// The view is held here, so the upload is not waited on to draw it.
		await upload( page, true, IMAGE, false );
		await view.seen;
		// A slow line: the refusal's body comes after its status, once the test lets it.
		await page.evaluate( () => {
			const read = Response.prototype.json;
			Response.prototype.json = function ( this: Response ) {
				if (
					404 !== this.status ||
					! this.url.includes( '/placement' )
				) {
					return read.call( this );
				}
				return new Promise( ( done ) => {
					(
						window as Window & { cbuildBody?: () => void }
					 ).cbuildBody = () => done( read.call( this ) );
				} );
			};
		} );
		const editor = page.locator( '#cbuild-graphic' );
		await unrouted( page, 'No route was found.' );
		await adjust( page );
		const refused = page.waitForResponse(
			( answer ) =>
				PLACEMENT.test( answer.url() ) && 404 === answer.status()
		);
		await editor.locator( '[data-frame="fill"]' ).click();
		await refused;
		const shown = page.waitForResponse( ( answer ) =>
			answer.url().includes( '/state' )
		);
		view.release();
		await shown;
		await twoFrames( page );
		await page.waitForFunction( () => 'cbuildBody' in window );
		await page.evaluate( () =>
			( window as Window & { cbuildBody?: () => void } ).cbuildBody?.()
		);
		const words = editor.locator( '.cbuild-graphic__refused' );
		await expect( words ).toBeVisible();
		await expect( words ).toHaveText(
			/Your change didn't reach the shop|Votre modification n’est pas parvenue à la boutique/
		);
	} );
} );
