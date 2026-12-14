<?php
/**
 * The words of the graphic's three emails.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each email's name and description at WooCommerce > Settings > Emails, its default subject and heading, and the lines
 * only it says (D-2510). What the shopper is told of the decision itself is `ReviewWords`', as the order's note says it.
 *
 * @since 1.10.0
 */
final class GraphicEmailWords {

	/**
	 * An email's name, by its ID.
	 *
	 * @since 1.10.0
	 *
	 * @param string $id `cbuild_graphic_approved`, `cbuild_graphic_refused` or `cbuild_graphic_waiting`.
	 */
	public static function title( string $id ): string {
		return match ( $id ) {
			'cbuild_graphic_approved' => __( 'Graphic approved', 'creative-skateboard-builder' ),
			'cbuild_graphic_refused'  => __( 'Graphic refused', 'creative-skateboard-builder' ),
			default                   => __( 'Graphic waiting for approval', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * When an email goes, as the settings say it.
	 *
	 * @since 1.10.0
	 *
	 * @param string $id The email's ID.
	 */
	public static function description( string $id ): string {
		return match ( $id ) {
			'cbuild_graphic_approved' => __( 'Sent to the shopper when staff approve their own graphic for print, with the days printing adds.', 'creative-skateboard-builder' ),
			'cbuild_graphic_refused'  => __( 'Sent to the shopper when staff refuse their own graphic, with the reason and whether the deck is refunded.', 'creative-skateboard-builder' ),
			default                   => __( 'Sent to the shop once, when an order with a shopper\'s own graphic is placed, so staff approve or refuse it.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * An email's default subject, with WooCommerce's placeholders.
	 *
	 * @since 1.10.0
	 *
	 * @param string $id The email's ID.
	 */
	public static function subject( string $id ): string {
		return match ( $id ) {
			'cbuild_graphic_approved' => __( 'Your graphic on order #{order_number} is approved', 'creative-skateboard-builder' ),
			'cbuild_graphic_refused'  => __( 'The shop can\'t print your graphic on order #{order_number}', 'creative-skateboard-builder' ),
			default                   => __( '[{site_title}]: A graphic to approve on order #{order_number}', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * An email's default heading.
	 *
	 * @since 1.10.0
	 *
	 * @param string $id The email's ID.
	 */
	public static function heading( string $id ): string {
		return match ( $id ) {
			'cbuild_graphic_approved' => __( 'Your graphic is approved', 'creative-skateboard-builder' ),
			'cbuild_graphic_refused'  => __( 'Your graphic can\'t be printed', 'creative-skateboard-builder' ),
			default                   => __( 'A graphic to approve', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The days printing adds to the order's lead time.
	 *
	 * @since 1.10.0
	 * @api Nothing of this release calls it: from 1.11.0 the approved email says the days once, on the deck's line
	 *      (#351, D-3253). 1.10.0's `GraphicApprovedEmail` does, and a request that began on 1.10.0 still runs it
	 *      (D-208). It goes in 2.0.0, with the other removals.
	 *
	 * @param int $days The shop's days.
	 */
	public static function lead( int $days ): string {
		// None where the shop's one-off decks add no days, as the proof says none (A4's audit, F7, D-2687).
		if ( $days < 1 ) {
			return '';
		}
		/* translators: %s: the days printing the shopper's graphic adds to the order's lead time, such as 21. */
		return sprintf( _n( 'It adds %s day to your order\'s lead time.', 'It adds %s days to your order\'s lead time.', $days, 'creative-skateboard-builder' ), number_format_i18n( $days ) );
	}

	/**
	 * The shop's line: an order's graphics to decide on.
	 *
	 * @since 1.10.0
	 *
	 * @param string $order The order's number.
	 * @param int    $count How many of its lines carry a graphic.
	 */
	public static function waiting( string $order, int $count ): string {
		return sprintf(
			/* translators: 1: the order's number. 2: how many graphics it has. */
			_n( 'Order #%1$s has %2$s graphic to approve or refuse before it prints.', 'Order #%1$s has %2$s graphics to approve or refuse before they print.', $count, 'creative-skateboard-builder' ),
			$order,
			number_format_i18n( $count )
		);
	}

	/**
	 * The shop's email's recipients field.
	 *
	 * @since 1.10.0
	 */
	public static function recipients(): string {
		return __( 'Recipients', 'creative-skateboard-builder' );
	}

	/**
	 * What the recipients field takes, and whom it goes to when empty.
	 *
	 * @since 1.10.0
	 *
	 * @param string $admin The site's admin email address.
	 */
	public static function recipientsHelp( string $admin ): string {
		/* translators: %s: the site's admin email address. */
		return sprintf( __( 'Email addresses, separated by commas. Empty, it goes to %s.', 'creative-skateboard-builder' ), $admin );
	}

	/**
	 * The link to the order's screen, where staff decide.
	 *
	 * @since 1.10.0
	 */
	public static function open(): string {
		return __( 'Open the order', 'creative-skateboard-builder' );
	}
}
