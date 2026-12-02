<?php
/**
 * Service container.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder;

use CreativeBranding\SkateboardBuilder\Support\PluginException;
use Closure;
use ReflectionClass;
use ReflectionNamedType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the plugin's services once and hands them out. Hand-written, no magic: constructor arguments are resolved by
 * class name, scalars take their default, ports are bound to their adapters in `bindings()`, and the few services
 * that need more than that are built in `factories()`. The container is the only place the adapters are named, so the
 * presentation layers depend on ports alone (docs/STANDARDS.md: Layers; D-020).
 */
final class Container {

	/**
	 * Port to adapter.
	 *
	 * @return array<class-string, class-string>
	 */
	private static function bindings(): array {
		return array(
			Port\Clock::class           => Adapter\SystemClock::class,
			Port\Logger::class          => Adapter\WooCommerceLogger::class,
			Port\Queue::class           => Adapter\ActionSchedulerQueue::class,
			Port\MigrationStore::class  => Repository\MigrationRepository::class,
			Port\SpecIndex::class       => Repository\SpecIndexRepository::class,
			Port\ShopSettings::class    => Adapter\OptionShopSettings::class,
			Port\PartCatalogue::class   => Adapter\WooPartCatalogue::class,
			Port\ReindexStore::class    => Adapter\OptionReindexStore::class,
			Port\CheckRuns::class       => Adapter\OptionCheckRuns::class,
			Port\SpecTables::class      => Adapter\PostSpecTables::class,
			Port\PartSpecs::class       => Adapter\WooPartSpecs::class,
			Port\ImportStore::class     => Adapter\OptionImportStore::class,
			Port\Uploads::class         => Adapter\RequestUploads::class,
			Port\Kits::class            => Adapter\WooKits::class,
			Port\PartCards::class       => Adapter\WooPartCards::class,
			Port\PartLooks::class       => Adapter\WooPartLooks::class,
			Port\Ranking::class         => Adapter\CreativeSearchRanking::class,
			Port\ComposedLayers::class  => Adapter\WpComposedLayers::class,
			Port\WheelFaces::class      => Adapter\WpWheelFaces::class,
			Port\TextFolding::class     => Adapter\WpTextFolding::class,
			Port\PartFacts::class       => Repository\PartFactsRepository::class,
			Port\Tally::class           => Adapter\CacheTally::class,
			Port\Money::class           => Adapter\ShopMoney::class,
			Port\ShippingZones::class   => Adapter\WooShippingZones::class,
			Port\DocumentSchemas::class => Adapter\KitSchemas::class,
			Port\Files::class           => Adapter\DiskFiles::class,
			Port\Reindex::class         => Service\IndexJobs::class,
			Port\Cart::class            => Adapter\WooCart::class,
			Port\Uuids::class           => Adapter\WpUuids::class,
			Port\BuilderPosts::class    => Adapter\WpBuilderPosts::class,
			Port\KitMeta::class         => Adapter\WooKitMeta::class,
			Port\LayerImages::class     => Adapter\WpLayerImages::class,
			Port\PartsKeptOut::class    => Adapter\WooPartsKeptOut::class,
			Port\PartLayers::class      => Adapter\WooPartLayers::class,
			Port\LayerRenditions::class => Adapter\WpLayerRenditions::class,
			Port\PictureFiles::class    => Adapter\WpPictureFiles::class,
			Port\ProductMeta::class     => Repository\ProductMetaRepository::class,
			Port\ChartNames::class      => Repository\ChartNamesRepository::class,
			Port\PartRanks::class       => Adapter\WooPartRanks::class,
			Port\SavedBuildStore::class => Repository\SavedBuildRepository::class,
		);
	}

