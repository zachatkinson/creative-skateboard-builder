<?php
/**
 * What 1.8.0 removes, kept in 1.7.0 only for 1.6.0's code.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * L3-8 (docs/reviews/M17.md, For M18): the contract half of each expand and contract 1.7.0 began. The previous release
 * is 1.7.0 (D-1950), so no request begun on 1.6.0 meets this release's files, and what 1.7.0 kept only for 1.6.0's
 * code goes. PreviousReachesTest holds that 1.7.0's own code reaches none of it.
 */
final class ContractedTest extends TestCase {

	// C-64 (D-1581): a currency's decimals are the money's, `Service\ShopDecimals::of()`.
	public function test_the_kits_port_no_longer_gives_the_shops_decimals(): void {
		self::assertFalse( method_exists( \CreativeBranding\SkateboardBuilder\Port\Kits::class, 'decimals' ) );
		self::assertFalse( method_exists( \CreativeBranding\SkateboardBuilder\Adapter\WooKits::class, 'decimals' ) );
	}

	// X-3 (D-1630): one fit engine a request, `Service\ShopFit`, given to each service that checks fit; no service makes
	// its own where it is built with 1.6.0's arguments.
	public function test_every_service_that_checks_fit_is_given_the_shops_engine(): void {
		$services = array(
			\CreativeBranding\SkateboardBuilder\Service\CatalogueCheck::class,
			\CreativeBranding\SkateboardBuilder\Service\StepShelf::class,
			\CreativeBranding\SkateboardBuilder\Service\BuildState::class,
			\CreativeBranding\SkateboardBuilder\Service\BuildSwaps::class,
			\CreativeBranding\SkateboardBuilder\Service\BuildCart::class,
			\CreativeBranding\SkateboardBuilder\Service\GuidedBuilds::class,
			\CreativeBranding\SkateboardBuilder\Service\KitEditor::class,
			\CreativeBranding\SkateboardBuilder\Front\GuidedStart::class,
		);
		$optional = array();
		foreach ( $services as $service ) {
			foreach ( ( new \ReflectionClass( $service ) )->getConstructor()?->getParameters() ?? array() as $parameter ) {
				$type = $parameter->getType();
				if ( $type instanceof \ReflectionNamedType && \CreativeBranding\SkateboardBuilder\Service\ShopFit::class === $type->getName() && $parameter->isOptional() ) {
					$optional[] = $service;
				}
			}
		}
		self::assertSame( array(), $optional );
	}

	// S1-12 (D-1632): the domain's sets of choices are its backed enums; the string arrays kept beside them go.
	public function test_the_choices_are_their_enums_alone(): void {
		foreach ( array( 'Domain\\Look\\ShelfAsk::SORTS', 'Domain\\Kit\\KitSettings::OPENS', 'Domain\\Kit\\KitLayout::SIDES', 'Domain\\Kit\\KitLayout::SIZES', 'Domain\\Kit\\KitLayout::SEARCHES', 'Domain\\Kit\\KitLayout::MOTIONS', 'Domain\\Kit\\BuildTerms::ORDERS' ) as $gone ) {
			self::assertFalse( defined( 'CreativeBranding\\SkateboardBuilder\\' . $gone ), $gone );
		}
	}
}
