<?php
/**
 * Whether the committed services fixture is the previous release's: the list `tools/upgrade/graph.php` made from that
 * release's zip, held against the fixture narrowed by the same `cbuild_calls_narrow()` (D-4166).
 *
 * The fixture is kept as that release's publication made it, until the next release's plan rebuilds it (D-4119): a
 * class the tool now leaves off, because the release names it only in its own file, stays in the fixture so this
 * release removes nothing public, while the list made today leaves it off. A byte comparison of the two could never
 * pass. Narrowed first, the fixture must match the list byte for byte, so a class or method missing from it, or one
 * whose arguments differ, still fails; only what the narrowing drops by design is not compared. Once the fixture is
 * the narrowed list, the narrowing changes nothing and the comparison is the byte comparison it replaces.
 *
 *   php tools/upgrade/same-services.php <the previous release's folder> <the fixture's services.json> <the list made>
 *
 * Exits 0 when they match, 1 naming what differs.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- a command-line tool of the upgrade's, never the plugin.

require_once __DIR__ . '/calls.php';

$cbuild_root    = (string) ( $_SERVER['argv'][1] ?? '' );
$cbuild_fixture = (string) ( $_SERVER['argv'][2] ?? '' );
$cbuild_made    = (string) ( $_SERVER['argv'][3] ?? '' );
if ( ! is_dir( $cbuild_root . '/src' ) || ! is_file( $cbuild_fixture ) || ! is_file( $cbuild_made ) ) {
	fwrite( STDERR, "Usage: php tools/upgrade/same-services.php <the previous release's folder> <the fixture's services.json> <the list made>\n" );
	exit( 1 );
}
$cbuild_kept = json_decode( (string) file_get_contents( $cbuild_fixture ), true );
if ( ! is_array( $cbuild_kept ) ) {
	fwrite( STDERR, "$cbuild_fixture is not a services list.\n" );
	exit( 1 );
}
$cbuild_narrowed = cbuild_calls_narrow( $cbuild_kept, $cbuild_root );
$cbuild_list     = (string) file_get_contents( $cbuild_made );
if ( (string) json_encode( $cbuild_narrowed, JSON_PRETTY_PRINT ) === $cbuild_list ) {
	printf( "The fixture, narrowed as the list is, is the list made: %d services.\n", count( $cbuild_narrowed ) );
	exit( 0 );
}
$cbuild_listed = (array) json_decode( $cbuild_list, true );
foreach ( array_unique( array_merge( array_keys( $cbuild_narrowed ), array_keys( $cbuild_listed ) ) ) as $cbuild_class ) {
	if ( ! isset( $cbuild_listed[ $cbuild_class ] ) ) {
		printf( "%s is in the fixture and not in the list made.\n", $cbuild_class );
	} elseif ( ! isset( $cbuild_narrowed[ $cbuild_class ] ) ) {
		printf( "%s is in the list made and not in the fixture.\n", $cbuild_class );
	} elseif ( $cbuild_narrowed[ $cbuild_class ] !== $cbuild_listed[ $cbuild_class ] ) {
		printf( "%s's methods differ.\n", $cbuild_class );
	}
}
echo "The fixture, narrowed as the list is, is not the list made.\n";
exit( 1 );
