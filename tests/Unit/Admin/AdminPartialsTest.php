<?php
/**
 * The admin templates' shared partials.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S6-5 (D-1218): a control is tied to its note and its problem one way, in field.php; a build's
 * parts table is one partial for the Build box and the ticket; the import's two lists are one partial.
 */
final class AdminPartialsTest extends TestCase {

	private const ADMIN = __DIR__ . '/../../../templates/admin/';

	private static function read( string $file ): string {
		return (string) file_get_contents( self::ADMIN . $file );
	}

	public function test_every_admin_control_is_tied_to_its_words_through_one_partial(): void {
		$files = glob( self::ADMIN . '*.php' );
		self::assertNotFalse( $files );
		self::assertFileExists( self::ADMIN . 'field.php' );
		$using = 0;
		foreach ( $files as $path ) {
			$file = basename( $path );
			if ( 'field.php' === $file ) {
				continue;
			}
			$text = self::read( $file );
			self::assertStringNotContainsString( 'aria-invalid', $text, $file . ' marks a control refused itself' );
			$using += substr_count( $text, "require __DIR__ . '/field.php';" );
		}
		// ALL-B-4 (D-2398): the Part specs panel's text and list fields with no script say what the save refused too,
		// beside its layers' IDs and Choose buttons, a pack's search and a rank (COH-D-13, D-2363).
		self::assertSame( 6, substr_count( self::read( 'part-specs.php' ) . self::read( 'part-layer.php' ) . self::read( 'part-pack.php' ), "require __DIR__ . '/field.php';" ), 'the Part specs fields, the panel\'s and its cards\' partials\' (FRT-518)' );
		// From 1.9.0 Part specs' controls, the settings' terms' checkbox and the layer's Choose button too (COH-D-13,
		// COH-D-16, D-2363).
		self::assertSame( 27, $using, 'each control that can be refused' );
	}

	public function test_a_builds_parts_table_is_one_partial_for_the_build_box_and_the_ticket(): void {
		foreach ( array( 'order-build.php', 'tickets.php' ) as $file ) {
			$text = self::read( $file );
			self::assertSame( 1, substr_count( $text, "require __DIR__ . '/parts-table.php';" ), $file );
			self::assertStringNotContainsString( "esc_html_e( 'SKU'", $text, $file );
		}
	}

	public function test_the_imports_two_lists_are_one_partial(): void {
		$text = self::read( 'import.php' );
		self::assertSame( 2, substr_count( $text, "require __DIR__ . '/import-list.php';" ) );
		self::assertStringNotContainsString( '<thead>', $text );
	}
}
