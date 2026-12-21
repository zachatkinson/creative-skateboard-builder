<?php
/**
 * The admin quotes the labels it names from their own strings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\CardIntros;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\SaveNotices;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WidthGuideCard;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's ADM-10 (D-3897): the Build tab quoted the deck step's "What width do you ride?", "Not sure?
 * Help me pick a width" and "I don't know their size", and its own "Use the builder's rows", inside msgids of its own.
 * M23 renamed the front's label and the quote was edited by hand. Each quote is now the label's own string, so a
 * label renamed, or translated another way, is what the admin says.
 */
final class QuotedLabelsTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_translations'] );
	}

	public function test_the_guides_introduction_quotes_the_deck_steps_own_labels(): void {
		$GLOBALS['cbuild_test_translations'] = array(
			'What width do you ride?'        => 'Quelle largeur?',
			'Not sure? Help me pick a width' => 'Aidez-moi',
			'I don\'t know their size'       => 'Je ne sais pas',
		);
		$intro = CardIntros::of( Cards::GUIDE );
		foreach ( $GLOBALS['cbuild_test_translations'] as $label ) {
			self::assertStringContainsString( '"' . $label . '"', $intro );
		}
	}

	public function test_the_common_widths_note_quotes_the_deck_steps_own_label(): void {
		$GLOBALS['cbuild_test_translations'] = array( 'Not sure? Help me pick a width' => 'Aidez-moi' );
		self::assertStringNotContainsString( 'Help me pick a width', SourceCode::code( 'src/Admin/BuildTab/WidthGuideCard.php' ) );
		self::assertStringNotContainsString( 'Help me pick a width', SourceCode::code( 'src/Admin/BuildTab/CardIntros.php' ) );
	}

	public function test_a_save_quotes_the_builders_rows_by_its_label(): void {
		$GLOBALS['cbuild_test_translations'] = array( 'Use the builder\'s rows' => 'Rangées du constructeur' );
		self::assertSame( 'Rangées du constructeur', WidthGuideCard::label( 'width_guide.plugins' ) );
		self::assertStringContainsString( '"Rangées du constructeur"', SaveNotices::typedOver() );
		self::assertStringNotContainsString( 'Use the builder\\\'s rows', SourceCode::code( 'templates/admin/build-tab.php' ) );
	}
}
