/**
 * The Builder block in the editor (D-144): a kit chosen in the sidebar from the shop's products, searched as the owner
 * types, and the server's own render as the preview. The block is dynamic, so it saves nothing.
 */
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { mount, registered, type Element } from './support/editor';
import { answers, asked } from './support/api-fetch';
import { plain } from '../../assets/src/builder/index';

const NAME = 'creative-skateboard-builder/builder';

interface Props {
	attributes: { kit: number; title?: boolean };
	setAttributes: ( next: { kit?: number; title?: boolean } ) => void;
}

const settings = registered.get( NAME ) as {
	edit: ( props: Props ) => unknown;
	save: () => null;
};

/**
 * Every element in a tree of the given type.
 *
 * @param tree The tree.
 * @param type The element's type.
 */
function find( tree: unknown, type: string ): Element[] {
	if ( typeof tree !== 'object' || tree === null || ! ( 'type' in tree ) ) {
		return [];
	}
	const node = tree as Element;
	return [
		...( node.type === type ? [ node ] : [] ),
		...node.children.flatMap( ( child ) => find( child, type ) ),
	];
}

async function settle(): Promise< void > {
	for ( let i = 0; i < 5; i++ ) {
		await Promise.resolve();
	}
}

let set: Array< { kit?: number; title?: boolean } >;

function edit( kit: number, title = false ) {
	set = [];
	return mount( settings.edit, {
		attributes: { kit, title },
		setAttributes: ( next ) => set.push( next ),
	} );
}

/**
 * The two addresses the server hands for the sidebar's links (`Admin\BlockLinks`, F3-7), the kit's with `%d` for its ID.
 */
const ADDRESSES = {
	edit: 'post.php?post=%d&action=edit',
	defaults: 'admin.php?page=wc-settings&tab=cbuild',
};

beforeEach( () => {
	asked.length = 0;
	answers.next = () => Promise.resolve( [] );
	// What the server hands the block's editor script (`Admin\BlockLinks`), the kit's type with it (ALL-H-2, D-3348).
	window.cbuildBlockLinks = {
		kit: '',
		shop: '',
		types: [ 'handed_kit' ],
		...ADDRESSES,
	};
} );

