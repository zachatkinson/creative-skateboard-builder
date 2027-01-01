<?php
/**
 * The digest of the files `KeptNames` reads under a plugin's root, as the parameter `keptInputs` (D-4125).
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

/*
 * D-4125. `KeptUsageProvider` counts a member used while its class is analysed, by lists `KeptNames` reads from files
 * PHPStan knows nothing of. PHPStan keeps a file's collected usages in its result cache until the file or a
 * parameter changes, so a class left as it was kept what the lists said when the cache was made: CI's static job
 * restores a cache from an earlier commit (D-3734), and one made before the previous release's fixture was 1.13.0's
 * held `BoardForKeys::REQUEST` unused once #420 took its last reader away. Any parameter's change makes the whole
 * cache again, so this one carries a digest of the lists. The files are those `KeptNames` names, which
 * `KeptInputsTest` holds to its sources.
 *
 * @param string $root The plugin's root, as `keptRoot`.
 * @return array{parameters: array{keptInputs: string}}
 */
return static function ( string $root ): array {
	$files = array(
		'tests/Fixtures/previous-release/reaches.json',
		'tests/Fixtures/previous-release/services.json',
		'tests/Fixtures/previous-release/constructions.json',
		'tests/Fixtures/api-surface.json',
		'docs/HOOKS.md',
		'tools/api-surface.php',
		'tools/test-seams-allowed.txt',
	);
	if ( is_dir( $root . '/templates' ) ) {
		$directory = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/templates', FilesystemIterator::SKIP_DOTS ) );
		foreach ( $directory as $file ) {
			if ( $file instanceof SplFileInfo && 'php' === $file->getExtension() ) {
				$files[] = 'templates/' . ltrim( substr( $file->getPathname(), strlen( $root . '/templates' ) ), '/' );
			}
		}
	}
	sort( $files );
	$context = hash_init( 'sha256' );
	foreach ( $files as $path ) {
		hash_update( $context, $path . "\0" );
		if ( is_file( $root . '/' . $path ) ) {
			hash_update_file( $context, $root . '/' . $path );
		}
	}
	return array( 'parameters' => array( 'keptInputs' => hash_final( $context ) ) );
};
