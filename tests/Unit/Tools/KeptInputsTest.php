<?php
/**
 * The dead-code detector's lists, read again when one changes, a result cache warm or not.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * D-4125. `KeptUsageProvider` counts a member used while its class is analysed, so PHPStan's result cache held what
 * the lists said when it was made, for each class left as it was: CI's static job, on a cache restored from before the
 * previous release's fixture was 1.13.0's, called `BoardForKeys::REQUEST` unused. `keptInputs`, a digest of the lists,
 * makes the cache again when one changes. A copy of the fixture plugin is analysed twice with one cache: the second
 * run, with a method added to the previous release's reaches, keeps it.
 */
final class KeptInputsTest extends TestCase {

	private string $work = '';

	protected function setUp(): void {
		$this->work = sys_get_temp_dir() . '/cbuild-kept-inputs-' . getmypid();
		$this->copy( dirname( __DIR__, 2 ) . '/Fixtures/dead-code', $this->work );
	}

	protected function tearDown(): void {
		exec( 'rm -rf ' . escapeshellarg( $this->work ) );
	}

	public function test_a_method_the_previous_release_comes_to_reach_is_kept_on_a_warm_cache(): void {
		$root    = dirname( __DIR__, 3 );
		$reaches = $this->work . '/tests/Fixtures/previous-release/reaches.json';
		file_put_contents( $reaches, '{"release": "0.0.0", "members": {}}' );
		file_put_contents(
			$this->work . '/phpstan.neon',
			"includes:\n    - {$root}/tools/phpstan/kept.neon\n    - kept-inputs.php\n\nparameters:\n    level: 9\n    tmpDir: {$this->work}/cache\n    keptRoot: {$this->work}\n    paths:\n        - src\n"
		);
		file_put_contents( $this->work . '/kept-inputs.php', "<?php\nreturn ( require '{$root}/tools/phpstan/kept-digest.php' )( __DIR__ );\n" );

		self::assertContains( 'reachedByTheOldRelease', $this->dead(), 'named by nothing, it is dead' );
		file_put_contents( $reaches, '{"release": "0.0.0", "members": {"Page->reachedByTheOldRelease()": ["Caller"]}}' );
		self::assertNotContains( 'reachedByTheOldRelease', $this->dead(), 'the cache made again once the list names it' );
	}

	public function test_the_digest_reads_every_file_kept_names_reads(): void {
		$root  = dirname( __DIR__, 3 );
		$names = (string) file_get_contents( $root . '/tools/phpstan/KeptNames.php' );
		preg_match_all( "/\\\$source\\s*=\\s*'([^'\$]+)'/", $names, $sources );
		$read  = array_values( array_diff( array_unique( $sources[1] ), array( 'templates/' ) ) );
		$files = (string) file_get_contents( $root . '/tools/phpstan/kept-digest.php' );
		self::assertNotSame( array(), $read );
		foreach ( $read as $path ) {
			self::assertStringContainsString( "'" . $path . "'", $files, $path . ', which KeptNames reads, is in the digest' );
		}
		self::assertStringContainsString( "'/templates'", $names, 'KeptNames reads the templates' );
		self::assertStringContainsString( "'/templates'", $files, 'and so does the digest' );

		$before = ( require $root . '/tools/phpstan/kept-digest.php' )( $this->work );
		file_put_contents( $this->work . '/templates/page.php', "\n", FILE_APPEND );
		self::assertNotSame( $before, ( require $root . '/tools/phpstan/kept-digest.php' )( $this->work ), 'a template changed, the digest changes' );
	}

	/**
	 * The names of the members the detector calls dead in the copy.
	 *
	 * @return list<string>
	 */
	private function dead(): array {
		$root = dirname( __DIR__, 3 );
		$out  = array();
		exec( 'cd ' . escapeshellarg( $this->work ) . ' && ' . escapeshellarg( $root . '/vendor/bin/phpstan' ) . ' analyse -c phpstan.neon --no-progress --error-format=json --memory-limit=1G 2>/dev/null', $out );
		$found = json_decode( implode( "\n", $out ), true );
		self::assertIsArray( $found, 'PHPStan answered with JSON: ' . implode( ' | ', $out ) );
		$dead = array();
		foreach ( (array) ( $found['files'] ?? array() ) as $file ) {
			foreach ( (array) ( (array) $file )['messages'] as $message ) {
				$message = (array) $message;
				if ( str_contains( (string) ( $message['identifier'] ?? '' ), 'shipmonk.dead' ) ) {
					$dead[] = (string) preg_replace( '/^.*::(\w+)(?:\(\))?$/', '$1', trim( (string) $message['message'] ) );
				}
			}
		}
		return $dead;
	}

	/**
	 * A copy of a folder.
	 *
	 * @param string $from The folder.
	 * @param string $to   Where to.
	 */
	private function copy( string $from, string $to ): void {
		exec( 'mkdir -p ' . escapeshellarg( $to ) . ' && cp -R ' . escapeshellarg( $from ) . '/. ' . escapeshellarg( $to ) );
	}
}
