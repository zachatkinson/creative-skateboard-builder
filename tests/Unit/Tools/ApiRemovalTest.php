<?php
/**
 * A public item goes only after a deprecation (S13-4).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * `composer api:check` against a release's snapshot (docs/AUDIT.md: from 1.0, removing something public needs a
 * deprecation first). The release is a fixture here: the committed snapshot with an item it no longer has.
 */
#[Group( 'tools' )]
final class ApiRemovalTest extends TestCase {

	/**
	 * The check's output and exit code, against a release's snapshot.
	 *
	 * @param array<string, mixed> $release The release's snapshot.
	 * @return array{0: int, 1: string}
	 */
	private static function check( array $release ): array {
		$root = dirname( __DIR__, 3 );
		$file = (string) tempnam( sys_get_temp_dir(), 'cbuild-api-' );
		file_put_contents( $file, (string) json_encode( $release ) );
		$command = 'CBUILD_API_BASE=' . escapeshellarg( $file ) . ' php ' . escapeshellarg( $root . '/tools/api-surface.php' ) . ' --check 2>&1';
		exec( $command, $lines, $code );
		unlink( $file );
		return array( $code, implode( "\n", $lines ) );
	}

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

	// The 1.6.0 audit's S13-4: a hook could go in one green commit (snapshot, HOOKS.md and a changelog line).
	public function test_a_hook_the_release_had_and_the_code_lost_fails_the_check(): void {
		$release              = self::snapshot();
		$release['filters'][] = 'cbuild_gone_without_notice';
		[ $code, $said ]      = self::check( $release );
		self::assertSame( 1, $code, $said );
		self::assertStringContainsString( 'filters `cbuild_gone_without_notice`', $said );
	}

	public function test_the_release_snapshot_as_it_is_passes(): void {
		[ $code, $said ] = self::check( self::snapshot() );
		self::assertSame( 0, $code, $said );
	}
}
