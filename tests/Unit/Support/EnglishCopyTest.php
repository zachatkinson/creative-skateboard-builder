<?php
/**
 * The i18n check's English copy rules, and the shipped strings held to them without a site.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 3 ) . '/tools/i18n-lib.php';

/**
 * The 1.6.0 audit's S11-15 (the 1.7.0 audit's SPEC-13, D-1791): English msgids mixed the curly apostrophe with the
 * straight one, and "media library" with WordPress's screen, "Media Library". `composer i18n:check` runs the rule on
 * the POT made from the code; this runs it on the msgids of the shipped `.po`, which a lane keeps in step with the
 * code, so a slip fails before a site is up.
 */
final class EnglishCopyTest extends TestCase {

	public function test_an_english_string_has_a_straight_apostrophe_and_names_the_media_library_as_wordpress_does(): void {
		self::assertSame( array(), cbuild_english_copy( "The build's picture, from the Media Library." ) );
		self::assertSame( array( 'has a curly apostrophe (English strings use the straight one, D-1791)' ), cbuild_english_copy( 'The build’s picture.' ) );
		self::assertSame( array( 'writes "media library" (WordPress names the screen "Media Library", D-1791)' ), cbuild_english_copy( 'By its ID in the media library.' ) );
		self::assertSame( array( 'writes "media library" (WordPress names the screen "Media Library", D-1791)' ), cbuild_english_copy( 'Media library images.' ) );
		self::assertSame( array( 'says "please" (a message says what happened and what to do, D-1795)' ), cbuild_english_copy( 'The build could not be saved. Please try again.' ) );
	}

	public function test_the_shipped_strings_keep_the_english_copy_rules(): void {
		$file = dirname( __DIR__, 3 ) . '/languages/creative-skateboard-builder-fr_CA.po';
		$bad  = array();
		foreach ( cbuild_po_entries( $file ) as $entry ) {
			foreach ( array_filter( array( $entry['id'], $entry['plural'] ) ) as $source ) {
				foreach ( cbuild_english_copy( $source ) as $problem ) {
					$bad[] = "\"{$source}\" {$problem}";
				}
			}
		}
		self::assertGreaterThan( 1000, count( cbuild_po_entries( $file ) ), 'the entries are read' );
		self::assertSame( array(), $bad );
	}
}
