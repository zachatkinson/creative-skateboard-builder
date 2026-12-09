<?php
/**
 * The admin's controls are tied to their words one way, through field.php.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Described;
use PHPUnit\Framework\TestCase;

/**
 * COH-D-13 and COH-D-16 (the 1.9.0 release audit; D-2363): field.php prints a control's `aria-describedby` and
 * `aria-invalid` (S6-5, D-1218). No other admin template writes `aria-describedby` itself, the IDs it names are put
 * together by `Described::by()`, each control of the settings' terms goes through field.php, and Part specs draws
 * its checkbox rows from one partial.
 */
final class FieldTiesTest extends TestCase {

	private const ADMIN = __DIR__ . '/../../../templates/admin/';

	/**
	 * The admin's templates, each by its name, field.php left out.
	 *
	 * @return array<string, string>
	 */
	private static function templates(): array {
		$templates = array();
		foreach ( glob( self::ADMIN . '*.php' ) ?: array() as $file ) {
			if ( 'field.php' !== basename( $file ) ) {
				$templates[ basename( $file ) ] = (string) file_get_contents( $file );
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
			if ( 1 === preg_match( '/\$cbuild_describes\s*=\s*trim\(/', $code ) ) {
				$composed[] = $name;
			}
		}
		self::assertSame( array(), $composed );
	}

	public function test_every_control_of_the_settings_terms_goes_through_field_php(): void {
		$code = self::templates()['settings-terms.php'];
		self::assertSame( preg_match_all( '/<(?:input|select|textarea)\b/', $code ), substr_count( $code, "require __DIR__ . '/field.php';" ) );
	}

	public function test_part_specs_draws_its_checkbox_rows_from_one_partial(): void {
		self::assertSame( 0, substr_count( self::templates()['part-specs.php'], 'type="checkbox"' ) );
		self::assertSame( 1, substr_count( self::templates()['checkbox-row.php'] ?? '', 'type="checkbox"' ) );
	}

	public function test_the_ids_are_put_together_with_a_space_and_none_left_empty(): void {
		self::assertSame( 'a-note b-problem', Described::by( 'a-note', '', 'b-problem' ) );
		self::assertSame( '', Described::by( '', '' ) );
		self::assertSame( '', Described::by() );
	}
}
