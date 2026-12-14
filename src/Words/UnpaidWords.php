<?php
/**
 * What staff and the shopper are told of a graphic approved on an order not yet paid.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Approve for print stays on an order not paid: staff are warned before they press it, and the shopper is told printing
 * starts once payment is received (Cowork's 1.10.0 review, #349, D-3255).
 *
 * @since 1.11.0
 */
final class UnpaidWords {

	/**
	 * The approve button, as the order stands.
	 *
	 * @since 1.11.0
	 *
	 * @param bool $paid Whether the order is paid.
	 */
	public static function approve( bool $paid ): string {
		return $paid ? __( 'Approve for print', 'creative-skateboard-builder' ) : __( 'Approve for print; the order isn\'t paid yet', 'creative-skateboard-builder' );
	}

	/**
	 * The warning above the button where the order isn't paid; empty where it is.
	 *
	 * @since 1.11.0
	 *
	 * @param bool $paid Whether the order is paid.
	 */
	public static function warning( bool $paid ): string {
		return $paid ? '' : __( 'This order isn\'t paid yet. A deck printed for an order that is never paid can\'t be sold to anyone else.', 'creative-skateboard-builder' );
	}

	/**
	 * The approved email's line where the order isn't paid.
	 *
	 * @since 1.11.0
	 */
	public static function approved(): string {
		return __( 'The shop approved your graphic. Your deck goes to print once your payment is received.', 'creative-skateboard-builder' );
	}
}
