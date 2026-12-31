<?php
/**
 * The one confirmation of the shopper's own graphic, as an add sends it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.16.0 one box in place of up to three (#442, D-4270): it posts `proof`, and its sentence says the shopper has
 * checked how the graphic prints and owns it or may print it. The rights are read only where they are sent, so the one
 * box answers for them, and a 1.15.0 page, which sends `proof` and `rights` together, is read as before; rights sent
 * as not given are not given. `soft` goes with the box where its sentence says the graphic may print a little soft.
 * The one reader of the three, for the cart's rule (`Cart\SentConfirmations`) and the review's error summary.
 *
 * @since 1.16.0
 */
final class GraphicConfirmation {

	/**
	 * The confirmations an add sent, each true or false.
	 *
	 * @since 1.16.0
	 *
	 * @param mixed $sent The add's `cbuild`.
	 * @return array{proof: bool, rights: bool, soft: bool}
	 */
	public static function read( mixed $sent ): array {
		$sent  = Cast::map( $sent );
		$proof = Cast::bool( $sent[ GraphicLineKeys::PROOF ] ?? null );
		return array(
			'proof'  => $proof,
			'rights' => Cast::bool( $sent[ GraphicLineKeys::RIGHTS ] ?? $proof ),
			'soft'   => Cast::bool( $sent[ GraphicSoftKey::SOFT ] ?? null ),
		);
	}

	/**
	 * The confirmations this request's plain form posted with the kit's add, or null where the request adds no kit:
	 * Save build's post, a step's, or another product's add.
	 *
	 * @since 1.16.0
	 *
	 * @param int $kit The kit's product ID.
	 * @return array{proof: bool, rights: bool, soft: bool}|null
	 */
	public static function posted( int $kit ): ?array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce's add-to-cart form carries none; read to say what the add refused, never to add.
		if ( PostedField::of( 'add-to-cart' )->number() !== $kit ) {
			return null;
		}
		return self::read( isset( $_POST['cbuild'] ) ? map_deep( wp_unslash( $_POST['cbuild'] ), 'sanitize_text_field' ) : null );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}
}
