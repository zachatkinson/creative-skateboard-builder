<?php
/**
 * What the plugin prints inline is the text the build wrote, for a source by its name alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\Inline;
use PHPUnit\Framework\TestCase;

/**
 * L1-15 and S3-10: tools/inline-assets.cjs writes each source in assets/src/inline/ to build/inline/ as a PHP file that
 * returns its text. The unit suite's plugin folder has nothing built in it, so each test writes the file it reads, under
 * a name of its own process, and removes it after, with the folders it made (W0-4).
 */
final class InlineTest extends TestCase {

	/**
	 * The files this test wrote.
	 *
	 * @var list<string>
	 */
	private array $written = array();

	/**
	 * The folders this test made, the outermost first.
	 *
	 * @var list<string>
	 */
	private array $made = array();

	protected function tearDown(): void {
		foreach ( $this->written as $file ) {
			unlink( $file );
		}
		// A folder goes only when it is empty: another process's test may still have a file in it.
		foreach ( array_reverse( $this->made ) as $folder ) {
			@rmdir( $folder );
		}
		$this->written = array();
		$this->made    = array();
		parent::tearDown();
	}

	/**
	 * Writes what the build would for a source.
	 *
	 * @param string $file The source's name.
	 * @param string $text Its text.
	 */
	private function built( string $file, string $text ): void {
		$folder = CBUILD_PATH . 'build/inline/';
		foreach ( array( rtrim( CBUILD_PATH, '/' ), CBUILD_PATH . 'build', CBUILD_PATH . 'build/inline' ) as $level ) {
			if ( ! is_dir( $level ) && ! in_array( $level, $this->made, true ) ) {
				$this->made[] = $level;
			}
		}
		$this->written[] = $folder . $file . '.php';
		// Another process's test may make the folders first, or remove them, empty, as it ends: try again then.
		for ( $try = 0; $try < 5; ++$try ) {
			if ( ! is_dir( $folder ) ) {
				@mkdir( $folder, 0777, true );
			}
			if ( false !== @file_put_contents( $folder . $file . '.php', "<?php\nreturn " . var_export( $text, true ) . ";\n" ) ) {
				return;
			}
		}
		self::fail( 'The test could not write ' . $folder . $file . '.php' );
	}

	public function test_a_built_source_is_its_text(): void {
		$file = 'inline-test-' . getmypid() . '.css';
		$this->built( $file, '.cbuild-test{color:red}' );
		self::assertSame( '.cbuild-test{color:red}', Inline::text( $file ) );
	}

	public function test_a_source_the_build_has_not_written_is_nothing(): void {
		self::assertSame( '', Inline::text( 'inline-test-' . getmypid() . '-unbuilt.ts' ) );
	}

	/**
	 * W0-4: a run left `build/inline/` behind, empty, in the unit suite's plugin folder. Each folder the test makes goes
	 * with its files, unless another process's file is still in it.
	 */
	public function test_the_folders_it_made_go_with_its_files(): void {
		$folders = array( CBUILD_PATH . 'build/inline', CBUILD_PATH . 'build', rtrim( CBUILD_PATH, '/' ) );
		// An earlier run's empty folders go first, so this run makes the folders it must remove.
		foreach ( $folders as $folder ) {
			// Another process's file may keep it.
			@rmdir( $folder );
		}
		$this->built( 'inline-test-' . getmypid() . '-folders.css', '.cbuild-test{color:blue}' );
		$this->tearDown();
		foreach ( $folders as $folder ) {
			$left = is_dir( $folder ) ? array_diff( (array) scandir( $folder ), array( '.', '..' ) ) : null;
			self::assertNotSame( array(), $left, $folder . ' is left behind, empty' );
		}
	}

	public function test_a_name_that_is_not_a_sources_reads_nothing_though_a_file_has_it(): void {
		$file = 'inline-test-' . getmypid() . '.js';
		$this->built( $file, 'alert(1)' );
		self::assertSame( '', Inline::text( $file ), 'a script is TypeScript or CSS, by its source\'s name' );
	}
}
