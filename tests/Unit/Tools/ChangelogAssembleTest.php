<?php
/**
 * The changelog's assembly refuses what would write a malformed release entry (the 1.11.0 audit's ALL-I2-12, D-3361).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * `php tools/changelog.php --assemble <version> <date>`, run on a copy of the tool in a folder of its own.
 */
final class ChangelogAssembleTest extends TestCase {

	private const CHANGELOG = "# Changelog\n\n## [Unreleased]\n\n## [1.10.0] - 2026-12-09\n\n### Fixed\n\n- Old.\n\n[1.10.0]: https://example.com/compare/v1.9.0...v1.10.0\n";

	private string $root = '';

	protected function setUp(): void {
		$this->root = sys_get_temp_dir() . '/cbuild-changelog-' . bin2hex( random_bytes( 4 ) );
		mkdir( $this->root . '/tools', 0777, true );
		mkdir( $this->root . '/changelog.d' );
		copy( dirname( __DIR__, 3 ) . '/tools/changelog.php', $this->root . '/tools/changelog.php' );
		file_put_contents( $this->root . '/changelog.d/lane.md', "### Fixed\n\n- New.\n" );
		file_put_contents( $this->root . '/CHANGELOG.md', self::CHANGELOG );
	}

	protected function tearDown(): void {
		foreach ( array( '/changelog.d/lane.md', '/tools/changelog.php', '/CHANGELOG.md' ) as $file ) {
			if ( is_file( $this->root . $file ) ) {
				unlink( $this->root . $file );
			}
		}
		rmdir( $this->root . '/changelog.d' );
		rmdir( $this->root . '/tools' );
		rmdir( $this->root );
	}

	/**
	 * The tool run with these arguments: its exit code and what it said.
	 *
	 * @param string ...$arguments The arguments after --assemble.
	 * @return array{0: int, 1: string}
	 */
	private function assemble( string ...$arguments ): array {
		$command = 'php ' . escapeshellarg( $this->root . '/tools/changelog.php' ) . ' --assemble ' . implode( ' ', array_map( 'escapeshellarg', $arguments ) ) . ' 2>&1';
		exec( $command, $output, $code );
		return array( $code, implode( "\n", $output ) );
	}

	public function test_a_release_dated_yyyy_mm_dd_is_assembled(): void {
		self::assertSame( 0, $this->assemble( '1.11.0', '2026-12-14' )[0] );
		self::assertStringContainsString( "## [1.11.0] - 2026-12-14\n\n### Fixed\n\n- New.", (string) file_get_contents( $this->root . '/CHANGELOG.md' ) );
	}

	public function test_a_date_written_another_way_is_refused_and_nothing_is_changed(): void {
		[ $code, $said ] = $this->assemble( '1.11.0', '14-12-2026' );
		self::assertSame( 1, $code );
		self::assertStringContainsString( 'the date "14-12-2026" is not a day written YYYY-MM-DD', $said );
		self::assertSame( self::CHANGELOG, file_get_contents( $this->root . '/CHANGELOG.md' ) );
		self::assertFileExists( $this->root . '/changelog.d/lane.md' );
		self::assertSame( 1, $this->assemble( '1.11.0', '2026-02-30' )[0], 'a day no calendar has' );
		self::assertSame( 1, $this->assemble( 'v1.11', '2026-12-14' )[0], 'a version not x.y.z' );
	}

	public function test_an_unreleased_body_under_a_heading_keep_a_changelog_does_not_name_is_refused(): void {
		file_put_contents( $this->root . '/CHANGELOG.md', str_replace( "## [Unreleased]\n", "## [Unreleased]\n\n### Tweaked\n\n- Odd.\n", self::CHANGELOG ) );
		[ $code, $said ] = $this->assemble( '1.11.0', '2026-12-14' );
		self::assertSame( 1, $code );
		self::assertStringContainsString( '"Tweaked" is no Keep a Changelog heading', $said );
	}
}
