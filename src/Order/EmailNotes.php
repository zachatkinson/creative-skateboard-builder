<?php
/**
 * The builds' lead time and returns notice after an email's order table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * After an email's order table: each assembled build's lead time and returns notice, as the shopper read them at the
 * review, each said once (the second pass's ADMIN-1, D-1583).
 *
 * @since 1.7.0 From 0.8.0 to 1.6.0, in `Order\EmailHooks`.
 */
final class EmailNotes {

	/**
	 * Print the notes. The shop's own emails keep the lead time, the promise its workshop keeps, and leave out the
	 * returns notice, which is said to the shopper (the options audit's E2, D-596).
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $order The order.
	 * @param mixed $admin Whether the email goes to the shop.
	 * @param mixed $plain Whether the email is plain text.
	 */
	public static function after( mixed $order, mixed $admin, mixed $plain ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$said = self::said( $order, true === $admin );
		if ( array() === $said ) {
			return;
		}
		if ( true === $plain ) {
			echo "\n" . wp_kses( implode( "\n\n", $said ), array() ) . "\n\n";
			return;
		}
		echo '<div class="cbuild-email-notes" style="margin-bottom:40px">';
		foreach ( $said as $text ) {
			echo '<p>' . esc_html( $text ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * The order's builds' notes, each once.
	 *
	 * @param WC_Order $order The order.
	 * @param bool     $shop  Whether the email goes to the shop, which is not told the returns notice.
	 * @return array<string, string>
	 */
	private static function said( WC_Order $order, bool $shop ): array {
		$said = array();
		foreach ( OrderLines::read( $order )->builds as $build ) {
			foreach ( $build->notes as $key => $note ) {
				if ( ! $shop || 'returns_notice' !== $key ) {
					$said[ $note ] = $note;
				}
			}
		}
		return $said;
	}
}