	/**
	 * Services built by hand: those whose constructor takes a list.
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	private static function factories(): array {
		return array(
			Install\Migrations\MigrationRegistry::class   => static function ( Container $c ): object {
				$migrations = array();
				foreach ( Install\Migrations\MigrationRegistry::CLASSES as $class ) {
					$migrations[] = $c->get( $class );
				}
				return new Install\Migrations\MigrationRegistry( ...$migrations );
			},
			Install\Migrations\RenditionsMigration::class => static function ( Container $c ): object {
				return new Install\Migrations\RenditionsMigration(
					static function () use ( $c ): Port\Reindex {
						return $c->get( Port\Reindex::class );
					},
					$c->get( Port\Logger::class )
				);
			},
			Install\Migrations\UnsizedRenditionsMigration::class => static function ( Container $c ): object {
				return new Install\Migrations\UnsizedRenditionsMigration(
					static function () use ( $c ): Port\Reindex {
						return $c->get( Port\Reindex::class );
					},
					$c->get( Port\Logger::class )
				);
			},
			// The index's services are built when a migration finishes, not on every request.
			Hooks\InstallHooks::class                     => static function ( Container $c ): object {
				return new Hooks\InstallHooks(
					$c->get( Install\Migrations\MigrationRunner::class ),
					$c->get( Install\Migrations\InlineRule::class ),
					static function () use ( $c ): Port\Reindex {
						return $c->get( Port\Reindex::class );
					}
				);
			},
			// The settings tab extends a class WooCommerce loads on its settings screen alone, so it is built when asked for.
			Admin\SettingsHooks::class                    => static function ( Container $c ): object {
				return new Admin\SettingsHooks(
					static function () use ( $c ): object {
						return $c->get( Admin\SettingsPage::class );
					}
				);
			},
			// The Builder page's screen is built when the page is asked for.
			Admin\BuilderHooks::class                     => static function ( Container $c ): object {
				return new Admin\BuilderHooks(
					static function () use ( $c ): Admin\SpecTablesScreen {
						return $c->get( Admin\SpecTablesScreen::class );
					},
					static function () use ( $c ): Admin\ImportScreen {
						return $c->get( Admin\ImportScreen::class );
					},
					static function () use ( $c ): Admin\CheckScreen {
						return $c->get( Admin\CheckScreen::class );
					}
				);
			},
			// Nothing is built until a test runs or the Info tab is drawn.
			Health\SiteHealth::class                      => static function ( Container $c ): object {
				return new Health\SiteHealth(
					static function () use ( $c ): Service\Health {
						return $c->get( Service\Health::class );
					},
					static function () use ( $c ): Port\ShopSettings {
						return $c->get( Port\ShopSettings::class );
					},
					static function () use ( $c ): Port\MigrationStore {
						return $c->get( Port\MigrationStore::class );
					},
					static function () use ( $c ): Service\CatalogueCheck {
						return $c->get( Service\CatalogueCheck::class );
					},
					static function () use ( $c ): Service\ComposedPictures {
						return $c->get( Service\ComposedPictures::class );
					},
					static function () use ( $c ): Service\PartRenditions {
						return $c->get( Service\PartRenditions::class );
					}
				);
			},
			// The check is built when the ability is run.
			Abilities\CatalogueCheckAbility::class        => static function ( Container $c ): object {
				return new Abilities\CatalogueCheckAbility(
					static function () use ( $c ): Service\CatalogueCheck {
						return $c->get( Service\CatalogueCheck::class );
					}
				);
			},
			// A build's services are built when an ability is run.
			Abilities\CheckBuildAbility::class            => static function ( Container $c ): object {
				return new Abilities\CheckBuildAbility(
					static function () use ( $c ): Port\Kits {
						return $c->get( Port\Kits::class );
					},
					static function () use ( $c ): Service\BuildState {
						return $c->get( Service\BuildState::class );
					},
					static function () use ( $c ): Front\StateAnswer {
						return $c->get( Front\StateAnswer::class );
					},
					static function () use ( $c ): Port\Cart {
						return $c->get( Port\Cart::class );
					}
				);
			},
			Abilities\PriceBuildAbility::class            => static function ( Container $c ): object {
				return new Abilities\PriceBuildAbility(
					static function () use ( $c ): Port\Kits {
						return $c->get( Port\Kits::class );
					},
					static function () use ( $c ): Service\BuildState {
						return $c->get( Service\BuildState::class );
					},
					static function () use ( $c ): Front\StateAnswer {
						return $c->get( Front\StateAnswer::class );
					},
					static function () use ( $c ): Port\Cart {
						return $c->get( Port\Cart::class );
					}
				);
			},
			// The kit's class is an adapter's, which a Hookable may not name.
			Hooks\KitHooks::class                         => static function ( Container $c ): object {
				return new Hooks\KitHooks(
					Adapter\KitProduct::class,
					new Service\KitVisibility(
						Support\Options::PRODUCT_TYPE_KIT,
						static function () use ( $c ): array {
							return $c->get( Port\Kits::class )->ids();
						}
					)
				);
			},
			// The jobs and the import are built when a part is saved or a job runs, not on every request.
			Hooks\IndexHooks::class                       => static function ( Container $c ): object {
				return new Hooks\IndexHooks(
					static function () use ( $c ): Service\IndexJobs {
						return $c->get( Service\IndexJobs::class );
					},
					$c->get( Service\SavedSources::class )
				);
			},
			// The cart's service is built when a kit is on its way to the cart or in it.
			Cart\CartHooks::class                         => static function ( Container $c ): object {
				return new Cart\CartHooks(
					static function () use ( $c ): Service\BuildCart {
						return $c->get( Service\BuildCart::class );
					},
					$c->get( Cart\Refusals::class )
				);
			},
			Cart\LineHooks::class                         => static function ( Container $c ): object {
				return new Cart\LineHooks(
					static function () use ( $c ): Service\BuildLines {
						return $c->get( Service\BuildLines::class );
					},
					$c->get( Cart\Refusals::class )
				);
			},
			Cart\ThumbnailHooks::class                    => static function ( Container $c ): object {
				return new Cart\ThumbnailHooks(
					static function () use ( $c ): Service\ComposedPictures {
						return $c->get( Service\ComposedPictures::class );
					}
				);
			},
			Cart\AgainHooks::class                        => static function ( Container $c ): object {
				return new Cart\AgainHooks(
					static function () use ( $c ): Service\BuildCart {
						return $c->get( Service\BuildCart::class );
					}
				);
			},
			Cart\PriceHooks::class                        => static function ( Container $c ): object {
				return new Cart\PriceHooks(
					static function () use ( $c ): Service\BuildCart {
						return $c->get( Service\BuildCart::class );
					}
				);
			},
			Order\OrderHooks::class                       => static function ( Container $c ): object {
				return new Order\OrderHooks(
					static function () use ( $c ): Service\OrderBuilds {
						return $c->get( Service\OrderBuilds::class );
					},
					static function () use ( $c ): Port\Kits {
						return $c->get( Port\Kits::class );
					}
				);
			},
			Order\WorkshopHooks::class                    => static function ( Container $c ): object {
				return new Order\WorkshopHooks(
					static function () use ( $c ): Order\BuildBox {
						return $c->get( Order\BuildBox::class );
					},
					static function () use ( $c ): Order\TicketPage {
						return $c->get( Order\TicketPage::class );
					},
					static function () use ( $c ): Order\OrdersList {
						return $c->get( Order\OrdersList::class );
					}
				);
			},
			Front\Delivery::class                         => static function ( Container $c ): object {
				return new Front\Delivery(
					$c->get( Port\Kits::class ),
					$c->get( Port\ShippingZones::class ),
					new Front\ShippingWords( $c->get( Port\Money::class ) ),
					static function () use ( $c ): Port\Cart {
						return $c->get( Port\Cart::class );
					}
				);
			},
			Cart\ShowHooks::class                         => static function ( Container $c ): object {
				return new Cart\ShowHooks(
					static function () use ( $c ): Port\Kits {
						return $c->get( Port\Kits::class );
					}
				);
			},
			Cart\Refusals::class                          => static function ( Container $c ): object {
				return new Cart\Refusals(
					static function () use ( $c ): Port\Kits {
						return $c->get( Port\Kits::class );
					}
				);
			},
			Service\SavedSources::class                   => static function (): object {
				return new Service\SavedSources( array( Support\Options::META_SPECS, Support\Options::META_SPEC_TABLE, Support\Options::META_LAYER ) );
			},
			// The builder's services are built when a page shows a builder, not on every request.
			Front\PageHooks::class                        => static function ( Container $c ): object {
				return new Front\PageHooks(
					static function () use ( $c ): Front\BuilderPage {
						return $c->get( Front\BuilderPage::class );
					},
					$c->get( Front\BuilderPlace::class )
				);
			},
			// Saved builds' services are built when a privacy tool, a deletion or an email asks.
			Privacy\PrivacyHooks::class                   => static function ( Container $c ): object {
				return new Privacy\PrivacyHooks(
					static function () use ( $c ): Service\SavedBuilds {
						return $c->get( Service\SavedBuilds::class );
					}
				);
			},
			// Where a kit's builder is (1.2.0): the kits are read when an address is asked for.
			Front\BuilderAddress::class                   => static function ( Container $c ): object {
				return new Front\BuilderAddress(
					static function () use ( $c ): Port\Kits {
						return $c->get( Port\Kits::class );
					},
					$c->get( Front\BuilderPlace::class )
				);
			},
			Front\StartButton::class                      => static function ( Container $c ): object {
				return new Front\StartButton(
					static function () use ( $c ): Port\Kits {
						return $c->get( Port\Kits::class );
					}
				);
			},
			Order\EmailHooks::class                       => static function ( Container $c ): object {
				return new Order\EmailHooks(
					static function () use ( $c ): Service\ComposedPictures {
						return $c->get( Service\ComposedPictures::class );
					},
					static function () use ( $c ): Order\WorkshopView {
						return $c->get( Order\WorkshopView::class );
					}
				);
			},
			// The saved builds' services are built when a form is sent or My builds is shown.
			Front\SavedBuildHooks::class                  => static function ( Container $c ): object {
				return new Front\SavedBuildHooks(
					static function () use ( $c ): Service\SavedBuilds {
						return $c->get( Service\SavedBuilds::class );
					},
					static function () use ( $c ): Front\MyBuildsView {
						return $c->get( Front\MyBuildsView::class );
					},
					$c->get( Port\Clock::class )
				);
			},
			// The card's services are built on a page with a build in its address, when its head is printed.
			Front\ShareHooks::class                       => static function ( Container $c ): object {
				return new Front\ShareHooks(
					$c->get( Front\BuilderPlace::class ),
					static function () use ( $c ): Front\BuilderPage {
						return $c->get( Front\BuilderPage::class );
					},
					static function () use ( $c ): Front\ShareCard {
						return $c->get( Front\ShareCard::class );
					}
				);
			},
			// The state route's services are built when the route is asked, not whenever the REST API starts.
			Rest\StateRoute::class                        => static function ( Container $c ): object {
				return new Rest\StateRoute(
					$c->get( Port\Kits::class ),
					static function () use ( $c ): Service\BuildState {
						return $c->get( Service\BuildState::class );
					},
					static function () use ( $c ): Front\StateAnswer {
						return $c->get( Front\StateAnswer::class );
					},
					static function () use ( $c ): Service\RateLimit {
						return $c->get( Service\RateLimit::class );
					},
					static function () use ( $c ): Port\Cart {
						return $c->get( Port\Cart::class );
					},
					static function () use ( $c ): Front\Builder {
						return $c->get( Front\Builder::class );
					},
					$c->get( Front\BuilderPlace::class ),
					static function () use ( $c ): Service\ComposedPictures {
						return $c->get( Service\ComposedPictures::class );
					},
					$c->get( Port\Clock::class )
				);
			},
			// The cards are built when something a card shows moves.
			Hooks\CardHooks::class                        => static function ( Container $c ): object {
				return new Hooks\CardHooks(
					static function () use ( $c ): Port\PartCards {
						return $c->get( Port\PartCards::class );
					},
					static function () use ( $c ): Port\Kits {
						return $c->get( Port\Kits::class );
					},
					static function () use ( $c ): Port\CheckRuns {
						return $c->get( Port\CheckRuns::class );
					}
				);
			},
			Hooks\SpecTableHooks::class                   => static function ( Container $c ): object {
				return new Hooks\SpecTableHooks(
					static function () use ( $c ): Service\IndexJobs {
						return $c->get( Service\IndexJobs::class );
					}
				);
			},
			// The pictures' service is built when a kit is added to the cart or the job runs.
			Hooks\PictureHooks::class                     => static function ( Container $c ): object {
				return new Hooks\PictureHooks(
					static function () use ( $c ): Service\ComposedPictures {
						return $c->get( Service\ComposedPictures::class );
					}
				);
			},
			Hooks\ImportHooks::class                      => static function ( Container $c ): object {
				return new Hooks\ImportHooks(
					static function () use ( $c ): Service\SpecImport {
						return $c->get( Service\SpecImport::class );
					}
				);
			},
			// The panel reads the sources, so it is built when one of its hooks fires.
			Admin\PartSpecsHooks::class                   => static function ( Container $c ): object {
				return new Admin\PartSpecsHooks(
					static function () use ( $c ): Admin\PartSpecsPanel {
						return $c->get( Admin\PartSpecsPanel::class );
					}
				);
			},
			// The tab reads the kit and its parts, so it is built when one of its hooks fires.
			Admin\BuildTabHooks::class                    => static function ( Container $c ): object {
				return new Admin\BuildTabHooks(
					static function () use ( $c ): Admin\BuildTab {
						return $c->get( Admin\BuildTab::class );
					}
				);
			},
			// The sources, each asked once per batch.
			Service\SpecIndexer::class                    => static fn( Container $c ): object => new Service\SpecIndexer(
				$c->get( Port\SpecIndex::class ),
				$c->get( Port\ShopSettings::class ),
				$c->get( Port\Clock::class ),
				$c->get( Adapter\TableSpecSource::class ),
				$c->get( Adapter\FieldSpecSource::class ),
				$c->get( Adapter\AttributeSpecSource::class )
			),
		);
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

	/**
	 * What this release gives a service that an earlier release's container also builds, by the service's class.
	 *
	 * WordPress replaces a plugin's files in the middle of a request, and the request goes on: the earlier release's
	 * callbacks still run and ask its container for a service, which is then this release's class, built from the
	 * constructor that container knew. So a class an earlier release built keeps that constructor, and what a later
	 * release adds to it, here the picture's ports of 0.7.0, comes through a `with` method that only this container
	 * calls (D-208). `tools/upgrade/graph.php` asks the previous release's container for each of its services.
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function additions(): array {
		return array(
			Service\IndexJobs::class        => static fn( object $jobs, Container $c ): object => $jobs instanceof Service\IndexJobs ? $jobs->withRenditions( $c->get( Service\PartRenditions::class ) ) : $jobs,
			Service\CatalogueCheck::class   => static fn( object $check, Container $c ): object => $check instanceof Service\CatalogueCheck ? $check->withLayers( $c->get( Port\LayerImages::class ) )->withLooks( $c->get( Port\PartLooks::class ) )->withKeptOut( $c->get( Port\PartsKeptOut::class ) ) : $check,
			Front\StateAnswer::class        => static fn( object $answer, Container $c ): object => $answer instanceof Front\StateAnswer ? $answer->withArtwork( $c->get( Service\LayerArtwork::class ) )->withShelf( $c->get( Service\StepShelf::class ) )->withPictures( self::tiles( $c ) )->withPhases( $c->get( Service\Phases::class ) )->withSwaps( $c->get( Service\BuildSwaps::class ) ) : $answer,
			Admin\PartSpecsPanel::class     => static fn( object $panel, Container $c ): object => $panel instanceof Admin\PartSpecsPanel ? $panel->withImages( $c->get( Port\LayerImages::class ) ) : $panel,
			Front\BuilderPage::class        => static fn( object $page, Container $c ): object => $page instanceof Front\BuilderPage ? $page->withSaved( $c->get( Service\SavedBuilds::class ) ) : $page,
			// 1.5.0: the wheels' faces, from their photos (M15).
			Front\SceneView::class          => static fn( object $view, Container $c ): object => $view instanceof Front\SceneView ? $view->withFaces( $c->get( Port\WheelFaces::class ) ) : $view,
			Front\Builder::class            => static fn( object $builder, Container $c ): object => $builder instanceof Front\Builder ? $builder->withSaved( $c->get( Front\RememberedWidth::class ), $c->get( Service\SavedBuilds::class ) )->withShelf( $c->get( Service\StepShelf::class ) )->withGuide( $c->get( Front\GuidedStart::class ) )->withScene( $c->get( Front\SceneView::class ) ) : $builder,
			Service\SpecImport::class       => static fn( object $import, Container $c ): object => $import instanceof Service\SpecImport ? $import->withLayers( $c->get( Service\LayerCheck::class ), $c->get( Port\PartLayers::class ) ) : $import,
			Service\SpecExport::class       => static fn( object $export, Container $c ): object => $export instanceof Service\SpecExport ? $export->withLayers( $c->get( Port\PartLayers::class ) ) : $export,
			Adapter\WooKits::class          => static fn( object $kits, Container $c ): object => $kits instanceof Adapter\WooKits ? $kits->withMeta( $c->get( Port\ProductMeta::class ) ) : $kits,
			Service\ComposedPictures::class => static fn( object $pictures, Container $c ): object => $pictures instanceof Service\ComposedPictures ? $pictures->withLayers( $c->get( Port\ComposedLayers::class ) ) : $pictures,
			// 1.2.0: the Builder page each kit's Build tab chose (#113, D-348).
			Front\PageHooks::class          => static fn( object $hooks, Container $c ): object => $hooks instanceof Front\PageHooks ? $hooks->withAddress( $c->get( Front\BuilderAddress::class ) ) : $hooks,
			Front\StartButton::class        => static fn( object $button, Container $c ): object => $button instanceof Front\StartButton ? $button->withAddress( $c->get( Front\BuilderAddress::class ) ) : $button,
			Front\MyBuildsView::class       => static fn( object $view, Container $c ): object => $view instanceof Front\MyBuildsView ? $view->withAddress( $c->get( Front\BuilderAddress::class ) )->withMeta( $c->get( Port\ProductMeta::class ) ) : $view,
			Cart\ShowHooks::class           => static fn( object $hooks, Container $c ): object => $hooks instanceof Cart\ShowHooks ? $hooks->withAddress( $c->get( Front\BuilderAddress::class ) ) : $hooks,
			Rest\StateRoute::class          => static fn( object $route, Container $c ): object => $route instanceof Rest\StateRoute ? $route->withAddress( $c->get( Front\BuilderAddress::class ) )->withPhases( $c->get( Service\Phases::class ) ) : $route,
			Admin\BuildTab::class           => static fn( object $tab, Container $c ): object => $tab instanceof Admin\BuildTab ? $tab->withPlace( $c->get( Front\BuilderPlace::class ) ) : $tab,
			// 1.3.0: My builds' compare (#136, D-411).
			Front\SavedBuildHooks::class    => static fn( object $hooks, Container $c ): object => $hooks instanceof Front\SavedBuildHooks ? $hooks->withCompare( self::lazy( $c, Front\CompareView::class ) ) : $hooks,
			// 1.5.0: how many parts name each chart, said before one is deleted (D-654, D-710).
			Admin\SpecTablesScreen::class   => static fn( object $screen, Container $c ): object => $screen instanceof Admin\SpecTablesScreen ? $screen->withNames( $c->get( Port\ChartNames::class ) ) : $screen,
			// 1.5.0: the Catalogue check's last run, kept until the next (D-790, D-880).
			Admin\CheckScreen::class        => static fn( object $screen, Container $c ): object => $screen instanceof Admin\CheckScreen ? $screen->withRuns( $c->get( Port\CheckRuns::class ) ) : $screen,
		) + array_fill_keys( array( Abilities\CheckBuildAbility::class, Abilities\PriceBuildAbility::class ), static fn( object $ability, Container $c ): object => $ability instanceof Abilities\BuildAbility ? $ability->withLimit( self::lazy( $c, Service\RateLimit::class ) ) : $ability );
	}

	/**
	 * A service built when it is asked: My builds' compare (#136), the build abilities' rate limit (D-1101).
	 *
	 * @template T of object
	 * @param Container       $c  The container.
	 * @param class-string<T> $id The service.
	 * @return Closure(): T
	 */
	private static function lazy( Container $c, string $id ): Closure {
		return static fn(): object => $c->get( $id );
	}

