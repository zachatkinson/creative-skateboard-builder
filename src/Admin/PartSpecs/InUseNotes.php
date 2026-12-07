<?php
/**
 * The sentences under the Part specs panel's fields whose values in use come from elsewhere.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Under each field whose value in use is not the part's own, where it comes from: a mapped attribute, the parent
 * product's attribute, a maker's chart, or the parent product (D-1176; the 1.6.0 cohesion review's §1.13, D-1180).
 *
 * What each sentence says is InUseWords' (TEST-1, D-2141); this reads the part through WooCommerce's CRUD.
 *
 * @since 1.7.0 From 1.7.0's first split, part of `Chart`.
 */
final class InUseNotes {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PanelLookups $part What the panel looks up for the parts it draws.
	 */
	public function __construct( private PanelLookups $part ) {}

	/**
	 * For each spec whose value in use is not the part's own field: the value and where it comes from, as a
	 * sentence.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation; one not saved yet has nothing in use.
	 * @return array<string, string>
	 */
	public function inUse( WC_Product $product ): array {
		return array_map( fn( Reading $reading ): string => InUseWords::of( $reading, $this->part->tables( ... ), wc_attribute_label( ... ) ), $this->part->elsewhere( $product ) );
	}
}
