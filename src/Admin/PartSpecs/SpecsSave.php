<?php
/**
 * The Part specs panel's specs, as they are saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts the specs and the maker's chart sent on the part WooCommerce is about to write, where `SpecWriter` passes
 * them. A value that is wrong is not saved, what the part had is kept, a notice says which, and the refusal is kept
 * for its field (D-621).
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
		$typed = array();
		foreach ( SpecKey::cases() as $key ) {
			if ( is_array( $sent ) && isset( $sent[ $key->value ] ) && is_string( $sent[ $key->value ] ) ) {
				$typed[ $key->value ] = sanitize_text_field( $sent[ $key->value ] );
			}
		}
		$draft = $this->writer->draft(
			$typed,
			StoredSpecs::fields( $product->get_meta( Options::META_SPECS, true ) ),
			wc_get_price_decimal_separator(),
			Chart::named( $chart ),
			StoredSpecs::named( $product->get_meta( Options::META_SPEC_TABLE, true ) )
		);
		$kept  = StoredSpecs::kept( $draft->fields, $draft->table, $draft->size );
		foreach ( array(
			Options::META_SPECS      => $kept['fields'],
			Options::META_SPEC_TABLE => $kept['named'],
		) as $key => $value ) {
			if ( null === $value ) {
				$product->delete_meta_data( $key );
			} else {
				$product->update_meta_data( $key, $value );
			}
		}
		$refused = array();
		foreach ( $draft->problems as $problem ) {
			$words = ProblemWords::of( $problem['key'], $problem['code'], $problem['text'] );
			// Kept for the field it is on, as the kit shows it there when the panel is next drawn (D-621).
			$refused[ SpecWriter::TABLE === $problem['key'] ? Chart::KEY : $problem['key'] ] ??= $words;
			RefusalNotice::tell( $product, $problem['key'], $words );
		}
		Refusals::keep( $product, $refused );
	}
}
