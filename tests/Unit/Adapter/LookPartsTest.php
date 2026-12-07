<?php
/**
 * A part's look assembled from what the shop holds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\LookParts;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): WooPartLooks' rules for a look's values, their names and its order (D-661).
 */
#[CoversClass( LookParts::class )]
final class LookPartsTest extends TestCase {

	public function test_a_variations_values_are_those_it_was_chosen_by_then_its_products_it_is_not_chosen_by(): void {
		$asked = array();
		$slugs = static function ( string $name, array $slugs ) use ( &$asked ): \Closure {
			return static function () use ( $name, $slugs, &$asked ): array {
				$asked[] = $name;
				return $slugs;
			};
		};
		$held  = array(
			array( 'pa_size', true, true, $slugs( 'pa_size', array( '8-0', '8-25' ) ) ),
			array( 'pa_shape', true, true, $slugs( 'pa_shape', array( 'popsicle' ) ) ),
			array( 'pa_brand', true, false, $slugs( 'pa_brand', array( 'acme' ) ) ),
			array( 'Colour', false, false, $slugs( 'Colour', array( 'red' ) ) ),
			array( 'pa_none', true, false, $slugs( 'pa_none', array() ) ),
		);

		self::assertSame(
			array(
				'pa_size'  => array( '8-25' ),
				'pa_brand' => array( 'acme' ),
			),
			LookParts::attributes(
				true,
				array(
					'pa_size'  => '8-25',
					'pa_shape' => '',
					'colour'   => 'red',
					7          => 'seven',
					'pa_odd'   => array( 'x' ),
				),
				$held
			)
		);
		self::assertSame( array( 'pa_brand', 'pa_none' ), $asked, 'only what is shown is read' );
	}

	public function test_a_products_values_are_all_its_own_taxonomies_and_none_chosen(): void {
		$held = array(
			array( 'pa_size', true, true, static fn(): array => array( '8-0', '8-25' ) ),
			array( 'pa_brand', true, false, static fn(): array => array( 'acme' ) ),
		);

		self::assertSame(
			array(
				'pa_size'  => array( '8-0', '8-25' ),
				'pa_brand' => array( 'acme' ),
			),
			LookParts::attributes( false, array( 'pa_size' => '8-25' ), $held )
		);
		self::assertSame( array( 'pa_size' => array( '8-0', '8-25' ) ), LookParts::attributes( false, 'none', array_slice( $held, 0, 1 ) ) );
		self::assertSame( array(), LookParts::attributes( true, 'none', array_slice( $held, 0, 1 ) ), 'a variation that says none of its own' );
	}

	public function test_each_value_held_is_asked_for_once_and_named_by_its_term_or_its_slug(): void {
		$looks = array(
			4 => array(
				'attributes' => array(
					'pa_size'  => array( '8-0', '8' ),
					'pa_brand' => array( 'acme' ),
				),
				'labels'     => array(),
			),
			5 => array(
				'attributes' => array( 'pa_size' => array( '8-0' ) ),
				'labels'     => array(),
			),
			6 => array(
				'attributes' => array(),
				'labels'     => array(),
			),
		);

		self::assertSame(
			array(
				'pa_size'  => array( '8-0', '8' ),
				'pa_brand' => array( 'acme' ),
			),
			LookParts::asked( $looks )
		);
		self::assertSame( array(), LookParts::asked( array() ) );
		$named = LookParts::named( $looks, array( 'pa_size' => array( '8-0' => '8.0"' ) ) );
		self::assertSame(
			array(
				'pa_size'  => array(
					'8-0' => '8.0"',
					'8'   => '8',
				),
				'pa_brand' => array( 'acme' => 'acme' ),
			),
			$named[4]['labels']
		);
		self::assertSame( array( 'pa_size' => array( '8-0' => '8.0"' ) ), $named[5]['labels'] );
		self::assertSame( array(), $named[6]['labels'] );
		self::assertSame( $looks[4]['attributes'], $named[4]['attributes'] );
	}

	public function test_the_looks_go_in_the_parts_order_with_their_products_menu_order_and_a_part_with_none_is_left_out(): void {
		$fact  = new LookFact( 4, 40, 400, 'Deck', array( 'pa_size' => array( '8' ) ), array( 'pa_size' => array( '8' => '8"' ) ), true, 12, 1700 );
		$other = new LookFact( 5, 50, 0, 'Wheels', array(), array(), false, 0, 1600, 9 );

		$ordered = LookParts::ordered( array( 5, 7, 4 ), array( 4 => $fact, 5 => $other ), static fn( int $id ): int => $id * 10 );

		self::assertSame( array( 5, 4 ), array_keys( $ordered ) );
		self::assertEquals( new LookFact( 4, 40, 400, 'Deck', array( 'pa_size' => array( '8' ) ), array( 'pa_size' => array( '8' => '8"' ) ), true, 12, 1700, 40 ), $ordered[4] );
		self::assertSame( 50, $ordered[5]->menuOrder );
	}
}
