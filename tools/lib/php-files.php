<?php
/**
 * A folder's PHP files, for the gates' scanners: each `.php` file under it, at any depth, sorted, so two runs print
 * their findings in the same order. Gates 11 and 13 read the domain this way (tools/gate-domain-strings.php,
 * tools/gate-domain-declares.php).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

/**
 * Each PHP file under a folder, sorted.
 *
 * @param string $dir The folder.
 * @return list<string>
 */
function cbuild_php_files( string $dir ): array {
	$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	$paths = array();
	foreach ( $files as $file ) {
		if ( $file instanceof SplFileInfo && 'php' === $file->getExtension() ) {
			$paths[] = $file->getPathname();
		}
	}
	sort( $paths );
	return $paths;
}
