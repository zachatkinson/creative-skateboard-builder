<?php
/**
 * The 3D view's trick and view buttons' words, said once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ThreeCard;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ThreeButtons;
use CreativeBranding\SkateboardBuilder\Words\ControlWords;
use PHPUnit\Framework\TestCase;

/**
 * COH-D-1 (the 1.9.0 release audit; D-2351): three.php held its own list of the view and trick buttons and their
 * words beside `ViewControls` and `ThreeCard::label()`, so a trick `ViewControls` gained was dropped by the template
 * without a word. The words are said once, for each of `ViewControls`' controls, and the view hands the template its
 * buttons with them.
 */
final class ControlWordsTest extends TestCase {

	public function test_every_control_is_named_once_and_the_build_tabs_switch_says_the_same(): void {
		$names = array();
		foreach ( ViewControls::TRICKS + ViewControls::VIEWS as $value => $key ) {
			$named = ControlWords::named( $value );
			self::assertNotSame( '', $named, $value );
			self::assertSame( $named, ControlWords::keyed( $key ), $key );
			self::assertSame( $named, ThreeCard::label( $key ), $key );
			$names[] = $named;
		}
		self::assertSame( array( 'Ollie', 'Kickflip', 'Heelflip', 'Pop shove-it', '360 flip', 'Top', 'Underside', 'Side', 'Close up' ), $names );
		self::assertSame( $names, array_unique( $names ), 'no two buttons named alike' );
	}

	public function test_a_value_or_key_no_control_has_is_named_nothing(): void {
		self::assertSame( '', ControlWords::named( 'nollie' ) );
		self::assertSame( '', ControlWords::named( 'trick_ollie' ) );
		self::assertSame( '', ControlWords::keyed( 'ollie' ) );
		self::assertSame( '', ControlWords::keyed( ViewControls::ZOOM ) );
		self::assertSame( 'Zoom', ThreeCard::label( ViewControls::ZOOM ) );
		self::assertSame( 'Pan', ThreeCard::label( ViewControls::PAN ) );
	}

	public function test_the_view_gives_the_template_each_button_with_its_words_in_the_order_given(): void {
		self::assertSame(
			array(
				'views'  => array(
					array(
						'value' => 'under',
						'text'  => 'Underside',
					),
					array(
						'value' => 'top',
						'text'  => 'Top',
					),
				),
				'tricks' => array(
					array(
						'value' => '360-flip',
						'text'  => '360 flip',
					),
				),
			),
			ThreeButtons::of( array( 'under', 'top' ), array( '360-flip' ) )
		);
		self::assertSame(
			array(
				'views'  => array(),
				'tricks' => array(),
			),
			ThreeButtons::of( array(), array() )
		);
	}
}
