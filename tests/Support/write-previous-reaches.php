<?php
/**
 * Writes `tests/Fixtures/previous-release/reaches.json` from the previous release's files (D-1610, D-1611):
 *
 *   git archive v1.6.0 | tar -x -C <folder>
 *   php tests/Support/write-previous-reaches.php <folder> 1.6.0
 *
 * Made again with the release's other fixtures (`members.json`, `constructions.json`), each release.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Tests\Support\PreviousReaches;
use CreativeBranding\SkateboardBuilder\Tests\Support\TemplateScopes;

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

$cbuild_root    = (string) ( $argv[1] ?? '' );
$cbuild_release = (string) ( $argv[2] ?? '' );
if ( ! is_dir( $cbuild_root . '/src' ) || 1 !== preg_match( '/^\d+\.\d+\.\d+$/', $cbuild_release ) ) {
	fwrite( STDERR, "Usage: php tests/Support/write-previous-reaches.php <the previous release's folder> <its version>\n" );
	exit( 1 );
}
$cbuild_fixture = PreviousReaches::fixture( $cbuild_root, $cbuild_release );
file_put_contents( PreviousReaches::FIXTURE, json_encode( $cbuild_fixture, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );
printf( "%d reaches and %d template includes of %s, in %s.\n", count( $cbuild_fixture['members'] ), count( $cbuild_fixture['templates'] ), $cbuild_release, PreviousReaches::FIXTURE );
