<?php
/**
 * The A3 browser spec's order: a deck line with the shopper's own graphic on it, its review waiting, the graphic's
 * file in the private folder. Run with `wp eval-file`; prints the order's ID.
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
		'kit'    => 1,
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
echo (int) $cbuild_order->get_id();
