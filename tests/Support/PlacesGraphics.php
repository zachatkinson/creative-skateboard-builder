<?php
/**
 * What the editor's tests share: the kit's switch, a deck that takes a graphic, and a graphic's record.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use DateTimeImmutable;
use DateTimeZone;
use WC_Product_Simple;
use WP_REST_Request;
use WP_REST_Response;

/**
 * For a CartTestCase: its kit and parts.
 */
trait PlacesGraphics {

	use InOneWindow;

	/**
	 * Turn the kit's Your own graphic switch on or off.
	 *
	 * @param bool $on Whether it is on.
	 */
	protected function offer( bool $on ): void {
		$kit = wc_get_product( $this->kit );
		self::assertNotFalse( $kit );
		$settings                = json_decode( (string) $kit->get_meta( Options::META_KIT_SETTINGS ), true );
		$settings                = is_array( $settings ) ? $settings : array( 'schema_version' => 1 );
		$settings['own_graphic'] = $on;
		$kit->update_meta_data( Options::META_KIT_SETTINGS, (string) wp_json_encode( $settings ) );
		$kit->save();
	}

	/**
	 * Tick a deck's Takes your own graphic.
	 *
	 * @param int $deck The deck.
	 */
	protected function takes( int $deck ): void {
		$product = wc_get_product( $deck );
		self::assertNotFalse( $product );
		$product->update_meta_data( GraphicKeys::DECK, 'yes' );
		$product->save();
	}

	/**
	 * Another deck in the kit's deck step.
	 *
	 * @param string $width Its width, in inches.
	 */
	protected function deck( string $width ): int {
		$deck = wc_get_product( $this->parts['deck'] );
		self::assertNotFalse( $deck );
		$product = new WC_Product_Simple();
		$product->set_name( 'Another deck' );
		$product->set_status( 'publish' );
		$product->set_regular_price( '70' );
		$product->update_meta_data( Options::META_SPECS, array( 'deck_width' => $width, 'deck_length' => '31.5000', 'hole_pattern' => 'new_school' ) );
		$product->set_category_ids( $deck->get_category_ids() );
		$product->save();
		$this->service( SpecIndexer::class )->index( $product->get_id() );
		return $product->get_id();
	}

	/**
	 * A visitor with a graphic of their own, an 8.5 by 32 in deck's art at 300 DPI, 2,550 by 9,600 pixels, nothing
	 * placed yet, on the kit offering one and its deck taking it.
	 *
	 * @param string $visitor The visitor's session token.
	 * @param string $token   The graphic's token.
	 */
	protected function visitorWith( string $visitor, string $token ): void {
		$this->visitorOnTheKit( $visitor );
		$this->graphic( $token, GraphicOwner::session( $visitor )->key, 2550, 9600 );
	}

	/**
	 * A visitor signed out, with a session of their own and nothing placed yet, on the kit offering a graphic and its
	 * deck taking one (D-3513).
	 *
	 * @param string $visitor The visitor's session token.
	 */
	protected function visitorOnTheKit( string $visitor ): void {
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::SESSION, $visitor );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
	}

	/**
	 * Keep a graphic's record.
	 *
	 * @param string $token  Its token.
	 * @param string $owner  Its owner's key.
	 * @param int    $width  Its width in pixels.
	 * @param int    $height Its height in pixels.
	 */
	protected function graphic( string $token, string $owner, int $width, int $height ): void {
		$this->service( GraphicStore::class )->add( new Graphic( $token, $owner, GraphicType::Png, $width, $height, 1000, new DateTimeImmutable( '2026-12-06 12:00:00', new DateTimeZone( 'UTC' ) ), 0 ) );
	}

	/**
	 * Dispatch a request as the server would, its headers added (D-3515).
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	protected static function dispatched( WP_REST_Request $request ): WP_REST_Response {
		$server   = rest_get_server();
		$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
		self::assertInstanceOf( WP_REST_Response::class, $response );
		return $response;
	}
}
