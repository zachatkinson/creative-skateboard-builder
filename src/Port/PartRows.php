<?php
/**
 * The parts table's rows, as its upkeep sees them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ages, lists and purges the parts table's rows by their read time (PERF-1, PERF-11, D-1773). An interface of its
 * own, beside `PartFacts`, as 1.6.0's `PartFacts` has no such methods, and a request that began on 1.6.0 can hold
 * that interface or its repository (D-1352). `PartFactsRepository` implements both.
 *
 * @since 1.7.0
 */
interface PartRows {

	/**
	 * Set every row read after a time back to it, in every price context, so each is read again before it is used.
	 * Each row keeps its look and card (D-289).
	 *
	 * @since 1.7.0
	 *
	 * @param int $until The time, in UTC seconds.
	 */
	public function age( int $until ): void;

	/**
	 * The parts whose rows in a price context were read at or before a time, after a part, in order of ID.
	 *
	 * @since 1.7.0
	 *
	 * @param string $context The price context.
	 * @param int    $until   The time, in UTC seconds.
	 * @param int    $after   The last part listed before; 0 for the first.
	 * @param int    $most    How many at most.
	 * @return list<int>
	 */
	public function readBy( string $context, int $until, int $after, int $most ): array;

	/**
	 * Delete rows read before a time, in every price context, a batch at most. How many were deleted.
	 *
	 * @since 1.7.0
	 *
	 * @param int $before The time, in UTC seconds.
	 * @param int $most   How many at most.
	 */
	public function purge( int $before, int $most ): int;
}
