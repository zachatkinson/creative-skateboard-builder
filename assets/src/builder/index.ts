/**
 * The Builder block in the editor: a kit chosen in the sidebar, and the server's own render of it as the preview
 * (docs/STANDARDS.md: Blocks). The block is dynamic, so it saves nothing of its own markup.
 */
import { registerBlockType, type EditProps } from '@wordpress/blocks';
import { createElement as el, Fragment, useState } from '@wordpress/element';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	ComboboxControl,
	PanelBody,
	Placeholder,
	ToggleControl,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { __, sprintf } from '@wordpress/i18n';
import { useKitName, useKits, type Found } from './kit-search';
import metadata from './block.json';
// The builder's styles, built to style-index.css: block.json's `style`, on the page and in the editor's preview.
import './style.scss';

/** The block's name, as block.json gives it (F3-7). */
const NAME = metadata.name;

/**
 * A product's name as plain text: the Store API gives it with its entities written out.
 *
 * @param rendered The name as the Store API gives it.
 */
export function plain( rendered: string ): string {
	const text = new DOMParser().parseFromString( rendered, 'text/html' );
	return text.body.textContent;
}

/**
 * The kit chooser: a combobox over the shop's kits, as the owner types.
 *
 * @param props               The block's props.
 * @param props.attributes    Its attributes.
 * @param props.setAttributes Sets them.
 * @param found               The kits the search found, listed by their names as text.
 * @param onSearchTyped       Told what the owner types.
 */
function chooser(
	{ attributes, setAttributes }: EditProps,
	found: Found[],
	onSearchTyped: ( search: string ) => void
) {
	return el( ComboboxControl, {
		__next40pxDefaultSize: true,
		__nextHasNoMarginBottom: true,
		label: __( 'Kit', 'creative-skateboard-builder' ),
		help: __(
			"The builder kit this block sells. Type to search the shop's kits.",
			'creative-skateboard-builder'
		),
		value: attributes.kit > 0 ? String( attributes.kit ) : null,
		options: found.map( ( product ) => ( {
			value: String( product.id ),
			label: plain( product.name ),
		} ) ),
		onFilterValueChange: onSearchTyped,
		onChange: ( value: string | null ) =>
			setAttributes( { kit: value ? Number( value ) : 0 } ),
	} );
}

/**
 * The toggle for the kit's name as the page's h1 (block.json's `title`), for a page with no title of its own (S5-12).
 *
 * @param props               The block's props.
 * @param props.attributes    Its attributes.
 * @param props.setAttributes Sets them.
 */
function heading( { attributes, setAttributes }: EditProps ) {
	return el( ToggleControl, {
		__nextHasNoMarginBottom: true,
		label: __(
			"Show the kit's name as the page's heading",
			'creative-skateboard-builder'
		),
		help: __(
			"For a page with no title of its own. The name is then the page's main heading.",
			'creative-skateboard-builder'
		),
		checked: true === attributes.title,
		onChange: ( on: boolean ) => setAttributes( { title: on } ),
	} );
}

/**
 * Where the sidebar's links lead, the server's, handed to this script before it runs (`Admin\BlockLinks`, COH-T-9,
 * D-3105; F3-7): the kit's edit screen, its post's ID a `%d` in the address, and the shop's defaults, with the IDs of
 * the controls they lead to, the kit's first feature on its Build tab and the shop's default for it. A link with no ID
 * leads to the page's top; with nothing handed, there are no links.
 */
function handed(): Window[ 'cbuildBlockLinks' ] | null {
	return window.cbuildBlockLinks ?? null;
}

/**
 * A page's address with the ID of the control it leads to, where one is known.
 *
 * @param address The page's address.
 * @param id      The control's ID, or empty.
 */
function at( address: string, id: string ): string {
	return '' === id ? address : `${ address }#${ id }`;
}

/**
 * Where the chosen kit's features are set (D-2492): the kit's Build tab, named, and the shop's defaults its Shop
 * default features follow. Nothing while no kit is chosen.
 *
 * @param kit  The chosen kit's ID, or 0 for none.
 * @param name Its name as the Store API gives it, or empty while it is not known.
 */
function features( kit: number, name: string ) {
	const to = handed();
	if ( kit <= 0 || ! to ) {
		return null;
	}
	const named = plain( name );
	return el(
		'p',
		null,
		el(
			'a',
			{
				href: at( to.edit.replace( '%d', String( kit ) ), to.kit ),
			},
			'' === named
				? __( "Edit the kit's features", 'creative-skateboard-builder' )
				: sprintf(
						/* translators: %s: the kit's name. */
						__(
							"Edit %s's features",
							'creative-skateboard-builder'
						),
						named
					)
		),
		el( 'br' ),
		el(
			'a',
			{
				href: at( to.defaults, to.shop ),
			},
			__(
				"Edit the shop's default features",
				'creative-skateboard-builder'
			)
		)
	);
}

/**
 * The block's body: the server's render of the chosen kit, or a placeholder that asks for one with the chooser.
 *
 * @param attributes The block's attributes.
 * @param choose     The kit chooser.
 */
function preview(
	attributes: EditProps[ 'attributes' ],
	choose: ReturnType< typeof chooser >
) {
	return attributes.kit > 0
		? el( ServerSideRender, { block: NAME, attributes } )
		: el(
				Placeholder,
				{
					label: __(
						'Skateboard builder',
						'creative-skateboard-builder'
					),
					instructions: __(
						'Choose the kit this block sells.',
						'creative-skateboard-builder'
					),
				},
				choose
			);
}

/**
 * The block in the editor: the kit chooser in the sidebar, and the preview.
 *
 * @param props The block's props.
 */
function Edit( props: EditProps ) {
	const [ search, setSearch ] = useState( '' );
	const choose = chooser( props, useKits( search ), setSearch );
	const name = useKitName( props.attributes.kit );
	return el(
		Fragment,
		null,
		el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Kit', 'creative-skateboard-builder' ) },
				choose,
				heading( props ),
				features( props.attributes.kit, name )
			)
		),
		el( 'div', useBlockProps(), preview( props.attributes, choose ) )
	);
}

registerBlockType( NAME, { edit: Edit, save: () => null } );
