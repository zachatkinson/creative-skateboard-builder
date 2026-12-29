<?php
/**
 * SheetSize.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SheetSize;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Unread;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * O19 (D-1701, D-1952): a grip sheet sized "9 × 33 in" in one attribute gives both its sizes, `grip_width` the
 * smaller and `grip_length` the larger, whichever of the two the attribute is mapped to. A single size stays one, and
 * any other spec reads the value as it did.
 */
final class SheetSizeTest extends TestCase {

	/**
	 * The map of an attribute to a spec, with a unit.
	 *
	 * @param string $spec The spec's key.
	 * @param string $unit The unit, or '' for the spec's own.
	 */
	private static function map( string $spec, string $unit = '' ): AttributeMap {
		$map = AttributeMap::read(
			array(
				'attribute' => 'pa_size',
				'spec'      => $spec,
				'unit'      => $unit,
			)
		);
		self::assertNotNull( $map );
		return $map;
	}

	/**
	 * The readings as key, the index's text and the attribute named.
	 *
	 * @param list<Reading|Unread> $readings The readings.
	 * @return list<array{string, string, string}>
	 */
	private static function said( array $readings ): array {
		return array_map(
			static fn( Reading|Unread $reading ): array => $reading instanceof Reading
				? array( $reading->key->value, $reading->text, $reading->origin->value . ':' . $reading->ref )
				: array( 'unread:' . $reading->key, $reading->reason, $reading->origin->value . ':' . $reading->ref ),
			$readings
		);
	}

	/**
	 * @return iterable<string, array{string, string, string, list<array{string, string}>}>
	 */
	public static function sheets(): iterable {
		$both = array( array( 'grip_width', '9' ), array( 'grip_length', '33' ) );
		yield 'times, a unit after both' => array( 'grip_width', '', '9 × 33 in', $both );
		yield 'an x with no spaces, inch marks' => array( 'grip_width', '', '9x33"', $both );
		yield 'by' => array( 'grip_width', '', '9 by 33 in', $both );
		yield 'a capital X, a unit on each' => array( 'grip_length', '', '9 in X 33 in', $both );
		yield 'the length first' => array( 'grip_length', '', '33 × 9 in', $both );
		yield 'a unit on the first alone' => array( 'grip_width', '', '9″ x 33', $both );
		yield 'an asterisk, no unit' => array( 'grip_width', '', '9*33', $both );
		yield 'a fraction' => array( 'grip_width', '', '9 1/2 × 33 in', array( array( 'grip_width', '9.5' ), array( 'grip_length', '33' ) ) );
		yield 'millimetres marked' => array( 'grip_width', '', '254 × 838.2 mm', array( array( 'grip_width', '10' ), array( 'grip_length', '33' ) ) );
		yield 'the map\'s unit for unmarked numbers' => array( 'grip_length', 'mm', '254 x 838.2', array( array( 'grip_width', '10' ), array( 'grip_length', '33' ) ) );
		yield 'a square sheet' => array( 'grip_width', '', '11 × 11 in', array( array( 'grip_width', '11' ), array( 'grip_length', '11' ) ) );
		yield 'a decimal comma' => array( 'grip_width', '', '9,5 × 33', array( array( 'grip_width', '9.5' ), array( 'grip_length', '33' ) ) );
	}

	/**
	 * @param string                      $spec     The spec the attribute is mapped to.
	 * @param string                      $unit     The map's unit.
	 * @param string                      $text     The attribute's value.
	 * @param list<array{string, string}> $expected Each reading's key and value.
	 */
	#[DataProvider( 'sheets' )]
	public function test_a_sheet_sized_in_one_attribute_gives_its_width_and_length( string $spec, string $unit, string $text, array $expected ): void {
		$read = self::said( SheetSize::readings( self::map( $spec, $unit ), $text, 'pa_size', ',' ) );
		self::assertSame(
			array_map( static fn( array $one ): array => array( $one[0], self::indexed( $one[1] ), 'attribute:pa_size' ), $expected ),
			$read
		);
	}

	public function test_the_shops_separator_is_tried_before_a_point(): void {
		// A separator that is also a fraction's slash reads "9/5" as nine and a half before a point's reading, 1.8.
		self::assertSame(
			array( array( 'grip_width', self::indexed( '9.5' ), 'attribute:pa_size' ), array( 'grip_length', self::indexed( '33' ), 'attribute:pa_size' ) ),
			self::said( SheetSize::readings( self::map( 'grip_width' ), ' 9/5 × 33 in ', 'pa_size', '/' ) )
		);
	}

