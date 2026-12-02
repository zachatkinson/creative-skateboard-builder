<?php
/**
 * What a part's last save refused, kept for its fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a part's last save refused, by field, kept for the person who sent it until the panel is next drawn, where
 * the admin kit shows each on its field, then let go (D-621).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, part of `PartSpecsPanel`.
 */
final class Refusals {

	/**
	 * How long what was refused is kept.
	 */
	private const KEPT = HOUR_IN_SECONDS;

	/**
	 * Keep what a save refused, or let go of what an earlier one did where this one refused nothing.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product            $product The product or variation saved.
	 * @param array<string, string> $refused Each refusal, by the field it is on.
	 */
	public static function keep( WC_Product $product, array $refused ): void {
		if ( array() === $refused ) {
			delete_transient( self::key( $product->get_id() ) );
			return;
		}
		set_transient( self::key( $product->get_id() ), $refused, self::KEPT );
	}

	/**
	 * What the part's last save refused, by field, once.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function taken( WC_Product $product ): Errors {
		$errors = Errors::none();
		if ( $product->get_id() <= 0 ) {
			return $errors;
		}
		$kept = get_transient( self::key( $product->get_id() ) );
		delete_transient( self::key( $product->get_id() ) );
		foreach ( is_array( $kept ) ? $kept : array() as $field => $message ) {
			if ( is_string( $field ) && is_string( $message ) ) {
				$errors = $errors->with( $field, $message );
			}
		}
		return $errors;
	}

	/**
	 * The transient a part's refusals are kept in, for the person who sent them.
	 *
	 * @param int $product The product's or variation's ID.
	 */
	private static function key( int $product ): string {
		return Options::TRANSIENT_PREFIX . 'part_refused_' . $product . '_' . get_current_user_id();
	}
}
