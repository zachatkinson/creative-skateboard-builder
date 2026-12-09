<?php
/**
 * The Part specs panel's Layer image, as it is saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the Layer image sent on the part WooCommerce is about to write, where the Media Library's image passes the
 * check the picture needs (D-287; the 1.6.0 cohesion review's §1.13, D-1180). What it asks is LayerPick's (TEST-1,
 * D-2141).
 *
 * @since 1.7.0
 */
final class LayerSave {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param LayerNeeds      $needs What the picture needs of the part's image.
	 * @param LayerCheck|null $check The check of an image, or null where the Media Library's images are not known: a
	 *                               panel an earlier release's container built leaves the field as it is (D-208).
	 */
	public function __construct( private LayerNeeds $needs, private ?LayerCheck $check ) {}

	/**
	 * Check the Layer image field and put what passes on the product; say what did not. Empty clears it. A field not
	 * sent, as from a group left closed, changes nothing.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation about to be saved.
	 * @param mixed      $sent    The field, unslashed.
	 */
	public function store( WC_Product $product, mixed $sent ): void {
		$check = $this->check;
		if ( ! is_string( $sent ) || null === $check ) {
			return;
		}
		$pick = LayerPick::of(
			trim( sanitize_text_field( $sent ) ),
			HeldSettings::layer( $product ),
			fn( int $id ): array => $check->problems( $id, $this->needs->size( $product ), $this->needs->cutOut( $product ) )
		);
		if ( '' === $pick['write'] ) {
			$product->delete_meta_data( Options::META_LAYER );
		} elseif ( null !== $pick['write'] ) {
			$product->update_meta_data( Options::META_LAYER, $pick['write'] );
		}
		foreach ( $pick['refused'] as $words ) {
			RefusalNotice::tell( $product, PanelFields::LAYER, $words );
		}
	}
}
