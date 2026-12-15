/**
 * The builder's store under test (D-148), shared by the store's test files: the store defined by the builder's view,
 * the route's answers and the pages the tests draw, and each test's clean start. Importing it puts the beforeEach and
 * afterEach below on the importing file: a fresh store config, the route's fetch stubbed, and every timer and watch
 * ended after.
 */
import { afterEach, beforeEach, vi } from 'vitest';
import { setConfig, setElement, stores } from './interactivity';
import { NAME } from '../../../assets/src/builder/name';
import { SETTLE } from '../../../assets/src/builder/say';
import { reset } from '../../../assets/src/builder/reset';
import '../../../assets/src/builder/view';

interface Actions {
	submit: ( event: SubmitEvent ) => void;
	add: ( event: SubmitEvent ) => Promise< void >;
	copy: () => Promise< void >;
	under: () => void;
	over: () => void;
	pick: ( event: Event ) => void;
	search: ( event: Event ) => void;
	narrow: ( event: Event ) => void;
	fit: () => void;
	follow: ( event: MouseEvent ) => void;
	back: () => void;
	filters: () => void;
	point: ( event: PointerEvent ) => void;
	leave: () => void;
}

interface Defined {
	state: {
		view: Record< string, unknown >;
		pending: boolean;
		status: string;
		added: boolean;
		canCopy: boolean;
		canTurn: boolean;
		turning: boolean;
		folded: boolean;
		live: boolean;
		limited: string;
		graphicSaid: string;
		drawing: boolean;
		missing: string;
		readonly dimmed: boolean;
	};
	actions: Actions;
}

export const defined = stores.get( NAME )!;
export const { state, actions } = defined.definition as Defined;
export const ENDPOINT =
	window.location.origin + '/wp-json/cbuild/v1/kits/7/state';
// The step's field name the server sends, as the step's view does (StepView, D-3661).
export const STEP_NAME = 'cbuild[step]';
export const START = {
	url: window.location.origin + '/?page_id=25',
	step: { slot: 'deck', stepName: STEP_NAME },
	title: 'Step 1 of 7: Deck',
	status: '',
	isChanges: false,
	errors: { shown: false },
};
export const NEXT = {
	url: window.location.origin + '/?next',
	step: { slot: 'trucks', stepName: STEP_NAME },
	title: 'Step 2 of 7: Trucks',
	status: 'A deck with trucks. Total: $97.00.',
	isChanges: false,
	errors: { shown: false },
};
export const TITLE = { before: '', after: ' - Build a complete - Shop' };
export const CART = window.location.origin + '/wp-json/wc/store/v1/cart';
export const REVIEW = {
	...START,
	url: window.location.origin + '/?review',
	step: { slot: 'review', stepName: '' },
	review: {
		added: 'The build is in your cart.',
		copied: 'Link copied.',
		link: window.location.origin + '/?cbuild%5Bstep%5D=review',
	},
};

export function answer( view: unknown, status = 200 ): Response {
	return new Response( JSON.stringify( { view } ), {
		status,
		headers: { 'Content-Type': 'application/json' },
	} );
}

export function form(): {
	form: HTMLFormElement;
	next: HTMLButtonElement;
	radio: HTMLInputElement;
} {
	document.body.innerHTML = `
		<form method="get" action="/">
			<input type="hidden" name="page_id" value="25">
			<input type="hidden" name="cbuild[trucks]" value="30">
			<input type="radio" name="cbuild[deck]" value="11">
			<input type="radio" name="cbuild[deck]" value="12" checked>
			<input type="text" name="note" value="x">
			<input type="file" name="cbuild[photo]">
			<button type="submit" name="cbuild[step]" value="trucks">Next</button>
		</form>`;
	return {
		form: document.querySelector( 'form' )!,
		next: document.querySelector( 'button' )!,
		radio: document.querySelectorAll< HTMLInputElement >(
			'input[type=radio]'
		)[ 1 ]!,
	};
}

export async function settle(): Promise< void > {
	for ( let i = 0; i < 6; i++ ) {
		await Promise.resolve();
	}
}

