<?php
/**
 * The answer's total's lines, by slot, read once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\AloneDeckLine;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\AnswerLines;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's FRT-106: `AloneDeckLine` walked the answer's lines as `BuilderView` did. It covers the
 * reading and the deck's line; the view's amounts are BuilderTotalTest's.
 */
#[CoversClass( AnswerLines::class )]
#[CoversClass( AloneDeckLine::class )]
final class AnswerLinesTest extends TestCase {

	public function test_each_line_is_kept_by_its_slot_the_last_where_two_name_one(): void {
		$deck   = array(
			'slot'  => 'deck',
			'part'  => 103,
			'price' => '$60.00',
		);
		$answer = array(
			'total' => array(
				'lines' => array(
					array(
						'slot' => 'deck',
						'part' => 101,
					),
					array(
						'slot' => 'wheels',
						'part' => 302,
					),
					'not a line',
					$deck,
				),
			),
		);
		$lines  = AnswerLines::of( $answer );
		self::assertSame( array( 'deck', 'wheels', '' ), array_keys( $lines ) );
		self::assertSame( $deck, $lines['deck'] );
		self::assertSame( $deck, AloneDeckLine::of( $answer ) );
	}

	public function test_an_answer_with_no_lines_or_no_deck_has_none(): void {
		self::assertSame( array(), AnswerLines::of( array() ) );
		self::assertSame( array(), AnswerLines::of( array( 'total' => 'none' ) ) );
		self::assertNull( AloneDeckLine::of( array( 'total' => array( 'lines' => array( array( 'slot' => 'wheels' ) ) ) ) ) );
	}

	public function test_only_answer_lines_walks_them(): void {
		self::assertSame( array( 'Front/BuilderView/AnswerLines.php' ), SourceCode::matching( "/\\['total'\\][^;]*\\['lines'\\]/" ) );
	}
}
