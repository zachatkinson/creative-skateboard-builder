<?php
/**
 * The shopper's pages' factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Front\ArtworkLoop;
use CreativeBranding\SkateboardBuilder\Front\ArtworkStart;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ProofView;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\OwnTitle;
use CreativeBranding\SkateboardBuilder\Front\PageHooks;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Front\ShareCard;
use CreativeBranding\SkateboardBuilder\Front\ShareHooks;
use CreativeBranding\SkateboardBuilder\Front\ShippingWords;
use CreativeBranding\SkateboardBuilder\Front\StartAddress;
use CreativeBranding\SkateboardBuilder\Front\StartButton;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Port\ShippingZones;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use CreativeBranding\SkateboardBuilder\Service\ErasedBuilds;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the shopper's pages' hooks, the builder's services made when a page shows a builder, a build or My builds.
 *
 * @since 1.7.0
 */
final class FrontWiring {

	/**
	 * The shopper's pages' services that need more than their constructor's types.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			Delivery::class        => static fn( Container $c ): object => new Delivery( $c->get( Kits::class ), $c->get( ShippingZones::class ), new ShippingWords( $c->get( Money::class ) ), $c->lazy( Cart::class ) ),
			PageHooks::class       => static fn( Container $c ): object => new PageHooks( $c->lazy( BuilderPage::class ), $c->get( BuilderPlace::class ), $c->lazy( OwnTitle::class ) ),
			// Where a kit's builder is (1.2.0): the kits are read when an address is asked for.
			BuilderAddress::class  => static fn( Container $c ): object => new BuilderAddress( $c->lazy( Kits::class ), $c->get( BuilderPlace::class ) ),
			StartButton::class     => static fn( Container $c ): object => new StartButton( $c->lazy( Kits::class ) ),
			// 1.13.0: a deck that takes the shopper's graphic is sold from its page only with artwork (#373).
			ArtworkStart::class    => static fn( Container $c ): object => new ArtworkStart( $c->lazy( ArtRequired::class ) ),
			// And in the shop's lists, with no add from the list (the M23 audit's F9, D-4017).
			ArtworkLoop::class     => static fn( Container $c ): object => new ArtworkLoop( $c->lazy( ArtRequired::class ) ),
			SavedBuildHooks::class => static fn( Container $c ): object => new SavedBuildHooks( $c->lazy( SavedBuilds::class ), $c->lazy( MyBuildsView::class ), $c->get( Clock::class ), $c->lazy( ErasedBuilds::class ), $c->lazy( StartAddress::class ) ),
			// The card's services are built on a page with a build in its address, when its head is printed.
			ShareHooks::class      => static fn( Container $c ): object => new ShareHooks( $c->get( BuilderPlace::class ), $c->lazy( BuilderPage::class ), $c->lazy( ShareCard::class ) ),
			// 1.9.0: the editor of a shopper's own graphic (Module A, A2), and its plain form.
			GraphicView::class     => static fn( Container $c ): object => new GraphicView( $c->lazy( ArtPlacing::class ), $c->lazy( GraphicTerms::class ), $c->lazy( PrintTerms::class ), $c->lazy( UnsavedTypes::class ) ),
			ProofView::class       => static fn( Container $c ): object => new ProofView( $c->lazy( ArtPlacing::class ), $c->lazy( PrintTerms::class ) ),
			GraphicForm::class     => static fn( Container $c ): object => new GraphicForm( $c->lazy( GraphicUploads::class ), $c->lazy( ArtPlacing::class ), $c->lazy( RateLimit::class ), $c->lazy( SentFiles::class ), $c->lazy( Logger::class ) ),
		);
	}
}
