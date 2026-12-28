<?php
/**
 * What is left of who the board is for: the export of the answers old orders hold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Privacy\BoardForExporter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #380 (D-3891) carried the answer to "Who's this board for?" from the review's add onto the kit's cart line,
 * `cbuild_for`, and its order line, `_cbuild_line_for`. From 1.14.0 the question is gone (#420, D-4124): no add sends
 * an answer and no line is given one. An order placed on 1.13.0 still holds its answer, and the personal data export
 * still lists it (`Privacy\BoardForExporter`, D-3958), since the shop holds it; that is all this hooks. `sent()` and
 * `posted()` hand back what they are given, for 1.13.0's `register()`, which hooks them in the request that replaces
 * the files (D-208); they go in 1.15.0 if 1.14.0's code no longer reaches them.
 *
 * @since 1.13.0
 */
final class BoardForHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param BoardForExporter $exporter The answer in the personal data export (D-3958).
	 */
	public function __construct( private BoardForExporter $exporter ) {}

	/**
	 * Attach hooks: the export alone, from 1.14.0.
	 *
	 * @since 1.13.0
	 */
	public function register(): void {
		// The answer in Tools > Export Personal Data, once an order holds it (D-3958).
		add_filter( 'wp_privacy_personal_data_exporters', array( $this->exporter, 'exporters' ) );
	}

	/**
	 * The Store API's add of a build, as it was: no answer is kept from 1.14.0.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $data    What the route will add.
	 * @param mixed $request The request. Read by nothing.
	 */
	public function sent( mixed $data, mixed $request ): mixed {
		unset( $request );
		return $data;
	}

	/**
	 * The plain form's add of a build, as it was: no answer is kept from 1.14.0.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $item The cart item data.
	 */
	public function posted( mixed $item ): mixed {
		return $item;
	}
}
