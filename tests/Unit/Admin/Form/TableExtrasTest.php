<?php
/**
 * What a kit table says beyond what Table describes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Admin\Form\TableExtras;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S6-1 (D-1826): the Spec tables list is a kit table, whose Delete asks first, saying what the row
 * loses, then posts the row's id through the screen's own form; an empty list offers the way to add one; and "Parts
 * using it" is headed short.
 */
final class TableExtrasTest extends TestCase {

	/**
	 * A table of two charts.
	 */
	private static function charts(): Table {
		return Table::of(
			'cbuild-charts',
			'Charts',
			array(
				'maker' => 'Maker',
				'parts' => 'Parts using it',
			)
		)->listed(
			array(
				array(
					'id'    => '7',
					'maker' => 'Independent',
					'parts' => '2',
				),
				array(
					'id'    => '8',
					'maker' => 'Thunder',
					'parts' => '0',
				),
			)
		);
	}

	/**
	 * An asking action's words.
	 *
	 * @return array{label: string, gone: string, confirm: string, keep: string}
	 */
	private static function words(): array {
		return array(
			'label'   => 'Delete',
			'gone'    => 'A deleted chart cannot be brought back.',
			'confirm' => 'Delete the chart',
			'keep'    => 'Keep it',
		);
	}

	public function test_a_row_action_asks_first_with_the_rows_own_words_then_posts_its_id_through_the_screens_form(): void {
		$described = TableExtras::of( self::charts() )->asks(
			'cbuild-chart-delete',
			'cbuild_table',
			array(
				'7' => array(
					'question' => 'Delete the chart Independent?',
					'said'     => '2 parts name this chart and will lose its figures.',
				),
			),
			self::words()
		)->toArray();
		self::assertSame(
			array(
				'form'     => 'cbuild-chart-delete',
				'field'    => 'cbuild_table',
				'question' => 'question',
				'said'     => 'said',
				'words'    => self::words(),
			),
			$described['asks'] ?? null
		);
		self::assertSame(
			array(
				array(
					'id'       => '7',
					'maker'    => 'Independent',
					'parts'    => '2',
					'question' => 'Delete the chart Independent?',
					'said'     => '2 parts name this chart and will lose its figures.',
				),
				array(
					'id'       => '8',
					'maker'    => 'Thunder',
					'parts'    => '0',
					'question' => '',
					'said'     => '',
				),
			),
			$described['rows'],
			'each row carries its own question, and a row with none says nothing'
		);
		self::assertSame( self::charts()->toArray()['columns'], $described['columns'], 'the columns as the table gave them' );
	}

	public function test_each_step_leaves_the_table_it_was_called_on_as_it_was(): void {
		$plain = TableExtras::of( self::charts() );
		$plain->asks( 'f', 'x', array(), self::words() );
		$plain->offers( 'Add a chart', '#cbuild-add' );
		$plain->sortedBy( 'maker', array( '7' => 'a' ) );
		$plain->headed( 'parts', 'Parts' );
		self::assertSame( self::charts()->toArray(), $plain->toArray() );
	}

	public function test_with_nothing_more_the_description_is_the_tables_own(): void {
		self::assertSame( self::charts()->toArray(), TableExtras::of( self::charts() )->toArray() );
	}

	public function test_an_empty_table_offers_the_way_to_add_its_first_row(): void {
		self::assertSame(
			array(
				'label' => 'Add a chart',
				'link'  => '#cbuild-add',
			),
			TableExtras::of( self::charts() )->offers( 'Add a chart', '#cbuild-add' )->toArray()['offer'] ?? null
		);
	}

	// D-1826: Read on shows the day as the site writes it, and sorts by the day as kept.
	public function test_a_column_is_sorted_by_a_value_each_row_keeps_beside_its_words(): void {
		$described = TableExtras::of( self::charts() )->sortedBy(
			'maker',
			array(
				'7' => 'independent',
				'8' => 'thunder',
			)
		)->toArray();
		$columns   = $described['columns'];
		$rows      = $described['rows'];
		self::assertIsArray( $columns );
		self::assertIsArray( $rows );
		self::assertSame( 'sort-maker', $columns[0]['sortBy'] ?? null );
		self::assertArrayNotHasKey( 'sortBy', (array) $columns[1] );
		self::assertSame( 'independent', $rows[0]['sort-maker'] ?? null );
		self::assertSame( 'Independent', $rows[0]['maker'] ?? null, 'the words shown are as they were' );
		self::assertSame( 'thunder', $rows[1]['sort-maker'] ?? null );
		self::assertSame( '', TableExtras::of( self::charts() )->sortedBy( 'maker', array() )->toArray()['rows'][0]['sort-maker'] ?? null, 'a row with no value sorts as nothing' );
	}

	public function test_a_column_is_headed_short_and_keeps_its_whole_name(): void {
		$plain = TableExtras::of( self::charts() );
		$short = $plain->headed( 'parts', 'Parts' );
		$cols  = $short->toArray()['columns'];
		self::assertIsArray( $cols );
		self::assertSame( 'Parts', $cols[1]['short'] ?? null );
		self::assertSame( 'Parts using it', $cols[1]['label'] ?? null );
		self::assertArrayNotHasKey( 'short', (array) $cols[0] );
		self::assertSame( self::charts()->toArray(), $plain->toArray(), 'the copy it was called on is as it was' );
	}

	/**
	 * Steps the table refuses, and what each refusal names.
	 *
	 * @return array<string, array{0: \Closure(TableExtras): mixed, 1: string}>
	 */
	public static function refused(): array {
		return array(
			'an asking action with no form'          => array( static fn( TableExtras $t ) => $t->asks( '', 'x', array(), self::words() ), 'needs the form and its field' ),
			'an asking action with no field'         => array( static fn( TableExtras $t ) => $t->asks( 'f', '', array(), self::words() ), 'needs the form and its field' ),
			'an offer with no link'                  => array( static fn( TableExtras $t ) => $t->offers( 'Add', '' ), 'needs words and a link for its offer' ),
			'an offer with no words'                 => array( static fn( TableExtras $t ) => $t->offers( ' ', '#add' ), 'needs words and a link for its offer' ),
			'a short heading on a column it has not' => array( static fn( TableExtras $t ) => $t->headed( 'b', 'B' ), 'has no column "b"' ),
			'a sort on a column it has not'          => array( static fn( TableExtras $t ) => $t->sortedBy( 'b', array() ), 'has no column "b"' ),
		);
	}

	/**
	 * A step the kit can't draw is refused, named.
	 *
	 * @param \Closure(TableExtras): mixed $step     The step.
	 * @param string                       $mentions What the refusal names.
	 */
	#[DataProvider( 'refused' )]
	public function test_a_step_that_cannot_be_drawn_is_refused( \Closure $step, string $mentions ): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( esc_html( $mentions ) );
		$step( TableExtras::of( self::charts() ) );
	}
}
