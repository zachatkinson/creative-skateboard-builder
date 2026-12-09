<?php
/**
 * The stylesheets the plugin prints inline outside the admin's screens and My builds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The stylesheets in assets/src/inline/ that the carts, a kit's page and an order's screens print (COH-D-10, D-2368),
 * under Stylelint as the rest, where they were PHP strings no check read. Each is read through `Inline::text()`. The
 * names are a class of their own: a release adds no constant to a class the previous one shipped (D-1351).
 *
 * @since 1.9.0
 */
final class Sheets {

	/**
	 * A board's layer, placed as a share of the board: the rule the builder's picture and an order's board share.
	 *
	 * @since 1.9.0
	 */
	public const string BOARD_LAYER = 'board-layer.css';

	/**
	 * An order's board, in its Build box and on the build tickets.
	 *
	 * @since 1.9.0
	 */
	public const string ORDER_BOARD = 'order-board.css';

	/**
	 * An order's Build box.
	 *
	 * @since 1.9.0
	 */
	public const string ORDER_BOX = 'order-box.css';

	/**
	 * The build tickets' page.
	 *
	 * @since 1.9.0
	 */
	public const string TICKETS = 'tickets.css';

	/**
	 * A build's lines in the carts.
	 *
	 * @since 1.9.0
	 */
	public const string CART_LINES = 'cart-lines.css';

	/**
	 * A kit's own page, around the builder.
	 *
	 * @since 1.9.0
	 */
	public const string KIT_PAGE = 'kit-page.css';

	/**
	 * A build's part, indented under its kit's line on an order's page.
	 *
	 * @since 1.9.0
	 */
	public const string PART_ROW = 'part-row.css';
}
