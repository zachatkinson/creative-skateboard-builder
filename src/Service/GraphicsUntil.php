<?php
/**
 * Until when the shop keeps each graphic a page shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `GraphicUntil::of()` for many graphics at once, as My builds asks of a page of saved builds: each build found its
 * graphic by its token and read its orders, a query or more a build, up to a hundred builds (the 1.10.0 audit's
 * ALL-D-1, D-2978). Here the shopper's graphics are read in one query, which of the rest still have a record in one
 * more, and the orders of them all together (`KeptUntil`). Only a token with a record that is not among the
 * shopper's own, as staff's saved build of another's graphic is, is found by itself, by `OwnGraphics`' rule.
 *
 * @since 1.10.0
 */
final class GraphicsUntil {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore  $store  The records.
	 * @param GraphicOwners $owners Who is asking.
	 * @param OwnGraphics   $own    Finds one graphic for its owner or staff.
	 * @param GraphicTerms  $terms  The shop's retention.
	 * @param GraphicOrders $orders When each order that holds a graphic was completed.
	 */
	public function __construct( private GraphicStore $store, private GraphicOwners $owners, private OwnGraphics $own, private GraphicTerms $terms, private GraphicOrders $orders ) {}

	/**
	 * For each token, what `GraphicUntil::of()` answers: when the graphic is to be deleted; null while an order not
	 * completed holds it; false where the shop no longer keeps it, or it is not the shopper's.
	 *
	 * @since 1.10.0
	 *
	 * @param list<string> $tokens The graphics' tokens.
	 * @return array<string, DateTimeImmutable|false|null>
	 */
	public function of( array $tokens ): array {
		$until = array();
		foreach ( $tokens as $token ) {
			$until[ $token ] = false;
		}
		$asked = array_values( array_filter( array_map( 'strval', array_keys( $until ) ), GraphicToken::is( ... ) ) );
		if ( array() === $asked ) {
			return $until;
		}
		$owner = $this->owners->current( false )?->key;
		$mine  = array();
		foreach ( null === $owner ? array() : $this->store->ofOwner( $owner ) as $graphic ) {
			$mine[ $graphic->token ] = $graphic;
		}
		$found = array_intersect_key( $mine, array_flip( $asked ) );
		$rest  = array_values( array_diff( $asked, array_map( 'strval', array_keys( $found ) ) ) );
		foreach ( array() === $rest ? array() : $this->store->recorded( $rest ) as $token ) {
			$graphic = $this->own->find( $token );
			if ( null !== $graphic ) {
				$found[ $token ] = $graphic;
			}
		}
		foreach ( ( new KeptUntil( $this->terms, $this->orders ) )->each( $found ) as $token => $ends ) {
			$until[ $token ] = $ends;
		}
		return $until;
	}
}
