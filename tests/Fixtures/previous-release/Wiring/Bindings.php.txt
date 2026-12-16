<?php
/**
 * The ports' adapters.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Adapter;
use CreativeBranding\SkateboardBuilder\Port;
use CreativeBranding\SkateboardBuilder\Repository;
use CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Names the adapter each port is bound to. The container is the only place the adapters are named, so the presentation
 * layers depend on ports alone (docs/STANDARDS.md: Layers; D-020).
 *
 * @since 1.7.0
 */
final class Bindings {

	/**
	 * Port to adapter.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, class-string>
	 */
	public static function of(): array {
		// By area (the 1.11.0 audit's ALL-F-14, D-3422).
		return self::catalogueBindings() + self::shopBindings() + GraphicWiring::bindings();
	}

	/**
	 * The clock, the log, the queue, the settings, and the parts, their specs, cards and looks.
	 *
	 * @return array<class-string, class-string>
	 */
	private static function catalogueBindings(): array {
		return array(
			Port\Clock::class          => Adapter\SystemClock::class,
			Port\Logger::class         => Adapter\WooCommerceLogger::class,
			Port\Queue::class          => Adapter\ActionSchedulerQueue::class,
			Port\MigrationStore::class => Repository\MigrationRepository::class,
			Port\SpecIndex::class      => Repository\SpecIndexRepository::class,
			Port\ShopSettings::class   => Adapter\OptionShopSettings::class,
			Port\ShopDefaults::class   => Adapter\OptionShopDefaults::class,
			Port\DiskSpace::class      => Adapter\FolderDiskSpace::class,
			Port\PartCatalogue::class  => Adapter\WooPartCatalogue::class,
			Port\ReindexStore::class   => Adapter\OptionReindexStore::class,
			Port\CheckRuns::class      => Adapter\OptionCheckRuns::class,
			Port\SpecTables::class     => Adapter\PostSpecTables::class,
			Port\PartSpecs::class      => Adapter\WooPartSpecs::class,
			Port\ImportStore::class    => Adapter\OptionImportStore::class,
			Port\Uploads::class        => Adapter\RequestUploads::class,
			Port\Kits::class           => Adapter\WooKits::class,
			Port\PartCards::class      => Adapter\WooPartCards::class,
			Port\PartNames::class      => Adapter\WooPartNames::class,
			Port\PartLooks::class      => Adapter\WooPartLooks::class,
			Port\ShopperSession::class => Adapter\WooShopperSession::class,
			Port\StoredSessions::class => Adapter\WooStoredSessions::class,
			Port\PriceContext::class   => Adapter\WooPriceContext::class,
			Port\Ranking::class        => Adapter\CreativeSearchRanking::class,
			Port\ComposedLayers::class => Adapter\WpComposedLayers::class,
			Port\WheelFaces::class     => Adapter\WpWheelFaces::class,
			Port\PartColours::class    => Adapter\WpPartColours::class,
			Port\BushingColours::class => Adapter\WooBushingColours::class,
			Port\WheelPackFaces::class => Adapter\WpWheelPacks::class,
			Port\TextFolding::class    => Adapter\WpTextFolding::class,
		);
	}

	/**
	 * The parts' facts, the cart, the kits' documents, the pictures and saved builds.
	 *
	 * @return array<class-string, class-string>
	 */
	private static function shopBindings(): array {
		return array(
			Port\PartFacts::class        => Repository\PartFactsRepository::class,
			Port\PartRows::class         => Repository\PartFactsRepository::class,
			Port\Tally::class            => Adapter\CacheTally::class,
			Port\Money::class            => Adapter\ShopMoney::class,
			Port\ShippingZones::class    => Adapter\WooShippingZones::class,
			Port\DocumentSchemas::class  => Adapter\KitSchemas::class,
			Port\Files::class            => Adapter\DiskFiles::class,
			Port\Reindex::class          => Service\IndexJobs::class,
			Port\Cart::class             => Adapter\WooCart::class,
			Port\Uuids::class            => Adapter\WpUuids::class,
			Port\BuilderPosts::class     => Adapter\WpBuilderPosts::class,
			Port\KitMeta::class          => Adapter\WooKitMeta::class,
			Port\LayerImages::class      => Adapter\WpLayerImages::class,
			Port\PartsKeptOut::class     => Adapter\WooPartsKeptOut::class,
			Port\PartLayers::class       => Adapter\WooPartLayers::class,
			Port\NamedLayers::class      => Adapter\WooNamedLayers::class,
			Port\LayerRenditions::class  => Adapter\WpLayerRenditions::class,
			Port\PictureFiles::class     => Adapter\WpPictureFiles::class,
			Port\PictureFailure::class   => Adapter\WpPictureFiles::class,
			Port\RenditionBatches::class => Service\RenditionBatch::class,
			Port\ProductMeta::class      => Repository\ProductMetaRepository::class,
			Port\ChartNames::class       => Repository\ChartNamesRepository::class,
			Port\PartRanks::class        => Adapter\WooPartRanks::class,
			Port\SavedBuildStore::class  => Repository\SavedBuildRepository::class,
			Port\LastSavedBuild::class   => Repository\LastSavedBuildRepository::class,
			Port\ErasureMarks::class     => Repository\SavedBuildRepository::class,
			Port\WheelPacks::class       => Adapter\WooWheelPacks::class,
		);
	}
}