describe( 'the Builder block', () => {
	it( 'is registered as a dynamic block that saves nothing', () => {
		expect( settings ).toBeDefined();
		expect( settings.save() ).toBeNull();
	} );

	it( 'asks for a kit with a placeholder and the same chooser in the sidebar until one is chosen', () => {
		const tree = edit( 0 ).render();
		expect( tree.type ).toBe( 'Fragment' );
		const [ panel ] = find( tree, 'PanelBody' );
		expect( panel?.props ).toEqual( { title: 'Kit' } );
		const choosers = find( tree, 'ComboboxControl' );
		expect( choosers ).toHaveLength( 2 );
		expect( choosers[ 0 ] ).toBe( choosers[ 1 ] );
		expect( choosers[ 0 ]?.props ).toMatchObject( {
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
			label: 'Kit',
			help: "The builder kit this block sells. Type to search the shop's kits.",
			value: null,
			options: [],
		} );
		const [ placeholder ] = find( tree, 'Placeholder' );
		expect( placeholder?.props ).toEqual( {
			label: 'Skateboard builder',
			instructions: 'Choose the kit this block sells.',
		} );
		expect( find( tree, 'ServerSideRender' ) ).toHaveLength( 0 );
		const wrapper = tree.children[ 1 ] as Element;
		expect( wrapper.type ).toBe( 'div' );
		expect( wrapper.props ).toEqual( {
			className: 'wp-block-creative-skateboard-builder-builder',
		} );
	} );

	it( "shows the server's render of the chosen kit", () => {
		const tree = edit( 7 ).render();
		const [ preview ] = find( tree, 'ServerSideRender' );
		expect( preview?.props ).toEqual( {
			block: NAME,
			attributes: { kit: 7, title: false },
		} );
		expect( find( tree, 'Placeholder' ) ).toHaveLength( 0 );
		expect( find( tree, 'ComboboxControl' )[ 0 ]?.props.value ).toBe( '7' );
	} );

	// S5-12: only a kit renders a builder, so the search asks the Store API, which lists the shop's published products,
	// for kits alone.
	it( "searches the shop's published kits as the owner types, and lists each by its name as text", async () => {
		answers.next = () =>
			Promise.resolve( [
				{ id: 7, name: 'Complete &amp; co' },
				{ id: 9, name: 'Cruiser' },
			] );
		const block = edit( 0 );
		let tree = block.render();
		expect( asked ).toEqual( [
			{
				path: '/wc/store/v1/products?search=&per_page=20&type=handed_kit',
			},
		] );
		await settle();
		tree = block.render();
		expect( find( tree, 'ComboboxControl' )[ 0 ]?.props.options ).toEqual( [
			{ value: '7', label: 'Complete & co' },
			{ value: '9', label: 'Cruiser' },
		] );

		const typed = find( tree, 'ComboboxControl' )[ 0 ]?.props
			.onFilterValueChange as ( value: string ) => void;
		answers.next = () => Promise.resolve( [ { id: 9, name: 'Cruiser' } ] );
		typed( 'cru' );
		tree = block.render();
		expect( asked.at( -1 ) ).toEqual( {
			path: '/wc/store/v1/products?search=cru&per_page=20&type=handed_kit',
		} );
		block.render();
		expect( asked ).toHaveLength( 2 );
	} );

	// ALL-H-2 (D-3348): each type the server hands is asked for, as the Store API takes one a request.
	it( 'asks for each kit type the server hands, and lists what each finds', async () => {
		window.cbuildBlockLinks = {
			kit: '',
			shop: '',
			types: [ 'handed_kit', 'other_kit' ],
			...ADDRESSES,
		};
		answers.next = () => Promise.resolve( [ { id: 7, name: 'Complete' } ] );
		const block = edit( 0 );
		block.render();
		await settle();
		expect( asked ).toEqual( [
			{
				path: '/wc/store/v1/products?search=&per_page=20&type=handed_kit',
			},
			{
				path: '/wc/store/v1/products?search=&per_page=20&type=other_kit',
			},
		] );
		expect(
			find( block.render(), 'ComboboxControl' )[ 0 ]?.props.options
		).toHaveLength( 2 );
	} );

	// ALL-H-2 (D-3348): with no type handed, the search asks for nothing, rather than every product.
	it( 'asks for nothing where the server handed no kit type', () => {
		delete window.cbuildBlockLinks;
		edit( 0 ).render();
		expect( asked ).toEqual( [] );
	} );

	it( 'lists nothing when the search fails', async () => {
		answers.next = () => Promise.resolve( [ { id: 7, name: 'Complete' } ] );
		const block = edit( 0 );
		block.render();
		await settle();
		const typed = find( block.render(), 'ComboboxControl' )[ 0 ]?.props
			.onFilterValueChange as ( value: string ) => void;
		answers.next = () => Promise.reject( new Error( 'offline' ) );
		typed( 'x' );
		block.render();
		await settle();
		expect(
			find( block.render(), 'ComboboxControl' )[ 0 ]?.props.options
		).toEqual( [] );
	} );

	it( 'keeps an answer that arrives after the owner typed again, or left, out of the list', async () => {
		let release: ( products: unknown ) => void = () => undefined;
		answers.next = () =>
			new Promise( ( done ) => {
				release = done;
			} );
		const block = edit( 0 );
		block.render();
		const late = release;
		const typed = find( block.render(), 'ComboboxControl' )[ 0 ]?.props
			.onFilterValueChange as ( value: string ) => void;
		answers.next = () => Promise.resolve( [ { id: 9, name: 'Cruiser' } ] );
		typed( 'cru' );
		block.render();
		late( [ { id: 7, name: 'Complete' } ] );
		await settle();
		expect(
			find( block.render(), 'ComboboxControl' )[ 0 ]?.props.options
		).toEqual( [ { value: '9', label: 'Cruiser' } ] );

		let failed: ( error: Error ) => void = () => undefined;
		answers.next = () =>
			new Promise( ( _done, fail ) => {
				failed = fail;
			} );
		typed( 'gone' );
		block.render();
		block.unmount();
		failed( new Error( 'offline' ) );
		await settle();
		expect(
			find( block.render(), 'ComboboxControl' )[ 0 ]?.props.options,
			'nothing set after the block left'
		).toEqual( [ { value: '9', label: 'Cruiser' } ] );
	} );

	it( 'sets the kit the owner chooses, and none when the choice is cleared', () => {
		const chooser = find( edit( 0 ).render(), 'ComboboxControl' )[ 0 ];
		const change = chooser?.props.onChange as (
			value: string | null
		) => void;
		change( '7' );
		change( null );
		change( '' );
		expect( set ).toEqual( [ { kit: 7 }, { kit: 0 }, { kit: 0 } ] );
	} );

	// S5-12: block.json's `title` had no control, so a page that needs the kit's name as its h1 was edited as code.
	it( 'offers a toggle in the sidebar for the kit’s name as the page’s heading', () => {
		const [ toggle ] = find( edit( 7, true ).render(), 'ToggleControl' );
		expect( toggle?.props ).toMatchObject( {
			__nextHasNoMarginBottom: true,
			label: "Show the kit's name as the page's heading",
			help: "For a page with no title of its own. The name is then the page's main heading.",
			checked: true,
		} );
		const [ off ] = find( edit( 7, false ).render(), 'ToggleControl' );
		expect( off?.props.checked, 'off where the title is off' ).toBe(
			false
		);
		const [ unset ] = find(
			mount( settings.edit, {
				attributes: { kit: 7 },
				setAttributes: () => undefined,
			} ).render(),
			'ToggleControl'
		);
		expect( unset?.props.checked, 'off where it was never set' ).toBe(
			false
		);
		set = [];
		const change = toggle?.props.onChange as ( on: boolean ) => void;
		change( false );
		expect( set ).toEqual( [ { title: false } ] );
	} );
} );

