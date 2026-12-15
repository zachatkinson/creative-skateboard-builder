<?php
/**
 * The tests walk the plugin's source through one reader.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-1 (D-3580): six unit tests and an integration test each walked `src/` or `templates/`
 * in a loop of their own after `SourceCode::files()` became the one reader. A walk of a folder is built in
 * `SourceCode` alone, and the files kept here walk something else.
 */
final class OneSourceWalkTest extends TestCase {

	/**
	 * What builds a walk, written in two halves so this file does not hold it.
	 */
	private const WALK = 'RecursiveDirectory' . 'Iterator(';

	/**
	 * The files that may build a walk of their own, each with its reason.
	 */
	private const KEPT = array(
		// The one reader.
		'tests/Support/SourceCode.php',
		// Loads the domain's classes before any autoloader, so it cannot reach the test support.
		'tests/bootstrap-domain.php',
		// Each walks the root it is given, the previous release's as well as this one's.
		'tests/Support/TemplateScopes.php',
		'tests/Support/TemplateTypes.php',
		// Empties a temporary uploads folder the test made, not the plugin's source.
		'tests/Integration/PrintFileTest.php',
	);

	public function test_no_test_walks_a_folder_but_through_the_one_reader(): void {
		$walks = array();
		foreach ( SourceCode::files( 'tests' ) as $file ) {
			if ( ! in_array( $file, self::KEPT, true ) && str_contains( SourceCode::code( $file ), self::WALK ) ) {
				$walks[] = $file;
			}
		}
		self::assertSame( array(), $walks, 'read the folder with SourceCode::files()' );
	}

	public function test_each_file_kept_still_walks_a_folder(): void {
		foreach ( self::KEPT as $file ) {
			self::assertStringContainsString( self::WALK, SourceCode::code( $file ), $file );
		}
	}
}
