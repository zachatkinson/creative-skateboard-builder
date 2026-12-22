<?php
/**
 * The index's and the cards' answer to "is a post of this type a part", from one home.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\WooPartCatalogue;
use CreativeBranding\SkateboardBuilder\Support\PartTerms;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's W5-2: `WooPartCatalogue::holds()`, which the index's triggers ask, wrote the part's post types
 * apart from `PartTerms::isPart()`, which the cards' hooks ask. A third part type would have moved one and not the other.
 */
final class PartTypesTest extends TestCase {

	/**
	 * @return iterable<string, array{string, bool}>
	 */
	public static function types(): iterable {
		yield 'a product' => array( 'product', true );
		yield 'a variation' => array( 'product_variation', true );
		yield 'a page' => array( 'page', false );
		yield 'a post' => array( 'post', false );
		yield 'an attachment' => array( 'attachment', false );
		yield 'nothing' => array( '', false );
	}

	#[DataProvider( 'types' )]
	public function test_the_catalogue_holds_a_type_where_the_cards_call_it_a_part( string $type, bool $part ): void {
		self::assertSame( $part, PartTerms::isPart( $type ) );
		self::assertSame( PartTerms::isPart( $type ), ( new WooPartCatalogue() )->holds( $type ) );
	}
}
