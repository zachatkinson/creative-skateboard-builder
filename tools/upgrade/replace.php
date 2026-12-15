<?php
/**
 * The plugin's files replaced as the upgrader replaces them, for the checks that load the previous release first and
 * then go on in the same request: graph.php's `check` and straddle.php.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- WP-CLI's eval-file in wp-env, never the plugin.

/**
 * The upgrader's way: the old folder emptied, the new files copied in (wp-admin/includes/class-wp-upgrader.php).
 *
 * @param string $copy The plugin's folder, the previous release's files in it.
 * @param string $from The new build's folder.
 */
function cbuild_replace_folder( string $copy, string $from ): void {
	$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $copy, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $files as $file ) {
		$file->isDir() ? rmdir( $file->getPathname() ) : unlink( $file->getPathname() );
	}
	$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $from, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
	foreach ( $files as $file ) {
		$to = $copy . '/' . substr( $file->getPathname(), strlen( $from ) + 1 );
		$file->isDir() ? mkdir( $to ) : copy( $file->getPathname(), $to );
	}
}
