<?php
/**
 * Artwork required's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\ArtRequiredWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #373 (D-3808): the deck page's button, the review's missing piece, and the cart's two refusals, each in the shopper's
 * words.
 */
#[CoversClass( ArtRequiredWords::class )]
final class ArtRequiredWordsTest extends TestCase {

	public function test_each_says_what_the_shopper_is_to_do(): void {
		self::assertSame( 'Add artwork to this board', ArtRequiredWords::button() );
		self::assertSame( 'Add your artwork', ArtRequiredWords::missing() );
		self::assertSame( 'This deck is printed with your artwork. Add your artwork on the deck step, then add the complete to the cart.', ArtRequiredWords::complete() );
		self::assertSame( 'This deck is sold only with your artwork. Use Add artwork to this board on its page.', ArtRequiredWords::bare() );
		self::assertSame( 'Add artwork to this board: “Blank deck 8.25”', ArtRequiredWords::describe( 'Blank deck 8.25' ), 'the lists\' button, for a screen reader (F9, D-4017)' );
	}

	// The 1.14.0 rotation's ROT-F-101: WooCommerce makes the description the lists' button's accessible name, so it must
	// hold the words the button shows (WCAG 2.5.3, Label in Name): a speech user says what they see. It is built from
	// the button's own translation, so the two can't drift in any language.
	public function test_the_lists_buttons_name_holds_the_words_it_shows(): void {
		self::assertStringContainsString( ArtRequiredWords::button(), ArtRequiredWords::describe( 'Street' ) );
		$GLOBALS['cbuild_test_translations'] = array(
			'Add artwork to this board' => 'Ajouter votre image à cette planche',
			'%1$s: “%2$s”'              => '%1$s : « %2$s »',
		);
		try {
			self::assertSame( 'Ajouter votre image à cette planche : « Street »', ArtRequiredWords::describe( 'Street' ) );
		} finally {
			unset( $GLOBALS['cbuild_test_translations'] );
		}
	}

	// The 1.13.0 whole read's W5-15: the refusal names the button by the button's own translation, so the two can't drift.
	public function test_the_refusal_names_the_button_as_the_button_is_translated(): void {
		$GLOBALS['cbuild_test_translations'] = array(
			'Add artwork to this board'                                     => 'Ajouter votre image à cette planche',
			'This deck is sold only with your artwork. Use %s on its page.' => 'Cette planche est vendue seulement avec votre image. Utilisez « %s » sur sa page.',
		);
		try {
			self::assertSame( 'Cette planche est vendue seulement avec votre image. Utilisez « Ajouter votre image à cette planche » sur sa page.', ArtRequiredWords::bare() );
		} finally {
			unset( $GLOBALS['cbuild_test_translations'] );
		}
	}
}
