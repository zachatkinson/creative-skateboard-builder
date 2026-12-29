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
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;

/**
 * For a CartTestCase: its kit and parts.
 */
trait PlacesGraphics {

	/**
	 * Take the visitor and what they placed off the process's one session, as each test that set them does in its
	 * `tear_down()`: one body where eight wrote the two lines out (the 1.14.0 whole read's TINT-36).
	 */
	protected static function forgetVisitor(): void {
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
	}

	use InOneWindow;

	/**
	 * Turn the kit's Your own graphic switch on or off.
	 *
	 * @param bool $on Whether it is on.
	 */
	protected function offer( bool $on ): void {
		$this->setting( 'own_graphic', $on );
	}

	/**
	 * Write one of the kit's settings, keeping the rest.
	 *
	 * @param string $key   The setting.
	 * @param mixed  $value Its value.
	 */
	protected function setting( string $key, mixed $value ): void {
		$kit = wc_get_product( $this->kit );
		self::assertNotFalse( $kit );
		$settings         = json_decode( (string) $kit->get_meta( Options::META_KIT_SETTINGS ), true );
		$settings         = is_array( $settings ) ? $settings : array( 'schema_version' => 1 );
		$settings[ $key ] = $value;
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
		$categories = $deck->get_category_ids();
		self::assertCount( 1, $categories, 'the deck step\'s one category' );
		return $this->part( 'Another deck', '70', array( 'deck_width' => $width, 'deck_length' => '31.5000', 'hole_pattern' => 'new_school' ), (int) $categories[0] );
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
	 * Send a placement of a graphic through the route, as the editor does.
	 *
	 * @param array<string, mixed> $sent  The parameters.
	 * @param string               $token The graphic's token.
	 * @param int|null             $deck  The deck, the kit's by default.
	 * @param string|null          $nonce The nonce, a fresh one by default.
	 */
	protected function putPlacement( array $sent, string $token, ?int $deck = null, ?string $nonce = null ): WP_REST_Response {
		$request = new WP_REST_Request( 'PUT', '/cbuild/v1/graphics/' . $token . '/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_param( 'deck', $deck ?? $this->parts['deck'] );
		foreach ( $sent as $name => $value ) {
			$request->set_param( $name, $value );
		}
		$request->set_header( 'X-CBuild-Nonce', $nonce ?? wp_create_nonce( GraphicAnswers::NONCE ) );
		return self::dispatched( $request );
	}

	/**
	 * The builder's view of the usual build at the review, a cart test's kit and picks.
	 *
	 * @return array<string, mixed>
	 */
	protected function review(): array {
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( $this->picks(), null, 'review' ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		return $shown['view'];
	}
}
