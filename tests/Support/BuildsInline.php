<?php
/**
 * Writes what the build would write to build/inline/, for a unit test.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * tools/inline-assets.cjs writes each source in assets/src/inline/ to build/inline/ as a PHP file that returns its text.
 * The unit suite's plugin folder has nothing built in it, so a test writes the file it reads and removes it after,
 * with the folders it made (W0-4). Under paratest another process may make the folders first, or remove them, empty,
 * as it ends, so the write is tried again (the 1.14.0 audit's TUNIT-2, D-4164): every unit test writes here.
 */
trait BuildsInline {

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

	/**
	 * Removes what this test wrote, and each folder it made that is empty: another process's test may still have a file
	 * in it.
	 */
	private function unbuilt(): void {
		foreach ( $this->written as $file ) {
			@unlink( $file );
		}
		foreach ( array_reverse( $this->made ) as $folder ) {
			@rmdir( $folder );
		}
		$this->written = array();
		$this->made    = array();
	}
}
