<?php
/**
 * The Part specs panel's specs, as they are saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PartSpecsMeta;
use CreativeBranding\SkateboardBuilder\Support\SpecsMeta;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the specs and the maker's chart sent on the part WooCommerce is about to write, where `SpecWriter` passes
 * them. A value that is wrong is not saved, what the part had is kept, a notice says which, and the refusal is kept
 * for its field (D-621). What is read of the fields and kept of the refusals is SpecsSent's (TEST-1, D-2141).
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, `PartSpecsPanel::store()`.
 */
final class SpecsSave {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecWriter $writer Checks what is typed.
	 */
	public function __construct( private SpecWriter $writer ) {}

	/**
	 * Check what was sent and put what passes on the product; say what did not. A save that sent neither the specs
	 * nor the chart, as another plugin's, changes nothing. The chart is sent alone where the admin kit turned on its
	 * control and no other of its group's (D-621).
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation about to be saved.
	 * @param mixed      $sent    The fields, by spec key, unslashed, or null.
	 * @param mixed      $chart   The chart field, unslashed, or null.
	 */
	public function store( WC_Product $product, mixed $sent, mixed $chart ): void {
		if ( ! is_array( $sent ) && null === $chart ) {
			return;
		}
		$draft = $this->writer->draft(
			SpecsSent::typed( $sent ),
			StoredSpecs::fields( PartSpecsMeta::stored( $product ) ),
			wc_get_price_decimal_separator(),
			Chart::named( $chart ),
			StoredSpecs::named( $product->get_meta( Options::META_SPEC_TABLE, true ) )
		);
		SpecsMeta::put( $product, StoredSpecs::kept( $draft->fields, $draft->table, $draft->size ) );
		foreach ( $draft->problems as $problem ) {
			RefusalNotice::tell( $product, $problem['key'], ProblemWords::of( $problem['key'], $problem['code'], $problem['text'] ) );
		}
		PartRefusals::keep( $product->get_id(), SpecsSent::refused( $draft->problems ) );
	}
}
