<?php
/**
 * A chart's rows as its form shows them, and as it sent them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\TypedRows;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): a stored measure is shown as typed, in the shop's decimal, other figures as stored, with three
 * blank rows after; a sent row keeps its known specs alone, each cleaned.
 */
final class TypedRowsTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_price_decimal'] );
	}

	public function test_stored_rows_show_a_measure_as_typed_and_three_blank_rows_follow(): void {
		$GLOBALS['cbuild_test_price_decimal'] = ',';
		$table                                = SpecTable::read(
			array(
				array(
					'size'    => '8',
					'source'  => 'Maker\'s site',
					'read_on' => '2026-01-02',
					'specs'   => array(
						'deck_width'   => '8.250',
						'height_class' => '1.50',
						'grip_grit'    => '2.50',
					),
				),
			)
		);
		$blank = array(
			'size'    => '',
			'source'  => '',
			'read_on' => '',
			'specs'   => array(),
		);
		self::assertSame( 3, TypedRows::BLANK );
		self::assertSame(
			array(
				array(
					'size'    => '8',
					'source'  => 'Maker\'s site',
					'read_on' => '2026-01-02',
					'specs'   => array(
						'deck_width'   => '8,25',
						'height_class' => '1.50',
						'grip_grit'    => '2.50',
					),
				),
				$blank,
				$blank,
				$blank,
			),
			TypedRows::of( $table->rows )
		);
		self::assertSame( array( $blank, $blank, $blank ), TypedRows::of( array() ) );
	}

	public function test_a_sent_row_keeps_its_known_specs_each_cleaned_and_reads_anything_else_as_blank(): void {
		self::assertSame(
			array(
				array(
					'size'    => '8',
					'source'  => 'site',
					'read_on' => '2026-01-02',
					'specs'   => array(
						'deck_width' => '8 1/4',
						'wheelbase'  => '',
					),
				),
				array(
					'size'    => '',
					'source'  => '',
					'read_on' => '',
					'specs'   => array(),
				),
				array(
					'size'    => '',
					'source'  => '',
					'read_on' => '',
					'specs'   => array(),
				),
			),
			TypedRows::sent(
				array(
					array(
						'size'    => ' 8 ',
						'source'  => '<b>site</b>',
						'read_on' => '2026-01-02',
						'specs'   => array(
							'deck_width' => '8 1/4',
							'grip_grit'  => '80',
							3            => '9',
							'wheelbase'  => array( '14' ),
						),
					),
					'not a row',
					array(
						'size'  => array( '8' ),
						'specs' => 'none',
					),
				)
			)
		);
		self::assertSame( array(), TypedRows::sent( 'nothing' ) );
	}
}
