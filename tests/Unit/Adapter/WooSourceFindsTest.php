<?php
/**
 * What a slot's sources narrow the shop's products by.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\WooSourceFinds;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Support\BrandTaxonomy;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): the categories, the brands and each attribute with terms narrow what a slot finds, and a list left
 * empty narrows nothing. What the terms find is WordPress's, answered here by the shims.
 */
#[CoversClass( WooSourceFinds::class )]
final class WooSourceFindsTest extends TestCase {

	// Cleared before as well as after, so a record a test reads exactly holds its own calls alone (ALL-K-5).
	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_taxonomies'], $GLOBALS['cbuild_test_term_children'], $GLOBALS['cbuild_test_term_objects'], $GLOBALS['cbuild_test_objects_asked'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_taxonomies'], $GLOBALS['cbuild_test_term_children'], $GLOBALS['cbuild_test_term_objects'], $GLOBALS['cbuild_test_objects_asked'] );
	}

	/**
	 * The deck's sources.
	 *
	 * @param array<string, mixed> $sources The slot's `sources` object.
	 */
	private static function deck( array $sources ): \CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources {
		$document                        = KitDocuments::slots();
		$document['slots'][0]['sources'] = $sources;
		return Slots::fromDocument( $document )->get( 'deck' )?->sources ?? self::fail( 'no deck' );
	}

	public function test_what_is_found_is_in_every_list_a_category_with_its_children_and_sorted(): void {
		$GLOBALS['cbuild_test_taxonomies']     = array(
			'product_cat'       => true,
			BrandTaxonomy::NAME => false,
			'pa_size'           => false,
		);
		$GLOBALS['cbuild_test_term_children'] = array(
			'product_cat'       => array( 3 => array( 30, '31' ) ),
			BrandTaxonomy::NAME => array( 7 => array( 70 ) ),
		);
		$GLOBALS['cbuild_test_term_objects']  = array(
			'product_cat'       => array(
				3  => array( 12, 10 ),
				30 => array( 11, 12 ),
				31 => array( 15 ),
			),
			BrandTaxonomy::NAME => array(
				7  => array( 15, 13, 11, 12 ),
				70 => array( 10 ),
			),
			'pa_size'           => array( 5 => array( '15', 14, 12, 11 ) ),
		);
		$sources                              = self::deck(
			array(
				'categories' => array( 3, 30 ),
				'brands'     => array( 7 ),
				'attributes' => array(
					array(
						'taxonomy' => 'pa_size',
						'terms'    => array( 5 ),
					),
				),
			)
		);

		self::assertSame( array( 11, 12, 15 ), WooSourceFinds::found( $sources ) );
		self::assertSame(
			array(
				array( array( 3, 30, 31 ), 'product_cat' ),
				array( array( 7 ), BrandTaxonomy::NAME ),
				array( array( 5 ), 'pa_size' ),
			),
			$GLOBALS['cbuild_test_objects_asked'],
			'each term once, with a category\'s children, and no brand\'s'
		);
	}

	public function test_a_taxonomy_the_site_does_not_have_finds_nothing(): void {
		$GLOBALS['cbuild_test_taxonomies']    = array( 'product_cat' => false );
		$GLOBALS['cbuild_test_term_objects'] = array( 'product_cat' => array( 3 => array( 10 ) ) );
		$sources                             = self::deck(
			array(
				'categories' => array( 3 ),
				'attributes' => array(
					array(
						'taxonomy' => 'pa_gone',
						'terms'    => array( 5 ),
					),
				),
			)
		);
		self::assertSame( array(), WooSourceFinds::found( $sources ) );
		self::assertSame( array( 10 ), WooSourceFinds::found( self::deck( array( 'categories' => array( 3 ) ) ) ) );
	}

	public function test_no_more_are_found_than_a_slot_holds(): void {
		$GLOBALS['cbuild_test_taxonomies']    = array( 'product_cat' => false );
		$GLOBALS['cbuild_test_term_objects'] = array( 'product_cat' => array( 3 => range( \CreativeBranding\SkateboardBuilder\Adapter\WooKits::MAX_PARTS + 1, 1 ) ) );
		$found                               = WooSourceFinds::found( self::deck( array( 'categories' => array( 3 ) ) ) );
		self::assertSame( range( 1, \CreativeBranding\SkateboardBuilder\Adapter\WooKits::MAX_PARTS ), $found );
	}

	public function test_each_list_with_terms_narrows_and_an_empty_one_does_not(): void {
		$document                        = KitDocuments::slots();
		$document['slots'][0]['sources'] = array(
			'categories' => array( 3, 4 ),
			'products'   => array( 20 ),
			'attributes' => array(
				array(
					'taxonomy' => 'pa_size',
					'terms'    => array( 5 ),
				),
				array( 'taxonomy' => 'pa_grit' ),
				array(
					'taxonomy' => 'pa_colour',
					'terms'    => array( 8, 9 ),
				),
			),
		);
		$document['slots'][1]['sources'] = array( 'brands' => array( 7 ) );
		$slots                           = Slots::fromDocument( $document );

		self::assertSame(
			array(
				array(
					'taxonomy' => 'product_cat',
					'terms'    => array( 3, 4 ),
				),
				array(
					'taxonomy' => 'pa_size',
					'terms'    => array( 5 ),
				),
				array(
					'taxonomy' => 'pa_colour',
					'terms'    => array( 8, 9 ),
				),
			),
			WooSourceFinds::narrowing( $slots->get( 'deck' )?->sources ?? self::fail( 'no deck' ) )
		);
		self::assertSame(
			array(
				array(
					'taxonomy' => BrandTaxonomy::NAME,
					'terms'    => array( 7 ),
				),
			),
			WooSourceFinds::narrowing( $slots->get( 'trucks' )?->sources ?? self::fail( 'no trucks' ) )
		);
		self::assertSame( array(), WooSourceFinds::narrowing( $slots->get( 'wheels' )?->sources ?? self::fail( 'no wheels' ) ), 'nothing to narrow by' );
		self::assertSame( array(), WooSourceFinds::found( $slots->get( 'wheels' )?->sources ?? self::fail( 'no wheels' ) ), 'and nothing found' );
	}
}
