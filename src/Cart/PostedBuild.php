<?php
/**
 * The build the add-to-cart form sends.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Service\BuildRequestKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one reader of WooCommerce's add-to-cart form's build, `cbuild[...]` (the release audit's COH-9, D-2288): what
 * `CartHooks` hands the build service and what `GraphicCartHooks` finds the deck in. The form carries no nonce, and
 * none is needed for what is read: slot keys and IDs, cleaned here and each checked against the shop before anything
 * is added.
 *
 * @since 1.9.0
 */
final class PostedBuild {

	/**
	 * The form's build, each value cleaned, or null where none was sent.
	 *
	 * @since 1.9.0
	 */
	public static function sent(): mixed {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce's add-to-cart form carries none; slot keys and IDs, each checked against the shop.
		return isset( $_POST[ CartHooks::REQUEST ] ) ? map_deep( wp_unslash( $_POST[ CartHooks::REQUEST ] ), 'sanitize_text_field' ) : null;
	}

	/**
	 * The form's picks, by slot, or none.
	 *
	 * @since 1.9.0
	 *
	 * @return array<mixed>
	 */
	public static function picks(): array {
		$sent = self::sent();
		return is_array( $sent ) && is_array( $sent[ BuildRequestKeys::PICKS ] ?? null ) ? $sent[ BuildRequestKeys::PICKS ] : array();
	}
}
