<?php
/**
 * How many parts name each maker's chart, from the products' meta.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Port\ChartNames;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PartTypes;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part names a chart in `_cbuild_spec_table`, which WooCommerce's CRUD stores as a serialized array whose `table`
 * is an integer (`s:5:"table";i:7;`, StoredSpecs::kept()). For each chart asked, one WP_Query counts the products and
 * variations whose meta names it, leaving out the trash and drafts never saved (D-654), with no SQL of the plugin's on
 * WordPress's tables (D-800). Reading each product through the CRUD would load every part of the shop to count them.
 *
 * @since 1.5.0
 */
final class ChartNamesRepository implements ChartNames {

	/**
	 * What comes before the chart's ID in the stored meta.
	 */
	private const string TABLE_KEY = 's:5:"table";i:';

	/**
	 * How many parts name each chart asked for, by the chart's ID.
	 *
	 * @since 1.5.0
	 *
	 * @param int ...$charts Spec table IDs.
	 * @return array<int, int>
	 */
	public function partsByChart( int ...$charts ): array {
		$counts = array();
		foreach ( array_unique( $charts ) as $chart ) {
			if ( $chart < 1 ) {
				continue;
			}
			$query = new WP_Query(
				array(
					'post_type'              => PartTypes::ALL,
					// Every status but the trash and an auto-draft, which WordPress leaves out of "any".
					'post_status'            => 'any',
					'fields'                 => 'ids',
					'posts_per_page'         => 1,
					'ignore_sticky_posts'    => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'cache_results'          => false,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One count a chart, on one admin screen (D-654). The ID ends at its semicolon, so 7 is not 70.
					'meta_query'             => array(
						array(
							'key'     => Options::META_SPEC_TABLE,
							'value'   => self::TABLE_KEY . $chart . ';',
							'compare' => 'LIKE',
						),
					),
				)
			);
			if ( $query->found_posts > 0 ) {
				$counts[ $chart ] = $query->found_posts;
			}
		}
		return $counts;
	}
}
