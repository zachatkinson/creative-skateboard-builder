<?php
/**
 * The graphics on the orders placed with an email address, for WordPress's export.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Port\BilledOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A guest's graphic has no account to find it by, and one an order holds is kept for 90 days by default: the export
 * finds it through the order, by the billing email, as WooCommerce finds the order itself (the release audit's SEC-6,
 * D-2834). Each deck line's graphic is listed with its order; one the asking account owns is left to the account's own
 * list (`GraphicPrivacy`), which a class 1.9.0 shipped keeps as it was (D-1351).
 *
 * @since 1.10.0
 */
final class BilledGraphics {

	/**
	 * How many orders a page of the export reads, as WooCommerce's own exporter does.
	 *
	 * @since 1.10.0
	 */
	public const int PAGE = 10;

	/**
	 * The most pages the archive's files are gathered from: 1,000 orders.
	 *
	 * @since 1.10.0
	 */
	public const int PAGES = 100;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param BilledOrders   $orders  The orders billed to an address.
	 * @param GraphicReviews $reviews Each order's graphic lines.
	 * @param GraphicStore   $store   The records.
	 * @param GraphicFiles   $files   The private folder.
	 */
	public function __construct( private BilledOrders $orders, private GraphicReviews $reviews, private GraphicStore $store, private GraphicFiles $files ) {}

	/**
	 * A page of the graphics on the orders billed to an address: each with its order and where its file is, or null
	 * where the file is gone; and whether a later page may hold more.
	 *
	 * @since 1.10.0
	 *
	 * @param string $email The email address.
	 * @param int    $user  The account the address is, whose own graphics are left out, or 0 for none.
	 * @param int    $page  The page, from 1.
	 * @return array{found: list<array{order: int, graphic: Graphic, path: string|null}>, more: bool}
	 */
	public function page( string $email, int $user, int $page ): array {
		$orders = $this->orders->billedTo( $email, $page, self::PAGE );
		$own    = $user > 0 ? GraphicOwner::signedIn( $user )->key : null;
		$found  = array();
		foreach ( $orders as $order ) {
			$seen = array();
			foreach ( $this->reviews->lines( $order ) as $line ) {
				$token   = $line['line']->token;
				$graphic = isset( $seen[ $token ] ) ? null : $this->store->find( $token );
				if ( null !== $graphic && $graphic->owner !== $own ) {
					$seen[ $token ] = true;
					$found[]        = array(
						'order'   => $order,
						'graphic' => $graphic,
						'path'    => $this->files->found( $graphic->fileName() ),
					);
				}
			}
		}
		return array(
			'found' => $found,
			'more'  => self::PAGE === count( $orders ),
		);
	}

	/**
	 * Those graphics' images, for the export's archive: each file's name, and where it is, for those still there.
	 *
	 * @since 1.10.0
	 *
	 * @param string $email The email address.
	 * @param int    $user  The account the address is, or 0 for none.
	 * @return array<string, string>
	 */
	public function files( string $email, int $user ): array {
		$files = array();
		$page  = 0;
		do {
			$read = $this->page( $email, $user, ++$page );
			foreach ( $read['found'] as $one ) {
				if ( null !== $one['path'] ) {
					$files[ $one['graphic']->fileName() ] = $one['path'];
				}
			}
		} while ( $read['more'] && $page < self::PAGES );
		return $files;
	}
}
