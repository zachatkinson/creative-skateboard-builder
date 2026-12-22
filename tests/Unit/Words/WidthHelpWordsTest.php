<?php
/**
 * The width question's and its help's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\WidthHelpWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #381 (D-3885): the help's sentences are said in one class, as its labels are (the M23 audit's F2, D-4011): the view
 * carries them and words none.
 */
#[CoversClass( WidthHelpWords::class )]
final class WidthHelpWordsTest extends TestCase {

	// The M23 audit's F11 (D-4011): the shopper may be choosing for themselves, so the button names no one.
	public function test_the_unknown_sizes_button_names_no_one(): void {
		self::assertSame( 'I don\'t know the size', WidthHelpWords::unknown() );
	}

	public function test_the_help_says_what_to_pick_and_names_each_chart(): void {
		self::assertSame( 'Pick what you know, and the builder suggests a width.', WidthHelpWords::intro() );
		self::assertSame( 'By shoe size (US)', WidthHelpWords::byShoe( true ) );
		self::assertSame( 'By shoe size', WidthHelpWords::byShoe( false ), "a shop's own rows say which sizes they are" );
		self::assertSame( 'By height', WidthHelpWords::byHeight() );
	}

	public function test_each_answer_says_the_width_to_try_and_what_it_comes_from(): void {
		self::assertSame( 'Try 8.25″: the shop\'s most common width for adults.', WidthHelpWords::common( '8.25″', '8.25″' ) );
		self::assertSame( 'Try 8″: riders of 5′3″ to 5′8″ usually ride 7.75″ to 8″.', WidthHelpWords::height( '8″', '5′3″ to 5′8″', '7.75″ to 8″' ) );
		self::assertSame( 'Try 8″: riders with shoe size 8.5 to 9 usually ride 8″ to 8.25″.', WidthHelpWords::shoe( '8″', '8.5 to 9', '8″ to 8.25″' ) );
	}

	public function test_each_answer_says_where_none_of_its_widths_is_in_stock(): void {
		self::assertSame( 'The shop\'s most common width for adults is 8.25″, and none is in stock right now.', WidthHelpWords::common( null, '8.25″' ) );
		self::assertSame( 'Riders of 5′3″ to 5′8″ usually ride 7.75″ to 8″, and none is in stock right now.', WidthHelpWords::height( null, '5′3″ to 5′8″', '7.75″ to 8″' ) );
		self::assertSame( 'Riders with shoe size 8.5 to 9 usually ride 8″ to 8.25″, and none is in stock right now.', WidthHelpWords::shoe( null, '8.5 to 9', '8″ to 8.25″' ) );
		self::assertSame( 'The nearest widths in stock:', WidthHelpWords::nearest() );
		self::assertSame( 'No deck is in stock in any width right now.', WidthHelpWords::none() );
	}
}
