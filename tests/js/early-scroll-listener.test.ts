/**
 * The 1.11.0 release audit's P-3 (D-3541): the early scroll listener goes on the document as the script runs, and comes
 * off once every builder on the page is ready, as nothing it notes is read after that.
 */
import {
	afterEach,
	beforeEach,
	describe,
	expect,
	it,
	vi,
	type MockInstance,
} from 'vitest';

/**
 * The module loaded afresh, with the document's listeners spied on.
 */
async function loaded(): Promise< {
	scrollReady: ( builder: Element ) => void;
	added: MockInstance< typeof document.addEventListener >;
	removed: MockInstance< typeof document.removeEventListener >;
} > {
	vi.resetModules();
	const added = vi.spyOn( document, 'addEventListener' );
	const removed = vi.spyOn( document, 'removeEventListener' );
	const { scrollReady } =
		await import( '../../assets/src/builder/early-scroll' );
	return { scrollReady, added, removed };
}

/**
 * A builder on the page, ready or not.
 *
 * @param ready Whether it is marked ready.
 */
function builder( ready: boolean ): HTMLElement {
	const root = document.createElement( 'div' );
	root.className = 'cbuild';
	if ( ready ) {
		root.setAttribute( 'data-ready', '' );
	}
	root.innerHTML = '<div class="cbuild__body"></div>';
	document.body.append( root );
	return root;
}

describe( 'the early scroll listener', () => {
	beforeEach( () => {
		document.body.innerHTML = '';
	} );

	afterEach( () => {
		vi.restoreAllMocks();
	} );

	it( 'comes off the document once the last builder is ready', async () => {
		const { scrollReady, added, removed } = await loaded();
		const call = added.mock.calls.find( ( [ type ] ) => 'scroll' === type );
		expect( call, 'listened for as the script runs' ).toBeDefined();
		const first = builder( false );
		const second = builder( false );
		first.setAttribute( 'data-ready', '' );
		scrollReady( first );
		expect(
			removed.mock.calls.filter( ( [ type ] ) => 'scroll' === type ),
			'kept while another builder is not ready'
		).toEqual( [] );
		second.setAttribute( 'data-ready', '' );
		scrollReady( second );
		expect(
			removed.mock.calls.filter( ( [ type ] ) => 'scroll' === type )
		).toEqual( [ [ 'scroll', call?.[ 1 ], true ] ] );
	} );

	it( 'stays while the page holds a builder not ready', async () => {
		const { scrollReady, removed } = await loaded();
		builder( false );
		scrollReady( builder( true ) );
		expect(
			removed.mock.calls.filter( ( [ type ] ) => 'scroll' === type )
		).toEqual( [] );
	} );
} );
