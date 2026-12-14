/**
 * The store as its script first runs (#176): what it holds before the shopper's first press. A first move that stays
 * on the step is no swap's, so focus stays where it was; and the first answer folds a width, as no press kept one
 * open. Each test runs the script afresh.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

interface Defined {
	state: { view: Record< string, unknown >; status: string };
	actions: {
		follow: ( event: MouseEvent ) => void;
		submit: ( event: SubmitEvent ) => void;
	};
	callbacks: { init: () => void };
}

const START = {
	url: window.location.origin + '/?page_id=25',
	step: { slot: 'deck' },
	title: 'Step 1 of 7: Deck',
	status: '',
	isChanges: false,
	errors: { shown: false },
};

let reply: () => Response;

/**
 * The store's script run afresh on a builder with a link that stays on the step, and the link to follow.
 *
 * @param more What else the builder has.
 */
async function fresh( more = '' ) {
	vi.resetModules();
	const support = await import( './support/interactivity' );
	const { NAME } = await import( '../../assets/src/builder/name' );
	await import( '../../assets/src/builder/view' );
	support.setConfig( NAME, {
		cart: window.location.origin + '/wp-json/wc/store/v1/cart',
		endpoint: window.location.origin + '/wp-json/cbuild/v1/kits/7/state',
		page: 25,
		locale: 'fr_CA',
		title: { before: '', after: '' },
	} );
	const { state, actions, callbacks } = support.stores.get( NAME )!
		.definition as Defined;
	// A copy each test: the store changes a view in place, which would change START for the next (ALL-L5-6).
	state.view = structuredClone( START );
	document.body.innerHTML = `<div class="cbuild"><h2 class="cbuild__heading" tabindex="-1">Step</h2>${ more }<a class="cbuild-plain" href="/?cbuild%5Bstep%5D=deck&w=1">Width</a></div>`;
	support.setElement( document.querySelector< HTMLElement >( '.cbuild' ) );
	callbacks.init();
	const link = document.querySelector< HTMLElement >( '.cbuild-plain' )!;
	const follow = async () => {
		support.setElement( link );
		actions.follow(
			new MouseEvent( 'click', { cancelable: true, button: 0 } )
		);
		for ( let i = 0; i < 6; i++ ) {
			await Promise.resolve();
		}
	};
	const submit = async () => {
		const sheet = document.querySelector< HTMLFormElement >( 'form' )!;
		support.setElement( sheet );
		actions.submit(
			new SubmitEvent( 'submit', {
				submitter: sheet.querySelector( 'button' ),
				cancelable: true,
			} )
		);
		await vi.advanceTimersByTimeAsync( 1000 );
	};
	return { state, link, follow, submit };
}

beforeEach( () => {
	vi.useFakeTimers();
	reply = () =>
		new Response(
			JSON.stringify( {
				view: { ...START, status: 'A width. Total: $85.00.' },
			} ),
			{ status: 200, headers: { 'Content-Type': 'application/json' } }
		);
	vi.stubGlobal( 'fetch', () => Promise.resolve().then( reply ) );
	window.history.replaceState( null, '', '/?page_id=25' );
} );

afterEach( () => {
	vi.useRealTimers();
	vi.unstubAllGlobals();
	document.body.innerHTML = '';
} );

describe( 'the store as its script first runs', () => {
	it( 'takes the first move that stays on the step as no swap: focus stays, and the total is said', async () => {
		const { state, submit } = await fresh(
			'<form class="cbuild-step" method="get" action="/"><button type="submit" name="cbuild[_sort]" value="price">Sort</button></form>'
		);
		const sort = document.querySelector( 'form button' ) as HTMLElement;
		sort.focus();
		await submit();
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( 'A width. Total: $85.00.' );
		expect( sort.ownerDocument.activeElement ).toBe( sort );
	} );

	it( 'folds the widths behind their line at the first answer', async () => {
		const { follow } = await fresh(
			'<details class="cbuild-width__pick" open><summary class="cbuild-width__chosen">8.25″ Change</summary></details>'
		);
		await follow();
		vi.advanceTimersToNextFrame();
		expect(
			document.querySelector< HTMLDetailsElement >( 'details' )!.open
		).toBe( false );
	} );
} );
