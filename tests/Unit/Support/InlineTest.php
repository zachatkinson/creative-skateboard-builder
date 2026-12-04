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
 * a name of its own process, and removes it after.
 */
final class InlineTest extends TestCase {

	/**
	 * The files this test wrote.
	 *
	 * @var list<string>
	 */
	private array $written = array();

	protected function tearDown(): void {
		foreach ( $this->written as $file ) {
			unlink( $file );
		}
		// The folders stay, empty, which git does not see: another process's test may be writing in them.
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
		if ( ! is_dir( $folder ) ) {
			// Another process's test may make it first.
			@mkdir( $folder, 0777, true );
		}
		$this->written[] = $folder . $file . '.php';
		file_put_contents( $folder . $file . '.php', "<?php\nreturn " . var_export( $text, true ) . ";\n" );
	}

	public function test_a_built_source_is_its_text(): void {
		$file = 'inline-test-' . getmypid() . '.css';
		$this->built( $file, '.cbuild-test{color:red}' );
		self::assertSame( '.cbuild-test{color:red}', Inline::text( $file ) );
	}

	public function test_a_source_the_build_has_not_written_is_nothing(): void {
		self::assertSame( '', Inline::text( 'inline-test-' . getmypid() . '-unbuilt.ts' ) );
	}

	public function test_a_name_that_is_not_a_sources_reads_nothing_though_a_file_has_it(): void {
		$file = 'inline-test-' . getmypid() . '.js';
		$this->built( $file, 'alert(1)' );
		self::assertSame( '', Inline::text( $file ), 'a script is TypeScript or CSS, by its source\'s name' );
	}
}
