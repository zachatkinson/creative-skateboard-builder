<?php
/**
 * The templates, held to the members of the previous release's classes they reach.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * D-1351 for `templates/`: a request that began on the previous release holds that release's classes, and after the
 * files are replaced includes this release's templates. A template that reads a constant, or calls a static method,
 * that the previous release's class lacks stops with "Undefined constant": `step.php` read `BuildLink::WIDTH`, which
 * 1.6.0's BuildLink has not (the gate audit, D-1482). Until PreviousMembersTest scans the templates as it scans `src/`.
 */
final class TemplateMembersTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	/**
	 * The front's templates. The admin's are held when PreviousMembersTest scans every template: `Mount::table()`,
	 * which 1.6.0's Mount lacks, is left to the admin's lane (reported to the lead).
	 */
	private const FOLDERS = array( 'templates/builder', 'templates/account', 'templates/block' );

	public function test_no_template_reaches_a_member_the_previous_releases_class_lacks(): void {
		$members = (array) json_decode( (string) file_get_contents( self::ROOT . 'tests/Fixtures/previous-release/members.json' ), true );
		$missing = array();
		$read    = 0;
		foreach ( self::files() as $file ) {
			$code    = (string) file_get_contents( (string) $file );
			$aliases = array();
			preg_match_all( '/^use (CreativeBranding\\\\[A-Za-z\\\\]+?)(?: as (\w+))?;/m', $code, $uses, PREG_SET_ORDER );
			foreach ( $uses as $use ) {
				$aliases[ $use[2] ?? '' ?: substr( (string) strrchr( '\\' . $use[1], '\\' ), 1 ) ] = $use[1];
			}
			preg_match_all( '/(\\\\?CreativeBranding\\\\[A-Za-z\\\\]+|\b[A-Z]\w*)::([A-Za-z_]\w*)\s*(\()?/', $code, $reaches, PREG_SET_ORDER );
			foreach ( $reaches as $reach ) {
				$class = ltrim( $aliases[ $reach[1] ] ?? $reach[1], '\\' );
				if ( ! str_starts_with( $class, 'CreativeBranding\\' ) || ! isset( $members[ $class ] ) || 'class' === $reach[2] ) {
					continue;
				}
				++$read;
				$known = (array) $members[ $class ];
				$found = isset( $reach[3] ) ? in_array( strtolower( $reach[2] ), (array) $known['methods'], true ) : in_array( $reach[2], (array) $known['constants'], true );
				if ( ! $found ) {
					$missing[] = basename( (string) $file ) . ': ' . $class . '::' . $reach[2];
				}
			}
		}
		self::assertGreaterThan( 0, $read, 'the templates reach the previous release\'s classes' );
		self::assertSame( array(), $missing, 'A template reads no member the previous release\'s class lacks; a new one goes on a new class (D-1351).' );
	}

	/**
	 * The front's template files.
	 *
	 * @return list<string>
	 */
	private static function files(): array {
		$files = array();
		foreach ( self::FOLDERS as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$files[] = (string) $file;
			}
		}
		return $files;
	}
}
