<?php
/**
 * Gate 46's scanner (D-3467): every test file under a folder over 1,000 lines, counted as `wc -l` counts them. A test
 * file that size holds more than one job, so it is split by what it tests, one job a file, its helpers shared through
 * tests/Support or tests/e2e/support. The fixtures, the snapshots and installed packages are data, not tests, and are
 * left out. There is no list of exceptions. Prints one problem a line; prints nothing when all is well.
 *
 * Run: php tools/gate-size-tests.php tests
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

const CBUILD_SIZE_TEST_FILE = 1000;

/**
 * Whether a path is a test file the gate reads: code, outside the fixtures, the snapshots and installed packages.
 *
 * @param string $cbuild_path The file's path, with forward slashes.
 * @return bool
 */
function cbuild_size_tests_read( string $cbuild_path ): bool {
	if ( 1 === preg_match( '~/(Fixtures|__snapshots__|node_modules|vendor)/~', $cbuild_path ) ) {
		return false;
	}
	return 1 === preg_match( '~\.(php|ts|tsx|mts|js|mjs|cjs)$~', $cbuild_path );
}

$cbuild_root = $argv[1] ?? 'tests';
if ( ! is_dir( $cbuild_root ) ) {
	return;
}
$cbuild_files = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $cbuild_root, FilesystemIterator::SKIP_DOTS )
);
$cbuild_over  = array();
foreach ( $cbuild_files as $cbuild_file ) {
	$cbuild_path = str_replace( '\\', '/', (string) $cbuild_file );
	if ( ! $cbuild_file instanceof SplFileInfo || ! $cbuild_file->isFile() || ! cbuild_size_tests_read( $cbuild_path ) ) {
		continue;
	}
	$cbuild_lines = substr_count( (string) file_get_contents( $cbuild_path ), "\n" );
	if ( $cbuild_lines > CBUILD_SIZE_TEST_FILE ) {
		$cbuild_over[ $cbuild_path ] = $cbuild_lines;
	}
}
ksort( $cbuild_over );
foreach ( $cbuild_over as $cbuild_path => $cbuild_lines ) {
	echo $cbuild_path . ': ' . $cbuild_lines . ' lines, over ' . CBUILD_SIZE_TEST_FILE . "\n";
}
