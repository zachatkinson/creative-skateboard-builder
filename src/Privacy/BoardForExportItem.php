<?php
/**
 * Who a board was for, as WordPress's export lists it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use CreativeBranding\SkateboardBuilder\Order\BoardForSaid;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The export's item for a kit's order line that keeps who the board is for (#380, D-3891): its order, the board's name
 * and the answer in words, as the order screen words it (D-3958). A line with no answer it can read is no item.
 *
 * @since 1.13.0
 */
final class BoardForExportItem {

	/**
	 * The item's group.
	 *
	 * @since 1.13.0
	 */
	public const string GROUP = 'cbuild-board-for';

	/**
	 * The item, or null.
	 *
	 * @since 1.13.0
	 *
	 * @param int    $order  The order's ID.
	 * @param string $number The order's number, as the shopper is shown it.
	 * @param int    $item   The kit line's ID.
	 * @param string $board  The kit line's name.
	 * @param mixed  $stored What the line keeps under `_cbuild_line_for`.
	 * @return array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}|null
	 */
	public static function of( int $order, string $number, int $item, string $board, mixed $stored ): ?array {
		$said = BoardForSaid::of( $stored );
		if ( null === $said ) {
			return null;
		}
		return array(
			'group_id'          => self::GROUP,
			'group_label'       => __( 'Who ordered boards are for', 'creative-skateboard-builder' ),
			'group_description' => __( 'Who you said each board you ordered is for, as the order keeps it.', 'creative-skateboard-builder' ),
			'item_id'           => self::GROUP . '-' . $order . '-' . $item,
			'data'              => array(
				array(
					'name'  => __( 'Order', 'creative-skateboard-builder' ),
					'value' => $number,
				),
				array(
					'name'  => __( 'Board', 'creative-skateboard-builder' ),
					'value' => $board,
				),
				array(
					'name'  => __( 'Who it\'s for', 'creative-skateboard-builder' ),
					'value' => $said,
				),
			),
		);
	}
}
