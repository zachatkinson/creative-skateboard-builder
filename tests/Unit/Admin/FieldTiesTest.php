<?php
/**
 * The admin's controls are tied to their words one way, through field.php.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Described;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * COH-D-13 and COH-D-16 (the 1.9.0 release audit; D-2363): field.php prints a control's `aria-describedby` and
 * `aria-invalid` (S6-5, D-1218). No other admin template writes `aria-describedby` itself, the IDs it names are put
 * together by `Described::by()`, each control of the settings' terms goes through field.php, and Part specs draws
 * its checkbox rows from one partial.
 */
final class FieldTiesTest extends TestCase {

	/**
	 * The admin's templates, at any depth, each by its name and read by `SourceCode`, comments left out; field.php
	 * left out (the 1.11.0 release audit's ALL-K2-26).
	 *
	 * @return array<string, string>
	 */
	private static function templates(): array {
		$templates = array();
		foreach ( SourceCode::files( 'templates/admin' ) as $file ) {
			if ( 'field.php' !== basename( $file ) ) {
				$templates[ basename( $file ) ] = SourceCode::code( $file );
			}
		}
		self::assertNotSame( array(), $templates );
		return $templates;
	}

	public function test_no_template_but_field_php_writes_aria_describedby(): void {
		$written = array();
		foreach ( self::templates() as $name => $code ) {
			$written[ $name ] = substr_count( $code, 'aria-describedby=' );
		}
		self::assertSame( array(), array_filter( $written ) );
	}

	public function test_no_template_puts_the_ids_together_itself(): void {
		$composed = array();
		foreach ( self::templates() as $name => $code ) {
			// Any join: a space written between two IDs, or a call that joins a list.
			preg_match_all( '/\$cbuild_describes\s*=([^;]*);/', $code, $said );
			foreach ( $said[1] as $value ) {
				if ( 1 === preg_match( '/[\'"] [\'"]|\b(?:trim|implode|join|sprintf)\s*\(/', $value ) ) {
					$composed[] = $name;
				}
			}
		}
		self::assertSame( array(), $composed );
	}

	public function test_every_control_of_the_settings_terms_goes_through_field_php(): void {
		$code = self::templates()['settings-terms.php'];
		self::assertSame( preg_match_all( '/<(?:input|select|textarea)\b/', $code ), substr_count( $code, "require __DIR__ . '/field.php';" ) );
	}

	public function test_part_specs_draws_its_checkbox_rows_from_one_partial(): void {
		foreach ( array( 'part-specs.php', 'part-layer.php', 'part-pack.php' ) as $panel ) {
			self::assertSame( 0, substr_count( self::templates()[ $panel ], 'type="checkbox"' ), $panel );
		}
		self::assertSame( 1, substr_count( self::templates()['checkbox-row.php'] ?? '', 'type="checkbox"' ) );
	}

	public function test_the_ids_are_put_together_with_a_space_and_none_left_empty(): void {
		self::assertSame( 'a-note b-problem', Described::by( 'a-note', '', 'b-problem' ) );
		self::assertSame( '', Described::by( '', '' ) );
		self::assertSame( '', Described::by() );
	}
}
