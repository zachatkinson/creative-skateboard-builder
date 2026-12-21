<?php
/**
 * The shop's email of graphics to approve, by how many.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Service\GraphicEmailIds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The subject and heading of the email that tells the shop an order's graphics wait for it, which follow the count as
 * its opening sentence does (Cowork's 1.12.0 review, #389, D-3846). One graphic keeps 1.10.0's words.
 *
 * @since 1.13.0
 */
final class WaitingEmailWords {

	/**
	 * The default subject, with WooCommerce's placeholders.
	 *
	 * @since 1.13.0
	 *
	 * @param int $count How many of the order's lines carry a graphic.
	 */
	public static function subject( int $count ): string {
		if ( $count < 2 ) {
			return GraphicEmailWords::subject( GraphicEmailIds::WAITING );
		}
		return sprintf(
			/* translators: %s: how many graphics the order has, such as 2. {site_title} and {order_number} are WooCommerce's placeholders: keep them as they are. */
			_n( '[{site_title}]: %s graphic to approve on order #{order_number}', '[{site_title}]: %s graphics to approve on order #{order_number}', $count, 'creative-skateboard-builder' ),
			PlainNumber::of( $count )
		);
	}

	/**
	 * The default heading.
	 *
	 * @since 1.13.0
	 *
	 * @param int $count How many of the order's lines carry a graphic.
	 */
	public static function heading( int $count ): string {
		if ( $count < 2 ) {
			return GraphicEmailWords::heading( GraphicEmailIds::WAITING );
		}
		/* translators: %s: how many graphics the order has, such as 2. */
		return sprintf( _n( '%s graphic to approve', '%s graphics to approve', $count, 'creative-skateboard-builder' ), PlainNumber::of( $count ) );
	}
}
