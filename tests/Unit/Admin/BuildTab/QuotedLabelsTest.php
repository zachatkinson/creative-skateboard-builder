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
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Switches;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WidthGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Admin\Check\ReindexButton;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's ADM-10 (D-3897): the Build tab quoted the deck step's "What width do you ride?", "Not sure?
 * Help me pick a width" and "I don't know the size", and its own "Use the builder's rows", inside msgids of its own.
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
			'I don\'t know the size'       => 'Je ne sais pas',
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
		// The 1.14.0 audit's TUNIT-1 (D-4150): the note itself, drawn, quotes the translated label.
		self::assertStringContainsString( '"Aidez-moi"', ( new WidthGuideCard( new Fields() ) )->groups( array() )[0]['fields'][2]['note'] ?? '' );
	}

	/**
	 * The 1.14.0 audit's ADM-401 (D-4150): the Catalogue check's and Site Health's sentences quote the reindex button by
	 * its own string.
	 */
	public function test_the_reindex_button_is_quoted_from_its_own_string(): void {
		$GLOBALS['cbuild_test_translations'] = array( 'Read every part again' => 'Relire toutes les pièces' );
		self::assertSame( 'Relire toutes les pièces', ReindexButton::label() );
		self::assertStringContainsString( '"Relire toutes les pièces"', FindingSentence::of( new CheckFinding( CatalogueCheck::REINDEX_FAILED, 0, 0, '' ) ) );
		foreach ( array( 'src/Health/IndexVerdict.php', 'src/Health/PicturesVerdict.php', 'src/Admin/Check/FindingSentence.php', 'templates/admin/check.php' ) as $file ) {
			self::assertStringNotContainsString( 'Read every part again\'', SourceCode::code( $file ), $file . ' names the button by its own string' );
			self::assertStringNotContainsString( '"Read every part again"', SourceCode::code( $file ), $file );
		}
	}

	/**
	 * The 1.14.0 audit's ADM-402 (D-4150): the settings' and the part's help quote the Build tab's switch by its label.
	 */
	public function test_the_own_graphic_switch_is_quoted_from_its_label(): void {
		$GLOBALS['cbuild_test_translations'] = array( 'Your own graphic' => 'Votre propre image' );
		self::assertSame( 'Votre propre image', Switches::label( GraphicSwitch::KEY ) );
		foreach ( array( 'src/Admin/Settings/Cards.php', 'src/Admin/PartSpecs/GraphicBox.php' ) as $file ) {
			self::assertStringNotContainsString( 'Your own graphic switch', SourceCode::code( $file ), $file );
		}
	}

	public function test_a_save_quotes_the_builders_rows_by_its_label(): void {
		$GLOBALS['cbuild_test_translations'] = array( 'Use the builder\'s rows' => 'Rangées du constructeur' );
		self::assertSame( 'Rangées du constructeur', WidthGuideCard::label( 'width_guide.plugins' ) );
		self::assertStringContainsString( '"Rangées du constructeur"', SaveNotices::typedOver() );
		self::assertStringNotContainsString( 'Use the builder\\\'s rows', SourceCode::code( 'templates/admin/build-tab.php' ) );
	}
}
