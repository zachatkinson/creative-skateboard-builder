<?php
/**
 * The Part specs panel's "In the builder", as it is saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeptOut;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RankText;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts "Not offered in the builder" (1.2.0, #116, D-351) and the part's rank in its slot (1.3.0, #135, D-395), as
 * they were sent, on the part WooCommerce is about to write (the 1.6.0 cohesion review's §1.13, D-1180).
 *
 * @since 1.7.0 From 1.7.0's first split, part of `InBuilder`.
 */
final class InBuilderSave {

	/**
	 * Put the rank sent on the product WooCommerce is about to write: a whole number from 0 to 999,999,999 sets it, an
	 * empty field takes it off, and anything else is not saved. A save with no field, as another plugin's, leaves it.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @param mixed      $sent    What the field sent, unslashed, or null.
	 */
	public static function rank( WC_Product $product, mixed $sent ): void {
		if ( ! is_string( $sent ) ) {
			return;
		}
		$rank = trim( sanitize_text_field( $sent ) );
		if ( '' === $rank ) {
			$product->delete_meta_data( Options::META_RANK );
		} elseif ( null !== RankText::read( $rank ) ) {
			$product->update_meta_data( Options::META_RANK, $rank );
		}
	}

	/**
	 * Tick or untick the box on the product WooCommerce is about to write. Only `1` ticks it. A box not ticked sends
	 * nothing, so on a form that held it, it is unticked, and a save of no such form leaves it. A change tells what is
	 * kept of the part, as `cbuild_parts_changed` does.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 * @param bool       $form    Whether the form the box is on was sent.
	 * @param mixed      $sent    What the box sent, unslashed, or null.
	 */
	public static function offer( WC_Product $product, bool $form, mixed $sent ): void {
		if ( ! $form && null === $sent ) {
			return;
		}
		$ticked = is_string( $sent ) && '1' === sanitize_text_field( $sent );
		$was    = HeldSettings::notOffered( $product );
		if ( $was === $ticked ) {
			return;
		}
		if ( $ticked ) {
			$product->update_meta_data( Options::META_NOT_OFFERED, KeptOut::MARK );
		} else {
			$product->delete_meta_data( Options::META_NOT_OFFERED );
		}
		/** This action is documented in src/Hooks/CardHooks.php */
		do_action( 'cbuild_parts_changed', array( $product->get_id() ) );
	}
}
