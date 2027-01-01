/**
 * The sizing chart asked ahead by the store (#445, D-4278): where the step offers the chart closed, the store asks the
 * state route for it as the page starts, and again once a move's answer offers it, with the request "I don't know"
 * makes, so its first open takes the answer kept for the minute and asks nothing, whatever the host's headers leave
 * the browser's cache. Each test runs the script afresh.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

interface Defined {
	state: { view: Record< string, unknown > };
	actions: { follow: ( event: MouseEvent ) => void };
	callbacks: { init: () => void };
}

const ORIGIN = window.location.origin;
const CHART = ORIGIN + '/?cbuild%5Bstep%5D=deck&cbuild%5B_fit%5D=open';

/**
 * A deck step's view, with the width question's guide as given, or none.
 *
 * @param guide The guide: whether its chart is open, and its "I don't know".
 */
function deck(
	guide?: { open: boolean; ask: { shown: boolean; url: string } } | null
): Record< string, unknown > {
	return {
		url: ORIGIN + '/?cbuild%5Bstep%5D=deck',
		step: {
			slot: 'deck',
			...( guide ? { shelf: { width: { asking: true, guide } } } : {} ),
		},
		title: 'Step 1 of 7: Deck',
		status: '',
		isChanges: false,
		errors: { shown: false },
	};
}

/** The chart offered closed. */
const OFFERED = { open: false, ask: { shown: true, url: CHART } };

let asked: URL[];
let replies: Array< Record< string, unknown > >;

/**
 * The store's script run afresh on a deck step showing the view given, with its "I don't know" and another link.
 *
 * @param view The view the page was drawn with.
 */
async function fresh( view: Record< string, unknown > ) {
	vi.resetModules();
	const support = await import( './support/interactivity' );
	const { NAME } = await import( '../../assets/src/builder/name' );
	await import( '../../assets/src/builder/view' );
	support.setConfig( NAME, {
		endpoint: ORIGIN + '/wp-json/cbuild/v1/kits/7/state',
		page: 25,
		locale: 'fr_CA',
		title: { before: '', after: '' },
	} );
	const { state, actions, callbacks } = support.stores.get( NAME )!
		.definition as Defined;
	state.view = view;
	document.body.innerHTML = `<div class="cbuild"><h2 class="cbuild__heading" tabindex="-1">Step</h2><p class="cbuild-width__ask"><a href="${ CHART }">I don’t know</a></p><a class="cbuild-other" href="/?cbuild%5Bstep%5D=deck&cbuild%5Bwidth%5D=8">8″</a></div>`;
	support.setElement( document.querySelector< HTMLElement >( '.cbuild' ) );
	callbacks.init();
	const follow = async ( selector: string ) => {
		support.setElement( document.querySelector< HTMLElement >( selector ) );
		actions.follow(
			new MouseEvent( 'click', { cancelable: true, button: 0 } )
		);
		await vi.advanceTimersByTimeAsync( 1000 );
	};
	return { state, follow };
}

/** Of the requests asked, those for the chart open. */
const charts = () =>
	asked.filter(
		( url ) => 'open' === url.searchParams.get( 'cbuild[_fit]' )
	);

beforeEach( () => {
	vi.useFakeTimers();
	asked = [];
	replies = [];
	vi.stubGlobal( 'fetch', ( input: string ) => {
		asked.push( new URL( input ) );
		const view = replies.shift() ?? deck( { ...OFFERED, open: true } );
		return Promise.resolve(
			new Response( JSON.stringify( { view } ), {
				status: 200,
				headers: { 'Content-Type': 'application/json' },
			} )
		);
	} );
	window.history.replaceState( null, '', '/?cbuild%5Bstep%5D=deck' );
} );

afterEach( () => {
	vi.useRealTimers();
	vi.unstubAllGlobals();
	document.body.innerHTML = '';
} );

describe( 'the sizing chart asked ahead', () => {
	it( 'is asked for as the page starts where the step offers it closed, and its first open asks nothing', async () => {
		const { state, follow } = await fresh( deck( OFFERED ) );
		expect( asked ).toHaveLength( 1 );
		const [ ahead ] = asked;
		expect( ahead!.pathname ).toBe( '/wp-json/cbuild/v1/kits/7/state' );
		expect( [ ...ahead!.searchParams ] ).toEqual( [
			[ 'cbuild[step]', 'deck' ],
			[ 'cbuild[_fit]', 'open' ],
			[ 'page', '25' ],
			[ 'locale', 'fr_CA' ],
			[ '_fields', 'view' ],
		] );
		await vi.advanceTimersByTimeAsync( 0 );
		await follow( '.cbuild-width__ask a' );
		expect( asked, 'nothing asked at the open' ).toHaveLength( 1 );
		const width = (
			state.view as { step: { shelf: { width: { guide: unknown } } } }
		 ).step.shelf.width;
		expect( width.guide ).toMatchObject( { open: true } );
	} );

	it.each( [
		[ 'a step with no width question', null ],
		[ 'the chart drawn open', { ...OFFERED, open: true } ],
		[ 'no address', { open: false, ask: { shown: true, url: '' } } ],
	] )( 'asks nothing ahead for %s', async ( _, guide ) => {
		await fresh( deck( guide ) );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( asked ).toEqual( [] );
	} );

	it( 'asks nothing ahead for a shelf with no width question', async () => {
		const view = deck( null );
		( view.step as Record< string, unknown > ).shelf = {};
		await fresh( view );
		await vi.advanceTimersByTimeAsync( 0 );
		expect( asked ).toEqual( [] );
	} );

	it( 'is asked for again once a move’s answer offers it, and that open asks nothing either', async () => {
		const { follow } = await fresh( deck( null ) );
		replies.push( deck( OFFERED ) );
		await follow( '.cbuild-other' );
		expect( asked, 'the move, then the chart ahead' ).toHaveLength( 2 );
		expect( charts() ).toEqual( [ asked[ 1 ] ] );
		await follow( '.cbuild-width__ask a' );
		expect( asked, 'nothing asked at the open' ).toHaveLength( 2 );
	} );
} );
