<?php
/**
 * The Catalogue check's last run, kept until the next.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\KeptFindingCode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A run's findings as they are kept until the next run, and read back where the check did not run in the request
 * (the M15 walkthrough's #4, D-790): each finding its code and IDs, never words, so it is said in the reader's language
 * when shown.
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, part of `CheckScreen`.
 */
final class LastRun {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param CheckRuns $runs Where the last run is kept.
	 */
	public function __construct( private CheckRuns $runs ) {}

	/**
	 * Keep a run's findings until the next.
	 *
	 * @since 1.7.0
	 *
	 * @param \DateTimeImmutable $ran   When it ran, as the Clock gave it.
	 * @param list<CheckFinding> $found What it found.
	 */
	public function keep( \DateTimeImmutable $ran, array $found ): void {
		$this->runs->keep( $ran->getTimestamp(), array_map( self::stored( ... ), $found ) );
	}

	/**
	 * The last run: its findings, when it ran, and whether the catalogue changed since; null with none kept.
	 *
	 * @since 1.7.0
	 *
	 * @return array{found: list<CheckFinding>, ran: \DateTimeImmutable|null, stale: bool}|null
	 */
	public function recalled(): ?array {
		$last = $this->runs->last();
		if ( null === $last ) {
			return null;
		}
		// The moment kept, read back from its seconds: a moment the Clock gave, not a reading of the time (gate 3).
		$at = \DateTimeImmutable::createFromFormat( 'U', (string) $last['ran'] );
		return array(
			'found' => array_values( array_filter( array_map( self::finding( ... ), $last['findings'] ) ) ),
			'ran'   => false === $at ? null : $at,
			'stale' => ! $last['fresh'],
		);
	}

	/**
	 * A finding as it is kept.
	 *
	 * @param CheckFinding $finding The finding.
	 * @return array<string, mixed>
	 */
	private static function stored( CheckFinding $finding ): array {
		return array(
			'code'   => $finding->code,
			'part'   => $finding->part,
			'kit'    => $finding->kit,
			'slot'   => $finding->slot,
			'spec'   => $finding->spec,
			'values' => $finding->values,
		);
	}

	/**
	 * A kept finding, or null where it can't be read.
	 *
	 * @param array<mixed> $kept The finding as kept.
	 */
	private static function finding( array $kept ): ?CheckFinding {
		$values = array();
		foreach ( is_array( $kept['values'] ?? null ) ? $kept['values'] : array() as $name => $value ) {
			if ( is_string( $name ) && is_string( $value ) ) {
				$values[ $name ] = $value;
			}
		}
		$code = KeptFindingCode::of( $kept );
		if ( null === $code ) {
			return null;
		}
		return new CheckFinding(
			$code,
			is_int( $kept['part'] ?? null ) ? $kept['part'] : 0,
			is_int( $kept['kit'] ?? null ) ? $kept['kit'] : 0,
			is_string( $kept['slot'] ?? null ) ? $kept['slot'] : '',
			is_string( $kept['spec'] ?? null ) ? $kept['spec'] : '',
			$values
		);
	}
}