describe( "a product's title", () => {
	it( 'is read as text, its entities written back', () => {
		expect( plain( 'Complete &amp; co &lt;b&gt;' ) ).toBe(
			'Complete & co <b>'
		);
		expect( plain( '' ) ).toBe( '' );
	} );
} );

// D-2492: the sidebar names the chosen kit, with links to where its features are set: its Build tab, and the shop's
// defaults a feature set to Shop default follows.
describe( "the chosen kit's features", () => {
	// The controls' IDs are the server's, handed before the script runs (COH-T-9, D-3105): the Build tab's and the
	// settings' own, as Admin\BlockLinks gives them.
	beforeEach( () => {
		window.cbuildBlockLinks = {
			kit: 'cbuild-kit-settings-start_button',
			shop: 'cbuild-terms-switch_start_button',
			types: [ 'handed_kit' ],
			...ADDRESSES,
		};
	} );

	afterEach( () => {
		delete window.cbuildBlockLinks;
	} );

	it( 'leads to the addresses and controls the server hands it, to each page’s top where it hands no ID, and nowhere where it hands nothing', () => {
		window.cbuildBlockLinks = {
			kit: 'kit-control',
			shop: 'shop-control',
			types: [ 'handed_kit' ],
			...ADDRESSES,
		};
		expect(
			links( edit( 7 ).render() ).map( ( [ href ] ) => href )
		).toEqual( [
			'post.php?post=7&action=edit#kit-control',
			'admin.php?page=wc-settings&tab=cbuild#shop-control',
		] );
		window.cbuildBlockLinks = {
			kit: '',
			shop: '',
			types: [ 'handed_kit' ],
			edit: 'https://shop.example/wp-admin/post.php?post=%d&action=edit',
			defaults:
				'https://shop.example/wp-admin/admin.php?page=wc-settings&tab=cbuild',
		};
		expect(
			links( edit( 7 ).render() ).map( ( [ href ] ) => href ),
			'the addresses the server hands, the kit’s ID in the first'
		).toEqual( [
			'https://shop.example/wp-admin/post.php?post=7&action=edit',
			'https://shop.example/wp-admin/admin.php?page=wc-settings&tab=cbuild',
		] );
		delete window.cbuildBlockLinks;
		expect(
			links( edit( 7 ).render() ),
			'nothing handed, no links'
		).toEqual( [] );
		window.cbuildBlockLinks = {
			kit: '',
			shop: 'shop-control',
			types: [ 'handed_kit' ],
			...ADDRESSES,
		};
		expect( links( edit( 7 ).render() )[ 0 ]?.[ 0 ] ).toBe(
			'post.php?post=7&action=edit'
		);
	} );

	function links( tree: unknown ) {
		return find( tree, 'a' ).map( ( link ) => [
			link.props.href,
			link.children.join( '' ),
		] );
	}

	it( 'links to the kit and the shop defaults, the kit named once its name is known', async () => {
		answers.next = ( options ) =>
			Promise.resolve(
				options.path === '/wc/store/v1/products/7'
					? { id: 7, name: 'Complete &amp; co' }
					: []
			);
		const block = edit( 7 );
		expect( links( block.render() ) ).toEqual( [
			[
				'post.php?post=7&action=edit#cbuild-kit-settings-start_button',
				"Edit the kit's features",
			],
			[
				'admin.php?page=wc-settings&tab=cbuild#cbuild-terms-switch_start_button',
				"Edit the shop's default features",
			],
		] );
		expect( asked ).toContainEqual( { path: '/wc/store/v1/products/7' } );
		await settle();
		expect( links( block.render() )[ 0 ] ).toEqual( [
			'post.php?post=7&action=edit#cbuild-kit-settings-start_button',
			"Edit Complete & co's features",
		] );
	} );

	it( 'draws the two links in one paragraph, a line apart, and asks again when another kit is chosen', async () => {
		answers.next = ( options ) =>
			Promise.resolve(
				options.path.startsWith( '/wc/store/v1/products/' )
					? {
							id: 0,
							name: options.path.endsWith( '/9' )
								? 'Cruiser'
								: 'Complete',
						}
					: []
			);
		const props: Props = {
			attributes: { kit: 7, title: false },
			setAttributes: () => undefined,
		};
		const block = mount( settings.edit, props );
		block.render();
		await settle();
		const [ paragraph ] = find( block.render(), 'p' );
		expect(
			( paragraph?.children ?? [] ).map( ( child ) =>
				typeof child === 'object' && child !== null && 'type' in child
					? ( child as Element ).type
					: child
			)
		).toEqual( [ 'a', 'br', 'a' ] );
		props.attributes = { kit: 9, title: false };
		block.render();
		await settle();
		expect( asked ).toContainEqual( { path: '/wc/store/v1/products/9' } );
		expect( links( block.render() )[ 0 ]?.[ 1 ] ).toBe(
			"Edit Cruiser's features"
		);
	} );

	it( 'shows no links and asks for no name while no kit is chosen', () => {
		expect( find( edit( 0 ).render(), 'a' ) ).toHaveLength( 0 );
		expect( asked.map( ( one ) => one.path ) ).not.toContain(
			'/wc/store/v1/products/0'
		);
	} );

	it( 'keeps the name unknown where the asking fails, or answers for a kit the owner has left', async () => {
		answers.next = ( options ) =>
			options.path.startsWith( '/wc/store/v1/products/' )
				? Promise.reject( new Error( 'offline' ) )
				: Promise.resolve( [] );
		const failed = edit( 7 );
		failed.render();
		await settle();
		expect( links( failed.render() )[ 0 ]?.[ 1 ] ).toBe(
			"Edit the kit's features"
		);

		let release: ( product: unknown ) => void = () => undefined;
		answers.next = ( options ) =>
			options.path.startsWith( '/wc/store/v1/products/' )
				? new Promise( ( done ) => {
						release = done;
					} )
				: Promise.resolve( [] );
		const left = edit( 7 );
		left.render();
		left.unmount();
		release( { id: 7, name: 'Gone' } );
		await settle();
		expect( links( left.render() )[ 0 ]?.[ 1 ] ).toBe(
			"Edit the kit's features"
		);
	} );
} );
