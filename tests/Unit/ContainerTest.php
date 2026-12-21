<?php
/**
 * The container.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Adapter\SystemClock;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRegistry;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRunner;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Scope;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryMigrationStore;
use PHPUnit\Framework\TestCase;

/**
 * Resolution by class, the bindings, the factories and the failures.
 */
final class ContainerTest extends TestCase {

	public function test_a_port_resolves_to_its_adapter(): void {
		$container = new Container();
		$clock     = $container->get( Clock::class );
		self::assertInstanceOf( SystemClock::class, $clock );
		self::assertSame( $clock, $container->get( Clock::class ), 'built once' );
	}

	// D-127: a save that writes either of a part's two documents may have moved a source, and no other meta does.
	public function test_the_saves_the_index_follows_are_those_of_a_parts_two_documents(): void {
		$saved = ( new Container() )->get( \CreativeBranding\SkateboardBuilder\Service\SavedSources::class );
		foreach ( array( '_cbuild_specs' => true, '_cbuild_spec_table' => true, '_stock' => false ) as $key => $moves ) {
			$saved->saving( 7, array( 'stock_quantity' ) );
			$saved->meta( 7, $key );
			self::assertSame( $moves, $saved->moved( 7 ), $key );
		}
	}

	// D-208: the classes an earlier release's container built keep that release's constructors, and this container
	// gives each what 0.7.0 adds to it; a service asked for by its port gets it too.
	public function test_each_class_an_earlier_release_built_gets_what_this_release_adds(): void {
		$container = new Container();
		foreach (
			array(
				array( \CreativeBranding\SkateboardBuilder\Service\IndexJobs::class, 'renditions', \CreativeBranding\SkateboardBuilder\Service\PartRenditions::class ),
				array( \CreativeBranding\SkateboardBuilder\Port\Reindex::class, 'renditions', \CreativeBranding\SkateboardBuilder\Service\PartRenditions::class ),
				// 1.7.0's: what is kept of the kits' parts, a port of its own (D-1823).
				array( \CreativeBranding\SkateboardBuilder\Service\IndexJobs::class, 'cache', \CreativeBranding\SkateboardBuilder\Port\KitCache::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\CatalogueCheck::class, 'layers', \CreativeBranding\SkateboardBuilder\Port\LayerImages::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\CatalogueCheck::class, 'looks', \CreativeBranding\SkateboardBuilder\Port\PartLooks::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\StateAnswer::class, 'artwork', \CreativeBranding\SkateboardBuilder\Service\LayerArtwork::class ),
				array( \CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel::class, 'images', \CreativeBranding\SkateboardBuilder\Port\LayerImages::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\BuilderPage::class, 'saved', \CreativeBranding\SkateboardBuilder\Service\SavedBuilds::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\StateAnswer::class, 'pictures', \Closure::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\Builder::class, 'saved', \CreativeBranding\SkateboardBuilder\Service\SavedBuilds::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\Builder::class, 'remembered', \CreativeBranding\SkateboardBuilder\Front\RememberedWidth::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\SavedBuilds::class, 'money', \CreativeBranding\SkateboardBuilder\Port\Money::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\SpecImport::class, 'layers', \CreativeBranding\SkateboardBuilder\Port\PartLayers::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\SpecExport::class, 'layers', \CreativeBranding\SkateboardBuilder\Port\PartLayers::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\PageHooks::class, 'address', \CreativeBranding\SkateboardBuilder\Front\BuilderAddress::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\StartButton::class, 'address', \CreativeBranding\SkateboardBuilder\Front\BuilderAddress::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\MyBuildsView::class, 'address', \CreativeBranding\SkateboardBuilder\Front\BuilderAddress::class ),
				array( \CreativeBranding\SkateboardBuilder\Cart\ShowHooks::class, 'address', \CreativeBranding\SkateboardBuilder\Front\BuilderAddress::class ),
				array( \CreativeBranding\SkateboardBuilder\Rest\StateRoute::class, 'address', \CreativeBranding\SkateboardBuilder\Front\BuilderAddress::class ),
				array( \CreativeBranding\SkateboardBuilder\Admin\BuildTab::class, 'place', \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\CatalogueCheck::class, 'kept', \CreativeBranding\SkateboardBuilder\Port\PartsKeptOut::class ),
				array( \CreativeBranding\SkateboardBuilder\Port\Kits::class, 'meta', \CreativeBranding\SkateboardBuilder\Port\ProductMeta::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\MyBuildsView::class, 'meta', \CreativeBranding\SkateboardBuilder\Port\ProductMeta::class ),
				// 1.11.0's: a step's cards read their parts' meta in one query (the 1.11.0 audit's ALL-L4-4, D-3500).
				array( \CreativeBranding\SkateboardBuilder\Port\PartCards::class, 'meta', \CreativeBranding\SkateboardBuilder\Port\ProductMeta::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::class, 'layers', \CreativeBranding\SkateboardBuilder\Port\ComposedLayers::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\Builder::class, 'guided', \CreativeBranding\SkateboardBuilder\Front\GuidedStart::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\StateAnswer::class, 'swaps', \CreativeBranding\SkateboardBuilder\Service\BuildSwaps::class ),
				// 1.8.0's: the mixed wheel packs (D-1901 to D-1903).
				array( \CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel::class, 'packs', \CreativeBranding\SkateboardBuilder\Port\WheelPacks::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\SpecImport::class, 'packs', \CreativeBranding\SkateboardBuilder\Port\WheelPacks::class ),
				array( \CreativeBranding\SkateboardBuilder\Service\SpecExport::class, 'packs', \CreativeBranding\SkateboardBuilder\Service\PackColumn::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks::class, 'compare', \Closure::class ),
				// 1.4.0's: the 3D view's scene.
				array( \CreativeBranding\SkateboardBuilder\Front\Builder::class, 'scene', \CreativeBranding\SkateboardBuilder\Front\SceneView::class ),
				// 1.5.0's: the wheels' faces.
				array( \CreativeBranding\SkateboardBuilder\Front\SceneView::class, 'faces', \CreativeBranding\SkateboardBuilder\Port\WheelFaces::class ),
				// 1.5.0's: the charts' counts before a delete (D-710).
				array( \CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen::class, 'names', \CreativeBranding\SkateboardBuilder\Port\ChartNames::class ),
				// 1.5.0's: the Catalogue check's last run (D-880).
				array( \CreativeBranding\SkateboardBuilder\Admin\CheckScreen::class, 'runs', \CreativeBranding\SkateboardBuilder\Port\CheckRuns::class ),
				// 1.10.0's: a build with the shopper's own graphic shown by the graphic on its order (D-2815, D-2816).
				array( \CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks::class, 'reviews', \Closure::class ),
				array( \CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks::class, 'mail', \Closure::class ),
				array( \CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks::class, 'said', \Closure::class ),
				array( \CreativeBranding\SkateboardBuilder\Order\WorkshopView::class, 'reviews', \CreativeBranding\SkateboardBuilder\Port\GraphicReviews::class ),
				// The saved builds' additions, in a helper of their own (ALL-D-4, D-3026): the graphic a saved build keeps (1.9.0),
				// and the one build the deck step's question reads (1.10.0).
				array( \CreativeBranding\SkateboardBuilder\Service\SavedBuilds::class, 'art', \CreativeBranding\SkateboardBuilder\Service\ArtPlacing::class ),
				array( \CreativeBranding\SkateboardBuilder\Front\RememberedWidth::class, 'last', \CreativeBranding\SkateboardBuilder\Port\LastSavedBuild::class ),
			) as [ $id, $property, $type ]
		) {
			$service = $container->get( $id );
			self::assertInstanceOf( $type, ( new \ReflectionProperty( $service, $property ) )->getValue( $service ), $id );
		}
		// 1.8.0's: the check's packs, held with the 3D view's reading of their faces (D-2010).
		$pair = ( new \ReflectionProperty( \CreativeBranding\SkateboardBuilder\Service\CatalogueCheck::class, 'packs' ) )->getValue( $container->get( \CreativeBranding\SkateboardBuilder\Service\CatalogueCheck::class ) );
		self::assertIsArray( $pair );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Port\WheelPacks::class, $pair[0] );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Port\WheelPackFaces::class, $pair[1] );
		// 1.0.0's layer check, on the plan the import holds since C-45 (D-1224).
		$planner = ( new \ReflectionProperty( \CreativeBranding\SkateboardBuilder\Service\SpecImport::class, 'planner' ) )->getValue( $container->get( \CreativeBranding\SkateboardBuilder\Service\SpecImport::class ) );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Service\LayerColumn::class, ( new \ReflectionProperty( \CreativeBranding\SkateboardBuilder\Service\ImportPlan::class, 'column' ) )->getValue( $planner ) );
		// 1.7.0's: the build abilities' rate limit (D-1107), on their parent.
		foreach ( array( \CreativeBranding\SkateboardBuilder\Abilities\CheckBuildAbility::class, \CreativeBranding\SkateboardBuilder\Abilities\PriceBuildAbility::class ) as $ability ) {
			self::assertInstanceOf( \Closure::class, ( new \ReflectionProperty( \CreativeBranding\SkateboardBuilder\Abilities\BuildAbility::class, 'limit' ) )->getValue( $container->get( $ability ) ), $ability );
		}
		self::assertNull( ( new \ReflectionProperty( \CreativeBranding\SkateboardBuilder\Front\StateAnswer::class, 'artwork' ) )->getValue( ( new \ReflectionClass( \CreativeBranding\SkateboardBuilder\Front\StateAnswer::class ) )->newInstanceWithoutConstructor() ), 'none without the container' );
	}

	// D-425: an earlier release's container builds each class of src/ it can, the build's link among them, and resolves
	// a parameter typed with a class by building that class, its default aside. So the link's guide answers must be
	// buildable that way too: no enum in their constructor.
	public function test_the_build_link_and_its_guide_answers_build_as_an_earlier_release_built_them(): void {
		$container = new Container();
		$link      = $container->get( \CreativeBranding\SkateboardBuilder\Front\BuildLink::class );
		self::assertTrue( $link->guide->isEmpty(), 'the link built with no guide answers' );
		self::assertTrue( $container->get( \CreativeBranding\SkateboardBuilder\Front\GuideAnswers::class )->isEmpty(), 'the answers built empty' );
	}

	// D-208: what 1.2.0 adds is given to a copy, so the object it was called on is still what an earlier release's
	// container built: My builds' Open and the start button go to the kit's own page, and My builds reads its parts'
	// meta a part at a time, as 1.1.0 did.
	public function test_each_with_this_release_adds_gives_a_copy_and_leaves_the_one_it_was_called_on_as_it_was(): void {
		$container = new Container();
		$address   = $container->get( \CreativeBranding\SkateboardBuilder\Front\BuilderAddress::class );
		$meta      = $container->get( \CreativeBranding\SkateboardBuilder\Port\ProductMeta::class );
		foreach (
			array(
				array( \CreativeBranding\SkateboardBuilder\Front\StartButton::class, 'address', static fn( object $earlier ): object => $earlier->withAddress( $address ) ),
				array( \CreativeBranding\SkateboardBuilder\Front\MyBuildsView::class, 'address', static fn( object $earlier ): object => $earlier->withAddress( $address ) ),
				array( \CreativeBranding\SkateboardBuilder\Front\MyBuildsView::class, 'meta', static fn( object $earlier ): object => $earlier->withMeta( $meta ) ),
				// 1.3.0's: the guided start's builds, the smart swaps and My builds' compare.
				array( \CreativeBranding\SkateboardBuilder\Front\Builder::class, 'guided', static fn( object $earlier ): object => $earlier->withGuide( $container->get( \CreativeBranding\SkateboardBuilder\Front\GuidedStart::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Front\StateAnswer::class, 'swaps', static fn( object $earlier ): object => $earlier->withSwaps( $container->get( \CreativeBranding\SkateboardBuilder\Service\BuildSwaps::class ) ) ),
				// 1.4.0's: the 3D view's scene.
				array( \CreativeBranding\SkateboardBuilder\Front\Builder::class, 'scene', static fn( object $earlier ): object => $earlier->withScene( $container->get( \CreativeBranding\SkateboardBuilder\Front\SceneView::class ) ) ),
				// 1.5.0's: the wheels' faces.
				array( \CreativeBranding\SkateboardBuilder\Front\SceneView::class, 'faces', static fn( object $earlier ): object => $earlier->withFaces( $container->get( \CreativeBranding\SkateboardBuilder\Port\WheelFaces::class ) ) ),
				// 1.8.0's: the parts' colours (D-1953).
				array( \CreativeBranding\SkateboardBuilder\Front\SceneView::class, 'colours', static fn( object $earlier ): object => $earlier->withColours( $container->get( \CreativeBranding\SkateboardBuilder\Port\PartColours::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Front\SceneView::class, 'bushings', static fn( object $earlier ): object => $earlier->withBushings( $container->get( \CreativeBranding\SkateboardBuilder\Port\BushingColours::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Front\SceneView::class, 'packs', static fn( object $earlier ): object => $earlier->withPacks( $container->get( \CreativeBranding\SkateboardBuilder\Port\WheelPackFaces::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen::class, 'names', static fn( object $earlier ): object => $earlier->withNames( $container->get( \CreativeBranding\SkateboardBuilder\Port\ChartNames::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Admin\CheckScreen::class, 'runs', static fn( object $earlier ): object => $earlier->withRuns( $container->get( \CreativeBranding\SkateboardBuilder\Port\CheckRuns::class ) ) ),
				// 1.8.0's: the mixed wheel packs (D-1901 to D-1903).
				array( \CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel::class, 'packs', static fn( object $earlier ): object => $earlier->withPacks( $container->get( \CreativeBranding\SkateboardBuilder\Port\WheelPacks::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Service\CatalogueCheck::class, 'packs', static fn( object $earlier ): object => $earlier->withPacks( $container->get( \CreativeBranding\SkateboardBuilder\Port\WheelPacks::class ), $container->get( \CreativeBranding\SkateboardBuilder\Port\WheelPackFaces::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks::class, 'compare', static fn( object $earlier ): object => $earlier->withCompare( static fn(): object => $container->get( \CreativeBranding\SkateboardBuilder\Front\CompareView::class ) ) ),
				// 1.9.0's: the graphic's editor; 1.10.0's: its proof at the review (A3).
				array( \CreativeBranding\SkateboardBuilder\Front\Builder::class, 'graphic', static fn( object $earlier ): object => $earlier->withGraphic( $container->get( \CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Front\Builder::class, 'proof', static fn( object $earlier ): object => $earlier->withProof( $container->get( \CreativeBranding\SkateboardBuilder\Front\BuilderView\ProofView::class ) ) ),
				// 1.10.0's: a build with the shopper's own graphic shown by the graphic on its order (D-2815, D-2816).
				array( \CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks::class, 'mail', static fn( object $earlier ): object => $earlier->withGraphics( $container->lazy( \CreativeBranding\SkateboardBuilder\Port\GraphicReviews::class ), $container->lazy( \CreativeBranding\SkateboardBuilder\Order\GraphicMail::class ), $container->lazy( \CreativeBranding\SkateboardBuilder\Order\GraphicLineSaid::class ) ) ),
				array( \CreativeBranding\SkateboardBuilder\Order\WorkshopView::class, 'reviews', static fn( object $earlier ): object => $earlier->withGraphics( $container->get( \CreativeBranding\SkateboardBuilder\Port\GraphicReviews::class ) ) ),
				// 1.11.0's: a step's cards read their parts' meta in one query (ALL-L4-4, D-3500).
				array( \CreativeBranding\SkateboardBuilder\Adapter\WooPartCards::class, 'meta', static fn( object $earlier ): object => $earlier->withMeta( $meta ) ),
			) as [ $class, $property, $with ]
		) {
			$earlier = ( new \ReflectionClass( $class ) )->newInstanceWithoutConstructor();
			$copy    = $with( $earlier );
			$read    = new \ReflectionProperty( $class, $property );
			self::assertNotNull( $read->getValue( $copy ), $class . ' ' . $property );
			self::assertNull( $read->getValue( $earlier ), $class . ' ' . $property . ': the one it was called on' );
		}
	}

	// S2-2, D-1113: the lists moved into src/Wiring/, one class a concern. Every service they name is built from them,
	// each port as its adapter.
	public function test_every_service_the_lists_name_is_built_from_them(): void {
		$lists = array();
		foreach ( array( 'bindings', 'factories', 'hookableClasses' ) as $list ) {
			$lists[ $list ] = (array) ( new \ReflectionMethod( Container::class, $list ) )->invoke( null );
		}
		$ids = array_values( array_unique( array_merge( array_keys( $lists['bindings'] ), array_keys( $lists['factories'] ), array_keys( $lists['hookableClasses'] ) ) ) );
		foreach ( $ids as $id ) {
			self::assertInstanceOf( $lists['bindings'][ $id ] ?? $id, ( new Container() )->get( $id ), $id );
		}
		self::assertSame( array( 88, 67, 51 ), array( count( $lists['bindings'] ), count( $lists['factories'] ), count( $lists['hookableClasses'] ) ), 'the lists as 1.6.0 had them, the abilities\' limit, the commands, the price context (D-1119), the shopper\'s session (D-1128) and the images by many names, the erasure marks, the picture failure, the renditions\' batches (D-1352), the stored sessions (D-1769) and the parts\' rows by their age (D-1773), the parts\' names (D-1736), the kits\' cache (D-1823), the parts\' colours (D-1953), the wheel packs\' faces (D-1954), the Store API cart\'s check (D-2007), the bushings\' colours (D-2011) and the shoppers\' graphics\' six ports, route, post type and privacy tools (D-2105), and the editor\'s two ports, placement route, view, plain form and cart hold (D-2150, D-2154 to D-2156) and PHP\'s record of uploads (D-2230), and the graphics\' memory note in Site Health (D-2238), and the routes\' one no-store filter (D-2287), A3\'s printing settings (D-2200), and A3\'s graphic holds, reviews and print images, proof view, order line hooks, review box, actions and hooks and print job (D-2203 to D-2207), the shop\'s defaults for the kits\' switches (D-2492), and the disk\'s free space and its note in Site Health, built when Site Health runs (D-2547, D-2549), and the graphic\'s emails\' hooks (D-2510), and the image editor\'s test in Site Health, built when Site Health runs (#294, D-2731), and whether the shop offers a shopper\'s graphic (D-2770), and whether the cart holds one (#300, D-2737), and a visitor\'s graphics handed to their account as they sign in, its two ports (#296, D-2739, D-2741), and the graphics\' name key\'s test and its action in Site Health, built when Site Health runs (D-2705, D-2715), and the lines\' holds in a repository (D-2830), and the one rule for staff who may see an order\'s graphic (D-2832), and the orders billed to an address, for the export (D-2834), and whether a print file\'s job waits (D-2835), and the graphics\' folder read whole, a batch at a time (D-2836), and a graphic\'s decision said: its notes and its email\'s action (D-2837), and a graphic\'s record written only over what was read (D-2838), and what carries a graphic inside an order\'s email (D-2816), and what the order\'s deck line says of it (D-2817), and a line\'s refund, an order\'s notes and its standing, each a port of its own (D-3021), and the build a customer saved last (D-3026), and the print file\'s test against ImageMagick\'s limits in Site Health, built when Site Health runs (D-3052), and a refused line\'s stock put back (D-3251), and a refusal\'s deck marked paid back by hand (D-3252), and the email\'s copy of a graphic in its own type (#336, D-3273), and the graphic each build in the cart carries (#384, D-3842), and a refused deck taken off an order not paid (#386, D-3844), and from 1.13.0 artwork required\'s hooks on the cart and on the deck\'s page (#373, D-3808), and the deck bought alone, its hooks and what the request judged (#374, D-3810), and who the board is for on the build\'s lines (#380, D-3891), aside' );
	}

	// S12-8, D-1113: every request built the migration runner, its registry and the nine migrations to learn that the
	// schema was current; every WP-CLI call built the three commands' graphs; the state route read the kits as the REST
	// API started. Each now waits for its first ask.
	public function test_a_request_builds_no_migration_command_or_kits_before_one_is_wanted(): void {
		$container = new Container();
		$container->set( MigrationStore::class, new InMemoryMigrationStore() );
		$container->hookablesFor( ...Scope::cases() );
		foreach ( array( MigrationRunner::class, MigrationRegistry::class, \CreativeBranding\SkateboardBuilder\Cli\SpecsCommand::class, \CreativeBranding\SkateboardBuilder\Cli\CheckCommand::class, \CreativeBranding\SkateboardBuilder\Cli\ReindexCommand::class, \CreativeBranding\SkateboardBuilder\Port\Kits::class ) as $later ) {
			self::assertFalse( $container->has( $later ), $later );
		}
		// The lists are read at the first build and kept: in 1.6.0 each build made every list's closures again.
		$lists = new \ReflectionProperty( Container::class, 'lists' );
		$kept  = (array) $lists->getValue( $container );
		$built = count( (array) ( new \ReflectionProperty( Container::class, 'instances' ) )->getValue( $container ) );
		$container->get( \CreativeBranding\SkateboardBuilder\Port\Kits::class );
		self::assertSame( $kept, $lists->getValue( $container ), 'the same closures, kept' );
		// D-2549: the free space's note is built only when Site Health asks for its tests or its Info tab.
		self::assertFalse( $container->has( \CreativeBranding\SkateboardBuilder\Health\SpaceHealth::class ), 'no SpaceHealth at boot' );
		// #294 (D-2731): the image editor's test likewise, so the boot ceiling holds (D-2498).
		self::assertFalse( $container->has( \CreativeBranding\SkateboardBuilder\Health\GraphicHealth::class ), 'no GraphicHealth at boot' );
		// D-2705: the graphics' name key's test likewise.
		self::assertFalse( $container->has( \CreativeBranding\SkateboardBuilder\Health\NameKeyHealth::class ), 'no NameKeyHealth at boot' );
		self::assertFalse( $container->has( \CreativeBranding\SkateboardBuilder\Health\NameKeyAction::class ), 'no NameKeyAction at boot' );
		self::assertLessThanOrEqual( 60, $built, 'what every scope\'s hookables build at boot: one more in 1.8.0, the Store API cart\'s check (D-2007), eight in 1.9.0, the shoppers\' graphics\' hookables, the editor\'s placement route, plain form and cart hold, the graphics\' memory note in Site Health and the routes\' one no-store filter, and four in 1.10.0, the deck\'s order line, the review box\'s hooks, the print file\'s job and the emails\' hooks, and two in 1.13.0, artwork required\'s on the cart and on the deck\'s page, and the deck bought alone\'s, whose services wait for their first ask, and one more in 1.13.0, who the board is for on the build\'s lines, which holds nothing (D-2105, D-2150, D-2155, D-2156, D-2238, D-2287, D-2205 to D-2207, D-2510, D-3808, D-3810, D-3891)' );
	}

	public function test_set_replaces_a_service_and_has_reports_it(): void {
		$container = new Container();
		self::assertFalse( $container->has( Clock::class ) );
		$fake = new FakeClock();
		$container->set( Clock::class, $fake );
		self::assertTrue( $container->has( Clock::class ) );
		self::assertSame( $fake, $container->get( Clock::class ) );
	}

	public function test_constructor_dependencies_come_from_the_container(): void {
		$container = new Container();
		$store     = new InMemoryMigrationStore();
		$container->set( MigrationStore::class, $store );
		$container->set( Logger::class, new FakeLogger() );
		$container->set( Queue::class, new FakeQueue() );
		$container->set( Clock::class, new FakeClock() );
		$runner = $container->get( MigrationRunner::class );
		self::assertTrue( $runner->needed(), 'the runner reads the store it was given' );
	}

	public function test_the_registry_is_built_from_its_classes(): void {
		$registry = ( new Container() )->get( MigrationRegistry::class );
		$keys     = $registry->keys();
		self::assertSame( array( 'schema_1', 'noop_1', 'spec_tables_1', 'schema_2', 'reserved_slot_keys_1', 'spec_tables_2', 'layer_renditions_1', 'schema_3', 'layer_renditions_2', 'schema_4', 'upkeep_1', 'schema_5', 'kit_switches_1' ), $keys );
	}

	public function test_an_unknown_service_throws(): void {
		$this->expectException( PluginException::class );
		$this->expectExceptionMessage( 'Unknown service Nope\\Missing.' );
		( new Container() )->resolve( 'Nope\\Missing' );
	}

	public function test_an_unbound_interface_throws(): void {
		$this->expectException( PluginException::class );
		$this->expectExceptionMessage( 'not instantiable' );
		( new Container() )->resolve( Hookable::class );
	}

	public function test_a_scalar_without_a_default_cannot_be_resolved(): void {
		$this->expectException( PluginException::class );
		$this->expectExceptionMessage( 'Cannot resolve parameter $needed' );
		( new Container() )->resolve( NeedsScalar::class );
	}

	public function test_a_scalar_with_a_default_takes_it(): void {
		$service = ( new Container() )->get( HasDefault::class );
		self::assertSame( 7, $service->limit );
	}

	public function test_a_dependency_after_a_scalar_with_a_default_is_still_resolved(): void {
		$service = ( new Container() )->get( DefaultThenService::class );
		self::assertSame( 7, $service->limit );
		self::assertInstanceOf( SystemClock::class, $service->clock );
	}

	public function test_the_plugins_own_hookables_are_built_for_any_request(): void {
		$container = new Container();
		$container->set( MigrationStore::class, new InMemoryMigrationStore() );
		$hookables = $container->hookablesFor( Scope::Everywhere );
		self::assertCount( 33, $hookables, 'the install\'s, the index\'s, the cards\', the spec tables\', the import\'s, the picture\'s, the kit\'s, the cart\'s nine, the order\'s two, the privacy tools\', the builder\'s, the deck page\'s start button, the saved builds\', the three abilities\' and, from 1.9.0, the shoppers\' graphics\' post type and privacy tools (D-2105) the cart\'s hold while a graphic is placed (D-2156) and, from 1.10.0, the deck\'s order line, the print file\'s job and the graphic\'s emails (D-2205, D-2207, D-2510) and, from 1.13.0, artwork required on the cart (D-3808), the deck bought alone (D-3810) and who the board is for on the build\'s lines (D-3891)' );
		self::assertContainsOnlyInstancesOf( Hookable::class, $hookables );
	}

	// Issue #19: a request that saves no part and runs no job built the index's and the import's services all the same.
	public function test_a_request_builds_the_jobs_services_only_when_one_of_their_hooks_fires(): void {
		$container = new Container();
		$container->set( MigrationStore::class, new InMemoryMigrationStore() );
		$container->hookablesFor( Scope::Everywhere );
		foreach ( array( \CreativeBranding\SkateboardBuilder\Service\IndexJobs::class, \CreativeBranding\SkateboardBuilder\Service\SpecImport::class, \CreativeBranding\SkateboardBuilder\Service\SpecIndexer::class, \CreativeBranding\SkateboardBuilder\Port\SpecIndex::class, \CreativeBranding\SkateboardBuilder\Port\PartSpecs::class, \CreativeBranding\SkateboardBuilder\Front\BuilderPage::class, \CreativeBranding\SkateboardBuilder\Front\Builder::class ) as $service ) {
			self::assertFalse( $container->has( $service ), $service );
		}
	}

	// Claude in Cowork's review of milestone 3, minor 9: mutation testing left the plugin's own scopes unpinned.
	public function test_each_scope_builds_its_own_hookables_and_no_others(): void {
		$scopes = array(
			'Everywhere' => array( 'Hooks\\InstallHooks', 'Hooks\\IndexHooks', 'Hooks\\CardHooks', 'Hooks\\SpecTableHooks', 'Hooks\\ImportHooks', 'Hooks\\PictureHooks', 'Hooks\\KitHooks', 'Cart\\CartHooks', 'Cart\\LineHooks', 'Cart\\StoreHeldHooks', 'Cart\\PriceHooks', 'Cart\\ShowHooks', 'Cart\\ShipHooks', 'Cart\\ExpressHooks', 'Cart\\AgainHooks', 'Cart\\ThumbnailHooks', 'Cart\\BoardForHooks', 'Order\\OrderHooks', 'Order\\CustomerOrderHooks', 'Privacy\\PrivacyHooks', 'Front\\PageHooks', 'Front\\SavedBuildHooks', 'Abilities\\CatalogueCheckAbility', 'Abilities\\CheckBuildAbility', 'Abilities\\PriceBuildAbility', 'Hooks\\GraphicHooks', 'Privacy\\GraphicPrivacyHooks', 'Cart\\GraphicCartHooks', 'Cart\\ArtRequiredHooks', 'Cart\\DeckAloneHooks', 'Order\\GraphicOrderHooks', 'Order\\PrintFileHooks', 'Order\\GraphicEmailHooks' ),
			'Admin'      => array( 'Order\\WorkshopHooks', 'Admin\\SettingsHooks', 'Admin\\PartSpecsHooks', 'Admin\\BuildTabHooks', 'Admin\\BuilderHooks', 'Health\\SiteHealth', 'Health\\GraphicMemoryHealth', 'Order\\GraphicReviewHooks' ),
			'Cli'        => array( 'Hooks\\CliCommands', 'Health\\SiteHealth', 'Health\\GraphicMemoryHealth' ),
			// COH-B4-9 (D-2283): the weekly Site Health check runs in cron, the memory's test with it.
			'Cron'       => array( 'Health\\SiteHealth', 'Health\\GraphicMemoryHealth' ),
			'Rest'       => array( 'Health\\SiteHealth', 'Health\\GraphicMemoryHealth', 'Rest\\StateRoute', 'Rest\\PrivateAnswers', 'Rest\\GraphicRoute', 'Rest\\PlacementRoute' ),
			'Storefront' => array( 'Front\\StartButton', 'Front\\SeoHooks', 'Front\\ShareHooks', 'Front\\ArtworkStart', 'Front\\GraphicForm' ),
		);
		self::assertSame( array_column( Scope::cases(), 'name' ), array_keys( $scopes ), 'every scope' );
		foreach ( Scope::cases() as $scope ) {
			$built = array_map(
				static fn( Hookable $hookable ): string => substr( $hookable::class, strlen( 'CreativeBranding\\SkateboardBuilder\\' ) ),
				( new Container() )->hookablesFor( $scope )
			);
			self::assertSame( $scopes[ $scope->name ], $built, $scope->name );
		}
	}

	public function test_a_hookable_is_built_only_in_a_scope_it_fires_in_and_in_registration_order(): void {
		$container = new Container(
			array(
				SecondHooks::class => array( Scope::Admin, Scope::Rest ),
				FirstHooks::class  => array( Scope::Everywhere ),
				ThirdHooks::class  => array( Scope::Cli ),
			)
		);
		$hookables = $container->hookablesFor( Scope::Everywhere, Scope::Admin );
		self::assertCount( 2, $hookables, 'every one in scope, not the first alone' );
		self::assertInstanceOf( SecondHooks::class, $hookables[0] );
		self::assertInstanceOf( FirstHooks::class, $hookables[1] );
		self::assertFalse( $container->has( ThirdHooks::class ), 'out of scope: never built' );
	}

	public function test_a_hookable_is_handed_out_once_whatever_scopes_follow(): void {
		$container = new Container(
			array(
				FirstHooks::class  => array( Scope::Storefront, Scope::Rest ),
				SecondHooks::class => array( Scope::Rest ),
			)
		);
		self::assertSame( array(), $container->hookablesFor( Scope::Admin, Scope::Cron ) );
		self::assertFalse( $container->has( FirstHooks::class ) );
		$boot = $container->hookablesFor( Scope::Everywhere, Scope::Storefront );
		self::assertCount( 1, $boot );
		self::assertInstanceOf( FirstHooks::class, $boot[0] );
		$rest = $container->hookablesFor( Scope::Rest );
		self::assertCount( 1, $rest, 'the one registered at boot is not registered again' );
		self::assertInstanceOf( SecondHooks::class, $rest[0] );
		self::assertSame( array(), $container->hookablesFor( Scope::Rest, Scope::Storefront ) );
	}

	public function test_the_scopes_at_boot(): void {
		self::assertSame( array( Scope::Everywhere, Scope::Storefront ), Scope::atBoot( false, false, false ) );
		self::assertSame( array( Scope::Everywhere, Scope::Admin ), Scope::atBoot( true, false, false ) );
		self::assertSame( array( Scope::Everywhere, Scope::Cli ), Scope::atBoot( false, true, false ) );
		self::assertSame( array( Scope::Everywhere, Scope::Cron ), Scope::atBoot( false, false, true ) );
		self::assertSame( array( Scope::Everywhere, Scope::Admin, Scope::Cli, Scope::Cron ), Scope::atBoot( true, true, true ), 'wp-admin code run from WP-CLI' );
		foreach ( array( array( true, false, false ), array( false, true, false ), array( false, false, true ), array( false, false, false ) ) as $request ) {
			self::assertNotContains( Scope::Rest, Scope::atBoot( ...$request ), 'known only at rest_api_init' );
		}
	}
}

/**
 * A constructor the container cannot satisfy.
 */
final class NeedsScalar {
	/**
	 * Constructor.
	 *
	 * @param int $needed No default.
	 */
	public function __construct( public int $needed ) {}
}

/**
 * A constructor with a scalar default.
 */
final class HasDefault {
	/**
	 * Constructor.
	 *
	 * @param int $limit Default 7.
	 */
	public function __construct( public int $limit = 7 ) {}
}

/**
 * A scalar default first, then a service.
 */
final class DefaultThenService {
	/**
	 * Constructor.
	 *
	 * @param int        $limit Default 7.
	 * @param Clock|null $clock The clock.
	 */
	public function __construct( public int $limit = 7, public ?Clock $clock = null ) {}
}

/**
 * A Hookable with nothing to attach.
 */
final class FirstHooks implements Hookable {
	public function register(): void {}
}

/**
 * Another.
 */
final class SecondHooks implements Hookable {
	public function register(): void {}
}

/**
 * A third.
 */
final class ThirdHooks implements Hookable {
	public function register(): void {}
}
