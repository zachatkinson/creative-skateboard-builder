<?php
/**
 * How many parts name each maker's chart, from the products' meta.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Port\ChartNames;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A repository: SQL lives here (docs/STANDARDS.md). A count for one admin screen, asked once a page.

/**
 * A part names a chart in `_cbuild_spec_table`, which WooCommerce's CRUD stores as a serialized array whose `table`
 * is an integer (`s:5:"table";i:7;`, StoredSpecs::kept()). One prepared query counts, by chart, the products and
 * variations whose meta names one, leaving out the trash and drafts never saved (D-654). Reading each product through
 * the CRUD would load every part of the shop to count them.
 *
 * @since 1.5.0
 */
final class ChartNamesRepository implements ChartNames {

	/**
	 * What comes before the chart's ID in the stored meta.
	 */
	private const TABLE_KEY = 's:5:"table";i:';

	/**
	 * The count, named so a test can read the statement that runs.
	 */
	public const BY_CHART = 'SELECT CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(m.meta_value, %s, -1), %s, 1) AS UNSIGNED) AS spec_table, COUNT(DISTINCT m.post_id) AS parts FROM %i AS m INNER JOIN %i AS p ON p.ID = m.post_id WHERE m.meta_key = %s AND m.meta_value LIKE %s AND p.post_type IN (%s, %s) AND p.post_status NOT IN (%s, %s) GROUP BY spec_table';

	/**
	 * How many parts name each chart, by the chart's ID.
	 *
	 * @since 1.5.0
	 *
	 * @return array<int, int>
	 */
	public function partsByChart(): array {
		global $wpdb;
		$found = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The statement is the constant above, a literal with placeholders.
			$wpdb->prepare( self::BY_CHART, self::TABLE_KEY, ';', $wpdb->postmeta, $wpdb->posts, Options::META_SPEC_TABLE, '%' . $wpdb->esc_like( self::TABLE_KEY ) . '%', 'product', 'product_variation', 'trash', 'auto-draft' ),
			ARRAY_A
		);
		$counts = array();
		foreach ( is_array( $found ) ? $found : array() as $row ) {
			$row   = Cast::map( $row );
			$table = Cast::int( $row['spec_table'] ?? null );
			if ( $table > 0 ) {
				$counts[ $table ] = Cast::int( $row['parts'] ?? null );
			}
		}
		return $counts;
	}
}
