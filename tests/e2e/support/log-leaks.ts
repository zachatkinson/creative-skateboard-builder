/**
 * The browser suite's check that the plugin's log names no person (the 1.11.0 audit's S-3, D-3607; docs/AUDIT.md: "a
 * test that log lines written during the suites contain no email address or IP address"). The PHP suites hold the
 * lines they write through `LogCollector` and `FakeLogger`; the browser tests write theirs to the site's own log, which
 * nothing read. Global setup marks when the run began, and global teardown reads the plugin's lines the site logged
 * since, from WooCommerce's files and its database handler's table, and fails the run on any that `PersonalText`, the
 * one rule both PHP suites ask, says names a person. The rule is asked in the site, so it is not written again here.
 */
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { php } from './php';
import { siteTmp, type Site } from './site';

/**
 * Where the run's start is kept, by the site's port, in its checkout: two lanes' runs in one checkout never share it.
 *
 * @param site The site.
 */
function marker( site: Site ): string {
	return siteTmp( `e2e-log-since-${ site.port }.txt`, site );
}

/** Whether the run has a site to ask: inside tools/visual.sh's container there is no wp-env. */
function siteless(): boolean {
	return '1' === process.env.CBUILD_E2E_SITE_READY;
}

/**
 * Global setup's half: the site's own clock, in UTC, as WooCommerce's file handler writes it (`c`), kept for teardown.
 *
 * @param site The site; global setup marks each of the run's.
 */
export function markLogStart( site: Site ): void {
	if ( siteless() ) {
		return;
	}
	mkdirSync( path.dirname( marker( site ) ), { recursive: true } );
	writeFileSync( marker( site ), php( 'echo gmdate( "c" );', site ) );
}

/**
 * The PHP that reads the plugin's lines logged since a time and gives back, as JSON, how many it read and those that
 * name a person. A file's line that does not start with a time continues the entry above it.
 *
 * @param since The time, as `gmdate( 'c' )` wrote it.
 */
export function readerOf( since: string ): string {
	return `
require_once WP_PLUGIN_DIR . '/creative-skateboard-builder/tests/Support/PersonalText.php';
$since   = ${ JSON.stringify( since ) };
$entries = array();
if ( defined( 'WC_LOG_DIR' ) ) {
	foreach ( glob( WC_LOG_DIR . 'creative-skateboard-builder-*.log' ) ?: array() as $file ) {
		$kept = false;
		foreach ( file( $file, FILE_IGNORE_NEW_LINES ) ?: array() as $line ) {
			if ( 1 === preg_match( '/\\A\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}:\\d{2}[+-]\\d{2}:\\d{2}/', $line, $at ) ) {
				$kept = strtotime( $at[0] ) >= strtotime( $since );
				if ( $kept ) {
					$entries[] = $line;
				}
			} elseif ( $kept && array() !== $entries ) {
				$entries[ count( $entries ) - 1 ] .= "\\n" . $line;
			}
		}
	}
}
global $wpdb;
$table = $wpdb->prefix . 'woocommerce_log';
if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT timestamp, message, context FROM %i WHERE source = %s AND timestamp >= %s', $table, 'creative-skateboard-builder', gmdate( 'Y-m-d H:i:s', (int) strtotime( $since ) ) ) );
	foreach ( $rows as $row ) {
		$entries[] = $row->timestamp . ' ' . $row->message . ' ' . $row->context;
	}
}
echo wp_json_encode(
	array(
		'read'  => count( $entries ),
		'leaks' => array_values( array_filter( $entries, array( CreativeBranding\\SkateboardBuilder\\Tests\\Support\\PersonalText::class, 'names' ) ) ),
	)
);`;
}

/**
 * Global teardown's half: the lines the site logged since the run began, each that names a person thrown with the
 * rest. A run with no mark, as one that stopped before setup ended, has nothing to read.
 *
 * @param site The site; global teardown reads each of the run's.
 */
export function checkLogSinceStart( site: Site ): void {
	if ( siteless() || ! existsSync( marker( site ) ) ) {
		return;
	}
	const since = readFileSync( marker( site ), 'utf8' ).trim();
	const said = JSON.parse( php( readerOf( since ), site ) ) as {
		read: number;
		leaks: string[];
	};
	if ( said.leaks.length > 0 ) {
		throw new Error(
			`The plugin's log names a person in ${ said.leaks.length } of the ${ said.read } lines the site on :${ site.port } logged since ${ since }:\n${ said.leaks.join( '\n' ) }`
		);
	}
}
