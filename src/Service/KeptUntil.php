<?php
/**
 * Until when the shop keeps each of some graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicKept;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\HoldingOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When the shop's retention deletes each of some graphics, by the rule the purge deletes them on (`GraphicKept`,
 * D-2507, D-2837), with their orders read once for them all: one query for the orders there and one for those that
 * ended, however many graphics are asked (the 1.10.0 audit's ALL-D-1, D-2978). `GraphicUntil` asks it for one graphic
 * and `GraphicsUntil` for a page of them.
 *
 * @since 1.10.0
 */
final class KeptUntil {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicTerms  $terms  The shop's retention.
	 * @param GraphicOrders $orders When each order that holds a graphic was completed.
	 */
	public function __construct( private GraphicTerms $terms, private GraphicOrders $orders ) {}

	/**
	 * When each graphic is to be deleted, by the key it was given under; null while an order not completed holds it.
	 *
	 * @since 1.10.0
	 *
	 * @param array<string, Graphic> $graphics The graphics, by token.
	 * @return array<string, DateTimeImmutable|null>
	 */
	public function each( array $graphics ): array {
		// From 1.10.0 each one's list, else the one order 1.9.0 kept, as the purge reads them (D-2507, D-2747).
		$orders = array();
		foreach ( $graphics as $graphic ) {
			$orders = array( ...$orders, ...HoldingOrders::of( $graphic ) );
		}
		$orders = array_values( array_unique( $orders ) );
		$held   = array() === $orders ? array() : $this->orders->held( $orders );
		// And the orders that ended let go of theirs, as the purge reads them, so the day said is the day it goes (the
		// release audit's P-2, D-2837).
		$ended     = EndedOrders::of( $this->orders, array_keys( $held ) );
		$retention = $this->terms->retention();
		$until     = array();
		foreach ( $graphics as $token => $graphic ) {
			$until[ $token ] = GraphicKept::of( $retention, $graphic, $ended )->endsAt( $held );
		}
		return $until;
	}
}
