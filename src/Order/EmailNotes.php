<?php
/**
 * The builds' lead time and returns notice after an email's order table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Front\Words\AssemblyWords;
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
		$said = self::sentences( array_map( static fn( $build ): array => $build->notes, OrderLines::read( $order )->builds ), true === $admin );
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
	 * What the builds' notes say, each once: the assembly time after its label, as the review says it (WALK-2, D-1804),
	 * and the returns notice as the shop wrote it.
	 *
	 * @since 1.7.0
	 *
	 * @param array<array-key, array<array-key, string>> $notes Each build's notes, by key: `lead_time`, `returns_notice`.
	 * @param bool                                       $shop  Whether the email goes to the shop, which is not told the
	 *                                                          returns notice.
	 * @return list<string>
	 */
	public static function sentences( array $notes, bool $shop ): array {
		$said = array();
		foreach ( $notes as $build ) {
			foreach ( $build as $key => $note ) {
				if ( 'returns_notice' === $key && $shop ) {
					continue;
				}
				$text = 'lead_time' === $key ? AssemblyWords::said( $note ) : $note;
				if ( '' !== $text ) {
					$said[ $text ] = $text;
				}
			}
		}
		return array_values( $said );
	}
}
