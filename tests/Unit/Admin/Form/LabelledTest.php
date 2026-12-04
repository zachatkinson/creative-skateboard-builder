<?php
/**
 * A refusal's sentence, with its field's label or without it, told apart one way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Labelled;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S3-29: the form's summary (`Mount`) and the Build tab's refusals (`BuildTab\Refusals`) each had a
 * way to tell whether a sentence starts with its field's label. One rule now: the label, then a colon (after a
 * no-break space in French) or a space.
 */
final class LabelledTest extends TestCase {

	public function test_a_sentence_is_said_with_its_label_once(): void {
		self::assertSame( 'Width must be a number.', Labelled::with( 'Width', 'Width must be a number.' ), 'a sentence that names its field' );
		self::assertSame( 'Width: Enter a number.', Labelled::with( 'Width', 'Width: Enter a number.' ), 'nor twice where it already has the colon' );
		self::assertSame( 'Width: Enter a number.', Labelled::with( 'Width', 'Enter a number.' ) );
		self::assertSame( 'Wheel width: Width is too small.', Labelled::with( 'Wheel width', 'Width is too small.' ), 'another field\'s word is not its label' );
		self::assertSame( 'Width (in): Enter a number.', Labelled::with( 'Width (in)', 'Width (in): Enter a number.' ), 'a label read as it is written, brackets and all' );
	}

	public function test_a_sentence_is_said_without_its_label_for_a_summary_that_says_it_before(): void {
		self::assertSame( 'Enter a number.', Labelled::without( 'Width', 'Width: Enter a number.' ) );
		self::assertSame( 'Entrez un nombre.', Labelled::without( 'Largeur', "Largeur\u{00A0}: Entrez un nombre." ), 'the colon after a no-break space in French' );
		self::assertSame( 'The kit has no slot.', Labelled::without( 'Width', 'The kit has no slot.' ), 'a sentence that names no field' );
		self::assertSame( 'Widthless: Enter a number.', Labelled::without( 'Width', 'Widthless: Enter a number.' ), 'a word that only starts as the label' );
	}

	public function test_the_form_and_the_build_tab_ask_it(): void {
		foreach ( array( 'src/Admin/Form/Mount.php', 'src/Admin/BuildTab/Refusals.php' ) as $file ) {
			$code = (string) file_get_contents( __DIR__ . '/../../../../' . $file );
			self::assertStringContainsString( 'Labelled::', $code, $file );
			self::assertDoesNotMatchRegularExpression( '/str_starts_with\(\s*\$(text|one\[\'message\'\])/', $code, $file );
		}
	}
}
