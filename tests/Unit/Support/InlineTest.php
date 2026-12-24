<?php
/**
 * What the plugin prints inline is the text the build wrote, for a source by its name alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\Inline;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuildsInline;
use PHPUnit\Framework\TestCase;

/**
 * L1-15 and S3-10: tools/inline-assets.cjs writes each source in assets/src/inline/ to build/inline/ as a PHP file that
 * returns its text. The unit suite's plugin folder has nothing built in it, so each test writes the file it reads, under
 * a name of its own process, through `BuildsInline`, and removes it after, with the folders it made (W0-4).
 */
final class InlineTest extends TestCase {

	use BuildsInline;

	protected function tearDown(): void {
		$this->unbuilt();
		parent::tearDown();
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
		$this->unbuilt();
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

	/**
	 * The 1.14.0 audit's TUNIT-2 (D-4164): a test that made the folder and wrote its file with no retry raced this
	 * class's tests under paratest, a warning and so a red. One helper writes the build's inline files for every test.
	 */
	public function test_no_unit_test_but_the_shared_helper_writes_the_builds_inline_files(): void {
		$writing = array();
		$files   = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__ ), \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			$code = $file instanceof \SplFileInfo && 'php' === $file->getExtension() ? (string) file_get_contents( $file->getPathname() ) : '';
			if ( str_contains( $code, 'build/inline' ) && ( str_contains( $code, 'mkdir' . '(' ) || str_contains( $code, 'file_put_contents' . '(' ) ) ) {
				$writing[] = substr( $file->getPathname(), strlen( dirname( __DIR__ ) ) + 1 );
			}
		}
		self::assertSame( array(), $writing );
	}
}
