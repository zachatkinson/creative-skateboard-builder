<?php
/**
 * The shop's terms' field names, each written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\SettingsFields;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-8 (D-3563): the Settings tab's five fields of the shop's terms were named by literals in
 * the editor that reads them, the terms that describe them, the cards that hold them, the page that fills them and
 * Site Health. Each is named once, in `SettingsFields`, as the graphics' are in `PrintSettings`.
 */
final class SettingsFieldsTest extends TestCase {

	private const array READERS = array(
		'src/Service/SettingsEditor.php',
		'src/Admin/Settings/Terms.php',
		'src/Admin/Settings/Cards.php',
		'src/Admin/Settings/TabForm.php',
		'src/Admin/SettingsPage.php',
		'src/Health/SiteInfo.php',
	);

	public function test_each_term_s_field_is_named_once(): void {
		$names = array_values( ( new \ReflectionClass( SettingsFields::class ) )->getConstants() );
		self::assertSame( array( 'discount', 'coupons', 'recommended', 'rate', 'header' ), $names );
		$again = array();
		foreach ( self::READERS as $file ) {
			foreach ( $names as $name ) {
				if ( str_contains( SourceCode::code( $file ), "'" . $name . "'" ) ) {
					$again[] = $file . ': ' . $name;
				}
			}
		}
		self::assertSame( array(), $again );
	}
}
