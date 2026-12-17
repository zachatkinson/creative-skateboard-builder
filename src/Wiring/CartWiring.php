<?php
/**
 * The cart's factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use Closure;
use CreativeBranding\SkateboardBuilder\Cart\AgainHooks;
use CreativeBranding\SkateboardBuilder\Cart\CartHooks;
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
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartNames;
use CreativeBranding\SkateboardBuilder\Service\BuildCart;
use CreativeBranding\SkateboardBuilder\Service\BuildLines;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Service\Tidied;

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
			StoreHeldHooks::class   => static fn( Container $c ): object => new StoreHeldHooks( new HeldSentences( $c->get( Refusals::class ), $c->lazy( BuildLines::class ), $c->lazy( Cart::class ), $c->lazy( PartNames::class ) ), new EditedBuild( self::look( $c ), $c->lazy( Cart::class ) ) ),
			ThumbnailHooks::class   => static fn( Container $c ): object => new ThumbnailHooks( $c->lazy( ComposedPictures::class ) ),
			AgainHooks::class       => static fn( Container $c ): object => new AgainHooks( $c->lazy( BuildCart::class ), $c->get( Refusals::class ) ),
			PriceHooks::class       => static fn( Container $c ): object => new PriceHooks( $c->lazy( BuildCart::class ) ),
			ShowHooks::class        => static fn( Container $c ): object => new ShowHooks( $c->lazy( Kits::class ) ),
			Refusals::class         => static fn( Container $c ): object => new Refusals( $c->lazy( Kits::class ), $c->lazy( PartNames::class ) ),
			// 1.9.0: a build whose deck holds the shopper's own graphic waits out of the cart (Module A).
			GraphicCartHooks::class => static fn( Container $c ): object => new GraphicCartHooks( $c->lazy( GraphicCheckout::class ) ),
		);
	}

	/**
	 * The look over the cart, made when the edited build's line is first checked (#362, D-3701).
	 *
	 * @param Container $c The container.
	 * @return Closure(): Tidied
	 */
	private static function look( Container $c ): Closure {
		return static fn(): Tidied => $c->get( BuildLines::class )->tidy();
	}
}
