<?php
/**
 * Placed graphics in the shopper's session.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\PlacedArts;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use WC_Session;
use WC_Session_Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each kit's placed graphic in the shopper's WooCommerce session, under `cbuild_placed_art` (D-2150): it is the
 * visit's, as the graphic's owner token is (D-2108), and goes with the session. What is read back is held to its shape,
 * and anything else is no placement.
 *
 * @since 1.9.0
 */
final class WooPlacedArts implements PlacedArts {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit The kit product's ID.
	 * @return array{token: string, at: string}|null
	 */
	public function of( int $kit ): ?array {
		$placed = self::all( ShopSession::started() )[ $kit ] ?? null;
		return is_array( $placed ) && is_string( $placed['token'] ?? null ) && GraphicToken::is( $placed['token'] ) && is_string( $placed['at'] ?? null ) ? array(
			'token' => $placed['token'],
			'at'    => $placed['at'],
		) : null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int    $kit   The kit product's ID.
	 * @param string $token The graphic's token.
	 * @param string $at    Its placement.
	 */
	public function keep( int $kit, string $token, string $at ): void {
		$session = ShopSession::started();
		if ( null === $session ) {
			return;
		}
		$all         = self::all( $session );
		$all[ $kit ] = array(
			'token' => $token,
			'at'    => $at,
		);
		self::save( $session, $all );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function forget( int $kit ): void {
		$session = ShopSession::started();
		if ( null === $session ) {
			return;
		}
		$all = self::all( $session );
		// Nothing placed, nothing written: opening a saved build without a graphic sets no cookie while the page draws.
		if ( ! array_key_exists( $kit, $all ) ) {
			return;
		}
		unset( $all[ $kit ] );
		self::save( $session, $all );
	}

	/**
	 * Every kit's placement the session holds.
	 *
	 * @param WC_Session|null $session The session.
	 * @return array<mixed>
	 */
	private static function all( ?WC_Session $session ): array {
		$all = $session?->get( GraphicKeys::PLACED );
		return is_array( $all ) ? $all : array();
	}

	/**
	 * Store them, and the session's cookie with them, so a visitor's placement outlasts the request.
	 *
	 * @param WC_Session   $session The session.
	 * @param array<mixed> $all     Every kit's placement.
	 */
	private static function save( WC_Session $session, array $all ): void {
		$session->set( GraphicKeys::PLACED, $all );
		if ( $session instanceof WC_Session_Handler ) {
			$session->set_customer_session_cookie( true );
			$session->save_data();
		}
	}
}
