<?php
/**
 * A shopper's request that began on the previous release and goes on after the files are replaced (D-1610, D-1611).
 *
 * The previous release is booted as a front-end request boots it, its builder page and its step's shelf are built and
 * the build link read, all from its own classes; then the folder is emptied and this release's files copied in, as the
 * upgrader does, and the page is drawn at the deck step. Its old `BuilderPage::render()` then includes this release's
 * `templates/builder/builder.php` with the variables it sets, and its old `StepShelf::of()` loads this release's
 * `Shelf` and calls `Shelf::named()`. A warning, a "Call to undefined method", an "Undefined constant" or a page drawn
 * as the builder's failure is named.
 *
 *   wp --skip-plugins=<copy> eval-file tools/upgrade/straddle.php <the copy's folder> <the new build's folder> <a kit's ID>
 *
 * The kit must be published with a slot keyed `deck`, as `seed.php kits` makes them. The copy's folder is left with
 * the new files in it, as graph.php's check leaves it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- WP-CLI's eval-file in wp-env, never the plugin.

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( 1 );
}

$cbuild_args = $args ?? array(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- eval-file's own.
$cbuild_copy = (string) ( $cbuild_args[0] ?? '' );
$cbuild_new  = (string) ( $cbuild_args[1] ?? '' );
$cbuild_kit  = (int) ( $cbuild_args[2] ?? 0 );
if ( ! is_file( $cbuild_copy . '/creative-skateboard-builder.php' ) || ! is_file( $cbuild_new . '/creative-skateboard-builder.php' ) || $cbuild_kit < 1 ) {
	WP_CLI::error( 'Usage: straddle.php <copy> <new build> <kit ID>' );
}
if ( class_exists( 'CreativeBranding\\SkateboardBuilder\\Container', false ) ) {
	WP_CLI::error( 'The plugin is already loaded: skip the copy with --skip-plugins.' );
}

// The previous release, booted as a shopper's page boots it.
require $cbuild_copy . '/creative-skateboard-builder.php';
$cbuild_c = CreativeBranding\SkateboardBuilder\Plugin::container();
foreach ( $cbuild_c->hookablesFor( ...CreativeBranding\SkateboardBuilder\Scope::atBoot( false, false, false ) ) as $cbuild_hookable ) {
	$cbuild_hookable->register();
}
$cbuild_page  = $cbuild_c->get( 'CreativeBranding\\SkateboardBuilder\\Front\\BuilderPage' );
$cbuild_shelf = $cbuild_c->get( 'CreativeBranding\\SkateboardBuilder\\Service\\StepShelf' );
$cbuild_link  = CreativeBranding\SkateboardBuilder\Front\BuildLink::read( array( 'step' => 'deck' ) );
$cbuild_held  = array_values(
	array_filter(
		array( 'Front\\BuilderPage', 'Service\\StepShelf', 'Front\\BuildLink', 'Domain\\Look\\Shelf' ),
		static fn( string $c ): bool => class_exists( 'CreativeBranding\\SkateboardBuilder\\' . $c, false )
	)
);
WP_CLI::log( 'Loaded from the previous release before the files are replaced: ' . implode( ', ', $cbuild_held ) . '.' );

// The upgrader's way: the old folder emptied, the new files copied in (wp-admin/includes/class-wp-upgrader.php).
$cbuild_files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cbuild_copy, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
foreach ( $cbuild_files as $cbuild_file ) {
	$cbuild_file->isDir() ? rmdir( $cbuild_file->getPathname() ) : unlink( $cbuild_file->getPathname() );
}
$cbuild_files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cbuild_new, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
foreach ( $cbuild_files as $cbuild_file ) {
	$cbuild_to = $cbuild_copy . '/' . substr( $cbuild_file->getPathname(), strlen( $cbuild_new ) + 1 );
	$cbuild_file->isDir() ? mkdir( $cbuild_to ) : copy( $cbuild_file->getPathname(), $cbuild_to );
}

// The page drawn by the old render(), which includes the new templates and, at the deck step, asks the old shelf.
$cbuild_raised = array();
set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- the check's own catch.
	static function ( int $level, string $message, string $file = '', int $line = 0 ) use ( &$cbuild_raised, $cbuild_copy ): bool {
		if ( str_contains( $file, '/' . basename( $cbuild_copy ) . '/' ) ) {
			$cbuild_raised[] = sprintf( '%s (%s:%d)', $message, basename( $file ), $line );
		}
		return false;
	}
);
$cbuild_logged = array();
add_action(
	'cbuild_log',
	static function ( ...$cbuild_said ) use ( &$cbuild_logged ): void {
		$cbuild_logged[] = wp_json_encode( $cbuild_said );
	}
);
try {
	$cbuild_html = $cbuild_page->render( $cbuild_kit, $cbuild_link, home_url( '/' ), false );
} catch ( Throwable $cbuild_e ) {
	$cbuild_html     = '';
	$cbuild_raised[] = $cbuild_e::class . ': ' . $cbuild_e->getMessage();
}
restore_error_handler();
$cbuild_failed = $cbuild_raised;
if ( ! preg_match( '/<div class="cbuild(?: [^"]*)?" data-kit="' . $cbuild_kit . '"/', $cbuild_html ) ) {
	$cbuild_failed[] = 'the builder\'s root has no cbuild class, or the page is the builder\'s failure: ' . substr( wp_strip_all_tags( $cbuild_html ), 0, 300 );
}
if ( ! str_contains( $cbuild_html, 'cbuild-card' ) ) {
	$cbuild_failed[] = 'the deck step lists no card, so the old StepShelf::of() did not run to its cards';
}
$cbuild_now = array_values(
	array_filter(
		array( 'Domain\\Look\\Shelf', 'Domain\\Measure\\SizeName' ),
		static fn( string $c ): bool => class_exists( 'CreativeBranding\\SkateboardBuilder\\' . $c, false )
	)
);
WP_CLI::log( 'Loaded after: ' . implode( ', ', $cbuild_now ) . '.' );
foreach ( $cbuild_failed as $cbuild_line ) {
	WP_CLI::log( '  ' . $cbuild_line );
}
if ( array() !== $cbuild_failed ) {
	WP_CLI::error( sprintf( '%d breaks in a shopper\'s request that began on the previous release.', count( $cbuild_failed ) ) );
}
WP_CLI::success( 'The previous release\'s builder page and step shelf draw the deck step on this release\'s files and templates.' );
