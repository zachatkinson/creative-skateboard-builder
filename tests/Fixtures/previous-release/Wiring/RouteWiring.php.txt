<?php
/**
 * The state route's and the abilities' factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Abilities\BuildAbility;
use CreativeBranding\SkateboardBuilder\Abilities\CatalogueCheckAbility;
use CreativeBranding\SkateboardBuilder\Abilities\CheckBuildAbility;
use CreativeBranding\SkateboardBuilder\Abilities\PriceBuildAbility;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Rest\GraphicRoute;
use CreativeBranding\SkateboardBuilder\Rest\PlacementRoute;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\PlacementRate;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the state route and the abilities, a build's services made when the route is asked or an ability is run.
 *
 * @since 1.7.0
 */
final class RouteWiring {

	/**
	 * The route's and the abilities' services that need more than their constructor's types.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			// Not whenever the REST API starts: the kits too wait for the route to be asked (S12-8).
			StateRoute::class            => static fn( Container $c ): object => new StateRoute( $c->lazy( Kits::class ), $c->lazy( BuildState::class ), $c->lazy( StateAnswer::class ), $c->lazy( RateLimit::class ), $c->lazy( Cart::class ), $c->lazy( Builder::class ), $c->get( BuilderPlace::class ), $c->lazy( ComposedPictures::class ), $c->get( Clock::class ) ),
			// Shoppers' graphics (1.9.0): each service built when a request asks for it.
			GraphicRoute::class          => static fn( Container $c ): object => new GraphicRoute( $c->lazy( GraphicUploads::class ), $c->lazy( OwnGraphics::class ), $c->lazy( RateLimit::class ), $c->lazy( GraphicTerms::class ), $c->lazy( SentFiles::class ), $c->lazy( Logger::class ) ),
			PlacementRoute::class        => static fn( Container $c ): object => new PlacementRoute( $c->lazy( ArtPlacing::class ), $c->lazy( RateLimit::class ), $c->lazy( PlacementRate::class ), $c->lazy( Logger::class ) ),
			CatalogueCheckAbility::class => static fn( Container $c ): object => new CatalogueCheckAbility( $c->lazy( CatalogueCheck::class ), $c->lazy( Logger::class ) ),
			CheckBuildAbility::class     => self::build( CheckBuildAbility::class ),
			PriceBuildAbility::class     => self::build( PriceBuildAbility::class ),
		);
	}

	/**
	 * A build ability's factory: the two take the same services, each built when the ability is run (S2-17).
	 *
	 * @param class-string<BuildAbility> $ability The ability's class.
	 * @return callable(Container): object
	 */
	private static function build( string $ability ): callable {
		return static fn( Container $c ): object => new $ability( $c->lazy( Kits::class ), $c->lazy( BuildState::class ), $c->lazy( StateAnswer::class ), $c->lazy( Cart::class ) );
	}
}
