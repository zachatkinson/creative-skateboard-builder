<?php
/**
 * What the shopper is told where the builder could not answer.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The routes' answer to a failure nothing expected (`Rest\BuildArguments::unavailable()`, S12-9, D-1120), and from
 * 1.11.0 the editor's plain form's (the release audit's P-5, D-3556): one sentence, in one place. On a class of its own,
 * as `BuildArguments` is 1.7.0's (D-1351).
 *
 * @since 1.11.0
 */
final class UnavailableWords {

	/**
	 * The sentence.
	 *
	 * @since 1.11.0
	 */
	public static function said(): string {
		return __( 'The builder could not answer just now. Try again in a moment.', 'creative-skateboard-builder' );
	}
}
