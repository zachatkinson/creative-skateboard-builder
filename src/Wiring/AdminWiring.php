<?php
/**
 * The admin's factories.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Wiring;

use CreativeBranding\SkateboardBuilder\Admin\BuilderHooks;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTabHooks;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Admin\Overview\HomeTask;
use CreativeBranding\SkateboardBuilder\Admin\Overview\ListViews;
use CreativeBranding\SkateboardBuilder\Admin\OverviewScreen;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsHooks;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Admin\SettingsHooks;
use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Health\GraphicHealth;
use CreativeBranding\SkateboardBuilder\Health\GraphicMemoryHealth;
use CreativeBranding\SkateboardBuilder\Health\NameKeyAction;
use CreativeBranding\SkateboardBuilder\Health\NameKeyHealth;
use CreativeBranding\SkateboardBuilder\Health\PrintHealth;
use CreativeBranding\SkateboardBuilder\Health\SiteHealth;
use CreativeBranding\SkateboardBuilder\Health\SpaceHealth;
use CreativeBranding\SkateboardBuilder\Port\DiskSpace;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\PrintImages;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\GraphicCount;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds wp-admin's hooks, each screen's services made when its page or test asks for them.
 *
 * @since 1.7.0
 */
final class AdminWiring {

	/**
	 * The admin's services that need more than their constructor's types.
	 *
	 * @since 1.7.0
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	public static function of(): array {
		return array(
			// The settings tab extends a class WooCommerce loads on its settings screen alone, so it is built when asked for.
			SettingsHooks::class       => static fn( Container $c ): object => new SettingsHooks( $c->lazy( SettingsPage::class ) ),
			BuilderHooks::class        => static fn( Container $c ): object => new BuilderHooks( $c->lazy( SpecTablesScreen::class ), $c->lazy( ImportScreen::class ), $c->lazy( CheckScreen::class ), $c->lazy( OverviewScreen::class ) ),
			// WooCommerce Home's task builds the setup state only where it adds the task (D-4142).
			HomeTask::class            => static fn( Container $c ): object => new HomeTask( $c->lazy( SetupState::class ) ),
			ListViews::class           => static fn( Container $c ): object => new ListViews( $c->lazy( GraphicsToApprove::class ), $c->lazy( ShopStanding::class ) ),
			// Nothing is built until a test runs or the Info tab is drawn.
			SiteHealth::class          => static fn( Container $c ): object => new SiteHealth( $c->lazy( Health::class ), $c->lazy( ShopSettings::class ), $c->lazy( MigrationStore::class ), $c->lazy( CatalogueCheck::class ), $c->lazy( ComposedPictures::class ), $c->lazy( PartRenditions::class ) ),
			// Nothing is built until Site Health runs its tests (D-2238).
			GraphicMemoryHealth::class => static fn( Container $c ): object => new GraphicMemoryHealth( $c->lazy( GraphicTerms::class ) ),
			GraphicHealth::class       => static fn( Container $c ): object => new GraphicHealth( $c->lazy( UnsavedTypes::class ), $c->lazy( GraphicCount::class ), $c->lazy( GraphicTerms::class ), $c->lazy( PrintHealth::class ) ),
			// 1.10.0: the print file against ImageMagick's limits (PERF-3, D-3052), built when Site Health asks for its tests.
			PrintHealth::class         => static fn( Container $c ): object => new PrintHealth( $c->lazy( PrintImages::class ), $c->lazy( PrintTerms::class ) ),
			NameKeyHealth::class       => static fn( Container $c ): object => new NameKeyHealth( $c->lazy( GraphicFiles::class ) ),
			NameKeyAction::class       => static fn( Container $c ): object => new NameKeyAction( $c->lazy( GraphicFiles::class ) ),
			SpaceHealth::class         => static fn( Container $c ): object => new SpaceHealth( $c->lazy( DiskSpace::class ), $c->lazy( GraphicTerms::class ) ),
			// The panel reads the sources, and the tab the kit and its parts, so each is built when one of its hooks fires.
			PartSpecsHooks::class      => static fn( Container $c ): object => new PartSpecsHooks( $c->lazy( PartSpecsPanel::class ) ),
			BuildTabHooks::class       => static fn( Container $c ): object => new BuildTabHooks( $c->lazy( BuildTab::class ) ),
		);
	}
}