	/**
	 * Hookable classes in registration order, each with the scopes its hooks can fire in (D-067).
	 *
	 * @return array<class-string<Hookable>, list<Scope>>
	 */
	private static function hookableClasses(): array {
		return array(
			// `init`, `admin_init`, the migration job and a network's deleted site: any request.
			Hooks\InstallHooks::class              => array( Scope::Everywhere ),
			// A product is saved, and a job runs, on any kind of request.
			Hooks\IndexHooks::class                => array( Scope::Everywhere ),
			// A product is saved, sold or restocked on any kind of request.
			Hooks\CardHooks::class                 => array( Scope::Everywhere ),
			// A post type is registered on every request, and a table is saved from any.
			Hooks\SpecTableHooks::class            => array( Scope::Everywhere ),
			// The import's job runs wherever the queue does.
			Hooks\ImportHooks::class               => array( Scope::Everywhere ),
			// A kit is added to the cart, and the picture's job runs, on any kind of request.
			Hooks\PictureHooks::class              => array( Scope::Everywhere ),
			// WooCommerce builds a product from its type's class wherever one is read.
			Hooks\KitHooks::class                  => array( Scope::Everywhere ),
			// A build is added from a page, the Store API or admin-ajax, and the cart is read on all three.
			Cart\CartHooks::class                  => array( Scope::Everywhere ),
			Cart\LineHooks::class                  => array( Scope::Everywhere ),
			Cart\PriceHooks::class                 => array( Scope::Everywhere ),
			Cart\ShowHooks::class                  => array( Scope::Everywhere ),
			Cart\ShipHooks::class                  => array( Scope::Everywhere ),
			Cart\ExpressHooks::class               => array( Scope::Everywhere ),
			Cart\AgainHooks::class                 => array( Scope::Everywhere ),
			Cart\ThumbnailHooks::class             => array( Scope::Everywhere ),
			// Both checkouts make the order, and its items are named on pages, in emails and in wp-admin.
			Order\OrderHooks::class                => array( Scope::Everywhere ),
			// Emails are sent from any kind of request: a checkout, a REST call, the queue, wp-admin.
			Order\EmailHooks::class                => array( Scope::Everywhere ),
			// The privacy tools answer over admin-ajax; an account is deleted from wp-admin, WP-CLI or a REST call.
			Privacy\PrivacyHooks::class            => array( Scope::Everywhere ),
			Order\WorkshopHooks::class             => array( Scope::Admin ),
			// WooCommerce's settings screen.
			Admin\SettingsHooks::class             => array( Scope::Admin ),
			Admin\PartSpecsHooks::class            => array( Scope::Admin ),
			Admin\BuildTabHooks::class             => array( Scope::Admin ),
			Admin\BuilderHooks::class              => array( Scope::Admin ),
			Hooks\CliHooks::class                  => array( Scope::Cli ),
			// Site Health's page and Info tab are wp-admin's; its weekly check runs in cron, and WP-CLI can ask too. The
			// page asks for the Catalogue check's test over REST.
			Health\SiteHealth::class               => array( Scope::Admin, Scope::Cron, Scope::Cli, Scope::Rest ),
			// The state route, which the builder's script asks.
			Rest\StateRoute::class                 => array( Scope::Rest ),
			// The block is registered on every request, the editor's and the REST renderer's among them.
			Front\PageHooks::class                 => array( Scope::Everywhere ),
			// A deck's own product page.
			Front\StartButton::class               => array( Scope::Storefront ),
			// Robots and the canonical are printed in the head of a page the site shows a visitor.
			Front\SeoHooks::class                  => array( Scope::Storefront ),
			Front\ShareHooks::class                => array( Scope::Storefront ),
			// My builds' endpoint is a rewrite rule, made on `init` in any request; its forms are answered on a page.
			Front\SavedBuildHooks::class           => array( Scope::Everywhere ),
			// WordPress builds its abilities when something first asks for one, on any kind of request.
			Abilities\CatalogueCheckAbility::class => array( Scope::Everywhere ),
			Abilities\CheckBuildAbility::class     => array( Scope::Everywhere ),
			Abilities\PriceBuildAbility::class     => array( Scope::Everywhere ),
		);
	}

