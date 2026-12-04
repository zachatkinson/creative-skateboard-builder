<?php
/**
 * What the Catalogue check says after parts are offered in the builder again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Front\Words\ListWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The notice after a press of "Offer in the builder again": how many parts it offered, and how many it left for the
 * next press (D-803). Made by the screen, not its template (the 1.6.0 audit's S6-18).
 *
 * @since 1.7.0
 */
final class OfferedWords {

	/**
	 * The sentence, or '' where nothing was offered in this request.
	 *
	 * @since 1.7.0
	 *
	 * @param int|null $offered How many parts this request offered again, or null.
	 * @param int      $left    How many parts picked it left for the next press.
	 * @param int      $most    The most parts one press offers again.
	 */
	public static function said( ?int $offered, int $left, int $most ): string {
		if ( null === $offered ) {
			return '';
		}
		$said = 0 === $offered
			? __( 'None of the parts picked was kept out, so nothing changed.', 'creative-skateboard-builder' )
			: sprintf( /* translators: %s: a number of parts. */ _n( '%s part is offered in the builder again.', '%s parts are offered in the builder again.', $offered, 'creative-skateboard-builder' ), number_format_i18n( $offered ) );
		if ( $left > 0 ) {
			$said = ListWords::sentences(
				$said,
				sprintf(
					/* translators: 1: a number of parts, 2: the most parts one press offers, such as 100. */
					_n( '%1$s more part picked was left for the next press: one press offers %2$s at most.', '%1$s more parts picked were left for the next press: one press offers %2$s at most.', $left, 'creative-skateboard-builder' ),
					number_format_i18n( $left ),
					number_format_i18n( $most )
				)
			);
		}
		return $said;
	}
}
