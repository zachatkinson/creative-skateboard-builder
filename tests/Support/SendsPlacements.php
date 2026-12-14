<?php
/**
 * What the placement route's tests share: a visitor with a graphic, the route, and a placement sent to it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\PlacementRoute;
use CreativeBranding\SkateboardBuilder\Rest\PrivateAnswers;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use WP_REST_Request;
use WP_REST_Response;

/**
 * For a CartTestCase, and the placement benchmark: the placement route registered, its answers kept out of caches, a visitor with a session and an
 * 8.5 by 32 in deck's art at 300 DPI of theirs, and a placement sent through the route (D-2076, D-2150).
 */
trait SendsPlacements {

	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphic: an 8.5 by 32 in deck's art at 300 DPI, 2,550 by 9,600 pixels. */
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	public function set_up(): void {
		parent::set_up();
		$this->service( PlacementRoute::class )->register();
		// Every route's answers kept out of caches by one filter (D-2287).
		$this->service( PrivateAnswers::class )->register();
		$this->restRoutes();
		$this->visitorWith( self::VISITOR, self::TOKEN );
	}

	public function tear_down(): void {
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		parent::tear_down();
	}

	/**
	 * The editor's view of a placement sent.
	 *
	 * @param array<string, mixed> $sent  The parameters.
	 * @param string|null          $nonce The nonce, a fresh one by default.
	 * @return array<string, mixed>
	 */
	private function placed( array $sent, ?string $nonce = null ): array {
		$answer = $this->place( $sent, self::TOKEN, null, $nonce );
		self::assertSame( 200, $answer->get_status(), (string) wp_json_encode( $answer->get_data() ) );
		$view = $answer->get_data();
		self::assertIsArray( $view );
		return $view;
	}

	/**
	 * Send a placement.
	 *
	 * @param array<string, mixed> $sent  The parameters.
	 * @param string               $token The graphic's token.
	 * @param int|null             $deck  The deck, the kit's by default.
	 * @param string|null          $nonce The nonce, a fresh one by default.
	 */
	private function place( array $sent, string $token = self::TOKEN, ?int $deck = null, ?string $nonce = null ): WP_REST_Response {
		$request = new WP_REST_Request( 'PUT', '/cbuild/v1/graphics/' . $token . '/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_param( 'deck', $deck ?? $this->parts['deck'] );
		foreach ( $sent as $name => $value ) {
			$request->set_param( $name, $value );
		}
		$request->set_header( 'X-CBuild-Nonce', $nonce ?? wp_create_nonce( GraphicAnswers::NONCE ) );
		return self::dispatched( $request );
	}
}
