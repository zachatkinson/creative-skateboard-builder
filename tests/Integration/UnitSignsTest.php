<?php
/**
 * A measure typed with the unit's sign the admin shows after its field, in the site's language.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SentFields;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Service\TypedChart;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S10-9: the admin draws "po" after an inch field in French, and the parser, which knows `"`, `in`
 * and `mm`, refused "8,25 po". The sign as the admin shows it is read as its unit wherever a typed measure comes in:
 * the Build tab's fields, a part's specs and a maker's chart.
 */
final class UnitSignsTest extends IntegrationTestCase {

	public static function french( string $translation, string $text, string $context ): string {
		return match ( $context ) {
			'inches, in the label of a field' => 'po',
			'millimetres, in the label of a field' => 'mm',
			default => $translation,
		};
	}

	public function set_up(): void {
		parent::set_up();
		add_filter( 'gettext_with_context_creative-skateboard-builder', array( self::class, 'french' ), 10, 3 );
	}

	public function tear_down(): void {
		remove_filter( 'gettext_with_context_creative-skateboard-builder', array( self::class, 'french' ), 10 );
		parent::tear_down();
	}

	public function test_a_measure_typed_with_the_french_sign_reads_as_its_unit(): void {
		self::assertSame( '8.25', SentFields::measure( '8,25 po', Unit::Inch, ',' ), 'the Build tab' );
		self::assertSame( '8.25', SentFields::measure( "8,25\u{00A0}po", Unit::Inch, ',' ), 'after a no-break space' );
		self::assertSame( '8.25', SentFields::measure( '8,25PO', Unit::Inch, ',' ) );
		self::assertSame( 'po', SentFields::measure( 'po', Unit::Inch, ',' ), 'a sign alone is no measure' );

		$writer = new SpecWriter( $this->service( SpecTables::class ) );
		$draft  = $writer->draft( array( 'deck_width' => '8,25 po' ), array(), ',' );
		self::assertSame( array(), $draft->problems, 'a part\'s specs' );
		self::assertSame( $writer->draft( array( 'deck_width' => '8,25' ), array(), ',' )->fields, $draft->fields, 'as the number alone' );

		$chart = TypedChart::read( array( array( 'size' => 'M', 'specs' => array( 'deck_min' => '8 po', 'deck_max' => '8,5 po' ) ) ), ',' );
		self::assertSame( array(), $chart->problems, 'a maker\'s chart' );
		// And each reads as its number alone, 8 and 8.5 (TINT-32).
		$plain = TypedChart::read( array( array( 'size' => 'M', 'specs' => array( 'deck_min' => '8', 'deck_max' => '8,5' ) ) ), ',' );
		self::assertNotSame( array(), $plain->rows );
		self::assertEquals( $plain->rows, $chart->rows, 'as the numbers alone' );
	}
}
