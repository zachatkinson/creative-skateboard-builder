<?php
/**
 * An attribute's taxonomy, as WooCommerce names it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeTaxonomy;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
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
		// The kits' cache is WooKitCache's from 1.10.0 (ALL-E4, D-2982), so the term's rule is asked there.
		self::assertSame( array( 'Adapter/WooKitCache.php', 'Hooks/CardHooks.php' ), SourceCode::holding( 'PartTerms::inRows(' ) );
		// Every file of src/, read by SourceCode, where a hand list of eight was (the 1.11.0 release audit's ALL-K-1 and
		// ALL-K4-10). PartTerms writes the prefix of its own on purpose: the support layer may not read the domain
		// (deptrac), and PartTermsTest holds its copy to AttributeTaxonomy::is() (D-2347).
		self::assertSame( array( 'Domain/Spec/AttributeTaxonomy.php', 'Support/PartTerms.php' ), SourceCode::holding( "'pa_'" ) );
	}
}
