<?php
/**
 * The Catalogue check's reindex button, as the page and every sentence that sends the shop to it name it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 1.14.0 audit's ADM-401 (D-4150): "a quote of another string is that string" (D-3897). The button, its heading,
 * and the Catalogue check's and Site Health's sentences that quote it read its label here.
 *
 * @since 1.14.0
 */
final class ReindexButton {

	/**
	 * The button's id, which the Catalogue check's link to it leads to (the 1.14.0 audit's ADM-210), as
	 * `FindingsTable::OFFER` is the offer's.
	 *
	 * @since 1.14.0
	 */
	public const string ID = 'cbuild-reindex';

	/**
	 * The button's label.
	 *
	 * @since 1.14.0
	 */
	public static function label(): string {
		return __( 'Read every part again', 'creative-skateboard-builder' );
	}
}
