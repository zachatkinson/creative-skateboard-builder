<?php
/**
 * The graphics' exporter's answer, with those on the orders placed with the email address.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use CreativeBranding\SkateboardBuilder\Service\BilledGraphics;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds to a page of the account's answer the graphics on that page of the orders billed to the address, and says
 * whether another page is to be asked for (the release audit's SEC-6, D-2834). Apart from the hooks, so it is unit
 * tested, as `GraphicPrivacyAnswers` is.
 *
 * @since 1.10.0
 */
final class BilledGraphicAnswers {

	/**
	 * The page's answer with the orders' graphics added.
	 *
	 * @since 1.10.0
	 *
	 * @param array{data: list<array<string, mixed>>, done: bool} $answer The account's answer for the page.
	 * @param BilledGraphics                                      $billed The orders' graphics.
	 * @param string                                              $email  The email address asked for.
	 * @param int                                                 $user   The account it is, or 0 for none.
	 * @param int                                                 $page   The page WordPress asks for, from 1.
	 * @return array{data: list<array<string, mixed>>, done: bool}
	 */
	public static function with( array $answer, BilledGraphics $billed, string $email, int $user, int $page ): array {
		$read = $billed->page( $email, $user, max( 1, $page ) );
		foreach ( $read['found'] as $one ) {
			$answer['data'][] = GraphicExportItem::of( $one['graphic'], null !== $one['path'], $one['order'], self::number( $one['order'] ) );
		}
		$answer['done'] = ! $read['more'];
		return $answer;
	}

	/**
	 * The order as the shop numbers it, as the board-for item and WooCommerce's own exporter show it (the 1.14.0 audit's
	 * ADM-505, D-4152); its ID where the order is gone.
	 *
	 * @param int $order The order's ID.
	 */
	private static function number( int $order ): string {
		$found = wc_get_order( $order );
		return $found instanceof WC_Order ? $found->get_order_number() : (string) $order;
	}
}
