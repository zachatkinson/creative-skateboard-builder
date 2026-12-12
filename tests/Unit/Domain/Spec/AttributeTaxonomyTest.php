<?php
/**
 * An attribute's taxonomy, as WooCommerce names it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeTaxonomy;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B-8 (D-2347): the attribute's prefix was written in five places, and the rule that a
 * brand's or an attribute's term is in each part's row in two, now `Support\PartTerms::inRows()` (ALL-H4-1, D-2324).
 */
final class AttributeTaxonomyTest extends TestCase {

	public function test_an_attributes_taxonomy_is_its_name_after_the_prefix(): void {
		self::assertTrue( AttributeTaxonomy::is( 'pa_width' ) );
		self::assertFalse( AttributeTaxonomy::is( 'product_cat' ) );
		self::assertFalse( AttributeTaxonomy::is( 'xpa_width' ) );
		self::assertSame( 'width', AttributeTaxonomy::name( 'pa_width' ) );
		self::assertSame( '', AttributeTaxonomy::name( 'product_tag' ) );
	}

	public function test_no_file_writes_the_prefix_or_the_rule_of_its_own(): void {
		$root = dirname( __DIR__, 4 ) . '/src/';
		// The kits' cache is WooKitCache's from 1.10.0 (ALL-E4, D-2982), so the term's rule is asked there.
		foreach ( array( 'Hooks/CardHooks.php', 'Adapter/WooKitCache.php' ) as $file ) {
			self::assertStringContainsString( 'PartTerms::inRows(', (string) file_get_contents( $root . $file ), $file );
		}
		foreach ( array( 'Hooks/CardHooks.php', 'Adapter/WooKits.php', 'Adapter/WooKitCache.php', 'Adapter/WooPartSlots.php', 'Adapter/LookParts.php', 'Adapter/WooPartLooks.php', 'Adapter/Products.php', 'Service/SavedSources.php' ) as $file ) {
			self::assertStringNotContainsString( "'pa_'", (string) file_get_contents( $root . $file ), $file );
		}
	}
}
