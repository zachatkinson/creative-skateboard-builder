<?php
/**
 * The parts the shop keeps out of the builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Not offered in the builder", ticked on a part's Part specs or on its product's (#116, D-351), read for the
 * Catalogue check.
 *
 * @since 1.2.0
 */
interface PartsKeptOut {

	/**
	 * The part's own box is ticked.
	 *
	 * @since 1.2.0
	 */
	public const string OWN = 'part';

	/**
	 * A variation's product's box is ticked.
	 *
	 * @since 1.2.0
	 */
	public const string PRODUCT = 'product';

	/**
	 * Which of these parts the shop keeps out, and by whose box, read together.
	 *
	 * @since 1.2.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return array<int, string> OWN or PRODUCT, by part, for the parts kept out.
	 */
	public function keptOut( int ...$parts ): array;

	/**
	 * Offers these parts in the builder again: the box that keeps each out, its own or its product's, is unticked, each
	 * product changed is saved and `cbuild_parts_changed` says so, as the Part specs panel does (the Catalogue check's
	 * "Offer in the builder again", D-633). A part not kept out is left as it is.
	 *
	 * @since 1.5.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return list<int> The parts that are offered now and were not before.
	 */
	public function offer( int ...$parts ): array;
}