	/**
	 * Built instances by class name.
	 *
	 * @var array<string, object>
	 */
	private array $instances = array();

	/**
	 * The Hookable classes this container builds, in registration order, each with its scopes.
	 *
	 * @var array<class-string<Hookable>, list<Scope>>
	 */
	private array $hookableClasses;

	/**
	 * The Hookable classes already handed out, each under its own name.
	 *
	 * @var array<class-string<Hookable>, class-string<Hookable>>
	 */
	private array $handedOut = array();

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 *
	 * @param array<class-string<Hookable>, list<Scope>>|null $hookableClasses The Hookable classes and their scopes, for tests; the plugin's own when null.
	 */
	public function __construct( ?array $hookableClasses = null ) {
		$this->hookableClasses = $hookableClasses ?? self::hookableClasses();
	}

	/**
	 * Get (building on first use) a service.
	 *
	 * @since 0.1.0
	 *
	 * @template T of object
	 * @param class-string<T> $id Service class or interface.
	 * @return T
	 */
	public function get( string $id ) {
		/** @var T $instance */
		$instance = $this->resolve( $id );
		return $instance;
	}

	/**
	 * Get (building on first use) a service, untyped.
	 *
	 * @since 0.1.0
	 *
	 * @param string $id Service class or interface.
	 */
	public function resolve( string $id ): object {
		if ( ! isset( $this->instances[ $id ] ) ) {
			$this->instances[ $id ] = $this->build( $id );
		}
		return $this->instances[ $id ];
	}

