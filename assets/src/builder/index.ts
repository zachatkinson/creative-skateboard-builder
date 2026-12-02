/**
 * The Builder block in the editor: a kit chosen in the sidebar, and the server's own render of it as the preview
 * (docs/STANDARDS.md: Blocks). The block is dynamic, so it saves nothing of its own markup.
 */
import { registerBlockType, type EditProps } from '@wordpress/blocks';
import { createElement as el, Fragment, useState } from '@wordpress/element';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { ComboboxControl, PanelBody, Placeholder } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';
import { useKits, type Found } from './kit-search';
// The builder's styles, built to style-index.css: block.json's `style`, on the page and in the editor's preview.
import './style.scss';

const NAME = 'creative-skateboard-builder/builder';

/**
 * A product's title as plain text: WordPress gives it with its entities written out.
 *
 * @param rendered The title as the REST API gives it.
 */
export function plain( rendered: string ): string {
	const text = new DOMParser().parseFromString( rendered, 'text/html' );
	return text.body.textContent;
}

/**
 * The kit chooser: a combobox over the shop's products, as the owner types.
 *
 * @param props               The block's props.
 * @param props.attributes    Its attributes.
 * @param props.setAttributes Sets them.
 * @param found               The products the search found, listed by their titles as text.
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
			'The builder kit this block sells. Type to search the shop.',
			'creative-skateboard-builder'
		),
		value: attributes.kit > 0 ? String( attributes.kit ) : null,
		options: found.map( ( product ) => ( {
			value: String( product.id ),
			label: plain( product.title.rendered ),
		} ) ),
		onFilterValueChange: onSearchTyped,
		onChange: ( value: string | null ) =>
			setAttributes( { kit: value ? Number( value ) : 0 } ),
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
				choose
			)
		),
		el( 'div', useBlockProps(), preview( props.attributes, choose ) )
	);
}

registerBlockType( NAME, { edit: Edit, save: () => null } );
