<?php
/**
 * The shop's ranks of its parts, from their meta.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Port\PartRanks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's rank is its `_cbuild_rank` meta, as its Part specs panel writes it; a variation with none takes its
 * product's, as its other Part specs do. A part read with its kit's parts carries that rank already, kept beside its
 * facts (D-434), so no product is loaded here: each is the answer to `cbuild_part_rank`. Until 1.7.0 a second method
 * read the ranks of parts by ID; only a test read it (D-1346).
 *
 * @since 1.3.0
 */
final class WooPartRanks implements PartRanks {

	/**
	 * The rank of each of these parts that has one, by ID, from the rank each was read with: no product is loaded.
	 *
	 * @since 1.3.0
	 *
	 * @param Part ...$parts The parts, as the shop's kits read them.
	 * @return array<int, int>
	 */
	public function of( Part ...$parts ): array {
		$ranks = array();
		foreach ( $parts as $part ) {
			$rank = self::answered( $part->rank, $part->id );
			if ( null !== $rank ) {
				$ranks[ $part->id ] = $rank;
			}
		}
		return $ranks;
	}

	/**
	 * A part's rank after another plugin's answer: a whole number, or null for none.
	 *
	 * @param int|null $rank The part's own rank, or its product's.
	 * @param int      $id   The product's or variation's ID.
	 */
	private static function answered( ?int $rank, int $id ): ?int {
		/**
		 * Filters a part's rank in its slot, for smart swaps' "better" (#135): a whole number, higher being better,
		 * or null for none. A slot where no part has one ranks its parts by price.
		 *
		 * @since 1.3.0
		 *
		 * @param int|null $rank The part's rank from its Part specs, its product's for a variation with none, or
		 *                       null.
		 * @param int      $id   The product's or variation's ID.
		 */
		$said = apply_filters( 'cbuild_part_rank', $rank, $id );
		return is_int( $said ) ? $said : null;
	}
}
