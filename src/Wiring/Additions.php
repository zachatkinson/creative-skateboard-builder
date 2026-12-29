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
use CreativeBranding\SkateboardBuilder\Health;
use CreativeBranding\SkateboardBuilder\Hooks;
use CreativeBranding\SkateboardBuilder\Install\Migrations\ToApproveMigration;
use CreativeBranding\SkateboardBuilder\Order;
use CreativeBranding\SkateboardBuilder\Port;
use CreativeBranding\SkateboardBuilder\Privacy;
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
		return array_merge(
			self::catalogue(),
			self::front(),
			self::cart(),
			self::admin(),
			self::saved(),
			self::health(),
			self::graphics(),
			self::adds( Abilities\BuildAbility::class, static fn( Abilities\BuildAbility $ability, Container $c ): object => $ability->withLimit( $c->lazy( Service\UserRateLimit::class ) )->withLogger( $c->lazy( Port\Logger::class ) ), Abilities\CheckBuildAbility::class, Abilities\PriceBuildAbility::class ),
		);
	}

	/**
	 * What later releases add to the services that index, check, import and export the parts and kits.
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function catalogue(): array {
		return array_merge(
			self::adds( Service\IndexJobs::class, static fn( Service\IndexJobs $jobs, Container $c ): object => $jobs->withRenditions( $c->get( Service\PartRenditions::class ) )->withCache( $c->get( Port\KitCache::class ) )->withPhotos( $c->get( Service\PartPhotos::class ) ) ),
			self::adds( Service\CatalogueCheck::class, static fn( Service\CatalogueCheck $check, Container $c ): object => $check->withLayers( $c->get( Port\LayerImages::class ) )->withLooks( $c->get( Port\PartLooks::class ) )->withKeptOut( $c->get( Port\PartsKeptOut::class ) )->withPacks( $c->get( Port\WheelPacks::class ), $c->get( Port\WheelPackFaces::class ) )->withWheelFaces( $c->get( Port\WheelFaces::class ) ) ),
			self::adds( Service\SpecImport::class, static fn( Service\SpecImport $import, Container $c ): object => $import->withLayers( $c->get( Service\LayerCheck::class ), $c->get( Port\PartLayers::class ), $c->get( Port\NamedLayers::class ) )->withPacks( $c->get( Port\WheelPacks::class ) ) ),
			self::adds( Service\SpecExport::class, static fn( Service\SpecExport $export, Container $c ): object => $export->withLayers( $c->get( Port\PartLayers::class ) )->withPacks( $c->get( Port\WheelPacks::class ) ) ),
			self::adds( Adapter\WooKits::class, static fn( Adapter\WooKits $kits, Container $c ): object => $kits->withMeta( $c->get( Port\ProductMeta::class ) )->withPrices( $c->get( Port\PriceContext::class ) )->withQueue( $c->get( Port\Queue::class ) ) ),
			// 1.7.0: what a price depends on, as a port (S4-7, D-1119).
			// 1.11.0: the missed cards' meta in one query (ALL-L4-4, D-3500).
			self::adds( Adapter\WooPartCards::class, static fn( Adapter\WooPartCards $cards, Container $c ): object => $cards->withPrices( $c->get( Port\PriceContext::class ) )->withMeta( $c->get( Port\ProductMeta::class ) ) ),
			// 1.12.0: the deck step's boards read their decks' layer images from the cards just kept (D-3785).
			self::adds( Adapter\WpLayerImages::class, static fn( Adapter\WpLayerImages $images, Container $c ): object => $images->withKept( $c->get( Adapter\KeptLayers::class ) ) ),
			self::adds( Adapter\WooPartLooks::class, static fn( Adapter\WooPartLooks $looks, Container $c ): object => $looks->withPrices( $c->get( Port\PriceContext::class ) ) ),
			self::adds( Service\ComposedPictures::class, static fn( Service\ComposedPictures $pictures, Container $c ): object => $pictures->withLayers( $c->get( Port\ComposedLayers::class ), $c->get( Port\PictureFailure::class ) ) ),
			// 1.7.0: the parts table's look and card columns left alone while their migration waits (S13-12, D-1126).
			self::adds( Repository\PartFactsRepository::class, static fn( Repository\PartFactsRepository $repository, Container $c ): object => $repository->withSchema( $c->get( Port\MigrationStore::class ) ) ),
		);
	}

	/**
	 * What later releases add to the services that draw the builder and answer its store.
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function front(): array {
		return array_merge(
			self::adds( Front\StateAnswer::class, static fn( Front\StateAnswer $answer, Container $c ): object => $answer->withArtwork( $c->get( Service\LayerArtwork::class ) )->withShelf( $c->get( Service\StepShelf::class ) )->withPictures( self::tiles( $c ) )->withPhases( $c->get( Service\Phases::class ) )->withSwaps( $c->get( Service\BuildSwaps::class ) )->withLead( $c->lazy( Service\GraphicLead::class ) ) ),
			self::adds( Front\BuilderPage::class, static fn( Front\BuilderPage $page, Container $c ): object => $page->withSaved( $c->get( Service\SavedBuilds::class ) )->withDecks( $c->get( Port\GraphicDecks::class ) ) ),
			// 1.5.0: the wheels' faces, from their photos (M15).
			self::adds( Front\SceneView::class, static fn( Front\SceneView $view, Container $c ): object => $view->withFaces( $c->get( Port\WheelFaces::class ) )->withColours( $c->get( Port\PartColours::class ) )->withPacks( $c->get( Port\WheelPackFaces::class ) )->withBushings( $c->get( Port\BushingColours::class ) ) ),
			self::adds( Front\Builder::class, static fn( Front\Builder $builder, Container $c ): object => $builder->withSaved( $c->get( Front\RememberedWidth::class ), $c->get( Service\SavedBuilds::class ) )->withShelf( $c->get( Service\StepShelf::class ) )->withGuide( $c->get( Front\GuidedStart::class ) )->withScene( $c->get( Front\SceneView::class ) )->withGraphic( $c->get( Front\BuilderView\GraphicView::class ) )->withProof( $c->get( Front\BuilderView\ProofView::class ) )->withCarts( $c->get( Port\CartArts::class ) )->withAlone( Cart\AloneInCart::of( ... ) ) ),
			// 1.2.0: the Builder page each kit's Build tab chose (#113, D-348).
			self::adds( Front\PageHooks::class, static fn( Front\PageHooks $hooks, Container $c ): object => $hooks->withAddress( $c->get( Front\BuilderAddress::class ) ) ),
			self::adds( Front\StartButton::class, static fn( Front\StartButton $button, Container $c ): object => $button->withAddress( $c->get( Front\BuilderAddress::class ) ) ),
			self::adds( Front\MyBuildsView::class, static fn( Front\MyBuildsView $view, Container $c ): object => $view->withAddress( $c->get( Front\BuilderAddress::class ) )->withMeta( $c->get( Port\ProductMeta::class ) )->withGraphics( $c->get( Service\OwnGraphics::class ) )->withKept( $c->get( Front\SavedGraphicLine::class ) ) ),
			self::adds( Rest\StateRoute::class, static fn( Rest\StateRoute $route, Container $c ): object => $route->withAddress( $c->get( Front\BuilderAddress::class ) )->withPhases( $c->get( Service\Phases::class ) )->withLogger( $c->lazy( Port\Logger::class ) ) ),
			// 1.3.0: My builds' compare (#136, D-411).
			self::adds( Front\SavedBuildHooks::class, static fn( Front\SavedBuildHooks $hooks, Container $c ): object => $hooks->withCompare( $c->lazy( Front\CompareView::class ) )->withSession( $c->lazy( Port\ShopperSession::class ) )->withKept( $c->lazy( Front\SavedGraphicLine::class ) ) ),
		);
	}

	/**
	 * What later releases add to the services of the cart and the order, and to the install step that marks the orders
	 * waiting for staff, as it writes through the orders' port (D-4070).
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function cart(): array {
		return array_merge(
			// 1.14.0: a kit's line says the engine's warnings (#410, D-4095).
			self::adds( Cart\ShowHooks::class, static fn( Cart\ShowHooks $hooks, Container $c ): object => $hooks->withAddress( $c->get( Front\BuilderAddress::class ) )->withBuilds( $c->lazy( Service\CartWarnings::class ) ) ),
			self::adds( Cart\GraphicCartHooks::class, static fn( Cart\GraphicCartHooks $hooks, Container $c ): object => $hooks->withLead( $c->lazy( Service\GraphicLead::class ) ) ),
			// 1.14.0: a refused line says when its graphic is deleted, and once it is gone, why (#409, D-4096).
			self::adds( Order\GraphicReviewView::class, static fn( Order\GraphicReviewView $view, Container $c ): object => $view->withRetention( $c->lazy( Port\GraphicTerms::class ) ) ),
			// 1.11.0: Mark as paid back on a refusal the shop pays back by hand (#330, #331, D-3252).
			self::adds( Order\GraphicReviewActions::class, static fn( Order\GraphicReviewActions $actions, Container $c ): object => $actions->withPayBack( $c->lazy( Service\GraphicPayBack::class ) ) ),
			// 1.11.0: a refusal puts the blank deck back in stock (#345, D-3251). 1.13.0: a deck refused on an order not
			// paid comes off its total (#386, D-3844).
			self::adds( Service\GraphicApproval::class, static fn( Service\GraphicApproval $approval, Container $c ): object => $approval->withStock( $c->get( Port\LineStock::class ) )->withTakeOff( $c->get( Port\LineTakeOff::class ) ) ),
			// 1.11.0: the deck's order line keeps the days its graphic adds (#344, D-3250), and a refund that settles a
			// refused deck owed by hand marks it paid back (#330, D-3252).
			// 1.14.0: an order placed with a graphic is marked as waiting for staff (#391, D-4070).
			self::adds( Order\GraphicOrderHooks::class, static fn( Order\GraphicOrderHooks $hooks, Container $c ): object => $hooks->withLead( $c->lazy( Service\GraphicLead::class ) )->withPayBack( $c->lazy( Service\GraphicPayBack::class ) )->withApprove( $c->lazy( Port\ApprovalMarks::class ) ) ),
			// 1.14.0: a decision writes the order's flag through the port, not a writer the reviews built (A-10, D-4070).
			self::adds( Adapter\WooGraphicReviews::class, static fn( Adapter\WooGraphicReviews $reviews, Container $c ): object => $reviews->withApprove( $c->lazy( Port\ApprovalMarks::class ) ) ),
			// 1.14.0: the step that marks the orders placed before it, built from MigrationRegistry::CLASSES (#391, D-4070).
			self::adds( ToApproveMigration::class, static fn( ToApproveMigration $step, Container $c ): object => $step->withApprove( $c->get( Port\ApprovalMarks::class ) ) ),
		);
	}

	/**
	 * What later releases add to the admin's screens and the settings they save.
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function admin(): array {
		return array_merge(
			self::adds( Admin\PartSpecsPanel::class, static fn( Admin\PartSpecsPanel $panel, Container $c ): object => $panel->withImages( $c->get( Port\LayerImages::class ) )->withPacks( $c->get( Port\WheelPacks::class ) ) ),
			self::adds( Admin\SettingsPage::class, static fn( Admin\SettingsPage $page, Container $c ): object => $page->withGraphics( $c->get( Port\GraphicTerms::class ) )->withSwitches( $c->get( Port\ShopDefaults::class ) )->withCount( $c->get( Service\GraphicCount::class ) )->withUsed( $c->get( Port\GraphicsUsed::class ) )->withPrinting( $c->get( Port\PrintTerms::class ) )->withStanding( $c->get( Port\ShopStanding::class ) ) ),
			// 1.10.0: beside Your own graphic, where no image editor of the site saves a type (#294, D-2731).
			self::adds( Admin\BuildTab::class, static fn( Admin\BuildTab $tab, Container $c ): object => $tab->withPlace( $c->get( Front\BuilderPlace::class ) )->withEditors( $c->get( Service\UnsavedTypes::class ) ) ),
			// 1.5.0: how many parts name each chart, said before one is deleted (D-654, D-710).
			self::adds( Admin\SpecTablesScreen::class, static fn( Admin\SpecTablesScreen $screen, Container $c ): object => $screen->withNames( $c->get( Port\ChartNames::class ) ) ),
			// 1.5.0: the Catalogue check's last run, kept until the next (D-790, D-880).
			self::adds( Admin\CheckScreen::class, static fn( Admin\CheckScreen $screen, Container $c ): object => $screen->withRuns( $c->get( Port\CheckRuns::class ) ) ),
			// 1.9.0: the settings for shoppers' graphics (Module A, D-2112); 1.10.0: their printing's (A3, D-2200) and the shop's
			// defaults for the kits' switches (D-2492).
			self::adds( Service\SettingsEditor::class, static fn( Service\SettingsEditor $editor, Container $c ): object => $editor->withGraphics( $c->get( Port\GraphicTerms::class ) )->withPrinting( $c->get( Port\PrintTerms::class ) )->withSwitches( $c->get( Port\ShopDefaults::class ) ) ),
		);
	}

	/**
	 * What 1.10.0 adds to Site Health's tests.
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function health(): array {
		return array_merge(
			// 1.10.0: the free space's test and Info tab line (D-2549), the graphics' tests (#294, D-2731) and the graphics'
			// name key's (D-2705), built when Site Health runs, none while the shop offers no graphic (D-2770).
			self::adds( Health\SiteHealth::class, static fn( Health\SiteHealth $health, Container $c ): object => $health->withSpace( $c->lazy( Health\SpaceHealth::class ) )->withGraphics( $c->lazy( Health\GraphicHealth::class ) )->withUsed( $c->lazy( Port\GraphicsUsed::class ) )->withNameKey( $c->lazy( Health\NameKeyHealth::class ), $c->lazy( Health\NameKeyAction::class ) ) ),
			// 1.10.0: no graphics' checks while the shop offers no graphic (D-2770).
			self::adds( Health\GraphicMemoryHealth::class, static fn( Health\GraphicMemoryHealth $health, Container $c ): object => $health->withUsed( $c->lazy( Port\GraphicsUsed::class ) ) ),
		);
	}

	/**
	 * What 1.10.0 adds to the services that keep, show and send a shopper's own graphic.
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function graphics(): array {
		return array_merge(
			// 1.10.0: the purge lists the graphics' folder once a page (D-2729).
			self::adds( Service\GraphicLeftovers::class, static fn( Service\GraphicLeftovers $leftovers, Container $c ): object => $leftovers->withWalk( $c->get( Port\OldGraphicFiles::class ) ) ),
			self::adds( Service\GraphicPurge::class, static fn( Service\GraphicPurge $purge, Container $c ): object => $purge->withFolder( $c->get( Port\GraphicFiles::class ) ) ),
			// 1.10.0: the disk's free space, checked before a graphic is written (D-2493, D-2547).
			self::adds( Service\GraphicUploads::class, static fn( Service\GraphicUploads $uploads, Container $c ): object => $uploads->withSpace( $c->get( Port\DiskSpace::class ) )->withSaved( $c->get( Port\SavedBuildStore::class ) )->withCarted( $c->get( Port\GraphicsCarted::class ) ) ),
			// 1.10.0: staff who may see an order see the graphics its lines hold (the release audit's SEC-4, D-2832).
			self::adds( Rest\GraphicRoute::class, static fn( Rest\GraphicRoute $route, Container $c ): object => $route->withOrders( $c->lazy( Service\OrderGraphics::class ) )->withReads( $c->lazy( Service\GraphicReadRate::class ) ) ),
			// 1.10.0: the export finds a guest's ordered graphics by the billing email (the release audit's SEC-6, D-2834).
			self::adds( Service\BilledGraphics::class, static fn( Service\BilledGraphics $billed, Container $c ): object => $billed->withLogger( $c->get( Port\Logger::class ) ) ),
			self::adds( Privacy\GraphicPrivacyHooks::class, static fn( Privacy\GraphicPrivacyHooks $hooks, Container $c ): object => $hooks->withBilled( $c->lazy( Service\BilledGraphics::class ) ) ),
			self::adds( Hooks\GraphicHooks::class, static fn( Hooks\GraphicHooks $hooks, Container $c ): object => $hooks->withSignIn( $c->lazy( Service\SignInGraphics::class ) ) ),
			// 1.14.0: a graphic the site would not move keeps the session's token, and is logged (ROT-S-7).
			self::adds( Service\SignInGraphics::class, static fn( Service\SignInGraphics $sign_in, Container $c ): object => $sign_in->withLeft( $c->get( Port\GraphicsLeft::class ), $c->get( Port\Logger::class ) ) ),
			// 1.10.0: a build with the shopper's own graphic shows the graphic, never the stock deck, on the order's page, in
			// its emails, in the Build box and on the assembly ticket (#288, D-2815, D-2816), and the order's deck line and its
			// emails' notes say the graphic, its returns notice and the days it adds (D-2817).
			self::adds( Order\CustomerOrderHooks::class, static fn( Order\CustomerOrderHooks $hooks, Container $c ): object => $hooks->withGraphics( $c->lazy( Port\GraphicReviews::class ), $c->lazy( Order\GraphicMail::class ), $c->lazy( Order\GraphicLineSaid::class ) ) ),
			self::adds( Order\WorkshopView::class, static fn( Order\WorkshopView $view, Container $c ): object => $view->withGraphics( $c->get( Port\GraphicReviews::class ) ) ),
		);
	}

	/**
	 * The saved builds' additions: a saved build keeps the graphic placed on its deck (1.9.0, D-2150), and the deck
	 * step's question reads the one build it asks for (1.10.0, the release audit's ALL-D-4, D-3026).
	 *
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function saved(): array {
		return array_merge(
			// 1.9.0: a saved build keeps the shopper's own graphic placed on its deck (Zach's answer to S6, D-2150).
			// From 1.10.0, the decks measured with the shop's bleed (D-2511), and a placement's deck read alone (D-3055).
			self::adds( Service\ArtPlacing::class, static fn( Service\ArtPlacing $placing, Container $c ): object => $placing->withPrinting( $c->get( Port\PrintTerms::class ) )->withRemoved( $c->get( Service\RemovedGraphics::class ) )->withOffered( $c->get( Service\OfferedDeck::class ) ) ),
			self::adds( Service\SavedBuilds::class, static fn( Service\SavedBuilds $saved, Container $c ): object => $saved->withArt( $c->get( Service\ArtPlacing::class ) ) ),
			self::adds( Front\RememberedWidth::class, static fn( Front\RememberedWidth $width, Container $c ): object => $width->withLast( $c->get( Port\LastSavedBuild::class ) ) ),
		);
	}

	/**
	 * What gives a service its additions, under its class or the classes named: a service of any other class, as an
	 * earlier release's container may hold under that name, is given back as it is.
	 *
	 * @template T of object
	 *
	 * @param class-string<T>               $service What the service is.
	 * @param Closure(T, Container): object $add     What gives it this release's additions.
	 * @param class-string                  ...$keys The classes it is kept under, when not its own.
	 * @return array<class-string, callable(object, Container): object>
	 */
	private static function adds( string $service, Closure $add, string ...$keys ): array {
		return array_fill_keys( array() === $keys ? array( $service ) : $keys, static fn( object $found, Container $c ): object => $found instanceof $service ? $add( $found, $c ) : $found );
	}

	/**
	 * A preset's tile picture, from the pictures service, built when a tile asks (D-252).
	 *
	 * @param Container $c The container.
	 * @return Closure(int, array<string, int>): ?string
	 */
	private static function tiles( Container $c ): Closure {
		return static fn( int $kit, array $picks ): ?string => $c->get( Service\ComposedPictures::class )->wanted( $kit, $picks, Service\ComposedPictures::CART );
	}
}
