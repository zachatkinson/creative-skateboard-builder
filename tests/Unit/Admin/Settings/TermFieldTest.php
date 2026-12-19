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

	public function test_a_box_is_a_toggle_and_a_whole_number_is_ranged_from_none_and_required(): void {
		$box = TermField::of( 'box', array( 'label' => 'Box', 'type' => 'checkbox', 'note' => '', 'help' => 'Tick it.' ), '1' )->toArray();
		self::assertSame( 'boolean', $box['type'] );
		$days = TermField::of( 'days', array( 'label' => 'Days', 'type' => 'number', 'note' => '', 'help' => 'How long.', 'most' => 9 ), '3' )->toArray();
		self::assertSame( 'integer', $days['type'] );
		self::assertSame( 'How long. From 0 to 9.', $days['description'], 'a range with no least starts at none' );
		self::assertSame( array( 'required' => true, 'max' => 9 ), $days['rules'] );
		$text = TermField::of( 'name', array( 'label' => 'Name', 'type' => 'text', 'note' => '', 'help' => 'Its name.', 'max' => 12 ), 'a' )->toArray();
		self::assertSame( 'text', $text['type'] );
		self::assertSame( array( 'maxLength' => 12 ), $text['rules'] );
	}

	// The 1.12.0 walkthrough, defect 2: French's thousands separator is the entity WordPress keeps, and the admin kit
	// draws a field's description as text, so the note read "10&nbsp;000". The description holds the real no-break space.
	public function test_a_ranges_numbers_reach_the_admin_kit_with_a_real_no_break_space(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
		try {
			$field = TermField::of( 'size', array( 'label' => 'Size', 'type' => 'number', 'note' => '', 'help' => 'How many.', 'most' => 10000, 'unit' => 'MB' ), '3' )->toArray();
			self::assertSame( "How many. From 0 to 10\u{A0}000 MB.", $field['description'] );
			$bare = TermField::of( 'days', array( 'label' => 'Days', 'type' => 'number', 'note' => '', 'help' => 'How long.', 'most' => 3650 ), '3' )->toArray();
			self::assertSame( "How long. From 0 to 3\u{A0}650.", $bare['description'] );
		} finally {
			unset( $GLOBALS['cbuild_test_thousands'] );
		}
	}
}
