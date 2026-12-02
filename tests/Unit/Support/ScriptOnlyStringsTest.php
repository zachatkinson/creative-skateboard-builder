<?php
/**
 * The i18n check's reading of where a string is used, so a string only the scripts use is not looked for in the
 * compiled .l10n.php.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 3 ) . '/tools/i18n-lib.php';

/**
 * WP-CLI 3's `wp i18n make-php` leaves out of the .l10n.php a string whose every reference is a script, as WordPress
 * gives scripts their words from the JSON alone (D-1096). The check reads the same references.
 */
final class ScriptOnlyStringsTest extends TestCase {

	public function test_a_string_is_script_only_when_every_reference_is_a_script(): void {
		$file = (string) tempnam( sys_get_temp_dir(), 'po' );
		file_put_contents(
			$file,
			implode(
				"\n",
				array(
					'#: build/builder/index.js:1',
					'msgid "Choose the kit this block sells."',
					'msgstr "Choisissez l’ensemble que ce bloc vend."',
					'',
					'#: src/Front/BuilderView.php:40',
					'#: build/builder/index.js:1',
					'msgid "Both"',
					'msgstr "Les deux"',
					'',
					'#: src/Admin/Sentences.php:82 build/admin/kit.js:1',
					'msgid "One line, two places"',
					'msgstr "Une ligne, deux endroits"',
					'',
					'msgid "Nowhere"',
					'msgstr "Nulle part"',
					'',
					'#: build/builder/view.min.js:1',
					'#, fuzzy',
					'msgid "Minified"',
					'msgstr "Minifié"',
					'',
				)
			)
		);
		$entries = cbuild_po_entries( $file );
		unlink( $file );

		self::assertTrue( cbuild_po_script_only( $entries["\4Choose the kit this block sells."] ) );
		self::assertFalse( cbuild_po_script_only( $entries["\4Both"] ), 'PHP uses it too' );
		self::assertFalse( cbuild_po_script_only( $entries["\4One line, two places"] ), 'two references on one line' );
		self::assertFalse( cbuild_po_script_only( $entries["\4Nowhere"] ), 'no reference: looked for, as before' );
		self::assertTrue( cbuild_po_script_only( $entries["\4Minified"] ), 'a reference before the flags' );
		self::assertSame( array( 'src/Admin/Sentences.php', 'build/admin/kit.js' ), $entries["\4One line, two places"]['refs'] );
	}
}
