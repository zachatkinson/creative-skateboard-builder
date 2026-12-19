<?php
/**
 * The previous release's classes loaded before the update swaps the files, joined from each kind of request, and held
 * against the classes this release calls new methods on because the previous release never loads them (D-1352).
 *
 * `tools/upgrade/graph.php` writes `loaded-admin.json`, `loaded-cron.json` and `loaded-cli.json` as each kind of request
 * boots the previous release, and `tools/upgrade/loaded.php` joins to `loaded-admin.json` what the previous release's
 * admin screens load as `tools/upgrade/screens.mjs` opens them (B11, D-1540); `tools/upgrade/loaded.php` writes `loaded-update.json`, `loaded-queue.json` and
 * `loaded-rest.json` in the update's own request, a queue run and a request to the plugin's routes. This joins them into
 * `loaded.json` in the same folder and fails, naming each:
 *   - a kind that wrote nothing, so the measure is not whole;
 *   - a class of `never-loaded.json` that one of them loaded: its exemption no longer holds, and the method goes on a
 *     class of its own (D-1352).
 * With a fixture given, it notes, and does not fail on, a class the previous release shipped (its `members.json`'s)
 * that was loaded and the fixture's `loaded.json` does not list: which classes a run loads depends on its timing and
 * the jobs that run, so CI's runs load some a lane's do not (CI's run 47162605155). The note says to top the fixture
 * up from the run's own list, which `upgrade.sh` prints, and `loaded.release` names the release it was measured on, which
 * `PreviousReleaseNamesTest` holds to the fixture's (the 1.12.0 release audit's UPG-1, D-3742). A class this release adds is no measure of the previous
 * one's, and is never noted.
 *
 *   php tools/upgrade/loaded-check.php <folder> <never-loaded.json> [<the fixture's loaded.json> <members.json>]
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- a command-line tool of the upgrade's, never the plugin.

/**
 * The kinds of request measured.
 */
const CBUILD_LOADED_KINDS = array( 'admin', 'cron', 'cli', 'update', 'queue', 'rest' );

/**
 * A JSON file's contents, or null when it is not there or not JSON.
 *
 * @param string $file The file.
 */
function cbuild_loaded_json( string $file ): mixed {
	return is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
}

/**
 * Each kind's classes, by kind, and the kinds that wrote nothing.
 *
 * @param string $folder Where the kinds' files are.
 * @return array{0: array<string, list<string>>, 1: list<string>}
 */
function cbuild_loaded_kinds( string $folder ): array {
	$kinds   = array();
	$missing = array();
	foreach ( CBUILD_LOADED_KINDS as $kind ) {
		$read = cbuild_loaded_json( $folder . '/loaded-' . $kind . '.json' );
		if ( ! is_array( $read ) || array() === $read ) {
			$missing[] = $kind;
			continue;
		}
		$kinds[ $kind ] = array_values( array_filter( $read, 'is_string' ) );
	}
	return array( $kinds, $missing );
}

/**
 * What is wrong with the measure, one line each; none when it holds.
 *
 * @param array<string, list<string>> $kinds   Each kind's classes.
 * @param list<string>                $missing The kinds that wrote nothing.
 * @param array<string, string>       $never   The classes exempt as never loaded, each with its reason.
 * @return list<string>
 */
function cbuild_loaded_problems( array $kinds, array $missing, array $never ): array {
	$problems = array_map( static fn( string $kind ): string => sprintf( 'the %s request recorded no class', $kind ), $missing );
	foreach ( $kinds as $kind => $classes ) {
		foreach ( array_intersect( array_keys( $never ), $classes ) as $class ) {
			$problems[] = sprintf( '%s is loaded in the %s request, so its never-loaded exemption does not hold: its new methods go on a class of their own (D-1352)', $class, $kind );
		}
	}
	return $problems;
}

/**
 * The previous release's classes loaded that the fixture does not list, one line each, to top it up; none without a
 * fixture.
 *
 * @param array<string, list<string>> $kinds   Each kind's classes.
 * @param list<string>|null           $fixture The fixture's classes, when it is checked.
 * @param list<string>                $shipped The classes the previous release shipped.
 * @return list<string>
 */
function cbuild_loaded_notes( array $kinds, ?array $fixture, array $shipped ): array {
	if ( null === $fixture || array() === $kinds ) {
		return array();
	}
	$all = array_values( array_unique( array_merge( ...array_values( $kinds ) ) ) );
	return array_values( array_map( static fn( string $class ): string => sprintf( '%s is loaded and the fixture\'s loaded.json does not list it: add it from the loaded classes this run printed', $class ), array_diff( array_intersect( $all, $shipped ), $fixture ) ) );
}

if ( 'cli' === PHP_SAPI && isset( $_SERVER['argv'][0] ) && realpath( (string) $_SERVER['argv'][0] ) === __FILE__ ) {
	$cbuild_folder  = (string) ( $_SERVER['argv'][1] ?? '' );
	$cbuild_never   = cbuild_loaded_json( (string) ( $_SERVER['argv'][2] ?? '' ) );
	$cbuild_fixture = isset( $_SERVER['argv'][3] ) ? ( cbuild_loaded_json( (string) $_SERVER['argv'][3] ) ?? array() ) : null;
	$cbuild_members = isset( $_SERVER['argv'][4] ) ? cbuild_loaded_json( (string) $_SERVER['argv'][4] ) : null;
	if ( ! is_dir( $cbuild_folder ) || ! is_array( $cbuild_never ) ) {
		fwrite( STDERR, "Usage: php tools/upgrade/loaded-check.php <folder> <never-loaded.json> [<fixture's loaded.json> <members.json>]\n" );
		exit( 2 );
	}
	[ $cbuild_kinds, $cbuild_missing ] = cbuild_loaded_kinds( $cbuild_folder );
	$cbuild_all                        = array_values( array_unique( array() === $cbuild_kinds ? array() : array_merge( ...array_values( $cbuild_kinds ) ) ) );
	sort( $cbuild_all );
	file_put_contents( $cbuild_folder . '/loaded.json', json_encode( $cbuild_all, JSON_PRETTY_PRINT ) . "\n" );
	$cbuild_problems = cbuild_loaded_problems( $cbuild_kinds, $cbuild_missing, array_filter( $cbuild_never, 'is_string' ) );
	$cbuild_notes    = cbuild_loaded_notes( $cbuild_kinds, is_array( $cbuild_fixture ) ? array_values( array_filter( $cbuild_fixture, 'is_string' ) ) : null, is_array( $cbuild_members ) ? array_map( 'strval', array_keys( $cbuild_members ) ) : array() );
	foreach ( $cbuild_problems as $cbuild_line ) {
		echo $cbuild_line, "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a terminal, not a page.
	}
	foreach ( $cbuild_notes as $cbuild_line ) {
		echo 'Note: ', $cbuild_line, "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a terminal, not a page.
	}
	if ( array() === $cbuild_problems ) {
		printf( "%d of the previous release's classes loaded before the update swaps the files, over %s requests; none of never-loaded.json's.\n", count( $cbuild_all ), implode( ', ', array_keys( $cbuild_kinds ) ) );
	}
	exit( array() === $cbuild_problems ? 0 : 1 );
}
