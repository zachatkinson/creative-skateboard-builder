<?php
/**
 * Kits kept out of the sitemap and of product markup.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\KitVisibility;
use PHPUnit\Framework\TestCase;

final class KitVisibilityTest extends TestCase {

	private const NOT_KITS = array(
		'taxonomy' => 'product_type',
		'field'    => 'slug',
		'terms'    => array( 'cbuild_kit' ),
		'operator' => 'NOT IN',
	);

	public function test_the_products_sitemap_query_leaves_kits_out_and_keeps_what_it_asked(): void {
		$visibility = new KitVisibility( 'cbuild_kit', static fn(): array => array( 7, 9 ) );
		self::assertSame(
			array(
				'orderby'   => 'ID',
				'tax_query' => array( self::NOT_KITS ),
			),
			$visibility->sitemapQuery( array( 'orderby' => 'ID' ), 'product' )
		);

		$asked = array(
			'taxonomy' => 'product_cat',
			'terms'    => array( 4 ),
		);
		self::assertSame(
			array( 'tax_query' => array( $asked, self::NOT_KITS ) ),
			$visibility->sitemapQuery( array( 'tax_query' => array( $asked ) ), 'product' ),
			'another plugin\'s condition stays'
		);
		self::assertSame(
			array( 'tax_query' => array( self::NOT_KITS ) ),
			$visibility->sitemapQuery( array( 'tax_query' => 'not a query' ), 'product' )
		);
	}

	public function test_another_post_types_sitemap_and_what_is_not_a_query_are_left_as_they_are(): void {
		$visibility = new KitVisibility( 'cbuild_kit', static fn(): array => array( 7, 9 ) );
		$args       = array( 'orderby' => 'ID' );
		self::assertSame( $args, $visibility->sitemapQuery( $args, 'page' ) );
		self::assertSame( $args, $visibility->sitemapQuery( $args, 'product_variation' ) );
		self::assertSame( $args, $visibility->sitemapQuery( $args, null ) );
		self::assertSame( 'broken', $visibility->sitemapQuery( 'broken', 'product' ) );
		self::assertNull( $visibility->sitemapQuery( null, 'product' ) );
	}

	public function test_a_kit_has_no_markup_and_any_other_product_keeps_its_own(): void {
		$visibility = new KitVisibility( 'cbuild_kit', static fn(): array => array( 7, 9 ) );
		$markup     = array( '@type' => 'Product' );
		self::assertSame( array(), $visibility->markup( $markup, 'cbuild_kit' ) );
		self::assertSame( $markup, $visibility->markup( $markup, 'simple' ) );
		self::assertSame( $markup, $visibility->markup( $markup, '' ) );
		self::assertSame( array(), ( new KitVisibility( 'other', static fn(): array => array() ) )->markup( $markup, 'other' ), 'the type is the one it was given' );
	}

	public function test_yoasts_sitemap_is_told_each_kit_and_keeps_what_others_left_out(): void {
		$asked      = 0;
		$visibility = new KitVisibility(
			'cbuild_kit',
			static function () use ( &$asked ): array {
				++$asked;
				return array( 7, 9 );
			}
		);
		self::assertSame( 0, $asked, 'the kits are read when a sitemap is built, not on every request' );
		self::assertSame( array( 3, 7, 9 ), $visibility->excluded( array( 3, 7 ) ), 'each once, as the whole numbers Yoast compares' );
		self::assertSame( array( 7, 9 ), $visibility->excluded( array() ) );
		self::assertSame( array( 7, 9 ), $visibility->excluded( null ), 'another plugin\'s answer that is no list' );
		self::assertSame( array( 12, 7, 9 ), $visibility->excluded( array( 'x', '12', 0 ) ), 'and what is no number stops nothing after it' );
		self::assertSame( array( 7, 9 ), $visibility->excluded( array( '0.5', '-3' ) ), 'a number that is no post\'s ID is left out, not kept as 0' );
		self::assertSame( array( 4, 5, 7, 9 ), $visibility->excluded( array( 'a' => 4, 0 => 5 ) ), 'whatever the keys it came under' );
	}

	/**
	 * The 1.9.0 release audit's COH-B4-16 (D-2337): the kits' types, as `Options::productTypes()` lists them, so a
	 * second kit type is out of the sitemaps and the markup at once.
	 */
	public function test_each_of_the_kits_types_is_left_out(): void {
		$visibility = new KitVisibility( array( 'cbuild_kit', 'cbuild_deck_kit' ), static fn(): array => array() );
		$markup     = array( '@type' => 'Product' );
		self::assertSame( array(), $visibility->markup( $markup, 'cbuild_deck_kit' ) );
		self::assertSame( $markup, $visibility->markup( $markup, 'simple' ) );
		$query = $visibility->sitemapQuery( array(), 'product' );
		self::assertIsArray( $query );
		self::assertSame( array( 'cbuild_kit', 'cbuild_deck_kit' ), $query['tax_query'][0]['terms'] ?? null );
	}
}