/**
 * Each address the route was asked, in order, since the test began.
 */
export let fetched: URL[];

/**
 * What the route answers next: each test sets its own, and NEXT's view is the default.
 */
export const route: { reply: () => Response | Promise< Response > } = {
	reply: () => answer( NEXT ),
};

/**
 * Put what the test has made into a builder, as the page has it: the store's regions are pieces inside one (D-296).
 */
export function wrapped(): HTMLElement {
	const root = document.createElement( 'div' );
	root.className = 'cbuild';
	root.append( ...document.body.childNodes );
	document.body.append( root );
	return root;
}

/**
 * A link on the page, the element the store's directives run on.
 *
 * @param href Where it goes.
 */
export function link( href: string ): HTMLAnchorElement {
	document.body.innerHTML = `<a href="${ href }">Back</a>`;
	const a = document.querySelector( 'a' )!;
	setElement( a );
	return a;
}

/**
 * The route's answer to too many requests in a minute, with its message (ALL-L5-8).
 *
 * @param message What the route says.
 */
export function limited( message: string ): Response {
	return new Response( JSON.stringify( { message } ), {
		status: 429,
		headers: { 'Content-Type': 'application/json' },
	} );
}

/**
 * The phone bar shown, 70 pixels tall and stuck to the top, with nothing over it (ALL-L-1).
 *
 * @param root The builder.
 */
export function stuck( root: HTMLElement ): void {
	const bar = root.querySelector< HTMLElement >( '.cbuild-bar' )!;
	bar.getClientRects = () => [ {} ] as unknown as DOMRectList;
	bar.getBoundingClientRect = () => ( { height: 70 } ) as DOMRect;
	Object.defineProperty( document, 'elementsFromPoint', {
		value: () => [],
		configurable: true,
	} );
	vi.spyOn( window, 'getComputedStyle' ).mockImplementation(
		() => ( { position: 'sticky', top: '0px' } ) as CSSStyleDeclaration
	);
}

/**
 * The state's own fields as the store starts them, before any test: each test starts from them, not from what the
 * tests before it left (ALL-L5-5). A field read through a getter is the store's to work out, and is left alone.
 */
const INITIAL = Object.entries(
	Object.getOwnPropertyDescriptors( state )
).flatMap( ( [ key, field ] ) =>
	'value' in field && field.writable
		? [ [ key, structuredClone( field.value ) ] as const ]
		: []
);

beforeEach( () => {
	vi.useFakeTimers();
	reset();
	setConfig( NAME, {
		cart: CART,
		endpoint: ENDPOINT,
		page: 25,
		locale: 'fr_CA',
		title: TITLE,
	} );
	for ( const [ key, value ] of INITIAL ) {
		( state as unknown as Record< string, unknown > )[ key ] =
			structuredClone( value );
	}
	state.view = START;

	document.title = 'Build a complete - Shop';
	fetched = [];
	route.reply = () => answer( NEXT );
	vi.stubGlobal( 'fetch', ( input: string ) => {
		fetched.push( new URL( input ) );
		return Promise.resolve().then( route.reply );
	} );
	window.history.replaceState( null, '', '/?page_id=25' );
} );

afterEach( () => {
	// An add watches the page for a drawer taking focus until SETTLE has passed (told() in view.ts). With fake timers
	// that end never comes unless a test waits it out, and the watch stayed on the document into the next test, where
	// a focus announced that test's add (#220). Every watch ends here: one begins on the frame after its add.
	vi.advanceTimersToNextFrame();
	vi.advanceTimersByTime( SETTLE );
	vi.useRealTimers();
	vi.unstubAllGlobals();
	vi.restoreAllMocks();
	setElement( null );
	// What a test set on the page goes after it, passed or not (ALL-L-12, ALL-L5-6): the bar's and the stage's sizes,
	// and the layout jsdom has none of.
	document.documentElement.style.removeProperty( '--cbuild-bar-size' );
	document.documentElement.style.removeProperty( '--cbuild-stage-size' );
	delete ( document as { elementsFromPoint?: unknown } ).elementsFromPoint;
} );