	public function test_a_single_size_stays_one(): void {
		self::assertSame( array( array( 'grip_width', self::indexed( '9' ), 'attribute:pa_size' ) ), self::said( SheetSize::readings( self::map( 'grip_width' ), '9 in', 'pa_size', '.' ) ) );
		self::assertSame( array( array( 'grip_length', self::indexed( '33' ), 'attribute:pa_size' ) ), self::said( SheetSize::readings( self::map( 'grip_length' ), '33"', 'pa_size', '.' ) ) );
	}

	public function test_another_spec_reads_the_value_as_it_did(): void {
		foreach ( array( '9 × 33 in', '8.25', 'raw' ) as $text ) {
			self::assertEquals(
				array( Reading::typed( self::map( 'deck_width' )->spec, $text, Origin::Attribute, 'pa_size', '.' ) ),
				SheetSize::readings( self::map( 'deck_width' ), $text, 'pa_size', '.' ),
				$text
			);
		}
		self::assertEquals(
			array( Reading::typed( self::map( 'baseplate' )->spec, 'Griptape 9 x 33', Origin::Attribute, 'pa_size', '.' ) ),
			SheetSize::readings( self::map( 'baseplate' ), 'Griptape 9 x 33', 'pa_size', '.' ),
			'a choice keeps its text'
		);
	}

	public function test_two_sizes_that_do_not_read_are_one_value_that_does_not(): void {
		foreach ( array( '9 × big', 'nine by 33', '× 33', '9 ×', 'Mob 9 x 33' ) as $text ) {
			$read = SheetSize::readings( self::map( 'grip_width' ), $text, 'pa_size', '.' );
			self::assertCount( 1, $read, $text );
			self::assertInstanceOf( Unread::class, $read[0], $text );
			self::assertSame( array( 'grip_width', $text ), array( $read[0]->key, $read[0]->text ), $text . ' is unread as the attribute gave it' );
		}
	}

	// The 1.9.0 audit's ALL-A3-3: a size of 0, or one that rounds to 0, threw InvalidSpec out of the readings, so one
	// typo'd sheet stopped the reindex's batch, the Catalogue check and the Part specs panel.
	public function test_a_size_of_0_is_one_value_that_does_not_read(): void {
		foreach ( array( '0 x 33', '9 x 0', '0.00001 x 33 in', '33 × 0 in' ) as $text ) {
			foreach ( array( 'grip_width', 'grip_length' ) as $spec ) {
				$read = SheetSize::readings( self::map( $spec ), $text, 'pa_size', '.' );
				self::assertSame( array( array( 'unread:' . $spec, 'spec_not_positive', 'attribute:pa_size' ) ), self::said( $read ), $text );
				self::assertInstanceOf( Unread::class, $read[0] );
				self::assertSame( $text, $read[0]->text, $text . ' is unread as the attribute gave it' );
			}
		}
	}

	// The 1.14.0 whole read's DOM-18: a sheet's size reads with the shop's separator and then a point, as
	// Reading::typed() reads a size alone. Each size of a pair reads as it would typed alone, in a comma shop and a
	// point shop, so the two reads never drift apart.
	public function test_each_size_of_a_pair_reads_as_the_size_typed_alone(): void {
		foreach ( array( ',', '.' ) as $separator ) {
			foreach ( array( '8,5', '8.5', '8,25', '8.25', '9', '1.000,5', '1,000.5' ) as $size ) {
				$alone = Reading::typed( self::map( 'grip_width' )->spec, $size, Origin::Attribute, 'pa_size', $separator, self::map( 'grip_width' )->unit );
				$read  = SheetSize::readings( self::map( 'grip_width' ), $size . ' x 2000', 'pa_size', $separator );
				$label = $size . ' with "' . $separator . '"';
				if ( ! $alone instanceof Reading ) {
					self::assertCount( 1, $read, $label . ' does not read alone, so the pair is not two sizes' );
					continue;
				}
				self::assertCount( 2, $read, $label );
				self::assertInstanceOf( Reading::class, $read[0], $label );
				self::assertSame( array( 'grip_width', $alone->text ), array( $read[0]->key->value, $read[0]->text ), $label );
			}
		}
	}

	/**
	 * A value in inches as the index stores it.
	 *
	 * @param string $inches The inches, as a decimal.
	 */
	private static function indexed( string $inches ): string {
		$reading = Reading::typed( self::map( 'grip_width' )->spec, $inches, Origin::Attribute, 'pa_size', '.' );
		self::assertInstanceOf( Reading::class, $reading );
		return $reading->text;
	}
}
