<?php
/**
 * The key check's browser spec: `other` writes another key's mark in the graphics' folder and prints what was there
 * (base64, or nothing where there was none); `back <base64>` puts it back, or deletes the mark where there was none.
 * Run with `wp eval-file`.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cbuild_args = isset( $args ) && is_array( $args ) ? $args : array();
$cbuild_mark = wp_get_upload_dir()['basedir'] . '/creative-skateboard-builder/graphics/' . GraphicNameKey::MARK;
if ( 'other' === ( $cbuild_args[0] ?? '' ) ) {
	$cbuild_kept = is_file( $cbuild_mark ) ? base64_encode( (string) file_get_contents( $cbuild_mark ) ) : ''; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a test's own file, carried through the shell.
	wp_mkdir_p( dirname( $cbuild_mark ) );
	file_put_contents( $cbuild_mark, str_repeat( '0', 64 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a test's own file.
	echo $cbuild_kept . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- base64, for the spec.
	return;
}
$cbuild_kept = (string) ( $cbuild_args[1] ?? '' );
if ( '' === $cbuild_kept ) {
	wp_delete_file( $cbuild_mark );
} else {
	file_put_contents( $cbuild_mark, (string) base64_decode( $cbuild_kept, true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode,WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a test's own file.
}
