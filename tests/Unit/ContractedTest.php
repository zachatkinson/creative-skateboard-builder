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

	// D-1610: what 1.7.0 kept for 1.6.0's code alone, which 1.7.0's own code reaches none of (reaches.json).
	public function test_the_members_kept_for_1_6_0s_code_alone_are_gone(): void {
		$root = 'CreativeBranding\\SkateboardBuilder\\';
		foreach ( array( 'Domain\\Look\\Shelf::named', 'Domain\\Guide\\ReadyBuilds::affordable', 'Admin\\Form\\Table::close', 'Admin\\Form\\Table::footnote' ) as $gone ) {
			[ $class, $method ] = explode( '::', $gone );
			self::assertFalse( method_exists( $root . $class, $method ), $gone . '()' );
		}
		$constants = array( 'Support\\ThemeClasses::CLASS_BAR_PHOTO', 'Cart\\ShowHooks::HANDLE', 'Front\\BuilderView::STEP_FORM', 'Front\\BuilderView::REVIEW_FORM', 'Front\\SavedBuildHooks::UNDO_MINUTES' );
		foreach ( array( 'SLOTS', 'RULES', 'PRESETS', 'ASSEMBLY', 'PICTURE', 'LAYOUT', 'SETTINGS', 'WHEELBASE_RANGE', 'GUIDE_WIDTH', 'GUIDE_SHOE_TWICE', 'WHEEL_SIZE', 'LEAD_DAYS_FORM', 'LEAD_DAYS_RANGE', 'NO_SLOTS', 'LEAVE_PRESETS', 'NOT_IN_SLOT', 'BLOCKED', 'BUILDER_PAGE', 'KINDS' ) as $name ) {
			$constants[] = 'Service\\KitEditor::' . $name;
		}
		foreach ( $constants as $gone ) {
			self::assertFalse( defined( $root . $gone ), $gone );
		}
	}

	// C-97, C-98 (D-1613): 1.6.0's name for the customer's order hooks and its ticket's specs, which 1.7.0 reaches neither of.
	public function test_the_email_hooks_name_and_the_words_ticket_specs_are_gone(): void {
		self::assertFileDoesNotExist( dirname( __DIR__, 2 ) . '/src/Order/EmailHooks.php' );
		self::assertFalse( method_exists( \CreativeBranding\SkateboardBuilder\Order\WorkshopWords::class, 'ticketSpecs' ) );
	}

	// D-1611: 1.7.0's callers set each variable these templates read, so the defaults kept for 1.6.0's callers go.
	public function test_the_templates_read_what_1_7_0s_callers_set_with_no_default_for_1_6_0s(): void {
		$root = dirname( __DIR__, 2 ) . '/templates/';
		foreach ( array( 'builder/builder.php' => '$root ??', 'account/my-builds.php' => '$start ??', 'admin/order-build.php' => '$problems ??' ) as $template => $default ) {
			self::assertStringNotContainsString( $default, (string) file_get_contents( $root . $template ), $template );
		}
		self::assertStringNotContainsString( 'count( $rows ) > 1', (string) file_get_contents( $root . 'account/my-builds.php' ), '1.7.0 counts the rows' );
	}

	// D-1352: each constructor parameter 1.7.0 added as an optional `null` so a 1.6.0 construction still fitted is
	// required now; 1.7.0's code passes each one (constructions.json) or its container autowires it.
	public function test_the_parameters_added_optional_for_1_6_0s_constructions_are_required(): void {
		$root     = 'CreativeBranding\\SkateboardBuilder\\';
		$optional = array();
		foreach ( array( 'Privacy\\PrivacyHooks' => array( 'erased' ), 'Front\\SavedBuildHooks' => array( 'erased', 'start' ), 'Service\\SavedBuilds' => array( 'kits' ), 'Install\\Migrations\\RenditionsMigration' => array( 'batches' ), 'Install\\Migrations\\UnsizedRenditionsMigration' => array( 'batches' ), 'Service\\SpecImport' => array( 'needs' ) ) as $class => $names ) {
			foreach ( ( new \ReflectionMethod( $root . $class, '__construct' ) )->getParameters() as $parameter ) {
				if ( in_array( $parameter->getName(), $names, true ) && ( $parameter->isOptional() || $parameter->allowsNull() ) ) {
					$optional[] = $class . ' $' . $parameter->getName();
				}
			}
		}
		self::assertSame( array(), $optional );
	}

	// The 1.14.0 audit's SRV-8 (D-4160): D-1956 set the layer column's fallbacks for 1.6.0's import to go in 1.9.0.
	// 1.13.0's constructions pass each, so the column requires each and the fallbacks are gone. The two withLayers()
	// both releases call keep 1.13.0's arguments (D-1614), and pass the column over where one is null.
	public function test_the_layer_columns_page_reads_are_required(): void {
		$optional = array();
		foreach ( array_slice( ( new \ReflectionMethod( \CreativeBranding\SkateboardBuilder\Service\LayerColumn::class, '__construct' ) )->getParameters(), 2 ) as $parameter ) {
			if ( $parameter->isOptional() || $parameter->allowsNull() ) {
				$optional[] = '$' . $parameter->getName();
			}
		}
		self::assertSame( array(), $optional, 'LayerColumn\'s LayerNeeds and NamedLayers' );
		self::assertCount( 4, ( new \ReflectionMethod( \CreativeBranding\SkateboardBuilder\Service\LayerColumn::class, '__construct' ) )->getParameters() );
	}

	// The 1.8.0 release audit's JS-4 (with DOCS-5, COH-7 and COH-8's ROWS_LIMIT, D-2021): three members 1.7.0 kept for
	// 1.6.0's code alone, which 1.7.0's own code reaches none of (reaches.json, services.json). What 1.7.0's code does
	// reach stays until 1.10.0 (D-1838); BuilderPage::sent() and StateAnswer::size() stayed until 1.16.0 (D-4281, D-4282).
	public function test_the_members_1_7_0s_code_reaches_none_of_are_gone(): void {
		$root = 'CreativeBranding\\SkateboardBuilder\\';
		self::assertFalse( defined( $root . 'Admin\\Form\\Field::ROWS_LIMIT' ), 'Field::ROWS_LIMIT: Rows::LIMIT' );
		self::assertFalse( method_exists( $root . 'Front\\StateAnswer', 'sizeName' ), 'StateAnswer::sizeName(): StateAnswer\\SizeWords::sizeName()' );
		self::assertFalse( method_exists( $root . 'Front\\BuilderPage', 'requested' ), 'BuilderPage::requested(): RequestedBuild::link()' );
		self::assertFalse( method_exists( $root . 'Front\\BuilderPage', 'sent' ), 'BuilderPage::sent(): RequestedBuild::sent(), gone in 1.16.0, as 1.15.0 calls it on no BuilderPage (D-4281)' );
		self::assertFalse( method_exists( $root . 'Front\\StateAnswer', 'size' ), 'StateAnswer::size(): StateAnswer\\SizeWords::size(), gone in 1.16.0 (D-4282)' );
	}
}
