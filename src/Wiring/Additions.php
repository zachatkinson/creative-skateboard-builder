<?php
/**
 * What later releases add to the services an earlier release built.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use Closure;
use CreativeBranding\SkateboardBuilder\Abilities;
use CreativeBranding\SkateboardBuilder\Adapter;
use CreativeBranding\SkateboardBuilder\Admin;
use CreativeBranding\SkateboardBuilder\Cart;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Front;
use CreativeBranding\SkateboardBuilder\Port;
use CreativeBranding\SkateboardBuilder\Repository;
use CreativeBranding\SkateboardBuilder\Rest;
use CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives a service what releases after the one that first built it add, by the service's class (D-208).
 *
 * WordPress replaces a plugin's files in the middle of a request, and the request goes on: the earlier release's
 * callbacks still run and ask its container for a service, which is then this release's class, built from the
 * constructor that container knew. So a class an earlier release built keeps that constructor, and what a later
 * release adds to it comes through a `with` method that only this container calls. `tools/upgrade/graph.php` asks the
 * previous release's container for each of its services.
 *
 * @since 1.7.0
 */
final class Additions {

	/**
	 * Each service's class, with what gives it this release's additions.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	public static function of(): array {
		return array(
			Service\IndexJobs::class              => static fn( object $jobs, Container $c ): object => $jobs instanceof Service\IndexJobs ? $jobs->withRenditions( $c->get( Service\PartRenditions::class ) ) : $jobs,
			Service\CatalogueCheck::class         => static fn( object $check, Container $c ): object => $check instanceof Service\CatalogueCheck ? $check->withLayers( $c->get( Port\LayerImages::class ) )->withLooks( $c->get( Port\PartLooks::class ) )->withKeptOut( $c->get( Port\PartsKeptOut::class ) ) : $check,
			Front\StateAnswer::class              => static fn( object $answer, Container $c ): object => $answer instanceof Front\StateAnswer ? $answer->withArtwork( $c->get( Service\LayerArtwork::class ) )->withShelf( $c->get( Service\StepShelf::class ) )->withPictures( self::tiles( $c ) )->withPhases( $c->get( Service\Phases::class ) )->withSwaps( $c->get( Service\BuildSwaps::class ) ) : $answer,
			Admin\PartSpecsPanel::class           => static fn( object $panel, Container $c ): object => $panel instanceof Admin\PartSpecsPanel ? $panel->withImages( $c->get( Port\LayerImages::class ) ) : $panel,
			Front\BuilderPage::class              => static fn( object $page, Container $c ): object => $page instanceof Front\BuilderPage ? $page->withSaved( $c->get( Service\SavedBuilds::class ) ) : $page,
			// 1.5.0: the wheels' faces, from their photos (M15).
			Front\SceneView::class                => static fn( object $view, Container $c ): object => $view instanceof Front\SceneView ? $view->withFaces( $c->get( Port\WheelFaces::class ) ) : $view,
			Front\Builder::class                  => static fn( object $builder, Container $c ): object => $builder instanceof Front\Builder ? $builder->withSaved( $c->get( Front\RememberedWidth::class ), $c->get( Service\SavedBuilds::class ) )->withShelf( $c->get( Service\StepShelf::class ) )->withGuide( $c->get( Front\GuidedStart::class ) )->withScene( $c->get( Front\SceneView::class ) ) : $builder,
			Service\SpecImport::class             => static fn( object $import, Container $c ): object => $import instanceof Service\SpecImport ? $import->withLayers( $c->get( Service\LayerCheck::class ), $c->get( Port\PartLayers::class ) ) : $import,
			Service\SpecExport::class             => static fn( object $export, Container $c ): object => $export instanceof Service\SpecExport ? $export->withLayers( $c->get( Port\PartLayers::class ) ) : $export,
			Adapter\WooKits::class                => static fn( object $kits, Container $c ): object => $kits instanceof Adapter\WooKits ? $kits->withMeta( $c->get( Port\ProductMeta::class ) )->withPrices( $c->get( Port\PriceContext::class ) ) : $kits,
			// 1.7.0: what a price depends on, as a port (S4-7, D-1119).
			Adapter\WooPartCards::class           => static fn( object $cards, Container $c ): object => $cards instanceof Adapter\WooPartCards ? $cards->withPrices( $c->get( Port\PriceContext::class ) ) : $cards,
			Adapter\WooPartLooks::class           => static fn( object $looks, Container $c ): object => $looks instanceof Adapter\WooPartLooks ? $looks->withPrices( $c->get( Port\PriceContext::class ) ) : $looks,
			Service\ComposedPictures::class       => static fn( object $pictures, Container $c ): object => $pictures instanceof Service\ComposedPictures ? $pictures->withLayers( $c->get( Port\ComposedLayers::class ) ) : $pictures,
			// 1.2.0: the Builder page each kit's Build tab chose (#113, D-348).
			Front\PageHooks::class                => static fn( object $hooks, Container $c ): object => $hooks instanceof Front\PageHooks ? $hooks->withAddress( $c->get( Front\BuilderAddress::class ) ) : $hooks,
			Front\StartButton::class              => static fn( object $button, Container $c ): object => $button instanceof Front\StartButton ? $button->withAddress( $c->get( Front\BuilderAddress::class ) ) : $button,
			Front\MyBuildsView::class             => static fn( object $view, Container $c ): object => $view instanceof Front\MyBuildsView ? $view->withAddress( $c->get( Front\BuilderAddress::class ) )->withMeta( $c->get( Port\ProductMeta::class ) ) : $view,
			Cart\ShowHooks::class                 => static fn( object $hooks, Container $c ): object => $hooks instanceof Cart\ShowHooks ? $hooks->withAddress( $c->get( Front\BuilderAddress::class ) ) : $hooks,
			// 1.7.0: the parts table's look and card columns left alone while their migration waits (S13-12, D-1126).
			Repository\PartFactsRepository::class => static fn( object $repository, Container $c ): object => $repository instanceof Repository\PartFactsRepository ? $repository->withSchema( $c->get( Port\MigrationStore::class ) ) : $repository,
			// 1.7.0: the specs index's source columns written only while the migration that drops them waits (D-1344).
			Repository\SpecIndexRepository::class => static fn( object $repository, Container $c ): object => $repository instanceof Repository\SpecIndexRepository ? $repository->withSchema( $c->get( Port\MigrationStore::class ) ) : $repository,
			Rest\StateRoute::class                => static fn( object $route, Container $c ): object => $route instanceof Rest\StateRoute ? $route->withAddress( $c->get( Front\BuilderAddress::class ) )->withPhases( $c->get( Service\Phases::class ) )->withLogger( $c->lazy( Port\Logger::class ) ) : $route,
			Admin\BuildTab::class                 => static fn( object $tab, Container $c ): object => $tab instanceof Admin\BuildTab ? $tab->withPlace( $c->get( Front\BuilderPlace::class ) ) : $tab,
			// 1.3.0: My builds' compare (#136, D-411).
			Front\SavedBuildHooks::class          => static fn( object $hooks, Container $c ): object => $hooks instanceof Front\SavedBuildHooks ? $hooks->withCompare( $c->lazy( Front\CompareView::class ) )->withSession( $c->lazy( Port\ShopperSession::class ) ) : $hooks,
			// 1.5.0: how many parts name each chart, said before one is deleted (D-654, D-710).
			Admin\SpecTablesScreen::class         => static fn( object $screen, Container $c ): object => $screen instanceof Admin\SpecTablesScreen ? $screen->withNames( $c->get( Port\ChartNames::class ) ) : $screen,
			// 1.5.0: the Catalogue check's last run, kept until the next (D-790, D-880).
			Admin\CheckScreen::class              => static fn( object $screen, Container $c ): object => $screen instanceof Admin\CheckScreen ? $screen->withRuns( $c->get( Port\CheckRuns::class ) ) : $screen,
		) + array_fill_keys( array( Abilities\CheckBuildAbility::class, Abilities\PriceBuildAbility::class ), static fn( object $ability, Container $c ): object => $ability instanceof Abilities\BuildAbility ? $ability->withLimit( $c->lazy( Service\RateLimit::class ) ) : $ability );
	}

	/**
	 * A preset's tile picture, from the pictures service, built when a tile asks (D-252).
	 *
	 * @param Container $c The container.
	 * @return Closure(int, array<string, int>): ?string
	 */
	private static function tiles( Container $c ): Closure {
		return static fn( int $kit, array $picks ): ?string => $c->get( Service\ComposedPictures::class )->tile( $kit, $picks );
	}
}
