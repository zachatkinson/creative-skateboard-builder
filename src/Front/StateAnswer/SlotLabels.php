<?php
/**
 * A build's slots as the shopper reads them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every slot of a build's kit, labelled as the shopper reads it (the owner's words, through `cbuild_slot_label`). The
 * answer, the reopened build's answer and the comparison each put these together, the answer from the steps alone,
 * so a change on another slot was named by its key (the 1.9.0 release audit's COH-B3-12, D-2344).
 *
 * @since 1.9.0
 */
final class SlotLabels {

	/**
	 * The labels, by slot key, in the kit's order.
	 *
	 * @since 1.9.0
	 *
	 * @param State $state The build.
	 * @return array<string, string>
	 */
	public static function of( State $state ): array {
		$labels = array();
		foreach ( $state->kit->slots->all() as $slot ) {
			$labels[ $slot->key ] = OwnerWords::label( $slot->label, $slot->key, $state->id );
		}
		return $labels;
	}
}
