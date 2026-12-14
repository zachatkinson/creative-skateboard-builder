<?php
/**
 * One of the graphic's emails as plain text (D-2510): its heading, its lines, a link where it has one, the order's
 * details, the shop's closing words and its footer. A theme may override it as
 * `creative-skateboard-builder/emails/plain/graphic.php`.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var WC_Order                              $order              The order.
 * @var string                                $email_heading      The heading.
 * @var string                                $additional_content The shop's closing words.
 * @var list<string>                          $lines              What it says, as plain text.
 * @var array{url: string, text: string}|null $link               A link under the lines, or null.
 * @var bool                                  $sent_to_admin      Whether it goes to the shop.
 * @var bool                                  $plain_text         Whether as plain text.
 * @var WC_Email                              $email              The email.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
foreach ( $lines as $cbuild_line ) {
	echo esc_html( $cbuild_line ) . "\n\n";
}
if ( null !== $link ) {
	echo esc_html( $link['text'] ) . "\n" . esc_url_raw( $link['url'] ) . "\n\n";
}
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its emails fire it.
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
echo "\n";
if ( '' !== $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its emails do.
echo wp_kses_post( (string) apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
