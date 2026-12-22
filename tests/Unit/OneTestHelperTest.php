<?php
/**
 * A test's helper has one home, in the tests' support.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's DRY finding 4 (D-3730), after the 1.11.0 audit's ALL-L-2: four helpers were written again
 * in the tests beside the support trait that holds them, each below jscpd's 70 tokens. Each is declared in its trait
 * alone, and a test that needs another shape asks the trait for it.
 */
final class OneTestHelperTest extends TestCase {

	/**
	 * The tests' files whose code matches, by their paths from `tests/`, sorted.
	 *
	 * @param string $pattern A regular expression.
	 * @return list<string>
	 */
	private static function declaring( string $pattern ): array {
		$found = array();
		foreach ( SourceCode::files( 'tests' ) as $file ) {
			if ( 1 === preg_match( $pattern, SourceCode::code( $file ) ) ) {
				$found[] = substr( $file, strlen( 'tests/' ) );
			}
		}
		return $found;
	}

	public function test_the_graphics_folder_is_emptied_by_one_helper(): void {
		self::assertSame( array( 'Support/StoredGraphics.php' ), self::declaring( '/static function empty\(\): void/' ) );
	}

	public function test_the_part_specs_panel_is_drawn_by_one_helper(): void {
		// The Build tab's panel is another tab, drawn with its own steps.
		self::assertSame( array( 'Support/BuildTabCase.php', 'Support/PartSpecsPanels.php' ), self::declaring( '/function panel\( \\\\?WC_Product \$product \): string/' ) );
	}

	public function test_a_placement_request_is_built_by_one_helper(): void {
		self::assertSame( array( 'Support/PlacesGraphics.php' ), self::declaring( '/\x27\/cbuild\/v1\/graphics\/\x27 \. \$token \. \x27\/placement\x27/' ) );
	}

	public function test_a_simple_part_with_a_sku_is_made_by_the_helper_that_takes_one(): void {
		self::assertNotContains( 'Support/ImportScreenFixture.php', self::declaring( '/set_sku\( \$sku \);\s*\$product->set_regular_price/' ), 'a SKU is given to the helper, not set on a copy of it' );
		self::assertStringContainsString( 'function simple( array $fields = array(), string $sku', SourceCode::code( 'tests/Support/PartSpecsPanels.php' ) );
	}

	public function test_the_fixture_shops_complete_build_is_written_in_the_shop_alone(): void {
		// The 1.12.0 release audit's DRY finding 18: two unit tests wrote the same six picks beside `Shop::COMPLETE`.
		self::assertSame( array(), self::declaring( '/\x27trucks\x27\s*=>\s*149,\s*\x27wheels\x27\s*=>\s*302,\s*\x27bearings\x27\s*=>\s*501/' ) );
	}

	public function test_the_admin_kits_icon_frame_is_drawn_in_one_module(): void {
		// The 1.12.0 release audit's DRY finding 17 (D-3730). Read here, not in the script's own test, since StrykerJS
		// instruments the source it runs and a string it breaks up is not found.
		$holders = array();
		foreach ( SourceCode::files( 'assets/src/admin', array( 'ts' ) ) as $file ) {
			if ( str_contains( SourceCode::code( $file ), "viewBox: '0 0 24 24'" ) ) {
				$holders[] = $file;
			}
		}
		self::assertSame( array( 'assets/src/admin/form/icon.ts' ), $holders );
	}

	public function test_a_form_descriptions_field_is_found_by_one_helper(): void {
		// The whole-tests read's T3-8: three tests each found a field of a description by its id.
		self::assertSame( array( 'Support/FormDescription.php' ), self::declaring( '/function field\( array \$\w+, string \$id \): array/' ) );
	}
}
