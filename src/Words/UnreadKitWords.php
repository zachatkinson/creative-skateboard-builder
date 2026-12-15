<?php
/**
 * What is said of a published kit whose settings don't read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Catalogue check's finding, and what the kit's builder page says in place of the builder (spec: Resilience,
 * S12-1): one sentence for both, which each wrote (the 1.11.0 release audit's D-3, D-3544). A class of its own, as a
 * class the previous release shipped takes no new member (D-1351).
 *
 * @since 1.11.0
 */
final class UnreadKitWords {

	/**
	 * The sentence.
	 *
	 * @since 1.11.0
	 */
	public static function sentence(): string {
		return __( 'The builder cannot read this kit\'s settings, so no shopper can open it. Open its Build tab, put right what it names, and save.', 'creative-skateboard-builder' );
	}
}
