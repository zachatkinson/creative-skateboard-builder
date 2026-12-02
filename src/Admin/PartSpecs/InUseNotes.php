<?php
/**
 * The sentences under the Part specs panel's fields whose values in use come from elsewhere.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Port\SpecSource;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Under each field whose value in use is not the part's own, where it comes from: a mapped attribute, the parent
 * product's attribute, a maker's chart, or the parent product (D-1176; the 1.6.0 cohesion review's §1.13, D-1180).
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
		return array_map( fn( Reading $reading ): string => $this->source( $reading ), $this->part->elsewhere( $product ) );
	}

	/**
	 * Where a value in use comes from.
	 *
	 * @since 1.7.0
	 *
	 * @param Reading $reading The value kept.
	 */
	private function source( Reading $reading ): string {
		$value = Labels::value( $reading->key, $reading->text );
		if ( Origin::Attribute === $reading->origin ) {
			if ( str_starts_with( $reading->ref, SpecSource::PARENT_ATTRIBUTE ) ) {
				/* translators: 1: a spec's value with its unit, such as 32 in. 2: a product attribute's name, such as Length. */
				return sprintf( __( 'In use: %1$s, from the parent product\'s %2$s attribute.', 'creative-skateboard-builder' ), $value, wc_attribute_label( substr( $reading->ref, strlen( SpecSource::PARENT_ATTRIBUTE ) ) ) );
			}
			/* translators: 1: a spec's value with its unit, such as 8.25 in. 2: a product attribute's name, such as Width. */
			return sprintf( __( 'In use: %1$s, from the %2$s attribute.', 'creative-skateboard-builder' ), $value, wc_attribute_label( $reading->ref ) );
		}
		if ( Origin::Table === $reading->origin ) {
			$parts = explode( ':', $reading->ref, 2 );
			$chart = $this->part->tables()[ (int) $parts[0] ]['name'] ?? $parts[0];
			/* translators: 1: a spec's value with its unit, such as 8.5 in. 2: a truck maker's name, such as Independent. 3: a size in the maker's chart, such as 149. */
			return sprintf( __( 'In use: %1$s, from %2$s\'s chart, size %3$s.', 'creative-skateboard-builder' ), $value, $chart, $parts[1] ?? '' );
		}
		/* translators: %s: a spec's value with its unit, such as 8.25 in. */
		return sprintf( __( 'In use: %s, from the parent product.', 'creative-skateboard-builder' ), $value );
	}
}
