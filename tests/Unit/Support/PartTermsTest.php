<?php
/**
 * Which taxonomies and post types are a part's, and which status moves change one.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeTaxonomy;
use CreativeBranding\SkateboardBuilder\Support\BrandTaxonomy;
use CreativeBranding\SkateboardBuilder\Support\PartTerms;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rules Hooks\CardHooks held, where Infection reaches them (the 1.9.0 audit's ALL-H4-1, D-2324; PERF-2, D-1772).
 */
final class PartTermsTest extends TestCase {

	/**
	 * @return iterable<string, array{string, bool, bool}>
	 */
	public static function taxonomies(): iterable {
		yield 'a product category' => array( 'product_cat', true, false );
		yield 'a brand' => array( 'product_brand', true, true );
		yield 'an attribute' => array( 'pa_width', true, true );
		yield 'a blog category' => array( 'category', false, false );
		yield 'a tag' => array( 'post_tag', false, false );
		yield 'a product tag' => array( 'product_tag', false, false );
		yield 'a menu' => array( 'nav_menu', false, false );
		yield 'pa_ inside the name' => array( 'xpa_width', false, false );
		yield 'nothing' => array( '', false, false );
	}

	#[DataProvider( 'taxonomies' )]
	public function test_a_taxonomy_moves_the_parts_and_is_in_their_rows_or_not( string $taxonomy, bool $moves, bool $inRows ): void {
		self::assertSame( $moves, PartTerms::moves( $taxonomy ) );
		self::assertSame( $inRows, PartTerms::inRows( $taxonomy ) );
	}

	/**
	 * The 1.9.0 release audit's COH-B-8 (D-2347): the support layer may not read the domain, so `inRows()` writes the
	 * attribute's prefix of its own; it must say what `Domain\Spec\AttributeTaxonomy` says.
	 */
	public function test_the_rows_rule_reads_an_attribute_as_the_domain_does(): void {
		foreach ( self::taxonomies() as $name => $row ) {
			self::assertSame( BrandTaxonomy::NAME === $row[0] || AttributeTaxonomy::is( $row[0] ), PartTerms::inRows( $row[0] ), $name );
		}
	}

	public function test_a_product_and_a_variation_are_parts_types(): void {
		self::assertTrue( PartTerms::isPart( 'product' ) );
		self::assertTrue( PartTerms::isPart( 'product_variation' ) );
		self::assertFalse( PartTerms::isPart( 'post' ) );
		self::assertFalse( PartTerms::isPart( 'cbuild_graphic' ) );
		self::assertFalse( PartTerms::isPart( '' ) );
	}

	public function test_a_status_that_moved_on_a_parts_type_changes_it(): void {
		self::assertTrue( PartTerms::statusMoved( 'publish', 'draft', 'product' ) );
		self::assertTrue( PartTerms::statusMoved( 'private', 'publish', 'product_variation' ) );
		self::assertFalse( PartTerms::statusMoved( 'publish', 'publish', 'product' ), 'a save that kept the status' );
		self::assertFalse( PartTerms::statusMoved( 'publish', 'draft', 'post' ), 'a blog post' );
	}
}
