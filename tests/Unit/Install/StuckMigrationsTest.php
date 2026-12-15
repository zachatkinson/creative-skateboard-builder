<?php
/**
 * The data update that keeps failing.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationState;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationStatus;
use CreativeBranding\SkateboardBuilder\Install\Migrations\StuckMigrations;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B4-11 and COH-B4-10 (D-2342): the rule that an update is stuck after two failures sat
 * in Site Health's words, and the pictures' test's route was written twice there.
 */
final class StuckMigrationsTest extends TestCase {

	/**
	 * A migration's stored state after some failures.
	 *
	 * @param string $key      Its key.
	 * @param int    $failures How many times it failed.
	 * @return array<string, mixed>
	 */
	private static function failed( string $key, int $failures ): array {
		$state = new MigrationState( $key, MigrationStatus::Pending, Cursor::start() );
		for ( $at = 0; $at < $failures; $at++ ) {
			$state = $state->started( 100 + $at )->failed( 'e', 160 + $at );
		}
		return $state->toArray();
	}

	public function test_an_update_failed_twice_is_stuck_and_once_is_not(): void {
		self::assertNull( StuckMigrations::first( array( 'a' => self::failed( 'a', 1 ) ) ) );
		self::assertSame( 'b', StuckMigrations::first( array( 'a' => self::failed( 'a', 1 ), 'b' => self::failed( 'b', 2 ), 'c' => self::failed( 'c', 3 ) ) )?->key );
		self::assertNull( StuckMigrations::first( array() ) );
	}

	public function test_the_pictures_route_is_the_one_registered(): void {
		// The route read from the constant as written, as the rest of the case reads the file (the after-fixes review's
		// T-1, D-3629), where it read the private constant by reflection.
		$code = (string) file_get_contents( dirname( __DIR__, 3 ) . '/src/Health/SiteHealth.php' );
		self::assertSame( 1, preg_match( "/PICTURES_ROUTE = '([^']+)'/", $code, $found ) );
		$route = $found[1];
		self::assertSame( 2, substr_count( $code, "'" . $route . "'" ), 'the constant and the route registered, as the snapshot reads it: no third copy' );
		self::assertStringContainsString( 'self::PICTURES_ROUTE', $code );
	}
}
