<?php
/**
 * Where the Catalogue check keeps its last run.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The last run's findings and when it ran, kept until the next run, so the screen shows them on a later visit, and
 * whether the catalogue changed since (the M15 walkthrough's #4, D-790).
 *
 * @since 1.5.0
 */
interface CheckRuns {

	/**
	 * The last run: when, in UTC seconds, its findings each as `Admin\CheckScreen` writes one, and whether nothing in
	 * the catalogue changed since. Null when the check has not been run.
	 *
	 * @since 1.5.0
	 *
	 * @return array{ran: int, findings: list<array<mixed>>, fresh: bool}|null
	 */
	public function last(): ?array;

	/**
	 * Keep a run in place of the last.
	 *
	 * @since 1.5.0
	 *
	 * @param int                $ran      When it ran, in UTC seconds.
	 * @param list<array<mixed>> $findings Its findings.
	 */
	public function keep( int $ran, array $findings ): void;

	/**
	 * Something in the catalogue changed: the last run, where there is one, no longer says how it stands.
	 *
	 * @since 1.5.0
	 */
	public function changed(): void;
}
