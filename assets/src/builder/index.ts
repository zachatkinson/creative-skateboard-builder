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
import { __ } from '@wordpress/i18n';
import { useKits, type Found } from './kit-search';
// The builder's styles, built to style-index.css: block.json's `style`, on the page and in the editor's preview.
import './style.scss';

const NAME = 'creative-skateboard-builder/builder';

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
				heading( props )
			)
		),
		el( 'div', useBlockProps(), preview( props.attributes, choose ) )
	);
}

registerBlockType( NAME, { edit: Edit, save: () => null } );
