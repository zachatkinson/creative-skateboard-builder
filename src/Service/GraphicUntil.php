<?php
/**
 * Until when the shop keeps a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicKept;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\HoldingOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When the shop's retention deletes the shopper's own graphic, by the rule the purge deletes it on (GraphicKept,
 * D-2507), so a saved build can say until when it keeps its graphic, and that it is gone once it is (#299, D-2738).
 *
 * @since 1.10.0
 */
final class GraphicUntil {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param OwnGraphics   $own    The shopper's own graphics.
	 * @param GraphicTerms  $terms  The shop's retention.
	 * @param GraphicOrders $orders When each order that holds it was completed.
	 */
	public function __construct( private OwnGraphics $own, private GraphicTerms $terms, private GraphicOrders $orders ) {}

	/**
	 * When the graphic is to be deleted; null while an order not completed holds it; false where the shop no longer
	 * keeps it, or it is not the shopper's.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function of( string $token ): DateTimeImmutable|false|null {
		$graphic = $this->own->find( $token );
		if ( null === $graphic ) {
			return false;
		}
		// From 1.10.0 its list, else the one order 1.9.0 kept, as the purge reads them (D-2507, D-2747).
		$orders = HoldingOrders::of( $graphic );
		$held   = array() === $orders ? array() : $this->orders->held( $orders );
		// And its orders that ended let go of it, as the purge reads them, so the day said is the day it goes (the
		// release audit's P-2, D-2837).
		return GraphicKept::of( $this->terms->retention(), $graphic, EndedOrders::of( $this->orders, array_keys( $held ) ) )->endsAt( $held );
	}
}
