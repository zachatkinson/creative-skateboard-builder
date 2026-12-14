<?php
/**
 * One of the graphic's emails, in WooCommerce's header and footer (D-2510): its lines, a link where it has one, the
 * order's details and the shop's closing words. A theme may override it as
 * `creative-skateboard-builder/emails/graphic.php`.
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

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its emails fire it.
do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<?php foreach ( $lines as $cbuild_line ) : ?>
<p><?php echo esc_html( $cbuild_line ); ?></p>
<?php endforeach; ?>
<?php if ( null !== $link ) : ?>
<p><a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['text'] ); ?></a></p>
<?php endif; ?>
<?php
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its emails fire it.
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
if ( '' !== $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its emails fire it.
do_action( 'woocommerce_email_footer', $email );
