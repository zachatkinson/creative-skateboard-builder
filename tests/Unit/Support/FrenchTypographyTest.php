<?php
/**
 * The i18n check's French typography, and the shipped French held to it without a site.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 3 ) . '/tools/i18n-lib.php';

/**
 * The 1.6.0 audit's S10-6 and S10-7: two « largeur? » without the no-break space the other questions have, and four
 * straight apostrophes among the curly ones. `composer i18n:check` runs the same rules in the site; this runs them on
 * the shipped `.po` in the unit suite, so a slip fails before a site is up.
 */
final class FrenchTypographyTest extends TestCase {

	public function test_a_question_mark_a_semicolon_or_an_exclamation_mark_has_a_no_break_space_before_it_and_an_apostrophe_is_curly(): void {
		self::assertSame( array(), cbuild_typography( 'fr_CA', "Quelle largeur roulez-vous\u{00A0}? Celle-ci\u{00A0}; l’autre\u{00A0}!" ) );
		self::assertSame( array( 'has no no-break space before ?, ; or ! (fr_CA wants U+00A0)' ), cbuild_typography( 'fr_CA', 'Votre largeur?' ) );
		self::assertSame( array( 'has no no-break space before ?, ; or ! (fr_CA wants U+00A0)' ), cbuild_typography( 'fr_CA', 'Ceci ; cela' ), 'a plain space can break the line before it' );
		// A4 (D-2680): the exclamation mark takes the same space. The English copy has none, but a translator may add one.
		self::assertSame( array( 'has no no-break space before ?, ; or ! (fr_CA wants U+00A0)' ), cbuild_typography( 'fr_CA', 'Votre image est prête!' ) );
		self::assertSame( array( 'has no no-break space before ?, ; or ! (fr_CA wants U+00A0)' ), cbuild_typography( 'fr_CA', 'Votre image est prête !' ) );
		self::assertSame( array( 'has a straight apostrophe (fr_CA wants ’, U+2019)' ), cbuild_typography( 'fr_CA', "Vous pouvez l'annuler." ) );
		self::assertSame( array(), cbuild_typography( 'en_US', "Width? Can't; won't." ), 'only fr_CA is checked' );
		self::assertSame( array(), cbuild_typography( 'fr_CA', "Lien\u{00A0}: https://example.com/?a=1;b=2" ), 'an address keeps its own ? and ;' );
	}

	// The 1.12.0 audit's UX-5 (D-3752): a number and its unit are held together by a no-break space, as a line could
	// break between them; a placeholder that follows another, or a word that starts with a unit's letters, is not one.
	public function test_a_number_and_its_unit_have_a_no_break_space_between_them(): void {
		$plain = array( 'has a plain space between a number and its unit (fr_CA wants a no-break space, U+00A0)' );
		foreach ( array( 'au plus %s Mo', 'Aux %1$s PPP de la boutique', 'de 5 à 12 po.', 'de 40 à 90 mm', '1/8 po', 'Grande, 60 % de la largeur', '%d px', '%2$s Ko', '3 Go', '2 cm' ) as $text ) {
			self::assertSame( $plain, cbuild_typography( 'fr_CA', $text ), $text );
			self::assertSame( array(), cbuild_typography( 'fr_CA', str_replace( ' ', "\u{00A0}", $text ) ), $text . ', with U+00A0' );
		}
		foreach ( array( '%1$s %2$s', '%s %s', 'en 2 pour 1', 'les 3 mois', '%s Montréal', 'de 2 jours' ) as $text ) {
			self::assertSame( array(), cbuild_typography( 'fr_CA', $text ), $text . ', no unit' );
		}
		self::assertSame( array(), cbuild_typography( 'en_US', 'Up to %s MB, at 300 DPI' ), 'only fr_CA is checked' );
	}

	// The 1.8.0 release audit's UX-4 and UX-5 (D-2025): D-233's glossary, held. Each entry of the fixture uses a word
	// the glossary refuses, and each is refused by its rule.
	public function test_a_word_the_glossary_refuses_is_refused(): void {
		$said = array();
		foreach ( cbuild_po_entries( dirname( __DIR__, 2 ) . '/Fixtures/i18n/glossary-fr_CA.po' ) as $entry ) {
			foreach ( $entry['strs'] as $str ) {
				$said[ $entry['id'] ] = cbuild_typography( 'fr_CA', $str );
			}
		}
		self::assertSame(
			array(
				'Shown to the shop\'s managers alone: %s'  => array( 'says « magasin » (the glossary says « boutique », D-1790)' ),
				'Wheels of %s suit a skatepark.'          => array( 'says « skatepark » (the glossary says « planchodrome », D-2025)' ),
				'Build a complete with this deck'         => array( 'says « skate complet » (the glossary says « planche complète », D-2025)' ),
				'Tap the floor to place the board. Drag or use the Turn buttons to turn it.' => array( 'says « Glissez » (the glossary says « Faites glisser », D-2025)' ),
				'Remove graphic'                          => array( 'says « graphique » for the shopper\'s graphic (the glossary says « image », D-2263)' ),
				'Shoppers do not see it.'                 => array( 'says « clientèle » (the glossary says « clients », D-3752)' ),
			),
			$said
		);
		self::assertSame( array(), cbuild_typography( 'fr_CA', 'La boutique, au planchodrome, une planche complète. Faites glisser votre image. Marque ou graphisme. Les clients.' ) );
		self::assertSame( array(), cbuild_typography( 'en_US', 'The shop at the skatepark.' ), 'only fr_CA is checked' );
	}

	public function test_the_shipped_french_has_no_typography_problem(): void {
		$file = dirname( __DIR__, 3 ) . '/languages/creative-skateboard-builder-fr_CA.po';
		$bad  = array();
		foreach ( cbuild_po_entries( $file ) as $entry ) {
			foreach ( $entry['strs'] as $str ) {
				foreach ( cbuild_typography( 'fr_CA', $str ) as $problem ) {
					$bad[] = "\"{$entry['id']}\" {$problem}";
				}
			}
		}
		self::assertGreaterThan( 1000, count( cbuild_po_entries( $file ) ), 'the entries are read' );
		self::assertSame( array(), $bad );
	}

	// S10-8: the header named 0.9.0 and sent bug reports to wordpress.org, where the plugin is not listed.
	public function test_the_shipped_frenchs_header_names_this_release_and_where_to_report_a_slip(): void {
		$root = dirname( __DIR__, 3 );
		$po   = (string) file_get_contents( $root . '/languages/creative-skateboard-builder-fr_CA.po' );
		preg_match( "/define\\( 'CBUILD_VERSION', '([^']+)' \\);/", (string) file_get_contents( $root . '/creative-skateboard-builder.php' ), $version );
		self::assertNotEmpty( $version[1] ?? '' );
		self::assertStringContainsString( '"Project-Id-Version: Creative Skateboard Builder ' . $version[1] . '\\n"', $po );
		self::assertStringContainsString( '"Report-Msgid-Bugs-To: https://github.com/zachatkinson/creative-skateboard-builder/issues\\n"', $po );
	}
}
