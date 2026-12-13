<?php
/**
 * The assembly tickets one page prints, one to a board.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each build of each order, as many times as the order has boards of it, up to the most one page prints: a page was
 * made for every board, so one line of 9,999 boards made 9,999 tickets, each with its picture (the release audit's
 * ALL-F-6, D-3026). A class of its own, as `TicketPage`, which 1.9.0 shipped, gains no constant (D-1351).
 *
 * @since 1.10.0
 *
 * @phpstan-import-type View from WorkshopView
 * @phpstan-import-type Shown from WorkshopView
 */
final class TicketPages {

	/**
	 * The most tickets one page prints: five boards an order for the hundred orders a page takes.
	 *
	 * @since 1.10.0
	 */
	public const int MOST = 500;

	/**
	 * The page's tickets, the first MOST of them.
	 *
	 * @since 1.10.0
	 *
	 * @param list<View> $orders The orders, as the workshop reads them.
	 * @return list<array{id: string, order: View, build: Shown, which: string, problems: list<string>}>
	 */
	public static function of( array $orders ): array {
		$pages = array();
		foreach ( $orders as $order ) {
			foreach ( $order['builds'] as $build ) {
				$printed = min( $build['boards'], self::MOST - count( $pages ) );
				for ( $at = 1; $at <= $printed; $at++ ) {
					$pages[] = array(
						'id'       => 'cbuild-ticket-' . ( count( $pages ) + 1 ),
						'order'    => $order,
						'build'    => $build,
						'which'    => WorkshopWords::board( $at, $build['boards'] ),
						'problems' => array( ...$order['problems'], ...$build['problems'] ),
					);
				}
			}
		}
		return $pages;
	}

	/**
	 * How many more boards the orders hold than the page prints tickets for.
	 *
	 * @since 1.10.0
	 *
	 * @param list<View> $orders The orders, as the workshop reads them.
	 */
	public static function left( array $orders ): int {
		$boards = 0;
		foreach ( $orders as $order ) {
			foreach ( $order['builds'] as $build ) {
				$boards += max( 0, $build['boards'] );
			}
		}
		return max( 0, $boards - self::MOST );
	}
}
