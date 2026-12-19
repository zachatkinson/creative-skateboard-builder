<?php
/**
 * The assembly time as the shopper reads it, after its label.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The assembly time as the shopper reads it: the review's line and the order emails' say it through one pattern
 * (WALK-2, D-1804).
 *
 * @since 1.8.0 Replaces `Front\Words\AssemblyWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class AssemblyWords {

	/**
	 * The shop's assembly time after its label, as "Assembly time: 2 business days"; nothing for none.
	 *
	 * @since 1.7.0
	 *
	 * @param string $lead The time, in the owner's words.
	 */
	public static function said( string $lead ): string {
		/* translators: %s: how long the shop takes to put a build together, in the owner's words, such as 2 business days. */
		return '' === $lead ? '' : sprintf( __( 'Assembly time: %s', 'creative-skateboard-builder' ), $lead );
	}
}
