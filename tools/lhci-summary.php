<?php
/**
 * Lighthouse CI's medians, as a Markdown table: one row a page, its LCP, TBT and CLS against the gates in
 * lighthouserc.cjs, and from 1.11.0 its SEO score against the config's floor, so a release's benchmarks can say it
 * (the 1.11.0 audit's NF-4, D-3643). CI writes it to the job's summary whether the gates passed or not, since Lighthouse CI prints
 * values only for an assertion that failed (#74, D-299). It reads the reports `npm run lhci` leaves in tmp/lhci.
 *
 * Run: php tools/lhci-summary.php [tmp/lhci [lighthouserc.cjs]]
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

$cbuild_dir = rtrim( $argv[1] ?? 'tmp/lhci', '/' );

// The metrics, and each one's gate as lighthouserc.cjs sets it: read from the config, so the table marks a median
// against the gate Lighthouse CI held it to, never against a second copy of the number (ALL-N-12, D-2867).
$cbuild_path   = $argv[2] ?? dirname( __DIR__ ) . '/lighthouserc.cjs';
$cbuild_config = is_readable( $cbuild_path ) ? (string) file_get_contents( $cbuild_path ) : '';
$cbuild_audits = array(
	'largest-contentful-paint' => array( 'LCP', 'ms' ),
	'total-blocking-time'      => array( 'TBT', 'ms' ),
	'cumulative-layout-shift'  => array( 'CLS', '' ),
);
foreach ( $cbuild_audits as $cbuild_id => $cbuild_audit ) {
	if ( 1 !== preg_match( "/'" . preg_quote( $cbuild_id, '/' ) . "'\s*:\s*\[[^\]]*?maxNumericValue:\s*([0-9.]+)/s", $cbuild_config, $cbuild_m ) ) {
		fwrite( STDERR, "lhci-summary: lighthouserc.cjs names no maxNumericValue for {$cbuild_id}.\n" );
		exit( 1 );
	}
	$cbuild_audits[ $cbuild_id ][2] = (float) $cbuild_m[1];
}
// The SEO category's floor, where the config asserts one; a page that says noindex is not held to it (D-147), and
// its score is shown all the same, marked as not held, never as under (the 1.11.0 audit 2's N2-4, D-3663). Lighthouse's
// `is-crawlable` audit scores 0 for a page that says noindex.
$cbuild_seo_floor = 1 === preg_match( "/'categories:seo'\s*:\s*\[[^\]]*?minScore:\s*([0-9.]+)/s", $cbuild_config, $cbuild_m ) ? (float) $cbuild_m[1] : null;

/**
 * The median of a list of numbers.
 *
 * @param list<float> $values The values.
 */
function cbuild_median( array $values ): float {
	sort( $values );
	$count = count( $values );
	$mid   = intdiv( $count, 2 );
	return 0 === $count % 2 ? ( $values[ $mid - 1 ] + $values[ $mid ] ) / 2 : $values[ $mid ];
}

$cbuild_rows    = array();
$cbuild_noindex = array();
foreach ( glob( "{$cbuild_dir}/*/*.report.json" ) ?: array() as $cbuild_file ) {
	$cbuild_report = json_decode( (string) file_get_contents( $cbuild_file ), true );
	if ( ! is_array( $cbuild_report ) || ! isset( $cbuild_report['audits'] ) ) {
		continue;
	}
	$cbuild_page = basename( dirname( $cbuild_file ) );
	foreach ( array_keys( $cbuild_audits ) as $cbuild_id ) {
		$cbuild_value = $cbuild_report['audits'][ $cbuild_id ]['numericValue'] ?? null;
		if ( is_numeric( $cbuild_value ) ) {
			$cbuild_rows[ $cbuild_page ][ $cbuild_id ][] = (float) $cbuild_value;
		}
	}
	$cbuild_score = $cbuild_report['categories']['seo']['score'] ?? null;
	if ( is_numeric( $cbuild_score ) ) {
		$cbuild_rows[ $cbuild_page ]['seo'][] = (float) $cbuild_score;
	}
	$cbuild_crawl = $cbuild_report['audits']['is-crawlable']['score'] ?? null;
	if ( is_numeric( $cbuild_crawl ) && 0.0 === (float) $cbuild_crawl ) {
		$cbuild_noindex[ $cbuild_page ] = true;
	}
}

if ( array() === $cbuild_rows ) {
	echo "### Lighthouse\n\nNo report was found in {$cbuild_dir}.\n";
	exit( 0 );
}

ksort( $cbuild_rows );
$cbuild_out = "### Lighthouse medians\n\n| Page | Runs |";
foreach ( $cbuild_audits as $cbuild_audit ) {
	$cbuild_out .= " {$cbuild_audit[0]} |";
}
$cbuild_out .= " SEO |\n| --- | --- |" . str_repeat( ' --- |', count( $cbuild_audits ) + 1 ) . "\n";
foreach ( $cbuild_rows as $cbuild_page => $cbuild_values ) {
	$cbuild_runs = max( array_map( 'count', $cbuild_values ) );
	$cbuild_out .= "| {$cbuild_page} | {$cbuild_runs} |";
	foreach ( $cbuild_audits as $cbuild_id => $cbuild_audit ) {
		if ( ! isset( $cbuild_values[ $cbuild_id ] ) ) {
			$cbuild_out .= ' |';
			continue;
		}
		$cbuild_median = cbuild_median( $cbuild_values[ $cbuild_id ] );
		$cbuild_shown  = '' === $cbuild_audit[1] ? number_format( $cbuild_median, 3 ) : number_format( $cbuild_median ) . ' ' . $cbuild_audit[1];
		$cbuild_mark   = $cbuild_median > $cbuild_audit[2] ? ' (over)' : '';
		$cbuild_out   .= " {$cbuild_shown}{$cbuild_mark} |";
	}
	if ( isset( $cbuild_values['seo'] ) ) {
		$cbuild_median = cbuild_median( $cbuild_values['seo'] );
		$cbuild_mark   = null !== $cbuild_seo_floor && $cbuild_median < $cbuild_seo_floor ? ' (under)' : '';
		$cbuild_out   .= ' ' . number_format( $cbuild_median, 2 ) . ( isset( $cbuild_noindex[ $cbuild_page ] ) ? ' (not held: noindex)' : $cbuild_mark ) . ' |';
	} else {
		$cbuild_out .= ' |';
	}
	$cbuild_out .= "\n";
}
$cbuild_gates = array();
foreach ( $cbuild_audits as $cbuild_audit ) {
	$cbuild_gates[] = $cbuild_audit[0] . ' ' . ( '' === $cbuild_audit[1] ? rtrim( rtrim( number_format( $cbuild_audit[2], 3 ), '0' ), '.' ) : number_format( $cbuild_audit[2] ) . ' ' . $cbuild_audit[1] );
}
if ( null !== $cbuild_seo_floor ) {
	$cbuild_gates[] = 'SEO ' . rtrim( rtrim( number_format( $cbuild_seo_floor, 2 ), '0' ), '.' ) . ' or more';
}
$cbuild_out .= "\nGates: " . implode( ', ', $cbuild_gates ) . ", each on the median of the runs.\n";
echo $cbuild_out;