	/**
	 * Replace a service, for tests. Not part of the public API: another plugin changes behaviour through the hooks in
	 * docs/HOOKS.md.
	 *
	 * @since 0.1.0
	 *
	 * @param string $id       Service class or interface.
	 * @param object $instance Replacement.
	 */
	public function set( string $id, object $instance ): void {
		$this->instances[ $id ] = $instance;
	}

	/**
	 * Whether a service has been built or set.
	 *
	 * @since 0.1.0
	 *
	 * @param string $id Service class or interface.
	 */
	public function has( string $id ): bool {
		return isset( $this->instances[ $id ] );
	}

	/**
	 * The classes that attach hooks in any of the scopes given, built and ready, in registration order. Each is handed
	 * out once, so a Hookable with two scopes is not registered twice when a request turns out to be in both. One
	 * with no scope the request is in is never built.
	 *
	 * @since 0.3.0
	 *
	 * @param Scope ...$scopes The scopes the request is in.
	 * @return list<Hookable>
	 */
	public function hookablesFor( Scope ...$scopes ): array {
		$out = array();
		foreach ( $this->hookableClasses as $id => $fires ) {
			if ( isset( $this->handedOut[ $id ] ) || array() === array_intersect( array_column( $fires, 'name' ), array_column( $scopes, 'name' ) ) ) {
				continue;
			}
			$this->handedOut[ $id ] = $id;
			$out[]                  = $this->get( $id );
		}
		return $out;
	}

