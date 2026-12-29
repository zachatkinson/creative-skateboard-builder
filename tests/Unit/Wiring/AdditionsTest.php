<?php
/**
 * What later releases add to the services an earlier release built.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Wiring;

use CreativeBranding\SkateboardBuilder\Wiring\Additions;
use PHPUnit\Framework\TestCase;

/**
 * The list D-3521 sorted by area still gives each service its additions: an area left out of `of()`, or a service
 * left out of its area, drops what a later release adds to a service an earlier one built (D-208).
 */
final class AdditionsTest extends TestCase {

	public function test_every_service_a_later_release_adds_to_is_listed_in_the_order_its_area_gives(): void {
		self::assertSame(
			array(
			\CreativeBranding\SkateboardBuilder\Service\IndexJobs::class,
			\CreativeBranding\SkateboardBuilder\Service\CatalogueCheck::class,
			\CreativeBranding\SkateboardBuilder\Service\SpecImport::class,
			\CreativeBranding\SkateboardBuilder\Service\SpecExport::class,
			\CreativeBranding\SkateboardBuilder\Adapter\WooKits::class,
			\CreativeBranding\SkateboardBuilder\Adapter\WooPartCards::class,
			\CreativeBranding\SkateboardBuilder\Adapter\WpLayerImages::class,
			\CreativeBranding\SkateboardBuilder\Adapter\WooPartLooks::class,
			\CreativeBranding\SkateboardBuilder\Service\ComposedPictures::class,
			\CreativeBranding\SkateboardBuilder\Repository\PartFactsRepository::class,
			\CreativeBranding\SkateboardBuilder\Front\StateAnswer::class,
			\CreativeBranding\SkateboardBuilder\Front\BuilderPage::class,
			\CreativeBranding\SkateboardBuilder\Front\SceneView::class,
			\CreativeBranding\SkateboardBuilder\Front\Builder::class,
			\CreativeBranding\SkateboardBuilder\Front\PageHooks::class,
			\CreativeBranding\SkateboardBuilder\Front\StartButton::class,
			\CreativeBranding\SkateboardBuilder\Front\MyBuildsView::class,
			\CreativeBranding\SkateboardBuilder\Rest\StateRoute::class,
			\CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks::class,
			\CreativeBranding\SkateboardBuilder\Cart\ShowHooks::class,
			\CreativeBranding\SkateboardBuilder\Cart\GraphicCartHooks::class,
			\CreativeBranding\SkateboardBuilder\Order\GraphicReviewView::class,
			\CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions::class,
			\CreativeBranding\SkateboardBuilder\Service\GraphicApproval::class,
			\CreativeBranding\SkateboardBuilder\Order\GraphicOrderHooks::class,
			\CreativeBranding\SkateboardBuilder\Adapter\WooGraphicReviews::class,
			\CreativeBranding\SkateboardBuilder\Install\Migrations\ToApproveMigration::class,
			\CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel::class,
			\CreativeBranding\SkateboardBuilder\Admin\SettingsPage::class,
			\CreativeBranding\SkateboardBuilder\Admin\BuildTab::class,
			\CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen::class,
			\CreativeBranding\SkateboardBuilder\Admin\CheckScreen::class,
			\CreativeBranding\SkateboardBuilder\Service\SettingsEditor::class,
			\CreativeBranding\SkateboardBuilder\Service\ArtPlacing::class,
			\CreativeBranding\SkateboardBuilder\Service\SavedBuilds::class,
			\CreativeBranding\SkateboardBuilder\Front\RememberedWidth::class,
			\CreativeBranding\SkateboardBuilder\Health\SiteHealth::class,
			\CreativeBranding\SkateboardBuilder\Health\GraphicMemoryHealth::class,
			\CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers::class,
			\CreativeBranding\SkateboardBuilder\Service\GraphicPurge::class,
			\CreativeBranding\SkateboardBuilder\Service\GraphicUploads::class,
			\CreativeBranding\SkateboardBuilder\Rest\GraphicRoute::class,
			\CreativeBranding\SkateboardBuilder\Service\BilledGraphics::class,
			\CreativeBranding\SkateboardBuilder\Privacy\GraphicPrivacyHooks::class,
			\CreativeBranding\SkateboardBuilder\Hooks\GraphicHooks::class,
			\CreativeBranding\SkateboardBuilder\Service\SignInGraphics::class,
			\CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks::class,
			\CreativeBranding\SkateboardBuilder\Order\WorkshopView::class,
			\CreativeBranding\SkateboardBuilder\Abilities\CheckBuildAbility::class,
			\CreativeBranding\SkateboardBuilder\Abilities\PriceBuildAbility::class,
			),
			array_keys( Additions::of() )
		);
	}
}
