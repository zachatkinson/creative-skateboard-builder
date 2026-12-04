<?php
/**
 * What the builder's picture needs of a part's layer image.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the builder's picture needs of a part's layer image: the size it draws the part at, and whether the image is a
 * cut-out (D-287; F18, #103). The field shows it and the save checks against it (the 1.6.0 cohesion review's §1.13,
 * D-1180).
 *
 * @since 1.7.0
 */
final class LayerNeeds {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PanelLookups $part What the panel looks up for the parts it draws.
	 */
	public function __construct( private PanelLookups $part ) {}

	/**
	 * The size the picture draws a part at, from the first slot it fills that the picture draws and the specs in use.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @return array{int, int}|null Null when it fills no such slot, or lacks the spec the size comes from.
	 */
	public function size( WC_Product $product ): ?array {
		$slots = array_values( array_intersect( Layout::DRAWN, $this->part->slots( $product->get_id() ) ) );
		if ( array() === $slots || $product->get_id() <= 0 ) {
			return null;
		}
		// The page's variations were resolved together (PanelLookups::elsewhere()); one saved alone is resolved here, once.
		$sourced = $this->part->sourced( $product->get_id() );
		$texts   = array();
		foreach ( $sourced->resolution->rows() as $row ) {
			$texts[ $row->key->value ] = $row->text;
		}
		return Layout::drawn( $slots[0], Specs::fromIndex( $texts ) );
	}

	/**
	 * Whether the part's layer image is a cut-out with clear corners: not a grip's sheet (F18, #103). A part in no drawn
	 * slot is held to the cut-out's rule.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public function cutOut( WC_Product $product ): bool {
		return LayerCheck::cutOutIn( $this->part->slots( $product->get_id() ) );
	}
}
