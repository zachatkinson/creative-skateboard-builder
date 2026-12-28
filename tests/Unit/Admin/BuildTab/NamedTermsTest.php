<?php
/**
 * The terms the Build tab names, for one read.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\NamedTerms;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-A-6 (D-3313): every term the Slots card names, each once, so the tab reads them together.
 * BuildTabQueriesTest counts the queries.
 */
final class NamedTermsTest extends TestCase {

	public function test_each_slots_categories_brands_and_attribute_values_once_each(): void {
		$slots = array(
			'slots' => array(
				array(
					'sources' => array(
						'categories' => array( 11, 12 ),
						'brands'     => array( 13 ),
						'attributes' => array(
							array(
								'taxonomy' => 'pa_width',
								'terms'    => array( 14, 11 ),
							),
							array( 'taxonomy' => 'pa_ply' ),
							'not an attribute',
						),
					),
				),
				array( 'sources' => array( 'brands' => array( 'a' => 21 ) ) ),
				array( 'sources' => array( 'brands' => array( 'a' => 22 ) ) ),
				'not a row',
			),
		);
		self::assertSame( array( 11, 12, 13, 14, 21, 22 ), NamedTerms::ids( $slots ) );
	}

	public function test_only_whole_numbers_above_zero_as_the_cards_name_them(): void {
		$slots = array(
			'slots' => array(
				array(
					'sources' => array(
						'categories' => 'typed',
						'brands'     => array( '7', 0, -1, 5 ),
						'attributes' => array( array( 'terms' => array( 1, 'x' ) ) ),
					),
				),
				array( 'sources' => 'typed' ),
				array( 'sources' => array( 'attributes' => 'typed' ) ),
			),
		);
		self::assertSame( array( 5, 1 ), NamedTerms::ids( $slots ) );
		self::assertSame( array(), NamedTerms::ids( null ) );
	}
}
