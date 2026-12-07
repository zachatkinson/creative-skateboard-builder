<?php
/**
 * The Catalogue check's last run, read from what its options hold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OptionCheckRuns' reading of its two options (D-790): a run is a time and a list of findings, each a map, and fresh
 * while the second option says `1`. Anything else held is no run. OptionCheckRuns reads the options through WordPress,
 * so the reading is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `OptionCheckRuns::last()`.
 */
final class CheckRunRead {

	/**
	 * The run held, or null where the option holds none.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $stored What `cbuild_check_run` holds.
	 * @param mixed $fresh  What `cbuild_check_fresh` holds.
	 * @return array{ran: int, findings: list<array<mixed>>, fresh: bool}|null
	 */
	public static function of( mixed $stored, mixed $fresh ): ?array {
		if ( ! is_array( $stored ) || ! is_int( $stored['ran'] ?? null ) || ! is_array( $stored['findings'] ?? null ) ) {
			return null;
		}
		return array(
			'ran'      => $stored['ran'],
			'findings' => array_values( array_filter( $stored['findings'], 'is_array' ) ),
			'fresh'    => '1' === $fresh,
		);
	}
}
