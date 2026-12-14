<?php
/**
 * The graphics' cards while no deck takes a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TabForm;
use CreativeBranding\SkateboardBuilder\Words\NoGraphicDeckWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-2770: while no deck takes a shopper's graphic and none is stored, the admin kit's Shoppers' own graphics and
 * printing cards stay shut, each saying in its summary that no deck takes one yet; their fields are still in them.
 */
#[CoversClass( TabForm::class )]
#[CoversClass( NoGraphicDeckWords::class )]
final class GraphicsUnusedTest extends TestCase {

	public function test_the_graphics_cards_say_no_deck_takes_a_graphic_yet_while_none_does(): void {
		$line = 'No deck takes a shopper\'s own graphic yet. Tick Takes your own graphic in a blank deck\'s Part specs to offer one.';
		self::assertSame( $line, NoGraphicDeckWords::line() );
		$form   = TabForm::of( array( 'graphic_megabytes' => '10', 'graphic_unordered_days' => '7' ), array(), array(), Errors::none(), null, null, true )->toArray();
		$fields = array_column( (array) $form['fields'], null, 'id' );
		self::assertSame( array( $line, $line ), array( $fields['graphics_said']['value'] ?? null, $fields['printing_said']['value'] ?? null ) );
		$cards = array_column( (array) $form['cards'], null, 'id' );
		self::assertSame( array( 'graphics_said', 'printing_said' ), array( $cards['graphics']['summary'] ?? null, $cards['printing']['summary'] ?? null ), 'shut, the line their summary' );
		self::assertContains( 'graphic_megabytes', $cards['graphics']['fields'], 'still reachable' );
		$used = array_column( (array) TabForm::of( array( 'graphic_megabytes' => '10', 'graphic_unordered_days' => '7' ), array(), array(), Errors::none() )->toArray()['fields'], null, 'id' );
		self::assertSame( '10 MB a file, kept 7 days', $used['graphics_said']['value'] ?? null, 'a shop that offers one sees its summary' );
	}
}
