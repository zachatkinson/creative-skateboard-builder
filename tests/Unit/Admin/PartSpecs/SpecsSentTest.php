<?php
/**
 * The Part specs as sent, and the refusals kept for their fields.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\ProblemWords;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\SpecsSent;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): each spec the sheet knows sent as text, sanitised, in the sheet's order; each field's first
 * refusal, the table's under the chart's field.
 */
#[CoversClass( SpecsSent::class )]
final class SpecsSentTest extends TestCase {

	public function test_each_known_spec_sent_as_text_is_typed_sanitised_in_the_sheets_order(): void {
		self::assertSame(
			array(
				'deck_width'     => '8.5',
				'wheelbase'      => '14',
				'bushing_colour' => 'red',
			),
			SpecsSent::typed(
				array(
					'bushing_colour' => 'red',
					'wheelbase'      => " 14\n",
					'deck_width'     => '<b>8.5</b>',
					'deck_length'    => array( '32' ),
					'nose'           => '7',
					'axle_width'     => null,
				)
			)
		);
	}

	public function test_nothing_sent_as_a_list_types_nothing(): void {
		self::assertSame( array(), SpecsSent::typed( null ) );
		self::assertSame( array(), SpecsSent::typed( 'deck_width' ) );
		self::assertSame( array(), SpecsSent::typed( array() ) );
	}

	public function test_each_fields_first_refusal_is_kept_and_the_tables_on_the_chart(): void {
		$table = ProblemWords::of( SpecWriter::TABLE, SpecWriter::TABLE_MISSING, '' );
		$width = ProblemWords::of( 'deck_width', 'measure_malformed', 'wide' );
		self::assertSame(
			array(
				'deck_width' => $width,
				'chart'      => $table,
			),
			SpecsSent::refused(
				array(
					array(
						'key'  => 'deck_width',
						'code' => 'measure_malformed',
						'text' => 'wide',
					),
					array(
						'key'  => SpecWriter::TABLE,
						'code' => SpecWriter::TABLE_MISSING,
						'text' => '',
					),
					array(
						'key'  => 'deck_width',
						'code' => 'measure_malformed',
						'text' => 'later',
					),
				)
			)
		);
		self::assertNotSame( $width, ProblemWords::of( 'deck_width', 'measure_malformed', 'later' ), 'the first is kept' );
		self::assertSame( array(), SpecsSent::refused( array() ) );
	}
}
