<?php
/**
 * PRIVACY.md lists each option the plugin keeps, in a row of its own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's A-3 (D-4145): `cbuild_setup_hidden` was named in HOOKS.md and deleted on uninstall, but had no
 * row in PRIVACY.md. Each option `Options::names()` gives, the list uninstall deletes, is named in an option row's name cell.
 */
final class OptionsPrivacyDocsTest extends TestCase {

	public function test_each_option_the_plugin_keeps_has_a_row_in_privacy_md(): void {
		$privacy = (string) file_get_contents( __DIR__ . '/../../../docs/PRIVACY.md' );
		$missing = array();
		foreach ( Options::names() as $name ) {
			if ( 1 !== preg_match( '/^\| Option[^|]* \| [^|]*`' . preg_quote( $name, '/' ) . '`/m', $privacy ) ) {
				$missing[] = $name;
			}
		}
		self::assertSame( array(), $missing );
	}
}
