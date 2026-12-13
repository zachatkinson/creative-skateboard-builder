<?php
/**
 * The A3 browser spec's order: a deck line with the shopper's own graphic on it, its review waiting, the graphic's
 * file in the private folder. Run with `wp eval-file`; prints the order's ID and the deck's. `gone <order> <deck>`
 * deletes the two, and the order's graphic with its file, once the test has read them (ALL-M-9, D-3006): a lane's
 * site kept a product, an order and a graphic of every project's every run.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cbuild_args = isset( $args ) && is_array( $args ) ? $args : array();
if ( 'gone' === ( $cbuild_args[0] ?? '' ) ) {
	$cbuild_order = wc_get_order( (int) ( $cbuild_args[1] ?? 0 ) );
	if ( $cbuild_order instanceof WC_Order ) {
		// The graphic's post goes with its file (`GraphicHooks`, D-2272), then the order that held it.
		foreach ( get_posts( array( 'post_type' => \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::POST_TYPE, 'post_status' => 'any', 'post_parent' => $cbuild_order->get_id(), 'fields' => 'ids', 'posts_per_page' => -1 ) ) as $cbuild_held ) {
			wp_delete_post( (int) $cbuild_held, true );
		}
		$cbuild_order->delete( true );
	}
	$cbuild_deck = wc_get_product( (int) ( $cbuild_args[2] ?? 0 ) );
	if ( $cbuild_deck instanceof WC_Product ) {
		$cbuild_deck->delete( true );
	}
	return;
}

// The kit that offers the shopper's own graphic, as the shop's fixture wrote it down: a kit's ID differs from site to
// site, and the line named post 1 before.
$cbuild_shop  = json_decode( (string) file_get_contents( CBUILD_PATH . 'tmp/e2e-builder.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the fixture's own file.
$cbuild_token = bin2hex( random_bytes( 16 ) );
$cbuild_deck  = new WC_Product_Simple();
$cbuild_deck->set_name( 'Blank deck 8.5' );
$cbuild_deck->set_status( 'private' );
$cbuild_deck->set_regular_price( '80' );
$cbuild_deck->save();
$cbuild_order = wc_create_order();
$cbuild_item  = (int) $cbuild_order->add_product( $cbuild_deck, 1 );
$cbuild_order->set_billing_email( 'shopper+3@example.com' );
$cbuild_order->set_billing_first_name( 'Sam' );
$cbuild_order->set_payment_method( 'cheque' );
$cbuild_order->calculate_totals();
$cbuild_order->set_status( 'processing' );
$cbuild_order->save();
$cbuild_line = $cbuild_order->get_item( $cbuild_item );
$cbuild_line->update_meta_data(
	GraphicLineKeys::LINE,
	array(
		'token'  => $cbuild_token,
		'kit'    => (int) ( $cbuild_shop['graphic']['kit'] ?? 0 ),
		'deck'   => $cbuild_deck->get_id(),
		'at'     => '0,-25400,190500,0',
		'dpi'    => 300,
		'width'  => 215900,
		'length' => 812800,
	)
);
$cbuild_line->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->toArray() );
$cbuild_line->save();
$cbuild_graphic = new Graphic( $cbuild_token, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 300, 300, 1000, new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ), $cbuild_order->get_id() );
Plugin::container()->get( GraphicStore::class )->add( $cbuild_graphic );
$cbuild_image = imagecreatetruecolor( 300, 300 );
imagefill( $cbuild_image, 0, 0, (int) imagecolorallocate( $cbuild_image, 30, 90, 200 ) );
imagefilledellipse( $cbuild_image, 150, 150, 200, 200, (int) imagecolorallocate( $cbuild_image, 250, 200, 40 ) );
imagepng( $cbuild_image, (string) Plugin::container()->get( GraphicFiles::class )->path( $cbuild_graphic->fileName() ) );
echo (int) $cbuild_order->get_id(), ' ', (int) $cbuild_deck->get_id();
