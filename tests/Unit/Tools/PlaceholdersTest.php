<?php
/**
 * The i18n check's placeholders (the 1.11.0 audit's ALL-I2-8, D-3362): every printf conversion WordPress's strings may
 * hold, so a translation that drops or reorders one is caught.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../tools/i18n-lib.php';

/**
 * `cbuild_placeholders()`, which tools/i18n-check.php compares between a source and each translated form.
 */
final class PlaceholdersTest extends TestCase {

	public function test_the_plain_and_numbered_forms_are_read_and_a_doubled_percent_is_not(): void {
		self::assertSame( array( '%1$s', '%2$d', '%s' ), cbuild_placeholders( '%2$d of %1$s, 100%% %s' ) );
	}

	public function test_a_precision_a_width_a_flag_and_the_other_conversions_are_read(): void {
		self::assertSame( array( '%.1f' ), cbuild_placeholders( 'At %.1f mm' ) );
		self::assertSame( array( '%1$.2f' ), cbuild_placeholders( '%1$.2f in' ) );
		self::assertSame( array( '%05d', '%u', '%x' ), cbuild_placeholders( '%u, %x and %05d' ) );
		self::assertSame( array( "%'*10s", '%+d', '%-5s' ), cbuild_placeholders( "%-5s %+d %'*10s" ) );
	}

	public function test_a_translation_that_drops_the_precision_differs(): void {
		self::assertNotSame( cbuild_placeholders( 'At %.1f mm' ), cbuild_placeholders( 'À %f mm' ) );
	}

	// I18N-9 (the 1.12.0 release audit, D-3742): a whole-number conversion in the plugin's own words is refused.
	public function test_the_integer_conversions_are_found_and_the_others_are_not(): void {
		self::assertSame( array( '%2$d', '%d' ), cbuild_integer_placeholders( '%2$d of %1$s, %d, 100%%' ) );
		self::assertSame( array( '%05d', '%u' ), cbuild_integer_placeholders( '%05d, %u, %s and %.1f' ) );
		self::assertSame( array(), cbuild_integer_placeholders( 'Slot %s, %1$s of %2$s' ) );
	}
}
