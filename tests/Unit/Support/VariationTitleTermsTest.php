<?php
/**
 * The WooCommerce versions whose variations ask a term for each attribute in their names, told in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\VariationTitleTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit 2's N2-8 (D-3667): `Products` reads the terms of a batch's variations before WooCommerce 11.3
 * (D-1110), and `PlacementColdQueriesTest` allows the plugin one query more there for it (D-3648). Both wrote the
 * boundary, `'11.3'`; the test's allowance follows the code's branch only while they read it from one home.
 */
#[CoversClass( VariationTitleTerms::class )]
final class VariationTitleTermsTest extends TestCase {

	public function test_variations_ask_their_terms_before_woocommerce_11_3_alone(): void {
		self::assertTrue( VariationTitleTerms::asked( '11.2.0' ) );
		self::assertTrue( VariationTitleTerms::asked( '11.2.99' ) );
		self::assertFalse( VariationTitleTerms::asked( '11.3' ) );
		self::assertFalse( VariationTitleTerms::asked( '11.3.0' ) );
		self::assertFalse( VariationTitleTerms::asked( '11.3.1' ) );
		self::assertFalse( VariationTitleTerms::asked( '12.0.0' ) );
	}

	public function test_the_boundary_is_written_in_one_place(): void {
		$written = array_values( array_filter( array( ...SourceCode::files(), ...SourceCode::files( 'tests' ) ), static fn( string $file ): bool => str_contains( SourceCode::code( $file ), "'11.3'" ) && ! str_ends_with( $file, 'VariationTitleTermsTest.php' ) ) );
		self::assertSame( array( 'src/Support/VariationTitleTerms.php' ), $written );
		self::assertStringContainsString( 'VariationTitleTerms::asked( WC_VERSION )', SourceCode::code( 'src/Adapter/Products.php' ) );
		self::assertStringContainsString( 'VariationTitleTerms::asked( WC()->version )', SourceCode::code( 'tests/Integration/PlacementColdQueriesTest.php' ) );
	}
}
