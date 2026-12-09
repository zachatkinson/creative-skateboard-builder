<?php
/**
 * A chart's address on the size charts' page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The arguments that open a chart, or ask before it is deleted. The list and the chart's own page each built them, and
 * the page read them by their keys written out (the 1.9.0 release audit's COH-B2-11, D-2348).
 *
 * @since 1.9.0
 */
final class ChartAddress {

	/**
	 * The key of the chart's ID.
	 *
	 * @since 1.9.0
	 */
	public const string TABLE = 'table';

	/**
	 * The key that asks before the chart is deleted.
	 *
	 * @since 1.9.0
	 */
	public const string DELETE = 'delete';

	/**
	 * The arguments that open a chart.
	 *
	 * @since 1.9.0
	 *
	 * @param int $id The chart.
	 * @return array{table: int}
	 */
	public static function of( int $id ): array {
		return array( self::TABLE => $id );
	}

	/**
	 * The arguments that ask before a chart is deleted.
	 *
	 * @since 1.9.0
	 *
	 * @param int $id The chart.
	 * @return array{table: int, delete: int}
	 */
	public static function deleting( int $id ): array {
		return array(
			self::TABLE  => $id,
			self::DELETE => 1,
		);
	}
}
