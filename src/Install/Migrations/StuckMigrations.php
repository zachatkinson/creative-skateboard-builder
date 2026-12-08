<?php
/**
 * The data update that keeps failing.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An update of the builder's data that has failed at least twice: once may be a moment's trouble, and the runner tries
 * again within the hour, but an update that keeps failing would otherwise be tried each hour for ever with nothing said
 * (UPD-2, D-2035). The rule sat in Site Health's words; it is the migrations' own (the 1.9.0 release audit's COH-B4-11,
 * D-2342). The service's `Health` may not reach the installer (deptrac), so the rule is kept beside the state it reads.
 *
 * @since 1.9.0
 */
final class StuckMigrations {

	/**
	 * How many failures make an update stuck.
	 *
	 * @since 1.9.0
	 */
	public const int ATTEMPTS = 2;

	/**
	 * The first stuck update among the states as the store holds them, or null.
	 *
	 * @since 1.9.0
	 *
	 * @param array<string, array<string, mixed>> $states Each migration's stored state, by key.
	 */
	public static function first( array $states ): ?MigrationState {
		foreach ( $states as $key => $data ) {
			$state = MigrationState::fromArray( $key, $data );
			if ( MigrationStatus::Failed === $state->status && $state->attempts >= self::ATTEMPTS ) {
				return $state;
			}
		}
		return null;
	}
}
