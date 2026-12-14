<?php
/**
 * TermField.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\TermField;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Admin\Settings\UploadCap;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-A-8 (D-3316): `Terms::field()` built every term's description to draw one field, and the tab
 * draws about 35, so the work grew with the square of the terms. The tab describes the terms once and draws each
 * field from its description.
 */
final class TermFieldTest extends TestCase {

	public function test_each_field_from_its_description_is_the_one_the_terms_draw(): void {
		$described = Terms::described();
		$cap       = new UploadCap( 2 * 1024 * 1024, false );
		foreach ( array_keys( $described ) as $name ) {
			self::assertEquals( Terms::field( $name, '7', $cap )->toArray(), TermField::of( $name, $described[ $name ], '7', $cap )->toArray(), $name );
			self::assertEquals( Terms::field( $name, '' )->toArray(), TermField::of( $name, $described[ $name ], '' )->toArray(), $name );
		}
	}

	public function test_the_tab_describes_the_terms_once_not_once_a_field(): void {
		$source = (string) file_get_contents( __DIR__ . '/../../../../src/Admin/Settings/TabForm.php' );
		self::assertStringNotContainsString( 'Terms::field(', $source, 'each Terms::field() describes every term again' );
		self::assertSame( 1, substr_count( $source, 'Terms::described()' ) );
	}
}
