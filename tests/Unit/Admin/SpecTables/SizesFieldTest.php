<?php
/**
 * A maker's chart's sizes as the admin kit's list.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\SizesField;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Words\RangeWords;
use PHPUnit\Framework\TestCase;

/**
 * X-1 (D-1295): the deck range's column says its two ends in the builder's one range pattern, written in `RangeWords` alone.
 * C-58: a figure's choices and a label with its unit are each made in one place, for the kit's columns and the form
 * with no script alike.
 */
final class SizesFieldTest extends TestCase {

	public function test_the_deck_range_is_said_in_the_one_range_pattern_written_in_words_alone(): void {
		$field = SizesField::of( array() )['field']->toArray();
		self::assertSame( RangeWords::of( '%1$s', '%2$s' ), $field['range']['words']['both'] ?? null );
		$root    = dirname( __DIR__, 4 ) . '/';
		$written = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				if ( str_contains( (string) file_get_contents( (string) $file ), "'%1\$s to %2\$s'" ) ) {
					$written[] = substr( (string) $file, strlen( $root ) );
				}
			}
		}
		self::assertSame( array( 'src/Words/RangeWords.php' ), $written, 'the range pattern is written once' );
	}

	public function test_a_figures_choices_and_a_label_with_its_unit_are_each_made_once(): void {
		$columns = array();
		foreach ( SizesField::of( array() )['field']->toArray()['columns'] as $column ) {
			$columns[ $column['id'] ] = $column;
		}
		foreach ( SizesField::drawn() as $key => $drawn ) {
			$choices = SizesField::choices( SpecKey::from( $key ) );
			self::assertSame( $choices, $drawn['choices'], $key );
			if ( array() !== $choices ) {
				$elements = array_column( $columns[ $key ]['elements'] ?? array(), 'label', 'value' );
				self::assertSame( array( '' => 'Not set' ) + $choices, $elements, $key );
			}
		}
		self::assertContains( SpecKey::Baseplate->value, array_keys( SizesField::drawn() ), 'the form with no script draws the figures' );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Admin\Labels::field( SpecKey::Baseplate ), SizesField::drawn()[ SpecKey::Baseplate->value ]['label'] ?? null );
		self::assertSame( array( 'new_school' => 'New school', 'old_school' => 'Old school', 'both' => 'Both' ), SizesField::choices( SpecKey::Baseplate ) );
		self::assertSame( array(), SizesField::choices( SpecKey::AxleWidth ) );
		self::assertSame( 'Axle (in)', SizesField::withUnit( 'Axle', SpecKey::AxleWidth ) );
		self::assertSame( 'Deck range (in)', SizesField::of( array() )['field']->toArray()['range']['label'] );
	}

	/**
	 * The 1.7.0 mutation run on #218: each typed row is listed in its place, a blank one left out so a refusal names
	 * the row as the list shows it; each figure posts under the row's specs by its key, as the chart's editor reads it;
	 * a figure an import gave that no column shows rides with its row; and a size is needed.
	 */
	public function test_a_charts_rows_post_each_figure_under_its_key_and_carry_what_no_column_shows(): void {
		$made   = SizesField::of(
			array(
				array( 'size' => '', 'source' => '', 'read_on' => '', 'specs' => array() ),
				array( 'size' => '149', 'source' => 'https://maker.example/chart', 'read_on' => '2026-11-01', 'specs' => array( 'axle_width' => '8.5', 'kingpin' => 'inverted' ) ),
				array( 'size' => '139', 'source' => '', 'read_on' => '', 'specs' => array( 'deck_min' => '7.75' ) ),
			)
		);
		$field  = $made['field']->toArray();
		$posted = array_column( $field['columns'], 'name', 'id' );
		self::assertSame( array( 2 => 1, 3 => 2 ), $made['sent'], 'the second and third rows typed are the list\'s first and second' );
		self::assertSame(
			array(
				'size'         => '[size]',
				'axle_width'   => '[specs][axle_width]',
				'deck_min'     => '[specs][deck_min]',
				'deck_max'     => '[specs][deck_max]',
				'truck_height' => '[specs][truck_height]',
				'max_wheel'    => '[specs][max_wheel]',
				'baseplate'    => '[specs][baseplate]',
				'source'       => '[source]',
				'read_on'      => '[read_on]',
				'kingpin'      => '[specs][kingpin]',
			),
			$posted
		);
		self::assertSame( array( 'kingpin' ), $field['carried'] );
		self::assertSame( array( '149', '8.5', 'inverted' ), array( $field['rows'][0]['size'], $field['rows'][0]['axle_width'], $field['rows'][0]['kingpin'] ) );
		self::assertSame( array( '139', '7.75', '' ), array( $field['rows'][1]['size'], $field['rows'][1]['deck_min'], $field['rows'][1]['kingpin'] ) );
		self::assertTrue( $field['columns'][0]['rules']['required'] ?? false, 'a row needs its size' );
	}

	public function test_a_row_with_anything_typed_is_listed_and_a_figure_no_column_shows_is_carried_once(): void {
		$row  = static fn( array $typed ): array => $typed + array(
			'size'    => '',
			'source'  => '',
			'read_on' => '',
			'specs'   => array(),
		);
		$made = SizesField::of(
			array(
				$row( array( 'size' => '149' ) ),
				$row( array( 'source' => 'https://maker.example/chart' ) ),
				$row( array( 'read_on' => '2026-11-01' ) ),
				$row( array( 'specs' => array( 'kingpin' => 'inverted' ) ) ),
				$row( array( 'specs' => array( 'axle_width' => '8', 'kingpin' => 'standard' ) ) ),
				$row( array() ),
			)
		);
		self::assertSame( array( 1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5 ), $made['sent'] );
		$field = $made['field']->toArray();
		self::assertSame( array( 'kingpin' ), $field['carried'] );
		self::assertSame( array( 'inverted', 'standard' ), array( $field['rows'][3]['kingpin'], $field['rows'][4]['kingpin'] ) );
	}

	/**
	 * D-1000 and D-792: the table titles each row by its size, heads each figure short with its unit, sets the figures
	 * at their cells' end, links the source, and on a phone shows the size with its axle width.
	 */
	public function test_the_table_heads_and_sets_each_figure_and_a_phone_shows_the_size_and_axle(): void {
		$field = SizesField::of( array() )['field']->toArray();
		self::assertSame(
			array(
				'axle_width'   => 'Axle (in)',
				'deck_range'   => 'Deck (in)',
				'truck_height' => 'Height (mm)',
				'max_wheel'    => 'Wheel (mm)',
				'baseplate'    => 'Baseplate',
			),
			$field['headed']
		);
		self::assertSame( array( 'axle_width', 'deck_range', 'truck_height', 'max_wheel' ), $field['figures'] );
		self::assertSame( array( 'source' ), $field['linking'] );
		self::assertSame(
			array(
				'title'   => 'size',
				'columns' => array( 'axle_width' ),
			),
			$field['narrow']
		);
	}
}
