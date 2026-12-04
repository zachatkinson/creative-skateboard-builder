<?php
/**
 * The services check fit with the shop's one engine (S2-22, D-1630).
 *
 * @package CreativeSkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;

/**
 * Outside the domain, only `ShopFit` builds the standard engine; every service asks it.
 */
final class OneFitEngineTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_no_service_builds_an_engine_of_its_own(): void {
		$built = array();
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			$path = str_replace( self::ROOT, '', (string) $file );
			if ( ! str_ends_with( $path, '.php' ) || str_starts_with( $path, 'src/Domain/' ) || 'src/Service/ShopFit.php' === $path ) {
				continue;
			}
			foreach ( (array) file( (string) $file ) as $number => $line ) {
				if ( str_contains( (string) $line, 'FitEngine::standard(' ) && ! str_contains( (string) $line, '@api' ) ) {
					$built[] = $path . ':' . ( $number + 1 );
				}
			}
		}

		self::assertSame( array(), $built, 'Each service takes ShopFit (D-1630); these build an engine of their own.' );
	}
}
