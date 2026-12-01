<?php
/**
 * The Catalogue check's last run, in two options.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `cbuild_check_run` holds the run, not autoloaded: only the Catalogue check's screen reads it. `cbuild_check_fresh`
 * is `1` while nothing in the catalogue changed since, and `0` after, autoloaded: every change of a product asks it,
 * and an autoloaded option is read with the others, with no query of its own (D-790).
 *
 * @since 1.5.0
 */
final class OptionCheckRuns implements CheckRuns {

	/**
	 * The last run.
	 *
	 * @since 1.5.0
	 *
	 * @return array{ran: int, findings: list<array<mixed>>, fresh: bool}|null
	 */
	public function last(): ?array {
		$stored = get_option( Options::CHECK_RUN, null );
		if ( ! is_array( $stored ) || ! is_int( $stored['ran'] ?? null ) || ! is_array( $stored['findings'] ?? null ) ) {
			return null;
		}
		return array(
			'ran'      => $stored['ran'],
			'findings' => array_values( array_filter( $stored['findings'], 'is_array' ) ),
			'fresh'    => '1' === get_option( Options::CHECK_FRESH ),
		);
	}

	/**
	 * Keep a run in place of the last.
	 *
	 * @since 1.5.0
	 *
	 * @param int                $ran      When it ran, in UTC seconds.
	 * @param list<array<mixed>> $findings Its findings.
	 */
	public function keep( int $ran, array $findings ): void {
		update_option(
			Options::CHECK_RUN,
			array(
				'ran'      => $ran,
				'findings' => $findings,
			),
			false
		);
		update_option( Options::CHECK_FRESH, '1', true );
	}

	/**
	 * The last run is out of date, where there is one that was not already.
	 *
	 * @since 1.5.0
	 */
	public function changed(): void {
		// The autoloaded options, read once a request: no query where the check was never run or is already stale.
		$all = wp_load_alloptions();
		if ( '1' === ( $all[ Options::CHECK_FRESH ] ?? '' ) ) {
			update_option( Options::CHECK_FRESH, '0', true );
		}
	}
}
