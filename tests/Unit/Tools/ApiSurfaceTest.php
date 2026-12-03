<?php
/**
 * The API snapshot holds every job the plugin schedules and every key it writes on an order item.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Order\LineKeys;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * `composer api:check` sees only what `tools/api-surface.php` reads into the snapshot. A job or a key held on a class
 * of its own, as 1.7.0's are (D-1351), reaches it only when the tool reads that class (the 1.7.0 release audit's
 * SPEC-3 and DOCS-3, D-1705).
 */
#[Group( 'tools' )]
final class ApiSurfaceTest extends TestCase {

	/**
	 * The committed snapshot.
	 *
	 * @return array<string, mixed>
	 */
	private static function snapshot(): array {
		$snapshot = json_decode( (string) file_get_contents( dirname( __DIR__, 3 ) . '/tests/Fixtures/api-surface.json' ), true );
		self::assertIsArray( $snapshot );
		return $snapshot;
	}

	/**
	 * Every `cbuild_` job named by a `JOB` constant in `src/`.
	 *
	 * @return list<string>
	 */
	private static function jobs(): array {
		$jobs     = array();
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/src', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( str_ends_with( (string) $file, '.php' ) && preg_match_all( "/const (?:string )?JOB = '(cbuild_[a-z_]+)'/", (string) file_get_contents( (string) $file ), $found ) ) {
				$jobs = array_merge( $jobs, $found[1] );
			}
		}
		return $jobs;
	}

	public function test_every_job_the_plugin_schedules_is_in_the_snapshot(): void {
		$scheduled = self::snapshot()['scheduled_actions'];
		self::assertIsArray( $scheduled );
		self::assertContains( ImportExpiry::JOB, self::jobs() );
		foreach ( self::jobs() as $job ) {
			self::assertContains( $job, $scheduled, $job );
		}
	}

	public function test_the_order_items_lines_for_people_are_in_the_snapshot_apart_from_the_keys_it_hides(): void {
		$snapshot = self::snapshot();
		$shown    = $snapshot['shown_order_item_keys'] ?? null;
		self::assertIsArray( $shown, 'The snapshot has no shown_order_item_keys.' );
		$keys = array_values( ( new ReflectionClass( LineKeys::class ) )->getConstants() );
		self::assertSame( array( LineKeys::ASSEMBLY, LineKeys::TOLD ), $keys );
		foreach ( $keys as $key ) {
			self::assertContains( $key, $shown );
			self::assertNotContains( $key, (array) $snapshot['order_item_keys'] );
		}
	}
}
