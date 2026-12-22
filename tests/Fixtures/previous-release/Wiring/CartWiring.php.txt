<?php
/**
 * The cart's factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Cart\AgainHooks;
use CreativeBranding\SkateboardBuilder\Cart\ArtRequiredHooks;
use CreativeBranding\SkateboardBuilder\Cart\BoardForHooks;
use CreativeBranding\SkateboardBuilder\Cart\CartHooks;
use CreativeBranding\SkateboardBuilder\Cart\DeckAloneHooks;
use CreativeBranding\SkateboardBuilder\Cart\DeckAloneLines;
use CreativeBranding\SkateboardBuilder\Cart\EditedBuild;
use CreativeBranding\SkateboardBuilder\Cart\GraphicCartHooks;
use CreativeBranding\SkateboardBuilder\Cart\HeldSentences;
use CreativeBranding\SkateboardBuilder\Cart\LineHooks;
use CreativeBranding\SkateboardBuilder\Cart\PriceHooks;
use CreativeBranding\SkateboardBuilder\Cart\Refusals;
use CreativeBranding\SkateboardBuilder\Cart\ShowHooks;
use CreativeBranding\SkateboardBuilder\Cart\StoreHeldHooks;
use CreativeBranding\SkateboardBuilder\Cart\ThumbnailHooks;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Front\RequestedBuild;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartNames;
use CreativeBranding\SkateboardBuilder\Privacy\BoardForExport;
use CreativeBranding\SkateboardBuilder\Privacy\BoardForExporter;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use CreativeBranding\SkateboardBuilder\Service\BuildCart;
use CreativeBranding\SkateboardBuilder\Service\BuildLines;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the cart's hooks, the cart's services made when a kit is on its way to the cart or in it.
 *
 * @since 1.7.0
 */
final class CartWiring {

	/**
	 * The cart's services that need more than their constructor's types.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			CartHooks::class        => static fn( Container $c ): object => new CartHooks( $c->lazy( BuildCart::class ), $c->get( Refusals::class ) ),
			LineHooks::class        => static fn( Container $c ): object => new LineHooks( $c->lazy( BuildLines::class ), $c->get( Refusals::class ) ),
			StoreHeldHooks::class   => static fn( Container $c ): object => self::held( $c ),
			ThumbnailHooks::class   => static fn( Container $c ): object => new ThumbnailHooks( $c->lazy( ComposedPictures::class ) ),
			// Who the board is for, with its exporter, whose orders are read when the privacy tools ask (D-3958).
			BoardForHooks::class    => static fn( Container $c ): object => new BoardForHooks( new BoardForExporter( $c->lazy( BoardForExport::class ) ) ),
			AgainHooks::class       => static fn( Container $c ): object => new AgainHooks( $c->lazy( BuildCart::class ), $c->get( Refusals::class ) ),
			PriceHooks::class       => static fn( Container $c ): object => new PriceHooks( $c->lazy( BuildCart::class ) ),
			ShowHooks::class        => static fn( Container $c ): object => new ShowHooks( $c->lazy( Kits::class ) ),
			Refusals::class         => static fn( Container $c ): object => new Refusals( $c->lazy( Kits::class ), $c->lazy( PartNames::class ) ),
			// 1.9.0: a build whose deck holds the shopper's own graphic waits out of the cart (Module A).
			GraphicCartHooks::class => static fn( Container $c ): object => new GraphicCartHooks( $c->lazy( GraphicCheckout::class ) ),
			// 1.13.0: a deck that takes the shopper's graphic goes to the cart only with it (#373).
			ArtRequiredHooks::class => static fn( Container $c ): object => new ArtRequiredHooks( $c->lazy( ArtRequired::class ), $c->lazy( GraphicCheckout::class ), $c->lazy( DeckAloneLines::class ) ),
			// 1.13.0: the deck bought alone with its graphic (#374), and what the request judged, one for both hooks.
			DeckAloneHooks::class   => static fn( Container $c ): object => new DeckAloneHooks( $c->lazy( ArtRequired::class ), $c->lazy( GraphicCheckout::class ), $c->lazy( DeckAloneLines::class ), $c->lazy( Cart::class ) ),
			DeckAloneLines::class   => static fn(): object => new DeckAloneLines(),
		);
	}

	/**
	 * The Store API's cart's hooks.
	 *
	 * @param Container $c The container.
	 */
	private static function held( Container $c ): StoreHeldHooks {
		$said = new HeldSentences( $c->get( Refusals::class ), $c->lazy( BuildLines::class ), $c->lazy( Cart::class ), $c->lazy( PartNames::class ) );
		// The edited build judged alone, so the cart is looked over once, by HeldSentences (the 1.12.0 diff audit, RES-1),
		// and read from the request here, at the edge, not by the hook (AP-1, D-3750).
		return new StoreHeldHooks( $said, new EditedBuild( $c->lazy( BuildCart::class ), $c->lazy( Cart::class ), static fn(): string => RequestedBuild::link()->replace, static fn(): bool => wp_is_serving_rest_request() ) );
	}
}
