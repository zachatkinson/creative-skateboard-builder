<?php
/**
 * The templates reach no static member that the previous release's class lacks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use PHPUnit\Framework\TestCase;

/**
 * A request that began on the previous release can include this release's template after the update swaps the files,
 * with the previous release's class already loaded. A static member the template calls must then be one that class had,
 * or the page stops (D-1351).
 * The admin's templates call the plugin's classes by their full names, which this reads; PreviousMembersTest is to read
 * every template.
 */
final class TemplateMembersTest extends TestCase {

	private const NAMESPACE_PREFIX = 'CreativeBranding\\SkateboardBuilder\\';

	public function test_no_admin_template_calls_a_static_member_the_previous_releases_class_lacks(): void {
		$previous = array();
		foreach ( (array) json_decode( (string) file_get_contents( __DIR__ . '/../../../Fixtures/previous-release/members.json' ), true ) as $class => $members ) {
			$previous[ strtolower( (string) $class ) ] = (array) $members;
		}
		self::assertNotSame( array(), $previous );
		$missing = array();
		$read    = 0;
		$files   = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../../templates/admin', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( ! $file instanceof \SplFileInfo || 'php' !== $file->getExtension() ) {
				continue;
			}
			preg_match_all( '/\\\\?CreativeBranding\\\\SkateboardBuilder\\\\([A-Za-z0-9\\\\]+)::([A-Za-z_][A-Za-z0-9_]*)(\()?/', (string) file_get_contents( $file->getPathname() ), $found, PREG_SET_ORDER );
			foreach ( $found as $call ) {
				++$read;
				$was = $previous[ strtolower( self::NAMESPACE_PREFIX . $call[1] ) ] ?? null;
				if ( null === $was || 'class' === $call[2] ) {
					continue;
				}
				$has = isset( $call[3] ) ? in_array( strtolower( $call[2] ), (array) $was['methods'], true ) : in_array( $call[2], (array) $was['constants'], true );
				if ( ! $has ) {
					$missing[] = $file->getFilename() . ' reaches ' . $call[1] . '::' . $call[2] . ( isset( $call[3] ) ? '()' : '' );
				}
			}
		}
		self::assertGreaterThan( 0, $read, 'the admin templates call the plugin\'s classes by their full names' );
		self::assertSame( array(), array_values( array_unique( $missing ) ), 'Put the member on a new class (D-1351).' );
	}
}