	/**
	 * Build one service with its constructor dependencies resolved from this container.
	 *
	 * @param string $id Service class or interface.
	 * @throws PluginException When the class or a constructor argument can't be resolved.
	 */
	private function build( string $id ): object {
		$service = $this->make( $id );
		$add     = self::additions()[ $service::class ] ?? null;
		return null === $add ? $service : $add( $service, $this );
	}

	/**
	 * A service as its factory or its constructor makes it.
	 *
	 * @param string $id The service's class or interface.
	 * @throws PluginException When it cannot be built.
	 */
	private function make( string $id ): object {
		$factory = self::factories()[ $id ] ?? null;
		if ( null !== $factory ) {
			return $factory( $this );
		}
		$class = self::bindings()[ $id ] ?? $id;
		if ( ! class_exists( $class ) && ! interface_exists( $class ) ) {
			throw new PluginException( esc_html( sprintf( 'Unknown service %s.', $id ) ) );
		}
		$reflection = new ReflectionClass( $class );
		if ( ! $reflection->isInstantiable() ) {
			throw new PluginException( esc_html( sprintf( 'Service %s is not instantiable and has no binding.', $id ) ) );
		}
		$constructor = $reflection->getConstructor();
		if ( null === $constructor ) {
			return new $class();
		}
		$args = array();
		foreach ( $constructor->getParameters() as $parameter ) {
			$type = $parameter->getType();
			if ( $type instanceof ReflectionNamedType && ! $type->isBuiltin() ) {
				/** @var class-string $dependency */
				$dependency = $type->getName();
				$args[]     = $this->resolve( $dependency );
				continue;
			}
			if ( $parameter->isDefaultValueAvailable() ) {
				$args[] = $parameter->getDefaultValue();
				continue;
			}
			throw new PluginException( esc_html( sprintf( 'Cannot resolve parameter $%s of %s.', $parameter->getName(), $class ) ) );
		}
		return $reflection->newInstanceArgs( $args );
	}
}
