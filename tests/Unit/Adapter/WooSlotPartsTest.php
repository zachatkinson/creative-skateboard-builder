<?php
/**
 * A slot's parts from its sources' rows.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\WooKits;
use CreativeBranding\SkateboardBuilder\Adapter\WooSlotParts;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): which of the rows a slot's sources found are its parts, a variation held to the attributes the slot
 * narrows its found products by; the terms' slugs are WordPress's, answered here by the shim.
 */
#[CoversClass( WooSlotParts::class )]
final class WooSlotPartsTest extends TestCase {

	// Cleared before as well as after, so a record a test reads exactly holds its own calls alone (ALL-K-5).
	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_terms'], $GLOBALS['cbuild_test_term_queries'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_terms'], $GLOBALS['cbuild_test_term_queries'] );
	}

	/**
	 * The deck slot's sources.
	 *
	 * @param array<string, mixed> $sources The slot's `sources` object.
	 */
	private static function sources( array $sources ): SlotSources {
		$document                        = KitDocuments::slots();
		$document['slots'][0]['sources'] = $sources;
		$slot                            = Slots::fromDocument( $document )->get( 'deck' );
		self::assertNotNull( $slot );
		return $slot->sources;
	}

	/**
	 * A part's row.
	 *
	 * @param int                          $id         The part.
	 * @param int                          $of         Its product, for a variation.
	 * @param array<string, string>        $attributes Its attributes' slugs.
	 * @param bool                         $sellable   Whether it can be sold.
	 */
	private static function fact( int $id, int $of = 0, array $attributes = array(), bool $sellable = true ): PartFact {
		return new PartFact( $id, $of, $sellable, 'brand-' . $id, 100 + $id, 0 === $id % 2, $id * 3, $attributes, array(), 1_800_000_000, $id + 7 );
	}

	/**
	 * Each part's id, in order.
	 *
	 * @param list<Part> $parts The parts.
	 * @return list<int>
	 */
	private static function ids( array $parts ): array {
		return array_map( static fn( Part $part ): int => $part->id, $parts );
	}

	public function test_a_found_products_variations_are_held_to_the_slots_attributes_and_a_listed_products_are_not(): void {
		$GLOBALS['cbuild_test_terms'] = array( 5 => 'small' );
		$sources                      = self::sources(
			array(
				'categories' => array( 3 ),
				'products'   => array( 20 ),
				'attributes' => array(
					array(
						'taxonomy' => 'pa_size',
						'terms'    => array( 5 ),
					),
				),
			)
		);
		$facts                        = array(
			21 => self::fact( 21, 20, array( 'pa_size' => 'large' ) ),
			10 => self::fact( 10 ),
			11 => self::fact( 11, 10, array( 'pa_size' => 'small' ) ),
			12 => self::fact( 12, 10, array( 'pa_size' => 'large' ) ),
			13 => self::fact( 13, 10 ),
			20 => self::fact( 20 ),
			22 => self::fact( 22, 20, array(), false ),
			40 => self::fact( 40 ),
		);

		$parts = WooSlotParts::of( $sources, array( 10 ), $facts );

		self::assertSame( array( 10, 11, 13, 20, 21 ), self::ids( $parts ), 'the large variation of a found product is not the slot\'s; any variation of a listed one is, but one not for sale; a row nothing found is no part' );
		self::assertEquals( new Part( 11, 'brand-11', $parts[1]->specs, 111, false, 33, 18 ), $parts[1] );
		self::assertSame( array( 13, 20 ), array( $parts[2]->id, $parts[3]->id ) );
		self::assertSame( array( true, 60, 27 ), array( $parts[3]->inStock, $parts[3]->stock, $parts[3]->rank ) );
	}

	public function test_a_product_both_found_and_listed_gives_every_variation_once(): void {
		$GLOBALS['cbuild_test_terms'] = array( 5 => 'small' );
		$sources                      = self::sources(
			array(
				'categories' => array( 3 ),
				'products'   => array( 10 ),
				'attributes' => array(
					array(
						'taxonomy' => 'pa_size',
						'terms'    => array( 5 ),
					),
				),
			)
		);
		$facts                        = array(
			10 => self::fact( 10 ),
			11 => self::fact( 11, 10, array( 'pa_size' => 'small' ) ),
			12 => self::fact( 12, 10, array( 'pa_size' => 'large' ) ),
		);
		self::assertSame( array( 10, 11, 12 ), self::ids( WooSlotParts::of( $sources, array( 10 ), $facts ) ) );
	}

	public function test_no_more_parts_than_a_slot_holds_are_given_the_lowest_ids_first(): void {
		$sources = self::sources( array( 'categories' => array( 3 ) ) );
		$facts   = array();
		foreach ( range( WooKits::MAX_PARTS + 1, 1 ) as $id ) {
			$facts[ $id ] = self::fact( $id );
		}
		$parts = WooSlotParts::of( $sources, range( 1, WooKits::MAX_PARTS + 1 ), $facts );
		self::assertCount( WooKits::MAX_PARTS, $parts );
		self::assertSame( 1, $parts[0]->id );
		self::assertSame( WooKits::MAX_PARTS, $parts[ WooKits::MAX_PARTS - 1 ]->id );
	}

	public function test_a_part_listed_or_whose_product_is_listed_or_found_with_its_attributes_held_is_taken(): void {
		$sources = self::sources( array( 'products' => array( 20 ) ) );
		self::assertTrue( WooSlotParts::takes( $sources, 20, 20, array(), array(), array() ), 'listed' );
		self::assertTrue( WooSlotParts::takes( $sources, 21, 20, array(), array(), array() ), 'its product listed' );
		self::assertTrue( WooSlotParts::takes( $sources, 20, 9, array(), array(), array() ), 'itself listed, whatever its owner' );
		self::assertTrue( WooSlotParts::takes( $sources, 31, 30, array( 'pa_size' => 'small' ), array( 30 ), array( 'pa_size' => array( 'small' ) ) ), 'found, and holds to the attributes' );
		self::assertFalse( WooSlotParts::takes( $sources, 31, 30, array( 'pa_size' => 'large' ), array( 30 ), array( 'pa_size' => array( 'small' ) ) ), 'found, and does not' );
		self::assertFalse( WooSlotParts::takes( $sources, 31, 30, array( 'pa_size' => 'small' ), array( 32 ), array( 'pa_size' => array( 'small' ) ) ), 'not found' );
		self::assertFalse( WooSlotParts::takes( $sources, 31, 30, array(), array(), array() ), 'neither' );
	}

	public function test_a_part_holds_to_every_attribute_it_has_a_value_of_or_leaves_at_any(): void {
		self::assertTrue( WooSlotParts::holdsTo( array(), array() ) );
		self::assertTrue( WooSlotParts::holdsTo( array( 'pa_size' => 'small' ), array( 'pa_size' => array( 'large', 'small' ) ) ) );
		self::assertTrue( WooSlotParts::holdsTo( array( 'pa_size' => '' ), array( 'pa_size' => array( 'small' ) ) ), 'any' );
		self::assertTrue( WooSlotParts::holdsTo( array(), array( 'pa_size' => array( 'small' ) ) ), 'none said' );
		self::assertFalse( WooSlotParts::holdsTo( array( 'pa_size' => 'large' ), array( 'pa_size' => array( 'small' ) ) ) );
		self::assertFalse( WooSlotParts::holdsTo( array( 'pa_size' => 'small', 'pa_colour' => 'red' ), array( 'pa_size' => array( 'small' ), 'pa_colour' => array( 'blue' ) ) ), 'every attribute' );
	}

	public function test_each_attributes_terms_are_asked_for_their_slugs_and_one_with_none_is_not_asked(): void {
		$GLOBALS['cbuild_test_terms'] = static fn( array $args ): array => 'pa_size' === $args['taxonomy'] ? array( 5 => 'small', 6 => 7 ) : array( 9 => 'red' );
		$slugged                      = WooSlotParts::slugged(
			array(
				array(
					'taxonomy' => 'pa_size',
					'terms'    => array( 5, 6 ),
				),
				array(
					'taxonomy' => 'pa_grit',
					'terms'    => array(),
				),
				array(
					'taxonomy' => 'pa_colour',
					'terms'    => array( 9 ),
				),
			)
		);
		self::assertSame(
			array(
				'pa_size'   => array( 'small', '7' ),
				'pa_colour' => array( 'red' ),
			),
			$slugged
		);
		self::assertSame(
			array(
				array(
					'taxonomy'   => 'pa_size',
					'include'    => array( 5, 6 ),
					'fields'     => 'id=>slug',
					'hide_empty' => false,
				),
				array(
					'taxonomy'   => 'pa_colour',
					'include'    => array( 9 ),
					'fields'     => 'id=>slug',
					'hide_empty' => false,
				),
			),
			$GLOBALS['cbuild_test_term_queries']
		);
	}
}
