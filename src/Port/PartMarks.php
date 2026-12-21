<?php
/**
 * The parts table's forget marks.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each product's forget mark, which changes each time its rows are forgotten, and every product's under 0, which
 * changes when every row is (#392, D-3875). Taken before a read and asked again before its write, it tells whether
 * the products were forgotten while they were read, so what was read before a change does not outlive it. An
 * interface of its own, beside `PartFacts` and `PartRows`, as 1.12.0's `PartFacts` has no such methods (D-1352).
 * `PartFactsRepository` implements all three.
 *
 * @since 1.13.0
 */
interface PartMarks {

	/**
	 * These products' forget marks, and every product's under 0. A product never forgotten has the empty mark.
	 *
	 * @since 1.13.0
	 *
	 * @param int ...$ids Products' IDs.
	 * @return array<int, string> By ID, with 0.
	 */
	public function marks( int ...$ids ): array;

	/**
	 * The products whose forget mark, or every product's, is not what was taken before their read: each of them when
	 * every product's moved.
	 *
	 * @since 1.13.0
	 *
	 * @param list<int>          $ids   The products read.
	 * @param array<int, string> $marks Their marks before the read, by ID, and every product's under 0.
	 * @return list<int>
	 */
	public function moved( array $ids, array $marks ): array;
}
