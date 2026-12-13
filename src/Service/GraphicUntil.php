<?php
/**
 * Until when the shop keeps a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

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
		// By the purge's rule, its orders read as a page's are (ALL-D-1, D-2978).
		return ( new KeptUntil( $this->terms, $this->orders ) )->each( array( $token => $graphic ) )[ $token ];
	}
}
